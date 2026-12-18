<?php

namespace App\Auth\Controller;

use App\Shared\Normalizer\UserNormalizer;
use App\User\DemoUserProvider;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class MeController extends AbstractController
{
    #[Route('/api/v1/auth/me', name: 'api_v1_auth_me', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/auth/me',
        summary: 'Get the authenticated user',
        tags: ['Authentication'],
        responses: [
            new OA\Response(response: 200, description: 'Current user'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function __invoke(DemoUserProvider $users, UserNormalizer $normalizer): JsonResponse
    {
        return $this->json($normalizer->normalize($users->getCurrentUser()));
    }
}
