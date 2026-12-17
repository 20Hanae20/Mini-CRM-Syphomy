<?php

namespace App\Shared\Contract;

interface PhoneNormalizerInterface
{
    public function normalize(string $phone): string;
}
