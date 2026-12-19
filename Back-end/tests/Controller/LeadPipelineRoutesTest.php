<?php

namespace App\Tests\Controller;

use App\DataFixtures\AppFixtures;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class LeadPipelineRoutesTest extends WebTestCase
{
    private function bootSchema(): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        (new AppFixtures($hasher))->load($entityManager);
    }

    public function testDemoLeadsPageRendersTwigTemplate(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('GET', '/demo/leads');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Liste des leads');
        self::assertSelectorExists('table');
        self::assertSelectorTextContains('th', 'Contact');
    }

    public function testLeadsReturnsFixedList(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('GET', '/api/v1/leads');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(['items', 'total', 'page', 'limit', 'totalPages', 'users'], array_keys($data));
        self::assertCount(20, $data['items']);
        self::assertSame(80, $data['total']);
        self::assertSame(1, $data['page']);
        self::assertSame(20, $data['limit']);
        self::assertSame(4, $data['totalPages']);
        self::assertSame('Sara', $data['items'][0]['firstName']);
        self::assertCount(5, $data['users']);
        self::assertSame(['id', 'firstName', 'lastName', 'role', 'isActive'], array_keys($data['users'][0]));
    }

    public function testLeadsFiltersSearchStageSourceAssigneeCategoryAndAmount(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('GET', '/api/v1/leads', [
            'search' => 'Sara',
            'stageId' => '1',
            'source' => 'Site web',
            'assigneeId' => '2',
            'minAmount' => '10000',
            'maxAmount' => '13000',
        ]);

        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertGreaterThan(0, $data['total']);
        foreach ($data['items'] as $lead) {
            self::assertStringContainsString('Sara', $lead['firstName']);
            self::assertSame(1, $lead['stageId']);
            self::assertSame('Site web', $lead['source']);
            self::assertSame('2', $lead['assigneeId']);
        }

        $client->request('GET', '/api/v1/leads', ['assigneeId' => 'UNASSIGNED']);
        $unassigned = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertGreaterThan(0, $unassigned['total']);
        foreach ($unassigned['items'] as $lead) {
            self::assertNull($lead['assigneeId']);
        }

        $client->request('GET', '/api/v1/leads', ['category' => 'CHAUD']);
        $category = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        foreach ($category['items'] as $lead) {
            self::assertSame('CHAUD', $lead['scoreCategory']);
        }
    }

    public function testLeadsFiltersDatesAndPaginatesWithinMaximum(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('GET', '/api/v1/leads', [
            'dateFrom' => '2026-12-10',
            'dateTo' => '2026-12-12',
            'page' => '2',
            'limit' => '101',
            'sortBy' => 'estimatedAmount',
            'sortDir' => 'asc',
        ]);

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(100, $data['limit']);
        self::assertSame(2, $data['page']);
        self::assertLessThanOrEqual(100, count($data['items']));
    }

    public function testCommercialOnlySeesAssignedLeads(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request(
            'GET',
            '/api/v1/leads',
            ['limit' => '100'],
            [],
            ['HTTP_X_USER_ROLE' => 'ROLE_COMMERCIAL', 'HTTP_X_USER_ID' => 'usr-2'],
        );

        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertGreaterThan(0, $data['total']);
        foreach ($data['items'] as $lead) {
            self::assertSame('2', $lead['assigneeId']);
        }
    }

    public function testInvalidSortFieldFallsBackToUpdatedAt(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('GET', '/api/v1/leads', [
            'sortBy' => 'notes',
            'sortDir' => 'sideways',
            'limit' => '1',
        ]);

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(1, $data['items']);
        self::assertSame(80, $data['total']);
    }

    public function testPipelineStagesReturnsSixStages(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('GET', '/api/v1/pipeline/stages');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $stages = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertCount(6, $stages);
        self::assertSame('NOUVEAU', $stages[0]['key']);
        self::assertSame('CONTACTE', $stages[1]['key']);
        self::assertSame('QUALIFICATION', $stages[2]['key']);
        self::assertSame('PROPOSITION', $stages[3]['key']);
        self::assertSame('GAGNE', $stages[4]['key']);
        self::assertSame('PERDU', $stages[5]['key']);
        self::assertSame([1, 2, 3, 4, 5, 6], array_column($stages, 'id'));
    }
}
