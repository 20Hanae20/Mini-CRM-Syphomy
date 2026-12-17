<?php

namespace App\Shared\Contract;

interface NotifierInterface
{
    public function notify(string $recipient, string $message, array $context = []): void;
}
