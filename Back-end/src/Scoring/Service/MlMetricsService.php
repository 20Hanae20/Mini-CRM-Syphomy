<?php

namespace App\Scoring\Service;

use App\Entity\Lead;
use App\Repository\LeadRepository;

/**
 * Évalue la qualité du scoring ML sur les derniers leads clos.
 */
final class MlMetricsService
{
    public function __construct(private readonly LeadRepository $leadRepository)
    {
    }

    /**
     * Couples (score ML, gagné=1 / perdu=0) des derniers leads clos scorés.
     *
     * @return list<array{score: float, label: int}>
     */
    public function recentClosedSamples(int $limit = 100): array
    {
        $leads = $this->leadRepository->createQueryBuilder('l')
            ->innerJoin('l.stage', 's')
            ->andWhere('l.deletedAt IS NULL')
            ->andWhere('l.mlScore IS NOT NULL')
            ->andWhere('s.id IN (5, 6)')
            ->orderBy('l.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_map(
            static fn (Lead $lead): array => [
                'score' => (float) $lead->getMlScore(),
                'label' => 5 === $lead->getStage()->getId() ? 1 : 0,
            ],
            $leads,
        );
    }

    public function aucForRecentClosedLeads(int $limit = 100): ?float
    {
        return $this->auc($this->recentClosedSamples($limit));
    }

    /**
     * AUC (Mann-Whitney) : probabilité qu'un lead gagné soit mieux scoré qu'un perdu.
     *
     * @param list<array{score: float, label: int}> $samples
     */
    public function auc(array $samples): ?float
    {
        $positives = [];
        $negatives = [];
        foreach ($samples as $sample) {
            if (1 === $sample['label']) {
                $positives[] = $sample['score'];
            } else {
                $negatives[] = $sample['score'];
            }
        }
        if ([] === $positives || [] === $negatives) {
            return null;
        }

        $wins = 0.0;
        foreach ($positives as $positive) {
            foreach ($negatives as $negative) {
                $wins += $positive > $negative ? 1.0 : ($positive === $negative ? 0.5 : 0.0);
            }
        }

        return $wins / (count($positives) * count($negatives));
    }

    /**
     * Retourne la baisse d'AUC si elle dépasse le seuil d'alerte, sinon null.
     */
    public function alertDrop(?float $before, ?float $after, float $threshold = 0.10): ?float
    {
        if (null === $before || null === $after) {
            return null;
        }
        $drop = $before - $after;

        // Tolérance flottante : une baisse exactement égale au seuil ne déclenche pas d'alerte.
        return $drop - $threshold > 1e-9 ? $drop : null;
    }
}
