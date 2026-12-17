<?php

namespace App\Shared\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

final class ApiException extends HttpException
{
    private const ALLOWED_DETAILS = ['existingLead', 'conflictVersion', 'retryAfter'];

    public function __construct(
        int $statusCode,
        string $message,
        private readonly array $details = [],
        ?Throwable $previous = null,
        array $headers = [],
    ) {
        parent::__construct($statusCode, $message, $previous, $headers);
    }

    public function getDetails(): array
    {
        return array_intersect_key($this->details, array_flip(self::ALLOWED_DETAILS));
    }
}
