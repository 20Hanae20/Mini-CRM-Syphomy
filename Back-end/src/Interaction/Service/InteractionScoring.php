<?php

namespace App\Interaction\Service;

use App\Shared\Contract\ScoringInterface;

final class InteractionScoring implements ScoringInterface
{
    public function compute(array $lead): array
    {
        $score = min(100, max(
            0,
            (int) ($lead['score'] ?? 0) + (int) ($lead['outboundBonus'] ?? 0),
        ));

        return [
            'score' => $score,
            'category' => $score >= 70 ? 'CHAUD' : ($score >= 40 ? 'TIEDE' : 'FROID'),
        ];
    }
}
