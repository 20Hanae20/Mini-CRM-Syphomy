<?php

namespace App\Shared\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class ApiCorsSubscriber implements EventSubscriberInterface
{
    private const ALLOWED_ORIGIN = 'http://localhost:3000';

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 100],
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if (
            $event->isMainRequest()
            && $request->isMethod('OPTIONS')
            && ('/api/v1' === $path || str_starts_with($path, '/api/v1/'))
        ) {
            $event->setResponse(new Response('', Response::HTTP_NO_CONTENT));
        }
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if ('/api/v1' !== $path && !str_starts_with($path, '/api/v1/')) {
            return;
        }

        $response = $event->getResponse();
        $response->setVary('Origin');

        if (self::ALLOWED_ORIGIN !== $request->headers->get('Origin')) {
            return;
        }

        $response->headers->set('Access-Control-Allow-Origin', self::ALLOWED_ORIGIN);
        if ($request->isMethod('OPTIONS')) {
            $response->headers->set(
                'Access-Control-Allow-Methods',
                'GET, POST, PUT, PATCH, DELETE, OPTIONS',
            );
            $response->headers->set(
                'Access-Control-Allow-Headers',
                'Authorization, X-API-Key, Content-Type',
            );
            $response->headers->set('Access-Control-Max-Age', '3600');
        }
    }
}
