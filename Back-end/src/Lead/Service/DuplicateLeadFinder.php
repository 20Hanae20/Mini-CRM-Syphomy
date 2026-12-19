<?php

namespace App\Lead\Service;

use App\Repository\LeadRepository;
use App\Shared\Contract\DuplicateFinderInterface;
use App\Shared\Contract\PhoneNormalizerInterface;
use App\Shared\Normalizer\ApiValueNormalizer;

final class DuplicateLeadFinder implements DuplicateFinderInterface
{
    public function __construct(
        private readonly LeadRepository $leadRepository,
        private readonly PhoneNormalizerInterface $phoneNormalizer,
    ) {
    }

    public function find(array $lead): array
    {
        $email = $this->normalizeEmail($lead['email'] ?? null);
        $phone = $this->normalizePhone($lead['phone'] ?? null);
        $excludeId = isset($lead['excludeId']) ? ApiValueNormalizer::identifier($lead['excludeId']) : null;

        if (null === $email && null === $phone) {
            return [];
        }

        $match = $this->leadRepository->findDuplicate($email, $phone, $excludeId);
        if (null === $match) {
            return [];
        }

        return [
            'id' => (string) $match->getId(),
            'firstName' => $match->getFirstName(),
            'lastName' => $match->getLastName(),
            'company' => $match->getCompany(),
            'email' => $match->getEmail(),
            'phone' => $match->getPhone(),
            'city' => $match->getCity(),
            'country' => $match->getCountry(),
            'source' => $match->getSource(),
            'estimatedAmount' => null === $match->getEstimatedAmount() ? null : (float) $match->getEstimatedAmount(),
            'stageId' => $match->getStage()->getId(),
            'lostReason' => $match->getLostReason(),
            'notes' => $match->getNotes(),
            'assigneeId' => $match->getAssignedTo() ? (string) $match->getAssignedTo()->getId() : null,
            'version' => $match->getVersion(),
            'score' => $match->getScore(),
            'scoreCategory' => $match->getScoreCategory(),
            'outboundCount' => $match->getOutboundCount(),
            'isAnonymized' => null !== $match->getAnonymizedAt(),
            'createdAt' => $match->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            'updatedAt' => $match->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
            'lastActivityAt' => $match->getLastActivityAt()?->format('Y-m-d\TH:i:s\Z'),
            'firstContactedAt' => $match->getFirstContactedAt()?->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    private function normalizeEmail(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $email = strtolower(trim($value));

        return '' === $email ? null : $email;
    }

    private function normalizePhone(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $phone = trim($value);
        if ('' === $phone) {
            return null;
        }
        $normalized = $this->phoneNormalizer->normalize($phone);

        return '' === $normalized ? null : $normalized;
    }
}
