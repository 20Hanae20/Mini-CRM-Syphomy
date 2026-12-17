<?php

namespace App\Tests\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DemoUsersControllerTest extends WebTestCase
{
    public function testCurrentUserEndpointReturnsTheDemoUser(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/v1/auth/me');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $user = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame([
            'id' => 'usr-1',
            'firstName' => 'Kawtar',
            'lastName' => 'Saydi',
            'email' => 'admin@crm.ma',
            'role' => 'ROLE_ADMIN',
            'phone' => '+212 6 61 10 20 30',
            'city' => 'Casablanca',
            'isActive' => true,
            'approvalStatus' => null,
            'createdAt' => '2026-01-10T09:00:00Z',
        ], $user);
    }

    public function testUsersEndpointReturnsTheFiveDemoUsers(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/v1/users');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $users = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(5, $users['total']);
        self::assertSame(1, $users['page']);
        self::assertSame(20, $users['limit']);
        self::assertSame(1, $users['totalPages']);
        self::assertSame($users['items'], $users['users']);
        self::assertSame(['usr-1', 'usr-2', 'usr-3', 'usr-4', 'usr-5'], array_column($users['items'], 'id'));
        self::assertSame('Karim', $users['items'][4]['firstName']);
        self::assertFalse($users['items'][4]['isActive']);
    }
}
