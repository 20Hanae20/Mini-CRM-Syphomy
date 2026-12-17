<?php

namespace App\Shared\Contract;

interface ScoringInterface
{
    public function compute(array $lead): array;
}
