<?php

namespace App\Shared\Contract;

interface LeadAssignerInterface
{
    public function pickNext(array $lead): ?string;
}
