<?php

namespace App\Shared\EventSubscriber;

use App\Shared\Exception\ApiException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onKernelException'];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if ('/api/v1' !== $path && !str_starts_with($path, '/api/v1/')) {
            return;
        }

        $exception = $event->getThrowable();
        $statusCode = $exception instanceof HttpExceptionInterface
            ? $exception->getStatusCode()
            : JsonResponse::HTTP_INTERNAL_SERVER_ERROR;
        $message = $exception instanceof HttpExceptionInterface && $statusCode < 500
            ? $exception->getMessage()
            : 'An unexpected error occurred.';
        if ($statusCode >= 500 && 'dev' === ($_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? 'prod')) {
            error_log(sprintf('[API 500] %s: %s', get_class($exception), $exception->getMessage()));
        }
        $body = [
            'code' => sprintf('HTTP_%d', $statusCode),
            'message' => '' !== $message ? $message : 'The request could not be completed.',
        ];

        if ($exception instanceof ApiException) {
            $body += $exception->getDetails();
        }

        $headers = $exception instanceof HttpExceptionInterface
            ? $exception->getHeaders()
            : [];
        if (JsonResponse::HTTP_TOO_MANY_REQUESTS === $statusCode && isset($headers['Retry-After'])) {
            $body['retryAfter'] = ctype_digit((string) $headers['Retry-After'])
                ? (int) $headers['Retry-After']
                : $headers['Retry-After'];
        }

        $event->setResponse(new JsonResponse($body, $statusCode, $headers));
    }
}
