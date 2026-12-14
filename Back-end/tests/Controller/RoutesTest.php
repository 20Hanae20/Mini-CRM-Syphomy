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

    public function testUsersReturnsFiveMockUsers(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/users');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $users = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertCount(5, $users);
        self::assertSame('Kawtar', $users[0]['firstName']);
        self::assertSame('Karim', $users[4]['firstName']);
        self::assertFalse($users[4]['isActive']);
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
