<?php

namespace App\Controller\Api;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController
{
    #[Route('/api/v1/health', name: 'api_v1_health', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/health',
        summary: 'Check API health',
        tags: ['Health'],
        responses: [
            new OA\Response(response: 200, description: 'API is available'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok']);
    }
}
