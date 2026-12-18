<?php

namespace App\Shared\Normalizer;

use App\Shared\Contract\PhoneNormalizerInterface;

final class PhoneNormalizer implements PhoneNormalizerInterface
{
    public function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $digits = '212' . substr($digits, 1);
        }

        if (strlen($digits) === 9 && str_starts_with($digits, '6')) {
            $digits = '212' . $digits;
        }

        if (str_starts_with($digits, '212')) {
            return '+' . $digits;
        }

        return '+' . $digits;
    }
}
