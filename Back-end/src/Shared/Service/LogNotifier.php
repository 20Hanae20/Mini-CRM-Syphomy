<?php

namespace App\Shared\Service;

use App\Shared\Contract\NotifierInterface;
use Psr\Log\LoggerInterface;

final class LogNotifier implements NotifierInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function notify(string $recipient, string $message, array $context = []): void
    {
        $this->logger->info('Notification sent', array_merge([
            'recipient' => $recipient,
            'message' => $message,
        ], $context));
    }
}
