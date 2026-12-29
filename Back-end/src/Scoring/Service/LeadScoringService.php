<?php

namespace App\Scoring\Service;

use App\Entity\Lead;
use App\Shared\Contract\ScoringInterface;

final class LeadScoringService implements ScoringInterface
{
    private readonly ?MlClient $mlClient;

    public function __construct(?MlClient $mlClient = null)
    {
        $this->mlClient = $mlClient;
    }

    public function isConfigured(): bool
    {
        return null !== $this->mlClient && $this->mlClient->isConfigured();
    }

    public function compute(array $lead): array
    {
        $phone = trim((string) ($lead['phone'] ?? ''));
        $company = trim((string) ($lead['company'] ?? ''));
        $amount = (float) ($lead['estimatedAmount'] ?? 0);
        $threshold = (int) ($lead['scoreAmountThreshold'] ?? $lead['amountThreshold'] ?? 25000);
        $outboundCount = (int) ($lead['outboundCount'] ?? 0);
        $stageId = (int) ($lead['stageId'] ?? 1);
        $nowMs = isset($lead['nowMs']) ? (float) $lead['nowMs'] : (float) (microtime(true) * 1000);

        $score = 0;
        if ('' !== $phone) {
            $score += 20;
        }
        if ('' !== $company) {
            $score += 15;
        }
        if ($amount > $threshold) {
            $score += 20;
        }
        $score += min(3, max(0, $outboundCount)) * 10;

        $lastActivity = $lead['lastActivityAt'] ?? $lead['updatedAt'] ?? $lead['createdAt'] ?? null;
        if (null !== $lastActivity && $stageId >= 1 && $stageId <= 4) {
            try {
                $lastActivityMs = (new \DateTimeImmutable((string) $lastActivity))->getTimestamp() * 1000;
                if ($nowMs - $lastActivityMs >= 7 * 86400000) {
                    $score -= 15;
                }
            } catch (\Exception) {
            }
        }

        $score = max(0, min(100, $score));

        return [
            'score' => $score,
            'category' => $score >= 70 ? 'CHAUD' : ($score >= 40 ? 'TIEDE' : 'FROID'),
        ];
    }

    /** @return array{score: int, category: string} */
    public function computeForLead(Lead $lead, int $threshold, int $outboundCount, ?float $nowMs = null): array
    {
        return $this->compute([
            'phone' => $lead->getPhone(),
            'company' => $lead->getCompany(),
            'estimatedAmount' => $lead->getEstimatedAmount(),
            'stageId' => $lead->getStage()->getId(),
            'outboundCount' => $outboundCount,
            'scoreAmountThreshold' => $threshold,
            'lastActivityAt' => $lead->getLastActivityAt()?->format(\DATE_ATOM)
                ?? $lead->getUpdatedAt()->format(\DATE_ATOM),
            'nowMs' => $nowMs,
        ]);
    }

    /**
     * Évalue un lead avec le score ML quand le service répond, sinon avec les règles.
     * Ne lève jamais d'exception à cause du service ML.
     *
     * @return array{
     *     score: int,
     *     category: string,
     *     source: 'ML'|'RULES',
     *     mlAvailable: bool,
     *     ml: array{score: int, category: string, probability: float|null, modelVersion: string|null, scoredAt: string|null}|null,
     *     rules: array{score: int, category: string}
     * }
     */
    public function evaluate(Lead $lead, int $threshold): array
    {
        $rules = $this->computeForLead($lead, $threshold, $lead->getOutboundCount());
        $ml = $this->mlClient?->score($this->features($lead));

        if (null !== $ml) {
            $lead
                ->setScore($ml['score'])
                ->setScoreCategory($ml['category'])
                ->setMlScore($ml['score'])
                ->setMlCategory($ml['category'])
                ->setMlModelVersion($ml['modelVersion'])
                ->setMlScoredAt(new \DateTimeImmutable());
        } else {
            $lead
                ->setScore($rules['score'])
                ->setScoreCategory($rules['category']);
        }

        return [
            'score' => $ml['score'] ?? $rules['score'],
            'category' => $ml['category'] ?? $rules['category'],
            'source' => null !== $ml ? 'ML' : 'RULES',
            'mlAvailable' => null !== $ml,
            'ml' => null === $ml ? null : $ml + [
                'scoredAt' => $lead->getMlScoredAt()?->format('Y-m-d\TH:i:s\Z'),
            ],
            'rules' => $rules,
        ];
    }

    /**
     * Calcule et applique le score d'un lead : modèle ML actif si disponible,
     * sinon scoring par règles. Met à jour score et scoreCategory sur l'entité.
     *
     * @return array{score: int, category: string, source: 'ML'|'RULES'}
     */
    public function scoreLead(Lead $lead, int $threshold): array
    {
        $result = $this->evaluate($lead, $threshold);

        return [
            'score' => $result['score'],
            'category' => $result['category'],
            'source' => $result['source'],
        ];
    }

    /**
     * Variables envoyées au modèle ML (aucune donnée personnelle).
     *
     * @return array<string, mixed>
     */
    public function features(Lead $lead): array
    {
        $now = new \DateTimeImmutable();
        $lastActivity = $lead->getLastActivityAt() ?? $lead->getUpdatedAt();

        return [
            'stageId' => $lead->getStage()->getId(),
            'estimatedAmount' => null === $lead->getEstimatedAmount()
                ? 0.0
                : (float) $lead->getEstimatedAmount(),
            'outboundCount' => $lead->getOutboundCount(),
            'source' => $lead->getSource(),
            'city' => $lead->getCity(),
            'hasEmail' => null !== $lead->getEmail(),
            'hasPhone' => null !== $lead->getPhone(),
            'hasCompany' => null !== $lead->getCompany(),
            'daysSinceCreated' => max(0, (int) $lead->getCreatedAt()->diff($now)->days),
            'daysSinceLastActivity' => max(0, (int) $lastActivity->diff($now)->days),
        ];
    }
}
