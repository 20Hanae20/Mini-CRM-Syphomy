<?php

namespace App\Auth\Controller;

use App\Entity\User;
use App\Shared\Exception\ApiException;
use App\Shared\Normalizer\UserNormalizer;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class MeController extends AbstractController
{
    #[Route('/api/v1/auth/me', name: 'api_v1_auth_me', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/auth/me',
        summary: 'Get the authenticated user',
        tags: ['Authentication'],
        security: [['Bearer' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Current user'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function __invoke(TokenStorageInterface $security, UserNormalizer $normalizer): JsonResponse
    {
        $token = $security->getToken();
        if (!$token) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }
        $user = $token->getUser();
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        return $this->json($normalizer->normalizeEntity($user));
    }
}
