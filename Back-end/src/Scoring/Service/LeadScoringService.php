<?php

namespace App\Scoring\Service;

use App\Entity\Lead;
use App\Shared\Contract\ScoringInterface;

final class LeadScoringService implements ScoringInterface
{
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
}
