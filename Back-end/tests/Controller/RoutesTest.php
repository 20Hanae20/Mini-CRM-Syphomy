<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RoutesTest extends WebTestCase
{
    public function testComptesPageRendersTwigTemplate(): void
    {
        $client = static::createClient();
        $client->request('GET', '/demo/comptes');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'hello Kawtar');
        self::assertSelectorExists('nav a[href="/demo/comptes"].active');
        self::assertSelectorExists('nav a[href="/demo/leads"]');
        self::assertSelectorExists('nav a[href="/demo/relances"]');
    }

    public function testAuthMeReturnsTheMockAdministrator(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/auth/me');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $user = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('usr-1', $user['id']);
        self::assertSame('Kawtar', $user['firstName']);
        self::assertSame('Saydi', $user['lastName']);
        self::assertSame('admin@crm.ma', $user['email']);
        self::assertSame('ROLE_ADMIN', $user['role']);
    }

    public function testUsersReturnsFiveMockUsersInPaginatedFormat(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/users');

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
        self::assertSame('usr-1', $users['items'][0]['id']);
        self::assertArrayHasKey('approvalStatus', $users['items'][0]);
    }

    public function testInvalidPaginationUsesTheStandardApiErrorFormat(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/users?page=0');

        self::assertResponseStatusCodeSame(400);
        self::assertSame(
            [
                'code' => 'HTTP_400',
                'message' => 'page must be a positive integer.',
            ],
            json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR),
        );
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
