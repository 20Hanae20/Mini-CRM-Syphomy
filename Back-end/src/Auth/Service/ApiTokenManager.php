<?php

namespace App\Auth\Service;

use App\Entity\RefreshToken;
use App\Entity\User;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

final class ApiTokenManager
{
    private const ACCESS_TOKEN_TTL = 3600;
    private const REFRESH_TOKEN_TTL = 604800;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /** @return array{accessToken: string, refreshToken: string, expiresIn: int} */
    public function issuePair(User $user): array
    {
        $now = new \DateTimeImmutable();
        $accessToken = $this->newToken('acc_');
        $refreshToken = $this->newToken('ref_');

        $this->entityManager->persist(
            (new RefreshToken())
                ->setUser($user)
                ->setToken(hash('sha256', $accessToken))
                ->setExpiresAt($now->modify('+'.self::ACCESS_TOKEN_TTL.' seconds')),
        );
        $this->entityManager->persist(
            (new RefreshToken())
                ->setUser($user)
                ->setToken(hash('sha256', $refreshToken))
                ->setExpiresAt($now->modify('+'.self::REFRESH_TOKEN_TTL.' seconds')),
        );
        $this->entityManager->flush();

        return [
            'accessToken' => $accessToken,
            'refreshToken' => $refreshToken,
            'expiresIn' => self::ACCESS_TOKEN_TTL,
        ];
    }

    /** @return array{accessToken: string, refreshToken: string} */
    public function refresh(string $rawToken): array
    {
        if (!str_starts_with($rawToken, 'ref_')) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Invalid refresh token.');
        }

        $storedToken = $this->entityManager->getRepository(RefreshToken::class)
            ->findOneBy(['token' => hash('sha256', $rawToken)]);
        $now = new \DateTimeImmutable();
        if (
            !$storedToken instanceof RefreshToken
            || null !== $storedToken->getRevokedAt()
            || $storedToken->getExpiresAt() <= $now
        ) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Invalid or expired refresh token.');
        }

        $user = $storedToken->getUser();
        $this->assertActive($user);
        $storedToken->setRevokedAt($now);

        $pair = $this->issuePair($user);

        return [
            'accessToken' => $pair['accessToken'],
            'refreshToken' => $pair['refreshToken'],
        ];
    }

    public function revokeAllFor(User $user): void
    {
        $now = new \DateTimeImmutable();
        foreach ($this->entityManager->getRepository(RefreshToken::class)->findBy(['user' => $user]) as $token) {
            if (null === $token->getRevokedAt()) {
                $token->setRevokedAt($now);
            }
        }
        $this->entityManager->flush();
    }

    public function findActiveAccessToken(string $rawToken): ?RefreshToken
    {
        if (!str_starts_with($rawToken, 'acc_')) {
            return null;
        }

        $token = $this->entityManager->getRepository(RefreshToken::class)
            ->findOneBy(['token' => hash('sha256', $rawToken)]);

        if (
            !$token instanceof RefreshToken
            || null !== $token->getRevokedAt()
            || $token->getExpiresAt() <= new \DateTimeImmutable()
            || !$token->getUser()->isActive()
            || 'ACTIVE' !== $token->getUser()->getApprovalStatus()
        ) {
            return null;
        }

        return $token;
    }

    public function assertActive(User $user): void
    {
        if (!$user->isActive() || 'ACTIVE' !== $user->getApprovalStatus()) {
            throw new ApiException(JsonResponse::HTTP_FORBIDDEN, 'Account is disabled or not approved.');
        }
    }

    private function newToken(string $prefix): string
    {
        return $prefix.bin2hex(random_bytes(32));
    }
}
