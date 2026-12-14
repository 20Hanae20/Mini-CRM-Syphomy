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
        self::assertJsonContains([
            'id' => 'usr-1',
            'firstName' => 'Kawtar',
            'lastName' => 'Saydi',
            'email' => 'admin@crm.ma',
            'role' => 'ROLE_ADMIN',
        ]);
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
        self::assertJsonContains(['status' => 'ok']);
    }
}
