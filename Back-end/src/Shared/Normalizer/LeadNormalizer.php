<?php

namespace App\Shared\Normalizer;

use DateTimeInterface;
use InvalidArgumentException;

final class LeadNormalizer
{
    public function normalize(array $lead): array
    {
        $id = ApiValueNormalizer::identifier($lead['id'] ?? null);
        if ($id === null) {
            throw new InvalidArgumentException('Lead id is required.');
        }

        $stageId = filter_var($lead['stageId'] ?? null, FILTER_VALIDATE_INT);
        if ($stageId === false || $stageId < 1 || $stageId > 6) {
            throw new InvalidArgumentException('Lead stageId must be an integer between 1 and 6.');
        }

        return [
            'id' => $id,
            'firstName' => $lead['firstName'] ?? null,
            'lastName' => $lead['lastName'] ?? null,
            'company' => $lead['company'] ?? null,
            'email' => $lead['email'] ?? null,
            'phone' => $lead['phone'] ?? null,
            'stageId' => $stageId,
            'estimatedAmount' => $lead['estimatedAmount'] ?? null,
            'assigneeId' => ApiValueNormalizer::identifier($lead['assigneeId'] ?? null),
            'notes' => $lead['notes'] ?? null,
            'score' => $lead['score'] ?? null,
            'scoreCategory' => $lead['scoreCategory'] ?? null,
            'outboundCount' => $lead['outboundCount'] ?? 0,
            'isAnonymized' => (bool) ($lead['isAnonymized'] ?? false),
            'consentAt' => ApiValueNormalizer::utcDate(
                $this->dateValue($lead['consentAt'] ?? null),
            ),
            'createdAt' => ApiValueNormalizer::utcDate(
                $this->dateValue($lead['createdAt'] ?? null),
            ),
            'updatedAt' => ApiValueNormalizer::utcDate(
                $this->dateValue($lead['updatedAt'] ?? null),
            ),
        ];
    }

    private function dateValue(mixed $value): DateTimeInterface|string|null
    {
        if ($value === null || is_string($value) || $value instanceof DateTimeInterface) {
            return $value;
        }

        throw new InvalidArgumentException('Lead dates must be date strings or DateTimeInterface.');
    }
}
