<?php

namespace App\Tests\Assignment;

use App\Auth\Service\ApiTokenManager;
use App\Entity\Assignment;
use App\Entity\AuditLog;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\User;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class AssignmentHistoryTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private $client;
    private User $admin;
    private User $commercialA;
    private User $commercialB;
    private string $adminToken;

    protected function setUp(): void
    {
        static::ensureKernelShutdown();
        parent::setUp();
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        if ($this->isMySql()) {
            $this->assertDedicatedTestDatabase();
            $this->resetSchema();
            $this->clearMySqlApplicationData();
            $this->entityManager->clear();
            $this->entityManager->getConnection()->beginTransaction();
        } else {
            $this->resetSchema();
        }

        $this->admin = $this->createUser('admin@users.test', 'ROLE_ADMIN');
        $this->commercialA = $this->createUser('a@users.test', 'ROLE_COMMERCIAL');
        $this->commercialB = $this->createUser('b@users.test', 'ROLE_COMMERCIAL');
        $tokenManager = static::getContainer()->get(ApiTokenManager::class);
        $this->adminToken = $tokenManager->issuePair($this->admin)['accessToken'];
    }

    protected function tearDown(): void
    {
        if ($this->isMySql()) {
            $connection = $this->entityManager->getConnection();
            if ($connection->getTransactionNestingLevel() > 0) {
                $connection->rollBack();
            } else {
                $this->clearMySqlApplicationData();
            }
            $this->entityManager->clear();
        }
        static::ensureKernelShutdown();
        parent::tearDown();
    }

    public function testAssignmentHistoryEndpointReturnsRows(): void
    {
        $stage1 = $this->createStage('Position 1', 1);
        $lead = $this->createLead(null, $stage1);

        $this->request('PUT', '/api/v1/leads/'.$lead->getId().'/assignee', $this->adminToken, [
            'assigneeId' => (string) $this->commercialA->getId(),
        ]);
        self::assertResponseIsSuccessful();

        $this->request('GET', '/api/v1/leads/'.$lead->getId().'/assignments', $this->adminToken);

        self::assertResponseIsSuccessful();
        $data = $this->responseJson();
        self::assertIsArray($data);
        self::assertCount(1, $data);
        self::assertSame((string) $lead->getId(), $data[0]['leadId']);
        self::assertSame('MANUAL', $data[0]['mode']);
        self::assertSame((string) $this->commercialA->getId(), $data[0]['toUserId']);
    }

    public function testAssignmentHistoryIncludesAutoAssignment(): void
    {
        $stage1 = $this->createStage('Position 1', 1);
        $lead1 = $this->createLead(null, $stage1);
        $lead2 = $this->createLead(null, $stage1);

        $this->request('POST', '/api/v1/leads/bulk-assign', $this->adminToken, [
            'leadIds' => [(string) $lead1->getId(), (string) $lead2->getId()],
            'mode' => 'ROUND_ROBIN',
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame(['assignedCount' => 2], $this->responseJson());

        foreach ([$lead1, $lead2] as $lead) {
            $this->request('GET', '/api/v1/leads/'.$lead->getId().'/assignments', $this->adminToken);
            self::assertResponseIsSuccessful();
            $data = $this->responseJson();
            self::assertCount(1, $data);
            self::assertSame('ROUND_ROBIN', $data[0]['mode']);
        }
    }

    public function testAssignPendingCommandAssignsUnassignedLeadsAndLogsHistory(): void
    {
        $stage1 = $this->createStage('Position 1', 1);
        $lead = $this->createLead(null, $stage1);

        $this->runAssignPendingCommand();

        $fresh = $this->entityManager->getRepository(Lead::class)->find($lead->getId());
        self::assertNotNull($fresh);
        self::assertNotNull($fresh->getAssignedTo());

        $assignments = $this->entityManager->getRepository(Assignment::class)->findBy(['lead' => $lead]);
        self::assertCount(1, $assignments);
        self::assertSame('ROUND_ROBIN', $assignments[0]->getReason());
        self::assertSame((string) $this->commercialA->getId(), (string) $assignments[0]->getAssignee()?->getId());
        self::assertSame(1, $this->entityManager->getRepository(AuditLog::class)->count(['action' => 'LEAD_ASSIGNED']));
    }

    public function testCommandDoesNothingInManualMode(): void
    {
        $stage1 = $this->createStage('Position 1', 1);
        $lead = $this->createLead(null, $stage1);

        $this->request('PUT', '/api/v1/settings/assignment', $this->adminToken, ['mode' => 'MANUAL']);
        self::assertResponseIsSuccessful();

        $this->runAssignPendingCommand();

        $fresh = $this->entityManager->getRepository(Lead::class)->find($lead->getId());
        self::assertNull($fresh->getAssignedTo());
        self::assertSame(0, $this->entityManager->getRepository(Assignment::class)->count(['lead' => $lead]));
    }

    private function runAssignPendingCommand(): void
    {
        $kernel = static::getContainer()->get('kernel');
        $application = new Application($kernel);
        $tester = new CommandTester($application->find('app:leads:assign-pending'));
        $tester->execute([]);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
    }

    private function resetSchema(): void
    {
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    private function isMySql(): bool
    {
        return $this->entityManager->getConnection()->getDatabasePlatform() instanceof MySQLPlatform;
    }

    private function assertDedicatedTestDatabase(): void
    {
        $connection = $this->entityManager->getConnection();
        $params = $connection->getParams();
        $database = $params['dbname'] ?? null;

        self::assertSame('yallead_test', $database, 'AssignmentEngineTest may only run against the dedicated test database.');
    }

    private function clearMySqlApplicationData(): void
    {
        $connection = $this->entityManager->getConnection();
        $tables = [
            'import_error',
            'audit_log',
            'assignment',
            'assignment_settings',
            'notification',
            'interaction',
            'stage_history',
            'task',
            'password_reset_token',
            'refresh_token',
            'import_batch',
            'leads',
            'users',
            'pipeline_stages',
            'app_settings',
        ];

        $connection->beginTransaction();
        try {
            foreach ($tables as $table) {
                $connection->executeStatement('DELETE FROM '.$connection->getDatabasePlatform()->quoteSingleIdentifier($table));
            }
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    private function createUser(
        string $email,
        string $role,
        string $approvalStatus = 'ACTIVE',
        bool $isActive = true,
    ): User {
        $user = (new User())
            ->setFirstName('Test')
            ->setLastName('User')
            ->setEmail($email)
            ->setRole($role)
            ->setIsActive($isActive)
            ->setApprovalStatus($approvalStatus);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function createStage(string $name, int $position): PipelineStage
    {
        $stage = (new PipelineStage())->setName($name)->setPosition($position);
        $this->entityManager->persist($stage);
        $this->entityManager->flush();

        return $stage;
    }

    private function createLead(?User $owner, PipelineStage $stage): Lead
    {
        $lead = (new Lead())
            ->setFirstName('Lead')
            ->setLastName('Test')
            ->setStage($stage);
        if (null !== $owner) {
            $lead->setAssignedTo($owner);
        }
        $this->entityManager->persist($lead);
        $this->entityManager->flush();

        return $lead;
    }

    private function request(string $method, string $uri, string $token, ?array $payload = null): void
    {
        $server = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
        $content = null;
        if (null !== $payload) {
            $server['CONTENT_TYPE'] = 'application/json';
            $server['HTTP_CONTENT_TYPE'] = 'application/json';
            $content = json_encode($payload, JSON_THROW_ON_ERROR);
        }

        $this->client->request($method, $uri, [], [], $server, $content);
    }

    private function responseJson(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
