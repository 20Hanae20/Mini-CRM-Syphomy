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

    public function testLeadListRequiresAuthenticationAndIgnoresActorHints(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/leads?role=ROLE_ADMIN&actorId=usr-1', [], [], [
            'HTTP_X_USER_ROLE' => 'ROLE_ADMIN',
            'HTTP_X_USER_ID' => 'usr-1',
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testLeadListFiltersRequireAuthentication(): void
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

        self::assertResponseStatusCodeSame(401);
    }

    public function testLeadListRequiresAuthenticationBeforeApplyingFilters(): void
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

        self::assertResponseStatusCodeSame(401);
    }

    public function testClientCannotSelectTheirRoleForLeadListFiltering(): void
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

        self::assertResponseStatusCodeSame(401);
    }

    public function testLeadListSortParametersDoNotBypassAuthentication(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('GET', '/api/v1/leads', [
            'sortBy' => 'notes',
            'sortDir' => 'sideways',
            'limit' => '1',
        ]);

        self::assertResponseStatusCodeSame(401);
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
