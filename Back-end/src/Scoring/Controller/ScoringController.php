<?php

namespace App\Scoring\Controller;

use App\Entity\AppSettings;
use App\Entity\Lead;
use App\Scoring\Service\LeadScoringService;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ScoringController extends AbstractController
{
    #[Route('/settings/scoring', name: 'api_v1_settings_scoring_get', methods: ['GET'])]
    public function getSettings(EntityManagerInterface $entityManager): JsonResponse
    {
        $settings = $entityManager->getRepository(AppSettings::class)->findOneBy([], ['id' => 'ASC']);

        return $this->json([
            'scoreAmountThreshold' => $settings?->getScoreAmountThreshold() ?? 25000,
            'retentionMonths' => $settings?->getRetentionMonths() ?? 24,
        ]);
    }

    #[Route('/settings/scoring', name: 'api_v1_settings_scoring_put', methods: ['PUT'])]
    public function putSettings(
        Request $request,
        EntityManagerInterface $entityManager,
        LeadScoringService $scoringService,
    ): JsonResponse {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            throw new ApiException(422, 'Corps de requete invalide.');
        }
        $threshold = filter_var($payload['scoreAmountThreshold'] ?? null, FILTER_VALIDATE_INT);
        $retention = filter_var($payload['retentionMonths'] ?? null, FILTER_VALIDATE_INT);
        if (false === $threshold || $threshold < 0) {
            throw new ApiException(422, 'scoreAmountThreshold invalide.');
        }
        if (false === $retention || $retention < 1) {
            throw new ApiException(422, 'retentionMonths invalide.');
        }

        $settings = $entityManager->getRepository(AppSettings::class)->findOneBy([], ['id' => 'ASC']);
        if (!$settings instanceof AppSettings) {
            $settings = new AppSettings();
            $entityManager->persist($settings);
        }
        $settings->setScoreAmountThreshold($threshold)->setRetentionMonths($retention);

        foreach ($entityManager->getRepository(Lead::class)->findBy(['deletedAt' => null]) as $lead) {
            $result = $scoringService->computeForLead($lead, $threshold, $lead->getOutboundCount());
            $lead->setScore($result['score'])->setScoreCategory($result['category']);
            $lead->setUpdatedAt(new \DateTimeImmutable());
        }
        $entityManager->flush();

        return $this->json([
            'scoreAmountThreshold' => $settings->getScoreAmountThreshold(),
            'retentionMonths' => $settings->getRetentionMonths(),
        ]);
    }
}
