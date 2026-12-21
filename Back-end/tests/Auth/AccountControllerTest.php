<?php

namespace App\Tests\Auth;

use App\Auth\Service\ApiTokenManager;
use App\Entity\PasswordResetToken;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccountControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        static::getContainer()->get('cache.rate_limiter')->clear();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testRegistrationCreatesInactivePendingCommercial(): void
    {
        $this->request('POST', '/api/v1/auth/register', [
            'firstName' => 'A4',
            'lastName' => 'User',
            'email' => 'a4@users.test',
            'password' => 'Password123',
        ]);
        self::assertResponseStatusCodeSame(201);
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'a4@users.test']);
        self::assertInstanceOf(User::class, $user);
        self::assertFalse($user->isActive());
        self::assertSame('PENDING', $user->getApprovalStatus());
        self::assertSame('ROLE_COMMERCIAL', $user->getRole());
    }

    public function testExistingEmailRegistrationReturnsSameResponse(): void
    {
        $this->createUser('same@users.test');
        $this->request('POST', '/api/v1/auth/register', [
            'firstName' => 'A4',
            'lastName' => 'User',
            'email' => 'same@users.test',
            'password' => 'Password123',
        ]);
        self::assertResponseStatusCodeSame(201);
        $existingResponse = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->request('POST', '/api/v1/auth/register', [
            'firstName' => 'A4',
            'lastName' => 'Other',
            'email' => 'unknown@users.test',
            'password' => 'Password123',
        ]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame($existingResponse, json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR));
    }

    public function testForgotPasswordHasSameResponseForKnownAndUnknownEmails(): void
    {
        $this->createUser('known@users.test');
        $this->request('POST', '/api/v1/auth/forgot-password', ['email' => 'known@users.test']);
        self::assertResponseIsSuccessful();
        $known = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $knownResponse = $this->client->getResponse()->getContent();

        $this->request('POST', '/api/v1/auth/forgot-password', ['email' => 'unknown@users.test']);
        self::assertResponseIsSuccessful();
        self::assertSame($known, json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR));
        self::assertSame([
            'message' => 'If an account exists for this email, password reset instructions have been sent.',
        ], $known);
        self::assertArrayNotHasKey('token', $known);
        self::assertArrayNotHasKey('resetToken', $known);
        self::assertDoesNotMatchRegularExpression('/[A-Za-z0-9_-]{43}/', $knownResponse);
    }

    public function testResetTokenIsHashedExpiresAndCanBeUsedOnce(): void
    {
        $user = $this->createUser('reset@users.test');
        $rawToken = 'raw-reset-token';
        $reset = (new PasswordResetToken())
            ->setUser($user)
            ->setToken(hash('sha256', $rawToken))
            ->setExpiresAt(new \DateTimeImmutable('+30 minutes'));
        $this->entityManager->persist($reset);
        $this->entityManager->flush();

        self::assertNotSame($rawToken, $reset->getToken());
        self::assertSame(hash('sha256', $rawToken), $reset->getToken());

        $this->request('POST', '/api/v1/auth/reset-password', [
            'token' => $rawToken,
            'password' => 'NewPassword123',
        ]);
        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse()->getContent();
        self::assertStringNotContainsString($rawToken, $response);

        $this->request('POST', '/api/v1/auth/reset-password', [
            'token' => $rawToken,
            'password' => 'AnotherPassword123',
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testInvalidAndExpiredResetTokensReturn422(): void
    {
        $this->request('POST', '/api/v1/auth/reset-password', [
            'token' => 'invalid-token',
            'password' => 'Password123',
        ]);
        self::assertResponseStatusCodeSame(422);

        $user = $this->createUser('expired@users.test');
        $rawToken = 'expired-token';
        $reset = (new PasswordResetToken())
            ->setUser($user)
            ->setToken(hash('sha256', $rawToken))
            ->setExpiresAt(new \DateTimeImmutable('-1 minute'));
        $this->entityManager->persist($reset);
        $this->entityManager->flush();

        $this->request('POST', '/api/v1/auth/reset-password', [
            'token' => $rawToken,
            'password' => 'Password123',
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testProfileUpdateAndPasswordChangeValidation(): void
    {
        $user = $this->createUser('profile@users.test');
        $tokenManager = static::getContainer()->get(ApiTokenManager::class);
        $token = $tokenManager->issuePair($user)['accessToken'];

        $this->requestAsUser('PATCH', '/api/v1/auth/me', $token, [
            'firstName' => 'Updated',
            'lastName' => 'Profile',
        ]);
        self::assertResponseIsSuccessful();

        $this->requestAsUser('PATCH', '/api/v1/auth/me', $token, ['role' => 'ROLE_ADMIN']);
        self::assertResponseStatusCodeSame(422);

        $this->requestAsUser('PUT', '/api/v1/auth/me/password', $token, [
            'currentPassword' => 'WrongPassword',
            'newPassword' => 'NewPassword123',
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testPublicRouteRateLimits(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->request('POST', '/api/v1/auth/register', [
                'firstName' => 'A4',
                'lastName' => 'User',
                'email' => sprintf('limited%d@users.test', $i),
                'password' => 'Password123',
            ]);
            if (5 === $i) {
                self::assertResponseStatusCodeSame(429);
            }
        }

        for ($i = 0; $i < 6; ++$i) {
            $this->request('POST', '/api/v1/auth/forgot-password', [
                'email' => 'forgot-limit@users.test',
            ]);
            if (5 === $i) {
                self::assertResponseStatusCodeSame(429);
            }
        }

        for ($i = 0; $i < 6; ++$i) {
            $this->request('POST', '/api/v1/auth/reset-password', [
                'token' => 'invalid-limit-token',
                'password' => 'Password123',
            ]);
            if (5 === $i) {
                self::assertResponseStatusCodeSame(429);
            }
        }
    }

    private function createUser(string $email): User
    {
        $user = (new User())
            ->setFirstName('A4')
            ->setLastName('User')
            ->setEmail($email)
            ->setRole('ROLE_COMMERCIAL')
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPasswordHash($hasher->hashPassword($user, 'Password123'));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function request(string $method, string $uri, array $payload): void
    {
        $this->client->request($method, $uri, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_CONTENT_TYPE' => 'application/json',
        ], json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function requestAsUser(string $method, string $uri, string $token, array $payload): void
    {
        $this->client->request($method, $uri, [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ], json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
