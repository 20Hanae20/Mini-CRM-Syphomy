<?php

namespace App\Auth\Controller;

use App\Auth\Service\ApiTokenManager;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Shared\Exception\ApiException;
use App\Shared\Normalizer\UserNormalizer;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Security;

final class AuthController extends AbstractController
{
    #[Route('/api/v1/auth/login', name: 'api_v1_auth_login', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/auth/login',
        summary: 'Authenticate and issue access and refresh tokens',
        tags: ['Authentication'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email'),
                new OA\Property(property: 'password', type: 'string', format: 'password'),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Authenticated session'),
            new OA\Response(response: 401, description: 'Invalid credentials'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function login(
        Request $request,
        UserRepository $users,
        UserPasswordHasherInterface $passwordHasher,
        ApiTokenManager $tokens,
        UserNormalizer $normalizer,
    ): JsonResponse {
        $payload = $this->jsonPayload($request);
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $password = $payload['password'] ?? null;
        if ($email === '' || !is_string($password) || $password === '') {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Email and password are required.');
        }

        $user = $users->findOneBy(['email' => $email]);
        if (!$user instanceof User || !$passwordHasher->isPasswordValid($user, $password)) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Invalid email or password.');
        }
        $tokens->assertActive($user);

        return $this->json([
            ...$tokens->issuePair($user),
            'user' => $normalizer->normalizeEntity($user),
        ]);
    }

    #[Route('/api/v1/auth/refresh', name: 'api_v1_auth_refresh', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/auth/refresh',
        summary: 'Rotate the refresh token and issue a new access token',
        tags: ['Authentication'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['refreshToken'],
            properties: [new OA\Property(property: 'refreshToken', type: 'string')],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Refreshed session'),
            new OA\Response(response: 401, description: 'Invalid or expired refresh token'),
        ],
    )]
    public function refresh(Request $request, ApiTokenManager $tokens): JsonResponse
    {
        $payload = $this->jsonPayload($request);
        $refreshToken = $payload['refreshToken'] ?? null;
        if (!is_string($refreshToken) || $refreshToken === '') {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Refresh token is required.');
        }

        return $this->json($tokens->refresh($refreshToken));
    }

    #[Route('/api/v1/auth/logout', name: 'api_v1_auth_logout', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/auth/logout',
        summary: 'Revoke the current user sessions',
        tags: ['Authentication'],
        security: [['Bearer' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Session revoked'),
            new OA\Response(response: 401, description: 'Authentication required'),
        ],
    )]
    public function logout(Security $security, ApiTokenManager $tokens): JsonResponse
    {
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        $tokens->revokeAllFor($user);

        return $this->json(['message' => 'Logged out.']);
    }

    /** @return array<string, mixed> */
    private function jsonPayload(Request $request): array
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, 'Request body must be valid JSON.');
        }

        if (!is_array($payload)) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, 'Request body must be a JSON object.');
        }

        return $payload;
    }
}
