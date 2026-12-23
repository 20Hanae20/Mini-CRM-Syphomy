<?php

namespace App\Tests\Api;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class DemoUsersControllerTest extends WebTestCase
{
    private function authenticateAsAdmin($client): string
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $users = [
            ['Kawtar', 'Saydi', 'admin@crm.ma', 'ROLE_ADMIN', true],
            ['Salma', 'El Fassi', 'commercial@crm.ma', 'ROLE_COMMERCIAL', true],
            ['Youssef', 'Amrani', 'youssef.amrani@crm.ma', 'ROLE_COMMERCIAL', true],
            ['Nadia', 'Tazi', 'nadia.tazi@crm.ma', 'ROLE_COMMERCIAL', true],
            ['Karim', 'Bennani', 'karim.bennani@crm.ma', 'ROLE_COMMERCIAL', false],
        ];
        foreach ($users as [$firstName, $lastName, $email, $role, $isActive]) {
            $user = (new User())
                ->setFirstName($firstName)
                ->setLastName($lastName)
                ->setEmail($email)
                ->setRole($role)
                ->setIsActive($isActive)
                ->setApprovalStatus($isActive ? 'ACTIVE' : 'DISABLED');
            $user->setPasswordHash($passwordHasher->hashPassword($user, 'Password123'));
            $entityManager->persist($user);
        }
        $entityManager->flush();

        $admin = $entityManager->getRepository(User::class)->findOneBy(['emailNormalized' => 'admin@crm.ma']);
        self::assertInstanceOf(User::class, $admin);

        $client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'admin@crm.ma', 'password' => 'Password123'])
        );
        self::assertResponseStatusCodeSame(200);

        $payload = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('accessToken', $payload);

        $client->request(
            'GET',
            '/api/v1/auth/me',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$payload['accessToken']]
        );

        return (string) $payload['accessToken'];
    }

    private function dropSchema(): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
    }

    public function testCurrentUserEndpointReturnsTheAuthenticatedUser(): void
    {
        $client = self::createClient();
        $this->authenticateAsAdmin($client);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $user = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('admin@crm.ma', $user['email']);
        self::assertSame('ROLE_ADMIN', $user['role']);
        self::assertSame('Kawtar', $user['firstName']);

        $this->dropSchema();
    }

    public function testUsersEndpointReturnsTheFiveDemoUsers(): void
    {
        $client = self::createClient();
        $accessToken = $this->authenticateAsAdmin($client);
        $client->request('GET', '/api/v1/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$accessToken,
        ]);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $users = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(5, $users['total']);
        self::assertSame(1, $users['page']);
        self::assertSame(20, $users['limit']);
        self::assertSame(1, $users['totalPages']);
        self::assertSame($users['items'], $users['users']);
        self::assertSame(['1', '2', '3', '4', '5'], array_column($users['items'], 'id'));
        self::assertSame('Karim', $users['items'][4]['firstName']);
        self::assertFalse($users['items'][4]['isActive']);
    }

    public function testLoginRejectsInvalidCredentialsWith401(): void
    {
        $client = self::createClient();
        $this->createSchemaAndAdmin();

        $client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'admin@crm.ma', 'password' => 'WrongPassword']),
        );

        self::assertResponseStatusCodeSame(401);
        $this->dropSchema();
    }

    public function testLoginRejectsInactiveUserWith403(): void
    {
        $client = self::createClient();
        $this->createSchemaAndUser(
            email: 'inactive@crm.ma',
            password: 'Password123',
            isActive: false,
            approvalStatus: 'DISABLED',
        );

        $client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'inactive@crm.ma', 'password' => 'Password123']),
        );

        self::assertResponseStatusCodeSame(403);
        $this->dropSchema();
    }

    public function testSuccessfulLoginUpdatesLastLoginAt(): void
    {
        $client = self::createClient();
        $this->createSchemaAndAdmin();

        $login = $this->loginAsAdmin($client);

        self::assertArrayHasKey('accessToken', $login);
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'admin@crm.ma']);
        self::assertInstanceOf(User::class, $user);
        self::assertInstanceOf(\DateTimeImmutable::class, $user->getLastLoginAt());

        $this->dropSchema();
    }

    public function testLoginRateLimitAndAuditFailedAttempts(): void
    {
        $client = self::createClient();
        $this->createSchemaAndAdmin();
        static::getContainer()->get('cache.app')->clear();

        for ($attempt = 1; $attempt <= 6; ++$attempt) {
            $client->request(
                'POST',
                '/api/v1/auth/login',
                [],
                [],
                [
                    'HTTP_CONTENT_TYPE' => 'application/json',
                    'REMOTE_ADDR' => '192.0.2.10',
                ],
                json_encode(['email' => 'admin@crm.ma', 'password' => 'WrongPassword']),
            );

            if ($attempt < 6) {
                self::assertResponseStatusCodeSame(401);
            } else {
                self::assertResponseStatusCodeSame(429);
                $retryBody = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
                self::assertIsInt($retryBody['retryAfter']);
                self::assertGreaterThan(0, $retryBody['retryAfter']);
            }
        }

        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $failures = $entityManager->getRepository(AuditLog::class)->findBy(['action' => 'AUTH_LOGIN_FAILED']);
        self::assertCount(6, $failures);

        $this->dropSchema();
    }

    public function testRefreshAndLogoutRotateAndRevokeTokens(): void
    {
        $client = self::createClient();
        $this->createSchemaAndAdmin();
        $login = $this->loginAsAdmin($client);

        self::assertSame(3600, $login['expiresIn']);

        $client->request(
            'POST',
            '/api/v1/auth/refresh',
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            json_encode(['refreshToken' => $login['refreshToken']]),
        );
        self::assertResponseIsSuccessful();
        $refresh = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('accessToken', $refresh);
        self::assertArrayHasKey('refreshToken', $refresh);
        self::assertArrayNotHasKey('expiresIn', $refresh);

        $client->request(
            'POST',
            '/api/v1/auth/logout',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$refresh['accessToken']],
            null,
        );
        self::assertResponseIsSuccessful();

        $client->request(
            'POST',
            '/api/v1/auth/refresh',
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            json_encode(['refreshToken' => $refresh['refreshToken']]),
        );
        self::assertResponseStatusCodeSame(401);

        $client->request(
            'GET',
            '/api/v1/auth/me',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$refresh['accessToken']],
        );
        self::assertResponseStatusCodeSame(401);

        $this->dropSchema();
    }

    private function createSchemaAndAdmin(): void
    {
        $this->createSchemaAndUser(
            email: 'admin@crm.ma',
            password: 'Password123',
            isActive: true,
            approvalStatus: 'ACTIVE',
        );
    }

    private function createSchemaAndUser(
        string $email,
        string $password,
        bool $isActive,
        string $approvalStatus,
    ): void {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = (new User())
            ->setFirstName('Kawtar')
            ->setLastName('Saydi')
            ->setEmail($email)
            ->setRole('ROLE_ADMIN')
            ->setIsActive($isActive)
            ->setApprovalStatus($approvalStatus);
        $user->setPasswordHash($passwordHasher->hashPassword($user, $password));
        $entityManager->persist($user);
        $entityManager->flush();
    }

    /** @return array<string, mixed> */
    private function loginAsAdmin($client): array
    {
        $client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'admin@crm.ma', 'password' => 'Password123']),
        );
        self::assertResponseIsSuccessful();

        return json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
