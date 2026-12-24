<?php

namespace App\Assignment\Enum;

use App\Shared\Exception\ApiException;

enum AssignmentMode: string
{
    case MANUAL = 'MANUAL';
    case ROUND_ROBIN = 'ROUND_ROBIN';
    case LOAD_BALANCING = 'LOAD_BALANCING';

    public static function default(): self
    {
        return self::ROUND_ROBIN;
    }

    public static function fromValue(mixed $value): self
    {
        if (!is_string($value)) {
            throw new ApiException(422, 'Mode d\'assignation invalide.');
        }

        $mode = self::tryFrom(strtoupper(trim($value)));
        if (null === $mode) {
            throw new ApiException(422, 'Mode d\'assignation invalide.');
        }

        return $mode;
    }
}
