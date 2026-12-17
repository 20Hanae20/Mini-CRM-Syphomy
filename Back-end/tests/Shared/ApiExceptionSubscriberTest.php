<?php

namespace App\Tests\Shared;

use App\Kernel;
use App\Shared\EventSubscriber\ApiExceptionSubscriber;
use App\Shared\Exception\ApiException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ApiExceptionSubscriberTest extends TestCase
{
    public function testConflictDetailsAreExposedAtTheTopLevel(): void
    {
        $event = new ExceptionEvent(
            new Kernel('test', true),
            Request::create('/api/v1/leads'),
            HttpKernelInterface::MAIN_REQUEST,
            new ApiException(409, 'Duplicate lead.', [
                'existingLead' => ['id' => 'lead-12'],
                'conflictVersion' => 3,
                'unlistedDetail' => 'must-not-leak',
            ]),
        );

        (new ApiExceptionSubscriber())->onKernelException($event);
        $body = json_decode($event->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('HTTP_409', $body['code']);
        self::assertSame('Duplicate lead.', $body['message']);
        self::assertSame(['id' => 'lead-12'], $body['existingLead']);
        self::assertSame(3, $body['conflictVersion']);
        self::assertArrayNotHasKey('unlistedDetail', $body);
    }

    public function testRetryAfterHeaderIsIncludedForRateLimitErrors(): void
    {
        $event = new ExceptionEvent(
            new Kernel('test', true),
            Request::create('/api/v1/leads'),
            HttpKernelInterface::MAIN_REQUEST,
            new ApiException(429, 'Too many requests.', headers: ['Retry-After' => '30']),
        );

        (new ApiExceptionSubscriber())->onKernelException($event);
        $body = json_decode($event->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(30, $body['retryAfter']);
    }
}
