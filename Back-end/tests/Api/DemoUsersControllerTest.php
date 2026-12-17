<?php

namespace App\Tests\Api;

use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class DemoUsersControllerTest extends WebTestCase
{
    private function authenticateAsAdmin($client): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = (new User())
            ->setFirstName('Kawtar')
            ->setLastName('Saydi')
            ->setEmail('admin@crm.ma')
            ->setRole('ROLE_ADMIN')
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $user->setPasswordHash($passwordHasher->hashPassword($user, 'Password123'));
        $entityManager->persist($user);
        $entityManager->flush();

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
