<?php

namespace App\Tests\Dashboard;

use App\Auth\Service\ApiTokenManager;
use App\Dashboard\Service\DashboardDataProvider;
use App\Entity\Interaction;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DashboardDataProviderTest extends WebTestCase
{
    private const STAGES = [
        ['Nouveau', 1],
        ['Contacté', 2],
        ['Qualification', 3],
        ['Proposition / Devis', 4],
        ['Gagné', 5],
        ['Perdu', 6],
    ];

    private EntityManagerInterface $entityManager;
    private User $admin;
    private User $commercialA;
    private User $commercialB;
    /** @var array<int, PipelineStage> */
    private array $stages = [];

    private function bootSchema(): void
    {
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        foreach (self::STAGES as [$name, $position]) {
            $stage = (new PipelineStage())->setName($name)->setPosition($position)->setIsActive(true);
            $this->entityManager->persist($stage);
            $this->stages[$position] = $stage;
        }

        $this->admin = $this->createUser('admin@crm.ma', 'ROLE_ADMIN', 'Admin', 'Casablanca');
        $this->commercialA = $this->createUser('a@crm.ma', 'ROLE_COMMERCIAL', 'Amina', 'Casablanca');
        $this->commercialB = $this->createUser('b@crm.ma', 'ROLE_COMMERCIAL', 'Bilal', 'Rabat');
        $this->entityManager->flush();
    }

    private function createUser(string $email, string $role, string $firstName, string $city): User
    {
        $user = (new User())
            ->setFirstName($firstName)
            ->setLastName('CRM')
            ->setEmail($email)
            ->setCity($city)
            ->setRole($role)
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $user->setPasswordHash('test');
        $this->entityManager->persist($user);

        return $user;
    }

    private function createLead(
        ?User $assignee,
        int $stageId,
        float $amount,
        string $source,
        ?\DateTimeImmutable $firstContactedAt = null,
        ?string $lostReason = null,
    ): Lead {
        $lead = (new Lead())
            ->setFirstName('Lead')
            ->setLastName('Test'.uniqid())
            ->setCompany('Société')
            ->setEmail('lead'.uniqid().'@example.ma')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource($source)
            ->setEstimatedAmount($amount)
            ->setStage($this->stages[$stageId])
            ->setAssignedTo($assignee)
            ->setFirstContactedAt($firstContactedAt)
            ->setLostReason($lostReason);
        $this->entityManager->persist($lead);

        return $lead;
    }

    private function createInteraction(Lead $lead, User $author, \DateTimeImmutable $dueAt, bool $done = false): Interaction
    {
        $interaction = (new Interaction())
            ->setLead($lead)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Relance')
            ->setOccurredAt(new \DateTimeImmutable('-1 day'))
            ->setCreatedBy($author)
            ->setNextFollowUpAt($dueAt)
            ->setFollowUpDone($done);
        if ($done) {
            $interaction->setFollowUpCompletedAt(new \DateTimeImmutable('-1 day'));
        }
        $this->entityManager->persist($interaction);

        return $interaction;
    }

    private function provider(): DashboardDataProvider
    {
        return static::getContainer()->get(DashboardDataProvider::class);
    }

    protected function tearDown(): void
    {
        try {
            $entityManager = static::getContainer()->get('doctrine')->getManager();
            $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
            (new SchemaTool($entityManager))->dropSchema($metadata);
        } catch (\Throwable) {
            // Le schéma a déjà pu être supprimé.
        }
        parent::tearDown();
    }

    // ------------------------------------------------------------------
    // KPIs sur base vide : aucun division par zéro
    // ------------------------------------------------------------------
    public function testKpisOnEmptyDatabaseReturnZeros(): void
    {
        $this->bootSchema();

        $data = $this->provider()->getData($this->admin, '30d');

        self::assertSame([
            'totalLeads' => 0,
            'wonCount' => 0,
            'lostCount' => 0,
            'activeCount' => 0,
            'globalConversion' => 0.0,
            'winRate' => 0.0,
            'avgFirstContactHours' => 0.0,
            'wonAmount' => 0.0,
            'pipelineAmount' => 0.0,
            'openFollowUpsCount' => 0,
            'overdueFollowUpsCount' => 0,
            'overdueRatio' => 0.0,
        ], $data['kpis']);

        self::assertCount(6, $data['stageSummary']);
        foreach ($data['stageSummary'] as $stage) {
            self::assertSame(0, $stage['count']);
            self::assertSame(0.0, $stage['amount']);
        }
        self::assertSame([], $data['bySource']);
        self::assertSame([], $data['trend']);
        self::assertSame([], $data['lostReasons']);
        self::assertSame([], $data['recentLeads']);
        self::assertCount(2, $data['leaderboard']);
        self::assertSame(0, $data['leaderboard'][0]['totalLeads']);
    }

    // ------------------------------------------------------------------
    // KPIs sur base remplie : mêmes formules que computeDashboardKpis()
    // ------------------------------------------------------------------
    public function testKpisOnFilledDatabaseMatchExpectedFormulas(): void
    {
        $this->bootSchema();

        $lead1 = $this->createLead($this->commercialA, 1, 10000, 'Site web');
        $lead1->setFirstContactedAt($lead1->getCreatedAt()->modify('+2 hours'));
        $lead2 = $this->createLead($this->commercialA, 5, 20000, 'Site web');
        $lead2->setFirstContactedAt($lead2->getCreatedAt()->modify('+3 hours'));
        $this->createLead($this->commercialA, 6, 5000, 'LinkedIn', lostReason: 'Budget insuffisant');
        $lead4 = $this->createLead($this->commercialB, 5, 15000, 'Site web');
        $lead4->setFirstContactedAt($lead4->getCreatedAt()->modify('+1 hour'));
        $this->createLead(null, 4, 7000, 'Recommandation');
        $lead6 = $this->createLead($this->commercialB, 2, 3000, 'LinkedIn');
        $lead6->setFirstContactedAt($lead6->getCreatedAt()->modify('+1 hour'));

        $timezone = new \DateTimeZone('Africa/Casablanca');
        $this->createInteraction($lead1, $this->commercialA, new \DateTimeImmutable('-2 days')); // en retard
        $this->createInteraction($lead1, $this->commercialA, new \DateTimeImmutable('+2 days')); // à venir
        $this->createInteraction($lead1, $this->commercialA, new \DateTimeImmutable('today 00:00', $timezone)); // aujourd'hui, heure passée
        $this->createInteraction($lead1, $this->commercialA, new \DateTimeImmutable('-3 days'), done: true); // terminée
        $this->entityManager->flush();

        $data = $this->provider()->getData($this->admin, '30d');
        $kpis = $data['kpis'];

        self::assertSame(6, $kpis['totalLeads']);
        self::assertSame(2, $kpis['wonCount']);
        self::assertSame(1, $kpis['lostCount']);
        self::assertSame(3, $kpis['activeCount']);
        self::assertEqualsWithDelta(2 / 6 * 100, $kpis['globalConversion'], 0.001);
        self::assertEqualsWithDelta(2 / 3 * 100, $kpis['winRate'], 0.001);
        self::assertEqualsWithDelta(1.75, $kpis['avgFirstContactHours'], 0.001);
        self::assertEqualsWithDelta(35000.0, $kpis['wonAmount'], 0.001);
        self::assertEqualsWithDelta(20000.0, $kpis['pipelineAmount'], 0.001);
        self::assertSame(3, $kpis['openFollowUpsCount']);
        self::assertSame(2, $kpis['overdueFollowUpsCount']);
        self::assertEqualsWithDelta(2 / 3 * 100, $kpis['overdueRatio'], 0.001);

        $stageById = [];
        foreach ($data['stageSummary'] as $stage) {
            $stageById[$stage['id']] = $stage;
        }
        self::assertSame(1, $stageById[1]['count']);
        self::assertSame(10000.0, $stageById[1]['amount']);
        self::assertSame(1, $stageById[2]['count']);
        self::assertSame(0, $stageById[3]['count']);
        self::assertSame(1, $stageById[4]['count']);
        self::assertSame(2, $stageById[5]['count']);
        self::assertSame(35000.0, $stageById[5]['amount']);
        self::assertSame(1, $stageById[6]['count']);

        self::assertSame([
            ['source' => 'Site web', 'count' => 3, 'amount' => 45000.0],
            ['source' => 'LinkedIn', 'count' => 2, 'amount' => 8000.0],
            ['source' => 'Recommandation', 'count' => 1, 'amount' => 7000.0],
        ], $data['bySource']);

        self::assertCount(1, $data['trend']);
        self::assertSame(6, $data['trend'][0]['leads']);
        self::assertSame(2, $data['trend'][0]['won']);

        self::assertSame([['reason' => 'Budget insuffisant', 'count' => 1]], $data['lostReasons']);

        self::assertCount(6, $data['recentLeads']);

        self::assertCount(2, $data['leaderboard']);
        $first = $data['leaderboard'][0];
        self::assertSame('Amina CRM', $first['name']);
        self::assertSame('Casablanca', $first['city']);
        self::assertTrue($first['isActive']);
        self::assertSame(3, $first['totalLeads']);
        self::assertSame(1, $first['activeCount']);
        self::assertSame(1, $first['wonCount']);
        self::assertEqualsWithDelta(20000.0, $first['wonAmount'], 0.001);
        self::assertEqualsWithDelta(1 / 3 * 100, $first['conversion'], 0.001);

        $second = $data['leaderboard'][1];
        self::assertSame('Bilal CRM', $second['name']);
        self::assertSame(2, $second['totalLeads']);
        self::assertEqualsWithDelta(50.0, $second['conversion'], 0.001);
    }

    public function testCommercialOnlySeesOwnData(): void
    {
        $this->bootSchema();

        $this->createLead($this->commercialA, 1, 10000, 'Site web');
        $this->createLead($this->commercialA, 5, 20000, 'Site web');
        $this->createLead($this->commercialB, 5, 15000, 'LinkedIn');
        $this->entityManager->flush();

        $data = $this->provider()->getData($this->commercialA, '30d');

        self::assertSame(2, $data['kpis']['totalLeads']);
        self::assertSame(1, $data['kpis']['wonCount']);
        self::assertSame(1, $data['kpis']['activeCount']);
        self::assertSame([], $data['leaderboard']);
        self::assertCount(1, $data['bySource']);
        self::assertSame('Site web', $data['bySource'][0]['source']);
    }

    public function testPeriodFiltersLeadsByCreationDate(): void
    {
        $this->bootSchema();

        $this->createLead($this->commercialA, 1, 10000, 'Site web');
        $old = $this->createLead($this->commercialA, 1, 5000, 'Site web');
        $this->entityManager->flush();

        $oldDate = (new \DateTimeImmutable('-40 days'))->format('Y-m-d H:i:s');
        $this->entityManager->getConnection()->executeStatement(
            'UPDATE leads SET created_at = :date WHERE id = :id',
            ['date' => $oldDate, 'id' => $old->getId()],
        );
        $this->entityManager->clear();

        self::assertSame(1, $this->provider()->getData($this->admin, '7d')['kpis']['totalLeads']);
        self::assertSame(1, $this->provider()->getData($this->admin, '30d')['kpis']['totalLeads']);
        self::assertSame(2, $this->provider()->getData($this->admin, '90d')['kpis']['totalLeads']);
        self::assertSame(2, $this->provider()->getData($this->admin, 'all')['kpis']['totalLeads']);
    }

    // ------------------------------------------------------------------
    // Routes
    // ------------------------------------------------------------------
    public function testDashboardRoutesRequireAuthAndValidatePeriod(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $client->disableReboot();

        $client->request('GET', '/api/v1/dashboard/summary');
        self::assertResponseStatusCodeSame(401);

        $token = static::getContainer()->get(ApiTokenManager::class)->issuePair($this->admin)['accessToken'];
        $authorization = 'Bearer '.$token;

        $client->request('GET', '/api/v1/dashboard/summary?period=42d', server: ['HTTP_AUTHORIZATION' => $authorization]);
        self::assertResponseStatusCodeSame(422);

        $client->request('GET', '/api/v1/dashboard/summary?period=7d', server: ['HTTP_AUTHORIZATION' => $authorization]);
        self::assertResponseIsSuccessful();
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('kpis', $body);
        self::assertArrayHasKey('stageSummary', $body);
        self::assertArrayHasKey('recentLeads', $body);

        foreach (['by-source', 'by-user', 'trend', 'lost-reasons'] as $endpoint) {
            $client->request('GET', '/api/v1/dashboard/'.$endpoint.'?period=all', server: ['HTTP_AUTHORIZATION' => $authorization]);
            self::assertResponseIsSuccessful($endpoint);
        }
    }
}
