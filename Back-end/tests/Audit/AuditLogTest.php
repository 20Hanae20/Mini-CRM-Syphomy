<?php

namespace App\Tests\Audit;

use App\Audit\Enum\AuditAction;
use App\Audit\Enum\AuditEntityType;
use App\Audit\Service\AuditLogger;
use App\Auth\Service\ApiTokenManager;
use App\Entity\AuditLog;
use App\Entity\User;
use App\Shared\Contract\AuditLoggerInterface;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AuditLogTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $entityManager;
    private User $admin;
    private User $commercial;
    private string $adminToken;
    private string $commercialToken;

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

        $this->admin = $this->createUser('admin@audit.test', 'ROLE_ADMIN', 'Admin', 'Principal');
        $this->commercial = $this->createUser('commercial@audit.test', 'ROLE_COMMERCIAL', 'Amina', 'Bennani');
        $tokenManager = static::getContainer()->get(ApiTokenManager::class);
        $this->adminToken = $tokenManager->issuePair($this->admin)['accessToken'];
        $this->commercialToken = $tokenManager->issuePair($this->commercial)['accessToken'];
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

    public function testAuditLogsEndpointRequiresAdmin(): void
    {
        $this->client->request('GET', '/api/v1/audit-logs');
        self::assertResponseStatusCodeSame(401);

        $this->request('GET', '/api/v1/audit-logs', $this->commercialToken);
        self::assertResponseStatusCodeSame(403);
    }

    public function testUserCreationAppearsInAuditWithFrontendActionCode(): void
    {
        $this->request('POST', '/api/v1/users', $this->adminToken, [
            'firstName' => 'Salma',
            'lastName' => 'El Idrissi',
            'email' => 'salma@audit.test',
            'password' => 'Password123',
            'role' => 'ROLE_COMMERCIAL',
        ]);
        self::assertResponseIsSuccessful();
        $created = $this->responseJson();

        $this->request('GET', '/api/v1/audit-logs', $this->adminToken);
        self::assertResponseIsSuccessful();
        $logs = $this->responseJson();
        self::assertIsArray($logs);
        self::assertCount(1, $logs);

        $log = $logs[0];
        self::assertSame(AuditAction::CREATION_UTILISATEUR, $log['action']);
        self::assertSame(AuditEntityType::USER, $log['entityType']);
        self::assertSame((string) $created['id'], $log['entityId']);
        self::assertSame('Salma El Idrissi', $log['entityLabel']);
        self::assertSame((string) $this->admin->getId(), $log['actorId']);
        self::assertSame('Admin Principal', $log['actorName']);
        self::assertNull($log['before']);
        self::assertSame('salma@audit.test', $log['after']['email']);
        self::assertArrayHasKey('createdAt', $log);
        self::assertSame(
            ['id', 'actorId', 'actorName', 'action', 'entityType', 'entityId', 'entityLabel', 'before', 'after', 'createdAt'],
            array_keys($log),
        );
    }

    public function testLoggerRecordsBeforeAfterAndIp(): void
    {
        /** @var AuditLoggerInterface $logger */
        $logger = static::getContainer()->get(AuditLoggerInterface::class);
        self::assertInstanceOf(AuditLogger::class, $logger);

        $logger->log(AuditAction::MODIFICATION_LEAD, [
            'actor' => $this->admin,
            'entityType' => 'Lead',
            'entityId' => 42,
            'before' => ['assigneeId' => null],
            'after' => ['assigneeId' => (string) $this->commercial->getId()],
            'ip' => '203.0.113.7',
        ]);

        $stored = $this->entityManager->getRepository(AuditLog::class)->findOneBy(['entityId' => 42]);
        self::assertInstanceOf(AuditLog::class, $stored);
        self::assertSame('203.0.113.7', json_decode((string) $stored->getBeforeValue(), true)['_ip']);

        $this->request('GET', '/api/v1/audit-logs', $this->adminToken);
        self::assertResponseIsSuccessful();
        $logs = $this->responseJson();
        self::assertCount(1, $logs);
        self::assertSame(AuditAction::MODIFICATION_LEAD, $logs[0]['action']);
        self::assertSame(AuditEntityType::LEAD, $logs[0]['entityType']);
        self::assertSame(['assigneeId' => null], $logs[0]['before']);
        self::assertSame(['assigneeId' => (string) $this->commercial->getId()], $logs[0]['after']);
        self::assertArrayNotHasKey('_ip', $logs[0]['before']);
    }

    public function testFiltersByEntityTypeAndSearchAndOrdersNewestFirst(): void
    {
        /** @var AuditLoggerInterface $logger */
        $logger = static::getContainer()->get(AuditLoggerInterface::class);
        $logger->log(AuditAction::CREATION_LEAD, [
            'actor' => $this->admin,
            'entityType' => 'Lead',
            'entityId' => 10,
            'after' => ['company' => 'Casa Fintech', 'firstName' => 'Youssef', 'lastName' => 'Amrani'],
        ]);
        $logger->log(AuditAction::DESACTIVATION_UTILISATEUR, [
            'actor' => $this->commercial,
            'entityType' => 'User',
            'entityId' => 20,
            'before' => ['isActive' => true, 'firstName' => 'Karim', 'lastName' => 'Bennani'],
            'after' => ['isActive' => false, 'firstName' => 'Karim', 'lastName' => 'Bennani'],
        ]);

        $this->request('GET', '/api/v1/audit-logs', $this->adminToken);
        self::assertResponseIsSuccessful();
        $all = $this->responseJson();
        self::assertCount(2, $all);
        self::assertSame(AuditAction::DESACTIVATION_UTILISATEUR, $all[0]['action']);
        self::assertSame(AuditAction::CREATION_LEAD, $all[1]['action']);
        self::assertGreaterThanOrEqual($all[1]['createdAt'], $all[0]['createdAt']);

        $this->request('GET', '/api/v1/audit-logs?entityType=LEAD', $this->adminToken);
        self::assertResponseIsSuccessful();
        $leads = $this->responseJson();
        self::assertCount(1, $leads);
        self::assertSame(AuditEntityType::LEAD, $leads[0]['entityType']);
        self::assertSame('Casa Fintech', $leads[0]['entityLabel']);

        $this->request('GET', '/api/v1/audit-logs?entityType=USER', $this->adminToken);
        self::assertResponseIsSuccessful();
        $users = $this->responseJson();
        self::assertCount(1, $users);
        self::assertSame('Karim Bennani', $users[0]['entityLabel']);

        $this->request('GET', '/api/v1/audit-logs?search=fintech', $this->adminToken);
        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->responseJson());

        $this->request('GET', '/api/v1/audit-logs?search=Admin%20Principal', $this->adminToken);
        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->responseJson());

        $this->request('GET', '/api/v1/audit-logs?search=nonexistent', $this->adminToken);
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->responseJson());
    }

    private function isMySql(): bool
    {
        return $this->entityManager->getConnection()->getDatabasePlatform() instanceof MySQLPlatform;
    }

    private function assertDedicatedTestDatabase(): void
    {
        $database = $this->entityManager->getConnection()->getDatabase();
        self::assertSame('yallead_test', $database);
    }

    private function resetSchema(): void
    {
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    private function clearMySqlApplicationData(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($connection->createSchemaManager()->listTableNames() as $table) {
            $connection->executeStatement('DELETE FROM `'.$table.'`');
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
    }

    private function createUser(
        string $email,
        string $role,
        string $firstName,
        string $lastName,
    ): User {
        $user = (new User())
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setEmail($email)
            ->setRole($role)
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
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
        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
