<?php

namespace App\Interaction\Normalizer;

use App\Entity\Interaction;
use App\Shared\Normalizer\ApiValueNormalizer;

final class InteractionNormalizer
{
    /** @return array{id: string, leadId: string, userId: string, type: string, direction: string, summary: string, createdAt: string} */
    public function normalize(Interaction $interaction): array
    {
        return [
            'id' => ApiValueNormalizer::identifier($interaction->getId()),
            'leadId' => ApiValueNormalizer::identifier($interaction->getLead()->getId()),
            'userId' => $interaction->getCreatedBy() ? ApiValueNormalizer::identifier($interaction->getCreatedBy()->getId()) : null,
            'type' => $interaction->getType(),
            'direction' => $interaction->getDirection(),
            'summary' => $interaction->getContent(),
            'createdAt' => ApiValueNormalizer::utcDate($interaction->getCreatedAt()),
        ];
    }
}
