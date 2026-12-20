<?php

namespace App\Shared\Normalizer;

final class ApiValueNormalizer
{
    public static function identifier(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }

        if (!is_string($value) && !is_int($value)) {
            throw new \InvalidArgumentException('Identifiers must be strings or integers.');
        }

        return (string) $value;
    }

    public static function utcDate(\DateTimeInterface|string|null $value): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }

        $date = $value instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($value)
            : new \DateTimeImmutable($value, new \DateTimeZone('UTC'));

        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }
}
