<?php

namespace App\Shared\Contract;

interface AuditLoggerInterface
{
    public function log(string $action, array $context = []): void;
}
