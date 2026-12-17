<?php

namespace App\Auth\Security;

use App\Auth\Service\ApiTokenManager;
use App\Entity\User;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(private readonly ApiTokenManager $tokenManager)
    {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $token = $this->tokenManager->findActiveAccessToken($accessToken);
        if ($token === null) {
            throw new BadCredentialsException('Invalid or expired access token.');
        }

        $user = $token->getUser();

        return new UserBadge((string) $user->getId(), static fn (): User => $user);
    }
}
