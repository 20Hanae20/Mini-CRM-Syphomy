<?php

namespace App\Auth\Controller;

use App\Auth\Service\ApiTokenManager;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Shared\Contract\AuditLoggerInterface;
use App\Shared\Exception\ApiException;
use App\Shared\Normalizer\UserNormalizer;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

final class AuthController extends AbstractController
{
    public function __construct(
        private readonly RateLimiterFactory $loginLimiter,
        private readonly AuditLoggerInterface $auditLogger,
    ) {
    }

    #[Route('/auth/login', name: 'api_v1_auth_login', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/auth/login',
        summary: 'Authenticate and issue access and refresh tokens',
        tags: ['Authentication'],// //les info dial documentation de swagger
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
        Request $request,// request de frontend
        UserRepository $users,// recherche fdatabase
        UserPasswordHasherInterface $passwordHasher,// verification password
        ApiTokenManager $tokens,// create token
        UserNormalizer $normalizer,// preparartion donnees user
    ): JsonResponse {
        $payload = $this->jsonPayload($request); // Kat9ra json li seft frontend w kat7awlo l array PHP.
        $email = strtolower(trim((string) ($payload['email'] ?? ''))); // Katjib email, kat7yed espaces, w kat7awel les lettres l minuscules.
        $password = $payload['password'] ?? null; // katjib password ila makaynch kat3ti null
        if ('' === $email || !is_string($password) || '' === $password) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Email and password are required.');
        }// erreur 422

        $limiter = $this->loginLimiter->create(($request->getClientIp() ?? 'unknown').'|'.$email);

        $user = $users->findOneBy(['email' => $email]); // cherche user dans database
        if (!$user instanceof User || !$passwordHasher->isPasswordValid($user, $password)) {
            $limit = $limiter->consume();
            $this->auditLogger->log('AUTH_LOGIN_FAILED', [
                'actor' => $user,
                'entityType' => 'Auth',
                'afterValue' => json_encode(['email' => $email, 'reason' => 'invalid_credentials'], JSON_THROW_ON_ERROR),
            ]);
            if (!$limit->isAccepted()) {
                $retryAfter = max(1, $limit->getRetryAfter()->getTimestamp() - time());
                throw new ApiException(429, 'Too many login attempts.', ['retryAfter' => $retryAfter], headers: ['Retry-After' => (string) $retryAfter]);
            }
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Invalid email or password.');
        }// - Ila user ma kaynach → erreur 401. Ila password ghalta → erreur 401.
        if (!$user->isActive() || 'ACTIVE' !== $user->getApprovalStatus()) {
            $limit = $limiter->consume();
            $this->auditLogger->log('AUTH_LOGIN_FAILED', [
                'actor' => $user,
                'entityType' => 'Auth',
                'entityId' => $user->getId(),
                'afterValue' => json_encode(['email' => $email, 'reason' => 'inactive_account'], JSON_THROW_ON_ERROR),
            ]);
            if (!$limit->isAccepted()) {
                $retryAfter = max(1, $limit->getRetryAfter()->getTimestamp() - time());
                throw new ApiException(429, 'Too many login attempts.', ['retryAfter' => $retryAfter], headers: ['Retry-After' => (string) $retryAfter]);
            }
            $tokens->assertActive($user); // Vérifier si compte actif
        }
        $limiter->reset();
        $user->setLastLoginAt(new \DateTimeImmutable());
        $this->auditLogger->log('AUTH_LOGIN_SUCCESS', [
            'actor' => $user,
            'entityType' => 'Auth',
            'entityId' => $user->getId(),
        ]);

        return $this->json([
            ...$tokens->issuePair($user),
            'user' => $normalizer->normalizeEntity($user),
        ]); // . Retourner résultat dyal login
    }

    #[Route('/auth/refresh', name: 'api_v1_auth_refresh', methods: ['POST'])]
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
        if (!is_string($refreshToken) || '' === $refreshToken) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Refresh token is required.');
        }

        return $this->json($tokens->refresh($refreshToken));
    }

    #[Route('/auth/logout', name: 'api_v1_auth_logout', methods: ['POST'])]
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
// kaydir les operations dial login, refresh, logout
// post :pour envoyer les donnes
// api/v1/auth/login :endpoint li kaydir login
// requestBody:les info li frontend khas ysefet frequest
// required: true Kat3ni body obligatoire.
// content Kat7eded format dyal les données li f body.
// new OA\JsonContent Katgol belli body khaso ykune JSON.
// properties:kat7eded les chanps li khaso ykune f body
