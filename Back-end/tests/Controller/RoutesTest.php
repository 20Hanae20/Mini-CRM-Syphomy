<?php

namespace App\Tests\Controller;

use App\DataFixtures\AppFixtures;
use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class RoutesTest extends WebTestCase
{
    private function authenticateAsAdmin($client): string
    {
        return $this->authenticateAsRole($client, 'ROLE_ADMIN');
    }

    private function authenticateAsRole($client, string $role): string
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
        foreach ($users as [$firstName, $lastName, $email, $userRole, $isActive]) {
            $user = (new User())
                ->setFirstName($firstName)
                ->setLastName($lastName)
                ->setEmail($email)
                ->setRole($userRole)
                ->setIsActive($isActive)
                ->setApprovalStatus($isActive ? 'ACTIVE' : 'DISABLED');
            $user->setPasswordHash($passwordHasher->hashPassword($user, 'Password123'));
            $entityManager->persist($user);
        }
        $entityManager->flush();

        $email = 'ROLE_ADMIN' === $role ? 'admin@crm.ma' : 'commercial@crm.ma';

        $client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => $email, 'password' => 'Password123'])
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

        return $payload['accessToken'];
    }

    private function dropSchema(): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
    }

    public function testComptesPageRendersTwigTemplate(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        (new AppFixtures($hasher))->load($entityManager);

        $crawler = $client->request('GET', '/demo/comptes');

        self::assertResponseIsSuccessful();
        self::assertCount(5, $crawler->filter('tbody tr'));
        self::assertSelectorTextContains('h1', 'Comptes');
        self::assertSelectorTextContains('thead', 'Nom');
        self::assertSelectorTextContains('thead', 'Email');
        self::assertSelectorTextContains('thead', 'Rôle');
        self::assertSelectorTextContains('thead', 'Ville');
        foreach ([
            'Kawtar Saydi',
            'Salma El Fassi',
            'Youssef Amrani',
            'Nadia Tazi',
            'Karim Bennani',
            'admin@crm.ma',
            'commercial@crm.ma',
            'youssef.amrani@crm.ma',
            'nadia.tazi@crm.ma',
            'karim.bennani@crm.ma',
            'ROLE_ADMIN',
            'ROLE_COMMERCIAL',
            'Casablanca',
            'Rabat',
            'Marrakech',
            'Tanger',
        ] as $value) {
            self::assertSelectorTextContains('tbody', $value);
        }
        self::assertCount(4, $crawler->filter('.badge-active'));
        self::assertSelectorTextContains('.badge-active', 'Actif');
        self::assertCount(1, $crawler->filter('.badge-inactive'));
        self::assertSelectorTextContains('.badge-inactive', 'Inactif');
        self::assertSelectorExists('nav a[href="/demo/comptes"].active');
        self::assertSelectorExists('nav a[href="/demo/leads"]');
        self::assertSelectorExists('nav a[href="/demo/relances"]');

        $this->dropSchema();
    }

    public function testAuthMeReturnsTheAuthenticatedAdministrator(): void
    {
        $client = static::createClient();
        $this->authenticateAsAdmin($client);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $user = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('admin@crm.ma', $user['email']);
        self::assertSame('ROLE_ADMIN', $user['role']);
        self::assertSame('Kawtar', $user['firstName']);

        $this->dropSchema();
    }

    public function testUsersReturnsPersistedUsersInPaginatedFormatForAdministrator(): void
    {
        $client = static::createClient();
        $accessToken = $this->authenticateAsAdmin($client);
        $client->request('GET', '/api/v1/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$accessToken,
        ]);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $users = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(5, $users['total']);
        self::assertSame(1, $users['page']);
        self::assertSame(20, $users['limit']);
        self::assertSame(1, $users['totalPages']);
        self::assertCount(5, $users['items']);
        self::assertSame($users['items'], $users['users']);
        self::assertSame('Kawtar', $users['items'][0]['firstName']);
        self::assertSame('Karim', $users['items'][4]['firstName']);
        self::assertFalse($users['items'][4]['isActive']);
        self::assertSame('1', $users['items'][0]['id']);
        self::assertArrayHasKey('approvalStatus', $users['items'][0]);

        $this->dropSchema();
    }

    public function testUsersRejectsAnonymousAndNonAdministratorActors(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/users');
        self::assertResponseStatusCodeSame(401);

        $accessToken = $this->authenticateAsRole($client, 'ROLE_COMMERCIAL');
        $client->request('GET', '/api/v1/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$accessToken,
        ]);
        self::assertResponseStatusCodeSame(403);

        $this->dropSchema();
    }

    public function testInvalidPaginationUsesTheStandardApiErrorFormat(): void
    {
        $client = static::createClient();
        $accessToken = $this->authenticateAsAdmin($client);
        $client->request('GET', '/api/v1/users?page=0', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$accessToken,
        ]);

        self::assertResponseStatusCodeSame(400);
        self::assertSame(
            [
                'code' => 'HTTP_400',
                'message' => 'page must be a positive integer.',
            ],
            json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR),
        );

        $this->dropSchema();
    }

    public function testApiNotFoundUsesTheStandardErrorFormat(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/not-found');

        self::assertResponseStatusCodeSame(404);
        self::assertSame(
            'HTTP_404',
            json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR)['code'],
        );
    }

    public function testApiCorsAllowsOnlyTheConfiguredOrigin(): void
    {
        $client = static::createClient();
        $client->request('OPTIONS', '/api/v1/users', server: [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,x-api-key',
        ]);

        self::assertResponseStatusCodeSame(204);
        self::assertResponseHeaderSame('access-control-allow-origin', 'http://localhost:3000');
        self::assertResponseHeaderSame('access-control-allow-headers', 'Authorization, X-API-Key, Content-Type');

        $client->request('GET', '/api/v1/health', server: ['HTTP_ORIGIN' => 'http://localhost:3001']);
        self::assertNull($client->getResponse()->headers->get('access-control-allow-origin'));
    }

    public function testOpenApiDocumentationIsAvailable(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/doc');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('swagger', strtolower($client->getResponse()->getContent()));

        $client->request('GET', '/api/doc.json');
        self::assertResponseIsSuccessful();
        $documentation = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        foreach ([
            '/api/v1/health',
            '/api/v1/auth/me',
            '/api/v1/users',
            '/api/v1/follow-ups',
            '/api/v1/notifications',
        ] as $path) {
            self::assertArrayHasKey($path, $documentation['paths']);
            self::assertArrayHasKey('default', $documentation['paths'][$path]['get']['responses']);
        }
    }

    public function testHealthRouteRemainsAvailable(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/health');

        self::assertResponseIsSuccessful();

        self::assertSame(
            ['status' => 'ok'],
            json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR),
        );
    }
}
