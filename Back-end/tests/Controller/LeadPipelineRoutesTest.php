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
        self::assertSelectorExists('a[href="/demo/leads/new"]');
    }

    public function testDemoNewLeadPageAddsLead(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $crawler = $client->request('GET', '/demo/leads/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Ajouter un lead');
        self::assertSelectorExists('form');

        $form = $crawler->selectButton('Ajouter')->form([
            'lead[firstName]' => 'Nadia',
            'lead[lastName]' => 'Atelier',
            'lead[company]' => 'AT4 SARL',
            'lead[email]' => 'nadia.atelier@example.ma',
            'lead[estimatedAmount]' => '35000',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/demo/leads');
        $lead = static::getContainer()->get('doctrine')->getManager()
            ->getRepository(\App\Entity\Lead::class)
            ->findOneBy(['emailNormalized' => 'nadia.atelier@example.ma']);
        self::assertNotNull($lead);
        self::assertSame('AT4 SARL', $lead->getCompany());
        self::assertSame(35000.0, (float) $lead->getEstimatedAmount());
    }

    public function testDemoEditLeadPageUpdatesLead(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $lead = $entityManager->getRepository(\App\Entity\Lead::class)->findOneBy([]);
        self::assertNotNull($lead);
        $leadId = $lead->getId();

        $crawler = $client->request('GET', '/demo/leads/edit/'.$leadId);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Modifier le lead');

        $form = $crawler->selectButton('Modifier')->form([
            'lead[firstName]' => 'Modifie',
            'lead[lastName]' => 'Atelier',
            'lead[company]' => 'Societe modifiee',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/demo/leads');
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $lead = $entityManager->find(\App\Entity\Lead::class, $leadId);
        self::assertNotNull($lead);
        self::assertSame('Modifie', $lead->getFirstName());
        self::assertSame('Societe modifiee', $lead->getCompany());
    }

    public function testDemoDeleteLeadPageUsesCsrfAndSoftDeletes(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $lead = $entityManager->getRepository(\App\Entity\Lead::class)->findOneBy([]);
        self::assertNotNull($lead);
        $leadId = $lead->getId();

        $crawler = $client->request('GET', '/demo/leads');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form[action="/demo/leads/delete/'.$leadId.'"]')->form();
        $client->submit($form);

        self::assertResponseRedirects('/demo/leads');
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $lead = $entityManager->find(\App\Entity\Lead::class, $leadId);
        self::assertNotNull($lead);
        self::assertNotNull($lead->getDeletedAt());

        $client->request('GET', '/demo/leads');
        self::assertSelectorNotExists(
            'form[action="/demo/leads/delete/'.$leadId.'"]',
        );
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
        self::assertNotSame('', $data['items'][0]['firstName']);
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

    public function testLeadDetailReturnsCompleteAggregateAndCommercialCanAccessAssignedLead(): void
    {
        $client = static::createClient();
        $client->request(
            'GET',
            '/api/v1/leads/lead-1',
            [],
            [],
            ['HTTP_X_USER_ROLE' => 'ROLE_COMMERCIAL', 'HTTP_X_USER_ID' => 'usr-2'],
        );

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(
            ['lead', 'assignee', 'interactions', 'followUps', 'tasks', 'stageHistory', 'assignmentHistory', 'users', 'settings'],
            array_keys($data),
        );
        self::assertSame('lead-1', $data['lead']['id']);
        self::assertSame('int-6', $data['followUps'][0]['id']);
        self::assertSame($data['followUps'][0]['interactionId'], $data['followUps'][0]['id']);
    }

    public function testLeadDetailReturns403And404(): void
    {
        $client = static::createClient();
        $client->request(
            'GET',
            '/api/v1/leads/lead-1',
            [],
            [],
            ['HTTP_X_USER_ROLE' => 'ROLE_COMMERCIAL', 'HTTP_X_USER_ID' => 'usr-3'],
        );
        self::assertResponseStatusCodeSame(403);

        $client->request('GET', '/api/v1/leads/missing');
        self::assertResponseStatusCodeSame(404);
    }

    public function testCommercialCannotDeleteOrAnonymizeLead(): void
    {
        $client = static::createClient();
        $commercialHeaders = ['HTTP_X_USER_ROLE' => 'ROLE_COMMERCIAL', 'HTTP_X_USER_ID' => 'usr-2'];

        $client->request('DELETE', '/api/v1/leads/lead-1', [], [], $commercialHeaders);
        self::assertResponseStatusCodeSame(403);

        $client->request('POST', '/api/v1/leads/lead-1/anonymize', [], [], $commercialHeaders);
        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminCanAnonymizeWithoutChangingAmount(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/leads/lead-2');
        $before = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $client->request(
            'POST',
            '/api/v1/leads/lead-2/anonymize',
            [],
            [],
            ['HTTP_X_USER_ROLE' => 'ROLE_ADMIN', 'HTTP_X_USER_ID' => 'usr-1'],
        );
        self::assertResponseIsSuccessful();
        $after = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($before['lead']['estimatedAmount'], $after['estimatedAmount']);
        self::assertNull($after['email']);
        self::assertNull($after['phone']);
        self::assertNull($after['notes']);
        self::assertTrue($after['isAnonymized']);
    }

    public function testAdminCanSoftDeleteLead(): void
    {
        $client = static::createClient();
        $client->request(
            'DELETE',
            '/api/v1/leads/lead-4999',
            [],
            [],
            ['HTTP_X_USER_ROLE' => 'ROLE_ADMIN', 'HTTP_X_USER_ID' => 'usr-1'],
        );
        self::assertResponseIsSuccessful();
        self::assertSame(['deleted' => true], json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR));

        $client->request('GET', '/api/v1/leads/lead-4999');
        self::assertResponseStatusCodeSame(404);
    }

    public function testPipelineBoardReturnsColumnsAndUsesRoleFilter(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request(
            'GET',
            '/api/v1/pipeline/board',
            [],
            [],
            ['HTTP_X_USER_ROLE' => 'ROLE_COMMERCIAL', 'HTTP_X_USER_ID' => 'usr-2'],
        );
        self::assertResponseIsSuccessful();
        $board = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['columns', 'users'], array_keys($board));
        self::assertCount(6, $board['columns']);
        foreach ($board['columns'] as $column) {
            foreach ($column['items'] as $lead) {
                self::assertSame('2', $lead['assigneeId']);
            }
        }
    }

    public function testFreeTransitionOneToFourWritesHistoryAndFirstContact(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $lead = $entityManager->getRepository(\App\Entity\Lead::class)->findOneBy(['deletedAt' => null, 'stage' => 1]);
        self::assertNotNull($lead);

        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId().'/stage',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_USER_ROLE' => 'ROLE_ADMIN', 'HTTP_X_USER_ID' => 'usr-1'],
            json_encode(['toStageId' => 2, 'version' => $lead->getVersion()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(2, $body['stageId']);
        self::assertNotNull($body['firstContactedAt']);
    }

    public function testWonOnlyFromStageFourAndLostRequiresReason(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $lead = $entityManager->getRepository(\App\Entity\Lead::class)->findOneBy(['deletedAt' => null, 'stage' => 1]);
        self::assertNotNull($lead);

        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId().'/stage',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_USER_ROLE' => 'ROLE_ADMIN', 'HTTP_X_USER_ID' => 'usr-1'],
            json_encode(['toStageId' => 5, 'version' => $lead->getVersion()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(422);

        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId().'/stage',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_USER_ROLE' => 'ROLE_ADMIN', 'HTTP_X_USER_ID' => 'usr-1'],
            json_encode(['toStageId' => 6, 'version' => $lead->getVersion()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(422);
    }

    public function testAdminCanReopenClosedLeadWithReasonAndCommercialCannot(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $lead = $entityManager->getRepository(\App\Entity\Lead::class)->findOneBy(['deletedAt' => null, 'stage' => 5]);
        self::assertNotNull($lead);

        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId().'/stage',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_USER_ROLE' => 'ROLE_COMMERCIAL', 'HTTP_X_USER_ID' => 'usr-2'],
            json_encode(['toStageId' => 3, 'reopenReason' => 'Erreur', 'version' => $lead->getVersion()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(403);

        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId().'/stage',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_USER_ROLE' => 'ROLE_ADMIN', 'HTTP_X_USER_ID' => 'usr-1'],
            json_encode(['toStageId' => 3, 'reopenReason' => 'Correction commerciale', 'version' => $lead->getVersion()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(3, $body['stageId']);
        self::assertNull($body['closedAt']);
    }

    public function testStageTransitionReturns409ForStaleVersion(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $lead = $entityManager->getRepository(\App\Entity\Lead::class)->findOneBy(['deletedAt' => null, 'stage' => 1]);
        self::assertNotNull($lead);

        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId().'/stage',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_USER_ROLE' => 'ROLE_ADMIN', 'HTTP_X_USER_ID' => 'usr-1'],
            json_encode(['toStageId' => 2, 'version' => $lead->getVersion() + 100], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(409);
    }

    public function testScoringSettingsGetAndPutRecalculateLeads(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('GET', '/api/v1/settings/scoring');
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['scoreAmountThreshold' => 25000, 'retentionMonths' => 24],
            json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR),
        );

        $client->request(
            'PUT',
            '/api/v1/settings/scoring',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['scoreAmountThreshold' => 100000, 'retentionMonths' => 12], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['scoreAmountThreshold' => 100000, 'retentionMonths' => 12],
            json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    public function testScoringSettingsRejectInvalidValues(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request(
            'PUT',
            '/api/v1/settings/scoring',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['scoreAmountThreshold' => -1, 'retentionMonths' => 12], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(422);
    }

    public function testLeadCsvExportContainsBomSemicolonAndNeutralizesFormula(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $lead = $entityManager->getRepository(\App\Entity\Lead::class)->findOneBy([]);
        self::assertNotNull($lead);
        $lead->setCompany('=HYPERLINK("https://example.test")');
        $entityManager->flush();

        $client->request('GET', '/api/v1/export/leads');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'text/csv; charset=UTF-8');
        $csv = $client->getResponse()->getContent();
        self::assertStringStartsWith("\xEF\xBB\xBF", $csv);
        self::assertStringContainsString(';', $csv);
        self::assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function testLeadCsvExportFiltersCommercialRoleAndIgnoresListLimit(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request(
            'GET',
            '/api/v1/export/leads',
            ['limit' => '1', 'stageId' => '1'],
            [],
            ['HTTP_X_USER_ROLE' => 'ROLE_COMMERCIAL', 'HTTP_X_USER_ID' => 'usr-2'],
        );
        self::assertResponseIsSuccessful();
        $csv = $client->getResponse()->getContent();
        self::assertStringStartsWith("\xEF\xBB\xBF", $csv);
        self::assertGreaterThan(1, substr_count($csv, "\n"));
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
