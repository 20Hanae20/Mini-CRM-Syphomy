<?php

namespace App\Auth\Security;

use App\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

final class PublicApiKeyAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(private readonly string $publicApiKey)
    {
    }

    public function supports(Request $request): ?bool
    {
        return $request->headers->has('X-API-Key');
    }

    public function authenticate(Request $request): Passport
    {
        $apiKey = $request->headers->get('X-API-Key');

        if ($apiKey !== $this->publicApiKey) {
            throw new AuthenticationException('Invalid API key.');
        }

        // On fournit directement un utilisateur "public" (pas de chargement via le provider).
        $user = (new User())
            ->setEmail('public@crm.local')
            ->setRole('ROLE_PUBLIC')
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');

        return new SelfValidatingPassport(new UserBadge('public', static fn () => $user));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return $this->unauthorizedResponse();
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return $this->unauthorizedResponse();
    }

    private function unauthorizedResponse(): JsonResponse
    {
        return new JsonResponse(
            ['code' => 'HTTP_401', 'message' => 'Missing or invalid API key.'],
            JsonResponse::HTTP_UNAUTHORIZED,
            ['WWW-Authenticate' => 'ApiKey'],
        );
    }
}
