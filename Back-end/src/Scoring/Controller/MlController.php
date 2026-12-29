<?php

namespace App\Scoring\Controller;

use App\Entity\AppSettings;
use App\Entity\Lead;
use App\Entity\MlModelVersion;
use App\Entity\User;
use App\Repository\LeadRepository;
use App\Repository\MlModelVersionRepository;
use App\Scoring\Service\LeadScoringService;
use App\Scoring\Service\MlClient;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class MlController extends AbstractController
{
    private const DEFAULT_THRESHOLD = 25000;

    #[Route('/leads/{id}/score', name: 'api_v1_lead_score_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(
        string $id,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        LeadRepository $leadRepository,
        LeadScoringService $scoringService,
        MlClient $mlClient,
    ): JsonResponse {
        $user = $this->requireUser($security);
        $lead = $this->findLead($id, $leadRepository, $user);

        $rules = $scoringService->computeForLead(
            $lead,
            $this->threshold($entityManager),
            $lead->getOutboundCount(),
        );
        $ml = $this->mlPayload($lead);
        $useMl = null !== $ml && !$this->isMlStale($lead, $ml);

        return $this->json($this->scorePayload(
            $lead,
            $rules,
            $ml,
            $useMl,
            $mlClient->isConfigured(),
        ));
    }

    #[Route('/leads/{id}/rescore', name: 'api_v1_lead_score_rescore', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function rescore(
        string $id,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        LeadRepository $leadRepository,
        LeadScoringService $scoringService,
        MlClient $mlClient,
    ): JsonResponse {
        $user = $this->requireUser($security);
        $lead = $this->findLead($id, $leadRepository, $user);

        $result = $scoringService->evaluate($lead, $this->threshold($entityManager));
        $entityManager->flush();

        return $this->json($this->scorePayload(
            $lead,
            $result['rules'],
            $this->mlPayload($lead),
            $result['mlAvailable'],
            $mlClient->isConfigured(),
        ));
    }

    #[Route('/ml/models', name: 'api_v1_ml_models_index', methods: ['GET'])]
    public function models(
        TokenStorageInterface $security,
        MlModelVersionRepository $repository,
        MlClient $mlClient,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->requireUser($security);
        $this->syncFromMlService($repository, $entityManager, $mlClient);
        $active = $repository->findActive();

        return $this->json([
            'items' => array_map($this->normalizeModel(...), $repository->findBy([], ['id' => 'DESC'])),
            'activeId' => null === $active?->getId() ? null : (string) $active->getId(),
            'mlConfigured' => $mlClient->isConfigured(),
        ]);
    }

    #[Route('/ml/metrics', name: 'api_v1_ml_metrics', methods: ['GET'])]
    public function metrics(
        TokenStorageInterface $security,
        MlModelVersionRepository $repository,
        MlClient $mlClient,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->requireUser($security);
        $this->syncFromMlService($repository, $entityManager, $mlClient);
        $active = $repository->findActive();

        return $this->json([
            'modelVersion' => $active?->getVersion(),
            'metrics' => $active?->getMetrics(),
            'trainedAt' => $active?->getTrainedAt()?->format('Y-m-d\TH:i:s\Z'),
            'activatedAt' => $active?->getActivatedAt()?->format('Y-m-d\TH:i:s\Z'),
            'mlConfigured' => $mlClient->isConfigured(),
        ]);
    }

    #[Route('/ml/retrain', name: 'api_v1_ml_retrain', methods: ['POST'])]
    public function retrain(
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        MlModelVersionRepository $repository,
        MlClient $mlClient,
    ): JsonResponse {
        $this->requireUser($security);

        $result = $mlClient->retrain();
        if (null === $result) {
            throw new ApiException(503, 'Service ML indisponible : réentraînement impossible.');
        }

        $version = $result['modelVersion'] ?? $result['version'] ?? null;
        if (!is_scalar($version) || '' === trim((string) $version)) {
            $version = 'ml-'.date('YmdHis');
        }
        $version = trim((string) $version);
        $metrics = $result['metrics'] ?? null;

        $model = $repository->findOneBy(['version' => $version]) ?? new MlModelVersion();
        $model
            ->setVersion($version)
            ->setStatus(MlModelVersion::STATUS_CANDIDATE)
            ->setMetrics(is_array($metrics) ? $metrics : null)
            ->setTrainedAt(new \DateTimeImmutable());
        $entityManager->persist($model);
        $entityManager->flush();

        return $this->json($this->normalizeModel($model), JsonResponse::HTTP_CREATED);
    }

    #[Route('/ml/models/{id}/activate', name: 'api_v1_ml_model_activate', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function activate(
        string $id,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        MlModelVersionRepository $repository,
        MlClient $mlClient,
    ): JsonResponse {
        $this->requireAdmin($security);

        $model = $repository->find((int) $id);
        if (!$model instanceof MlModelVersion) {
            throw new ApiException(404, 'Modèle ML introuvable.');
        }

        // Synchronisation best-effort : l'activation locale reste possible si le service est down.
        $synced = null !== $mlClient->activate($model->getVersion());

        $now = new \DateTimeImmutable();
        foreach ($repository->findAll() as $item) {
            $isTarget = $item->getId() === $model->getId();
            $item->setStatus($isTarget ? MlModelVersion::STATUS_ACTIVE : MlModelVersion::STATUS_ARCHIVED);
            if ($isTarget) {
                $item->setActivatedAt($now);
            }
        }
        $entityManager->flush();

        return $this->json([
            'active' => $this->normalizeModel($model),
            'mlServiceSynced' => $synced,
        ]);
    }

    /**
     * Synchronise le registre local avec le modèle actif du service ML si la table est vide
     * (par exemple après un rechargement des fixtures).
     */
    private function syncFromMlService(
        MlModelVersionRepository $repository,
        EntityManagerInterface $entityManager,
        MlClient $mlClient,
    ): void {
        if (null !== $repository->findActive() || !$mlClient->isConfigured()) {
            return;
        }
        $result = $mlClient->retrain();
        if (null === $result) {
            return;
        }
        $version = $result['modelVersion'] ?? $result['version'] ?? null;
        if (!is_scalar($version) || '' === trim((string) $version)) {
            return;
        }
        $version = trim((string) $version);
        $model = $repository->findOneBy(['version' => $version]) ?? new MlModelVersion();
        $model
            ->setVersion($version)
            ->setStatus(MlModelVersion::STATUS_ACTIVE)
            ->setMetrics(is_array($result['metrics'] ?? null) ? $result['metrics'] : null)
            ->setTrainedAt(new \DateTimeImmutable())
            ->setActivatedAt(new \DateTimeImmutable());
        $entityManager->persist($model);
        $entityManager->flush();
    }

    private function requireUser(TokenStorageInterface $security): User
    {
        $user = $security->getToken()?->getUser();
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentification requise.');
        }

        return $user;
    }

    private function requireAdmin(TokenStorageInterface $security): User
    {
        $user = $this->requireUser($security);
        if ('ROLE_ADMIN' !== $user->getRole()) {
            throw new ApiException(JsonResponse::HTTP_FORBIDDEN, 'Accès réservé aux administrateurs.');
        }

        return $user;
    }

    private function findLead(string $id, LeadRepository $repository, User $user): Lead
    {
        $lead = $repository->find((int) $id);
        if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
            throw new ApiException(404, 'Lead introuvable.');
        }
        if ('ROLE_ADMIN' !== $user->getRole() && $lead->getAssignedTo()?->getId() !== $user->getId()) {
            throw new ApiException(403, 'Accès interdit à ce lead.');
        }

        return $lead;
    }

    private function threshold(EntityManagerInterface $entityManager): int
    {
        $settings = $entityManager->getRepository(AppSettings::class)->findOneBy([], ['id' => 'ASC']);

        return $settings?->getScoreAmountThreshold() ?? self::DEFAULT_THRESHOLD;
    }

    /**
     * @param array{score: int, category: string}                                                        $rules
     * @param array{score: int, category: string, modelVersion: string|null, scoredAt: string|null}|null $ml
     *
     * @return array<string, mixed>
     */
    private function scorePayload(
        Lead $lead,
        array $rules,
        ?array $ml,
        bool $useMl,
        bool $mlConfigured,
    ): array {
        return [
            'leadId' => (string) $lead->getId(),
            'score' => $useMl && null !== $ml ? $ml['score'] : $rules['score'],
            'category' => $useMl && null !== $ml ? $ml['category'] : $rules['category'],
            'source' => $useMl ? 'ML' : 'RULES',
            'mlAvailable' => $useMl,
            'mlStale' => $this->isMlStale($lead, $ml),
            'mlConfigured' => $mlConfigured,
            'ml' => $ml,
            'rules' => $rules,
        ];
    }

    /** @param array<string, mixed>|null $ml */
    private function isMlStale(Lead $lead, ?array $ml): bool
    {
        return null !== $ml
            && null !== $lead->getMlScoredAt()
            && $lead->getMlScoredAt() < $lead->getUpdatedAt();
    }

    /** @return array{score: int, category: string|null, modelVersion: string|null, scoredAt: string|null}|null */
    private function mlPayload(Lead $lead): ?array
    {
        if (null === $lead->getMlScore()) {
            return null;
        }

        return [
            'score' => $lead->getMlScore(),
            'category' => $lead->getMlCategory(),
            'modelVersion' => $lead->getMlModelVersion(),
            'scoredAt' => $lead->getMlScoredAt()?->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    /** @return array<string, mixed> */
    private function normalizeModel(MlModelVersion $model): array
    {
        return [
            'id' => (string) $model->getId(),
            'version' => $model->getVersion(),
            'status' => $model->getStatus(),
            'metrics' => $model->getMetrics(),
            'trainedAt' => $model->getTrainedAt()?->format('Y-m-d\TH:i:s\Z'),
            'activatedAt' => $model->getActivatedAt()?->format('Y-m-d\TH:i:s\Z'),
            'createdAt' => $model->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
