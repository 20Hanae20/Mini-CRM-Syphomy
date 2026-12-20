<?php

namespace App\Interaction\Service;

use App\Shared\Contract\ScoringInterface;

final class InteractionScoring implements ScoringInterface
{
    public function compute(array $lead): array
    {
        $phone = trim((string) ($lead['phone'] ?? ''));
        $company = trim((string) ($lead['company'] ?? ''));
        $amount = (float) ($lead['estimatedAmount'] ?? 0);
        $threshold = (int) ($lead['scoreAmountThreshold'] ?? $lead['amountThreshold'] ?? 25000);
        $outboundCount = (int) ($lead['outboundCount'] ?? $lead['outboundBonus'] ?? 0);
        $stageId = (int) ($lead['stageId'] ?? 1);
        $now = isset($lead['nowMs']) ? (new \DateTimeImmutable())->setTimestamp((int) floor((float) $lead['nowMs'] / 1000)) : new \DateTimeImmutable();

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
                $lastActivityAt = new \DateTimeImmutable((string) $lastActivity);
                if ($now->getTimestamp() - $lastActivityAt->getTimestamp() >= 7 * 86400) {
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
}
