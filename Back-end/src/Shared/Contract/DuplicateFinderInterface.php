<?php

namespace App\Shared\Contract;

interface DuplicateFinderInterface
{
    public function find(array $lead): array;
}
