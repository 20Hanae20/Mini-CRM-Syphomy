<?php

namespace App\Shared\Normalizer;

use DateTimeInterface;

final class UserNormalizer
{
    public function normalize(array $user): array
    {
        $id = ApiValueNormalizer::identifier($user['id'] ?? null);
        if ($id === null) {
            throw new \InvalidArgumentException('User id is required.');
        }

        return [
            'id' => $id,
            'firstName' => $user['firstName'] ?? null,
            'lastName' => $user['lastName'] ?? null,
            'email' => $user['email'] ?? null,
            'role' => $user['role'] ?? null,
            'phone' => $user['phone'] ?? null,
            'city' => $user['city'] ?? null,
            'isActive' => (bool) ($user['isActive'] ?? false),
            'approvalStatus' => $user['approvalStatus'] ?? null,
            'createdAt' => ApiValueNormalizer::utcDate(
                $this->dateValue($user['createdAt'] ?? null),
            ),
        ];
    }

    private function dateValue(mixed $value): DateTimeInterface|string|null
    {
        if ($value === null || is_string($value) || $value instanceof DateTimeInterface) {
            return $value;
        }

        throw new \InvalidArgumentException('User createdAt must be a date string or DateTimeInterface.');
    }
}
