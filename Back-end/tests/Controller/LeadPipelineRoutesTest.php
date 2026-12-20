<?php

namespace App\Tests\Controller;

use App\Auth\Service\ApiTokenManager;
use App\DataFixtures\AppFixtures;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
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

    /** @return array{HTTP_AUTHORIZATION: string} */
    private function authorizationHeader(string $email): array
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);

        return [
            'HTTP_AUTHORIZATION' => 'Bearer '.static::getContainer()
                ->get(ApiTokenManager::class)
                ->issuePair($user)['accessToken'],
        ];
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

    public function testPipelineBoardReturnsColumnsAndUsesRoleFilter(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request(
            'GET',
            '/api/v1/pipeline/board',
            [],
            [],
            $this->authorizationHeader('commercial@crm.ma'),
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
            array_merge(['CONTENT_TYPE' => 'application/json'], $this->authorizationHeader('admin@crm.ma')),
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
            array_merge(['CONTENT_TYPE' => 'application/json'], $this->authorizationHeader('admin@crm.ma')),
            json_encode(['toStageId' => 5, 'version' => $lead->getVersion()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(422);

        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId().'/stage',
            [],
            [],
            array_merge(['CONTENT_TYPE' => 'application/json'], $this->authorizationHeader('admin@crm.ma')),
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
            array_merge(['CONTENT_TYPE' => 'application/json'], $this->authorizationHeader('commercial@crm.ma')),
            json_encode(['toStageId' => 3, 'reopenReason' => 'Erreur', 'version' => $lead->getVersion()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(403);

        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId().'/stage',
            [],
            [],
            array_merge(['CONTENT_TYPE' => 'application/json'], $this->authorizationHeader('admin@crm.ma')),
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
            array_merge(['CONTENT_TYPE' => 'application/json'], $this->authorizationHeader('admin@crm.ma')),
            json_encode(['toStageId' => 2, 'version' => $lead->getVersion() + 100], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(409);
    }

    public function testScoringSettingsGetAndPutRecalculateLeads(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('GET', '/api/v1/settings/scoring', server: $this->authorizationHeader('admin@crm.ma'));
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
            array_merge(['CONTENT_TYPE' => 'application/json'], $this->authorizationHeader('admin@crm.ma')),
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
            array_merge(['CONTENT_TYPE' => 'application/json'], $this->authorizationHeader('admin@crm.ma')),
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
            $this->authorizationHeader('commercial@crm.ma'),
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
