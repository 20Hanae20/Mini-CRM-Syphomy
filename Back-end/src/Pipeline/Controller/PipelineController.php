<?php

namespace App\Pipeline\Controller;

use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\StageHistory;
use App\Entity\User;
use App\Repository\LeadRepository;
use App\Repository\UserRepository;
use App\Shared\Exception\ApiException;
use App\User\DemoUserProvider;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class PipelineController extends AbstractController
{
    private const STAGES = [
        1 => ['key' => 'NOUVEAU', 'label' => 'Nouveau', 'shortLabel' => 'Nouveau', 'color' => '#0284C7', 'order' => 1],
        2 => ['key' => 'CONTACTE', 'label' => 'Contacté', 'shortLabel' => 'Contacté', 'color' => '#4F46E5', 'order' => 2],
        3 => ['key' => 'QUALIFICATION', 'label' => 'Qualification', 'shortLabel' => 'Qualif.', 'color' => '#7C3AED', 'order' => 3],
        4 => ['key' => 'PROPOSITION', 'label' => 'Proposition / Devis', 'shortLabel' => 'Devis', 'color' => '#D97706', 'order' => 4],
        5 => ['key' => 'GAGNE', 'label' => 'Gagné', 'shortLabel' => 'Gagné', 'color' => '#16A34A', 'order' => 5],
        6 => ['key' => 'PERDU', 'label' => 'Perdu', 'shortLabel' => 'Perdu', 'color' => '#E11D48', 'order' => 6],
    ];

    #[Route('/pipeline/stages', name: 'api_v1_pipeline_stages', methods: ['GET'])]
    public function stages(): JsonResponse
    {
        $rows = [];
        foreach (self::STAGES as $id => $stage) {
            $rows[] = ['id' => $id] + $stage;
        }

        return $this->json($rows);
    }

    #[Route('/pipeline/board', name: 'api_v1_pipeline_board', methods: ['GET'])]
    public function board(
        Request $request,
        EntityManagerInterface $entityManager,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
        TokenStorageInterface $security,
        DemoUserProvider $userProvider,
    ): JsonResponse {
        $actor = $this->resolveActorUser($request, $userRepository, $security);
        $commercial = $this->isCommercial($request, $actor);

        $qb = $leadRepository->createQueryBuilder('l')
            ->andWhere('l.deletedAt IS NULL')
            ->leftJoin('l.assignedTo', 'u')
            ->addSelect('u');
        if ($commercial) {
            $qb->andWhere('l.assignedTo = :actor')
                ->setParameter('actor', $actor);
        }
        $leads = $qb->getQuery()->getResult();

        $columns = [];
        foreach (self::STAGES as $id => $stage) {
            $items = [];
            foreach ($leads as $lead) {
                if ($lead->getStage()->getId() !== $id) {
                    continue;
                }
                $items[] = $this->serializeLead($lead);
            }
            $columns[] = [
                'id' => $id,
                'key' => $stage['key'],
                'label' => $stage['label'],
                'shortLabel' => $stage['shortLabel'],
                'color' => $stage['color'],
                'order' => $stage['order'],
                'items' => $items,
                'count' => count($items),
                'totalAmount' => array_sum(array_map(
                    static fn (array $lead): float => (float) ($lead['estimatedAmount'] ?? 0),
                    $items,
                )),
            ];
        }

        $users = array_map(
            static fn (User $user): array => [
                'id' => (string) $user->getId(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'role' => $user->getRole(),
                'isActive' => $user->isActive(),
            ],
            $userRepository->findBy([], ['id' => 'ASC']),
        );

        return $this->json(['columns' => $columns, 'users' => $users]);
    }

    #[Route('/leads/{id}/stage', name: 'api_v1_lead_stage', methods: ['PATCH'])]
    public function transition(
        string $id,
        Request $request,
        EntityManagerInterface $entityManager,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
        TokenStorageInterface $security,
    ): JsonResponse {
        $lead = $leadRepository->find(is_numeric($id) ? (int) $id : -1);
        if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
            throw new ApiException(404, 'Lead introuvable.');
        }

        $actor = $this->resolveActorUser($request, $userRepository, $security);
        $admin = $this->isAdmin($request, $actor);
        $commercial = $this->isCommercial($request, $actor);
        if ($commercial && $lead->getAssignedTo()?->getId() !== $actor?->getId()) {
            throw new ApiException(403, 'Acces interdit a ce lead.');
        }
        if ($commercial && in_array($lead->getStage()->getId(), [5, 6], true)) {
            throw new ApiException(403, 'Seul un administrateur peut rouvrir un lead clôturé.');
        }

        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            throw new ApiException(422, 'Corps de requete invalide.');
        }
        $toStageId = filter_var($payload['toStageId'] ?? null, FILTER_VALIDATE_INT);
        if (false === $toStageId) {
            throw new ApiException(422, 'toStageId invalide.');
        }
        $version = filter_var($payload['version'] ?? null, FILTER_VALIDATE_INT);
        if (false === $version) {
            throw new ApiException(422, 'Le champ version est obligatoire.');
        }
        if ($version !== $lead->getVersion()) {
            throw new ApiException(409, 'Conflict version.', ['conflictVersion' => $lead->getVersion()]);
        }

        $fromStageId = $lead->getStage()->getId();
        $validation = $this->validateTransition(
            $fromStageId,
            $toStageId,
            $admin,
            $payload['lostReason'] ?? null,
            $payload['reopenReason'] ?? null,
        );
        if (!$validation['allowed']) {
            throw new ApiException(422, $validation['reason']);
        }

        $toStage = $entityManager->getRepository(PipelineStage::class)->find($toStageId);
        if (!$toStage instanceof PipelineStage) {
            throw new ApiException(422, 'Transition non autorisee.');
        }
        if (!$actor instanceof User) {
            throw new ApiException(403, 'Utilisateur introuvable.');
        }

        $now = new \DateTimeImmutable();
        $lead->setStage($toStage);
        $lead->setUpdatedAt($now);
        $lead->setLastActivityAt($now);
        if (null === $lead->getFirstContactedAt() && $toStageId >= 2 && $toStageId <= 4) {
            $lead->setFirstContactedAt($now);
        }
        if (in_array($toStageId, [5, 6], true)) {
            $lead->setClosedAt($now);
        } else {
            $lead->setClosedAt(null);
        }
        if (6 === $toStageId) {
            $lead->setLostReason($this->requiredReason($payload['lostReason'] ?? null, 'Veuillez préciser le motif de perte.'));
        } elseif ($fromStageId === 6 || $fromStageId === 5) {
            $lead->setLostReason(null);
        }

        $reason = null;
        if (5 === $fromStageId || 6 === $fromStageId) {
            $reason = trim((string) $payload['reopenReason']);
        } elseif (6 === $toStageId) {
            $reason = trim((string) $payload['lostReason']);
        }
        $entityManager->persist(
            (new StageHistory())
                ->setLead($lead)
                ->setFromStage($lead->getStage()->getId() === $toStageId
                    ? $entityManager->getRepository(PipelineStage::class)->find($fromStageId)
                    : $entityManager->getRepository(PipelineStage::class)->find($fromStageId))
                ->setToStage($toStage)
                ->setChangedBy($actor)
                ->setChangedAt($now)
                ->setReason($reason),
        );

        try {
            $entityManager->flush();
        } catch (OptimisticLockException) {
            throw new ApiException(409, 'Conflict version.', ['conflictVersion' => $lead->getVersion()]);
        }

        return $this->json($this->serializeLead($lead));
    }

    /** @return array{allowed: bool, reason: string} */
    private function validateTransition(
        int $fromStageId,
        int $toStageId,
        bool $admin,
        mixed $lostReason,
        mixed $reopenReason,
    ): array {
        if ($fromStageId === $toStageId) {
            return ['allowed' => true, 'reason' => ''];
        }

        if (in_array($fromStageId, [5, 6], true)) {
            if (!$admin) {
                return ['allowed' => false, 'reason' => 'Seul un administrateur peut rouvrir un lead clôturé.'];
            }
            $validTarget = (5 === $fromStageId && 3 === $toStageId)
                || (6 === $fromStageId && 1 === $toStageId);
            if (!$validTarget) {
                return [
                    'allowed' => false,
                    'reason' => 5 === $fromStageId
                        ? 'Un lead Gagné ne peut être rouvert que vers Qualification.'
                        : 'Un lead Perdu ne peut être rouvert que vers Nouveau.',
                ];
            }
            $reopenReason = $this->nullableTrim($reopenReason);
            if (null === $reopenReason) {
                return ['allowed' => false, 'reason' => 'Un motif de réouverture est obligatoire.'];
            }

            return ['allowed' => true, 'reason' => ''];
        }

        if (5 === $toStageId) {
            if (4 !== $fromStageId) {
                return [
                    'allowed' => false,
                    'reason' => 'Un lead ne peut être marqué Gagné que depuis l’étape Proposition / Devis.',
                ];
            }

            return ['allowed' => true, 'reason' => ''];
        }

        if (6 === $toStageId) {
            if ($fromStageId < 1 || $fromStageId > 4) {
                return ['allowed' => false, 'reason' => 'Transition vers Perdu impossible depuis cette étape.'];
            }
            if (null === $this->nullableTrim($lostReason)) {
                return ['allowed' => false, 'reason' => 'Veuillez préciser le motif de perte.'];
            }

            return ['allowed' => true, 'reason' => ''];
        }

        if ($fromStageId >= 1 && $fromStageId <= 4 && $toStageId >= 1 && $toStageId <= 4) {
            return ['allowed' => true, 'reason' => ''];
        }

        return ['allowed' => false, 'reason' => 'Transition non autorisée.'];
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        return '' === trim($value) ? null : trim($value);
    }

    private function requiredReason(mixed $value, string $message): string
    {
        $reason = $this->nullableTrim($value);
        if (null === $reason) {
            throw new ApiException(422, $message);
        }

        return $reason;
    }

    private function isAdmin(Request $request, ?User $actor): bool
    {
        $role = $this->actorRole($request, $actor);

        return 'ROLE_ADMIN' === strtoupper($role) || 'ADMIN' === strtoupper($role);
    }

    private function isCommercial(Request $request, ?User $actor): bool
    {
        $role = $this->actorRole($request, $actor);

        return 'ROLE_COMMERCIAL' === strtoupper($role) || 'COMMERCIAL' === strtoupper($role);
    }

    private function actorRole(Request $request, ?User $actor): string
    {
        $role = $request->headers->get('X-User-Role')
            ?? $request->headers->get('X-Actor-Role')
            ?? $request->query->get('role');

        return strtoupper((string) ($role ?? $actor?->getRole() ?? ''));
    }

    private function resolveActorUser(
        Request $request,
        UserRepository $userRepository,
        ?TokenStorageInterface $security = null,
    ): ?User {
        $token = $security?->getToken();
        if ($token) {
            $authenticatedUser = $token->getUser();
            if ($authenticatedUser instanceof User) {
                return $authenticatedUser;
            }
        }

        $id = $request->headers->get('X-User-Id')
            ?? $request->headers->get('X-Actor-Id')
            ?? $request->query->get('actorId')
            ?? $request->query->get('userId');
        if (is_numeric($id)) {
            $user = $userRepository->find((int) $id);
            if ($user instanceof User) {
                return $user;
            }
        } elseif (is_string($id) && str_starts_with($id, 'usr-') && ctype_digit(substr($id, 4))) {
            $user = $userRepository->find((int) substr($id, 4));
            if ($user instanceof User) {
                return $user;
            }
        } elseif (is_string($id)) {
            $user = $userRepository->findOneBy(['email' => strtolower($id)]);
            if ($user instanceof User) {
                return $user;
            }
        }

        $role = $this->actorRole($request, null);
        if ('ROLE_COMMERCIAL' === $role || 'COMMERCIAL' === $role) {
            return $userRepository->createQueryBuilder('u')
                ->andWhere('u.role = :role')
                ->andWhere('u.isActive = true')
                ->setParameter('role', 'ROLE_COMMERCIAL')
                ->orderBy('u.id', 'ASC')
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function serializeLead(Lead $lead): array
    {
        return [
            'id' => (string) $lead->getId(),
            'firstName' => $lead->getFirstName(),
            'lastName' => $lead->getLastName(),
            'company' => $lead->getCompany(),
            'email' => $lead->getEmail(),
            'phone' => $lead->getPhone(),
            'city' => $lead->getCity(),
            'country' => $lead->getCountry(),
            'source' => $lead->getSource(),
            'estimatedAmount' => null === $lead->getEstimatedAmount() ? null : (float) $lead->getEstimatedAmount(),
            'stageId' => $lead->getStage()->getId(),
            'lostReason' => $lead->getLostReason(),
            'notes' => $lead->getNotes(),
            'assigneeId' => $lead->getAssignedTo() ? (string) $lead->getAssignedTo()->getId() : null,
            'version' => $lead->getVersion(),
            'score' => $lead->getScore(),
            'scoreCategory' => $lead->getScoreCategory(),
            'outboundCount' => $lead->getOutboundCount(),
            'isAnonymized' => null !== $lead->getAnonymizedAt(),
            'firstContactedAt' => $lead->getFirstContactedAt()?->format('Y-m-d\TH:i:s\Z'),
            'closedAt' => $lead->getClosedAt()?->format('Y-m-d\TH:i:s\Z'),
            'createdAt' => $lead->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            'updatedAt' => $lead->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
            'lastActivityAt' => $lead->getLastActivityAt()?->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
