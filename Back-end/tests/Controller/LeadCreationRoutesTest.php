<?php

namespace App\Tests\Controller;

use App\Auth\Service\ApiTokenManager;
use App\Entity\PipelineStage;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LeadCreationRoutesTest extends WebTestCase
{
    private function bootSchema(): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $stage = (new PipelineStage())
            ->setName('Nouveau')
            ->setPosition(1)
            ->setIsActive(true);
        $admin = (new User())
            ->setFirstName('Admin')
            ->setLastName('CRM')
            ->setEmail('admin@crm.ma')
            ->setRole('ROLE_ADMIN')
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $admin->setPasswordHash('test');
        $commercial = (new User())
            ->setFirstName('Commercial')
            ->setLastName('CRM')
            ->setEmail('commercial@crm.ma')
            ->setRole('ROLE_COMMERCIAL')
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $commercial->setPasswordHash('test');

        $entityManager->persist($stage);
        $entityManager->persist($admin);
        $entityManager->persist($commercial);
        $entityManager->flush();
    }

    private function accessToken(string $email): string
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);

        return static::getContainer()->get(ApiTokenManager::class)->issuePair($user)['accessToken'];
    }

    public function testT08CreationRejectsMissingContactAndDuplicate(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $authorization = 'Bearer '.$this->accessToken('admin@crm.ma');

        $client->request(
            'POST',
            '/api/v1/leads',
            server: [
                'HTTP_CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => $authorization,
            ],
            content: json_encode([
                'firstName' => 'Sara',
                'lastName' => 'El Amrani',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(422);

        $client->request(
            'POST',
            '/api/v1/leads',
            server: [
                'HTTP_CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => $authorization,
            ],
            content: json_encode([
                'firstName' => 'Sara',
                'lastName' => 'El Amrani',
                'email' => 'Sara@Example.ma',
                'phone' => '06 12 34 56 78',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);

        $client->request(
            'POST',
            '/api/v1/leads',
            server: [
                'HTTP_CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => $authorization,
            ],
            content: json_encode([
                'firstName' => 'Autre',
                'lastName' => 'Contact',
                'email' => 'sara@example.ma',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(409);
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('existingLead', $body);

        $client->request(
            'POST',
            '/api/v1/leads',
            server: [
                'HTTP_CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => $authorization,
            ],
            content: json_encode([
                'firstName' => 'Doublon',
                'lastName' => 'Autorise',
                'email' => 'sara@example.ma',
                'forceDuplicate' => true,
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);

        $client->request(
            'GET',
            '/api/v1/leads/duplicate-check',
            ['email' => 'SARA@EXAMPLE.MA', 'phone' => ''],
            server: ['HTTP_AUTHORIZATION' => $authorization],
        );
        self::assertResponseIsSuccessful();
        $check = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertNotNull($check['duplicate']);
    }

    public function testT09CommercialAssignmentDuplicateCheckAndStaleVersion(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $authorization = 'Bearer '.$this->accessToken('commercial@crm.ma');

        $client->request(
            'POST',
            '/api/v1/leads',
            server: [
                'HTTP_CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => $authorization,
            ],
            content: json_encode([
                'firstName' => 'Youssef',
                'lastName' => 'Bennani',
                'phone' => '+212 6 11 22 33 44',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);
        $created = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('2', $created['assigneeId']);
        self::assertSame(1, $created['stageId']);

        $client->request(
            'PATCH',
            '/api/v1/leads/'.$created['id'],
            server: [
                'HTTP_CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => $authorization,
            ],
            content: json_encode(['version' => 999], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(409);
        $conflict = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(1, $conflict['conflictVersion']);
    }
}
