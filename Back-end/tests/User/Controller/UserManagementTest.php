<?php

namespace App\Tests\User\Controller;

use App\Auth\Service\ApiTokenManager;
use App\Entity\Assignment;
use App\Entity\AuditLog;
use App\Entity\ImportBatch;
use App\Entity\Interaction;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\StageHistory;
use App\Entity\Task;
use App\Entity\User;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UserManagementTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private $client;
    private User $admin;
    private User $commercial;
    private string $adminToken;
    private string $commercialToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        if ($this->isMySql()) {
            $this->assertA3MySqlDatabase();
            $this->clearMySqlApplicationData();
            $this->entityManager->clear();
        } else {
            $this->resetSchema();
        }

        $this->admin = $this->createUser('admin@users.test', 'ROLE_ADMIN');
        $this->commercial = $this->createUser('commercial@users.test', 'ROLE_COMMERCIAL');
        $tokenManager = static::getContainer()->get(ApiTokenManager::class);
        $this->adminToken = $tokenManager->issuePair($this->admin)['accessToken'];
        $this->commercialToken = $tokenManager->issuePair($this->commercial)['accessToken'];
    }

    protected function tearDown(): void
    {
        if ($this->isMySql()) {
            $this->assertA3MySqlDatabase();
            $this->clearMySqlApplicationData();
            $this->entityManager->clear();
        } else {
            $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
            (new SchemaTool($this->entityManager))->dropSchema($metadata);
        }
        parent::tearDown();
    }

    public function testAdminCanManageUsersCountLeadsAndRecordAuditHistory(): void
    {
        $this->request('POST', '/api/v1/users', $this->adminToken, [
            'firstName' => 'Amina',
            'lastName' => 'Test',
            'email' => 'amina@users.test',
            'password' => 'Password123',
            'role' => 'ROLE_COMMERCIAL',
            'phone' => '0600000000',
            'city' => 'Rabat',
        ]);
        self::assertResponseStatusCodeSame(201);
        $created = $this->responseJson();
        self::assertSame('Amina', $created['firstName']);
        self::assertSame('ROLE_COMMERCIAL', $created['role']);
        self::assertSame(0, $created['leadsCount']);

        $source = $this->entityManager->getRepository(User::class)->find((int) $created['id']);
        self::assertInstanceOf(User::class, $source);
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($passwordHasher->isPasswordValid($source, 'Password123'));

        $destination = $this->createUser('destination@users.test', 'ROLE_COMMERCIAL');
        $stage1 = $this->createStage('Position 1', 1);
        $stage4 = $this->createStage('Position 4', 4);
        $stage5 = $this->createStage('Position 5', 5);
        $this->createLead($source, $stage1);
        $this->createLead($source, $stage4);
        $this->createLead($source, $stage5);
        $this->createLead($source, $stage1, true);

        $this->request('GET', '/api/v1/users', $this->adminToken);
        self::assertResponseIsSuccessful();
        $list = $this->responseJson();
        $listedSource = $this->findListedUser($list['items'], (string) $source->getId());
        self::assertSame(3, $listedSource['leadsCount']);
        self::assertSame(2, $listedSource['activeLeadsCount']);

        $this->request('PATCH', '/api/v1/users/'.$source->getId(), $this->adminToken, [
            'firstName' => 'Amine',
            'city' => 'Casablanca',
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame('Amine', $this->responseJson()['firstName']);
        self::assertSame('Casablanca', $this->responseJson()['city']);

        $this->request('PATCH', '/api/v1/users/'.$source->getId().'/status', $this->adminToken, [
            'isActive' => false,
        ]);
        self::assertResponseIsSuccessful();
        self::assertFalse($this->responseJson()['isActive']);
        self::assertSame('DISABLED', $this->responseJson()['approvalStatus']);

        $this->request('PATCH', '/api/v1/users/'.$source->getId().'/status', $this->adminToken, [
            'isActive' => true,
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame('ACTIVE', $this->responseJson()['approvalStatus']);

        $this->request('POST', '/api/v1/users/'.$source->getId().'/reassign-leads', $this->adminToken, [
            'toUserId' => $destination->getId(),
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame(3, $this->responseJson()['reassignedCount']);
        self::assertSame(3, $this->entityManager->getRepository(Lead::class)->count(['assignedTo' => $destination]));
        self::assertSame(3, $this->entityManager->getRepository(Assignment::class)->count([
            'assignee' => $destination,
            'reason' => 'USER_REASSIGNMENT',
        ]));
        self::assertSame(3, $this->entityManager->getRepository(AuditLog::class)->count(['action' => 'LEAD_REASSIGNED']));

        $this->request('DELETE', '/api/v1/users/'.$source->getId(), $this->adminToken);
        self::assertResponseStatusCodeSame(204);
        self::assertNull($this->entityManager->getRepository(User::class)->find($source->getId()));

        $auditRepository = $this->entityManager->getRepository(AuditLog::class);
        self::assertSame(1, $auditRepository->count(['action' => 'USER_CREATED']));
        self::assertSame(1, $auditRepository->count(['action' => 'USER_LISTED']));
        self::assertSame(1, $auditRepository->count(['action' => 'USER_UPDATED']));
        self::assertSame(2, $auditRepository->count(['action' => 'USER_STATUS_UPDATED']));
        self::assertSame(1, $auditRepository->count(['action' => 'USER_LEADS_REASSIGNED']));
        self::assertSame(1, $auditRepository->count(['action' => 'USER_DELETED']));
    }

    public function testCreateRejectsWeakPasswordsAndDuplicateEmails(): void
    {
        $this->request('POST', '/api/v1/users', $this->adminToken, [
            'firstName' => 'Weak',
            'lastName' => 'Password',
            'email' => 'weak@users.test',
            'password' => 'password',
            'role' => 'ROLE_COMMERCIAL',
        ]);
        self::assertResponseStatusCodeSame(422);

        $this->request('POST', '/api/v1/users', $this->adminToken, [
            'firstName' => 'Duplicate',
            'lastName' => 'User',
            'email' => 'ADMIN@users.test',
            'password' => 'Password123',
            'role' => 'ROLE_COMMERCIAL',
        ]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame(0, $this->entityManager->getRepository(AuditLog::class)->count(['action' => 'USER_CREATED']));
    }

    public function testSelfDeactivationAndPendingRegistrationDeletionReturn422(): void
    {
        $this->request('PATCH', '/api/v1/users/'.$this->admin->getId().'/status', $this->adminToken, [
            'isActive' => false,
        ]);
        self::assertResponseStatusCodeSame(422);

        $pending = $this->createUser('pending@users.test', 'ROLE_COMMERCIAL', 'PENDING');
        $this->request('DELETE', '/api/v1/users/'.$pending->getId(), $this->adminToken);
        self::assertResponseStatusCodeSame(422);
        self::assertInstanceOf(User::class, $this->entityManager->getRepository(User::class)->find($pending->getId()));
    }

    public function testCommercialIsForbiddenFromEveryUserManagementAction(): void
    {
        $destination = $this->createUser('destination@users.test', 'ROLE_COMMERCIAL');
        $routes = [
            ['GET', '/api/v1/users', null],
            ['POST', '/api/v1/users', [
                'firstName' => 'Denied',
                'lastName' => 'User',
                'email' => 'denied@users.test',
                'password' => 'Password123',
                'role' => 'ROLE_COMMERCIAL',
            ]],
            ['PATCH', '/api/v1/users/'.$this->commercial->getId(), ['firstName' => 'Denied']],
            ['PATCH', '/api/v1/users/'.$this->commercial->getId().'/status', ['isActive' => false]],
            ['DELETE', '/api/v1/users/'.$this->commercial->getId(), null],
            ['POST', '/api/v1/users/'.$this->commercial->getId().'/reassign-leads', [
                'toUserId' => $destination->getId(),
            ]],
        ];

        foreach ($routes as [$method, $uri, $payload]) {
            $this->request($method, $uri, $this->commercialToken, $payload);
            self::assertResponseStatusCodeSame(403, sprintf('%s %s should be forbidden.', $method, $uri));
        }
    }

    public function testReassignmentRequiresAnActiveCommercialTarget(): void
    {
        $inactive = $this->createUser('inactive@users.test', 'ROLE_COMMERCIAL', 'ACTIVE', false);
        $this->request('POST', '/api/v1/users/'.$this->commercial->getId().'/reassign-leads', $this->adminToken, [
            'toUserId' => $inactive->getId(),
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testDeletePreservesAssignmentAndAuditHistoryWhenUserIsAssignee(): void
    {
        $target = $this->createUser('delete-assignee@users.test', 'ROLE_COMMERCIAL');
        $stage = $this->createStage('Delete assignee stage', 1);
        $lead = $this->createLead($target, $stage);
        $assignment = (new Assignment())
            ->setLead($lead)
            ->setAssignee($target)
            ->setAssignedBy($this->admin)
            ->setReason('TEST_ASSIGNEE_HISTORY');
        $historicalAudit = (new AuditLog())
            ->setActor($target)
            ->setAction('A3_HISTORY_PRESERVED')
            ->setEntityType('User')
            ->setEntityId($target->getId());
        $this->entityManager->persist($assignment);
        $this->entityManager->persist($historicalAudit);
        $this->entityManager->flush();
        $assignmentId = $assignment->getId();
        $adminId = $this->admin->getId();
        $targetId = $target->getId();

        $this->request('DELETE', '/api/v1/users/'.$targetId, $this->adminToken);

        self::assertResponseStatusCodeSame(204);
        $targetCount = (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM users WHERE id = ?',
            [$targetId],
        );
        self::assertSame(0, $targetCount);
        self::assertSame(1, $this->entityManager->getRepository(AuditLog::class)->count(['action' => 'A3_HISTORY_PRESERVED']));
        self::assertSame(1, $this->entityManager->getRepository(AuditLog::class)->count(['action' => 'USER_DELETED']));

        $this->entityManager->clear();
        $preservedAssignment = $this->entityManager->getRepository(Assignment::class)->find($assignmentId);
        self::assertInstanceOf(Assignment::class, $preservedAssignment);
        self::assertSame('TEST_ASSIGNEE_HISTORY', $preservedAssignment->getReason());
        self::assertNull($preservedAssignment->getAssignee());
        self::assertSame($adminId, $preservedAssignment->getAssignedBy()?->getId());
        self::assertSame(1, (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM audit_log WHERE action = ?',
            ['A3_HISTORY_PRESERVED'],
        ));
        self::assertSame('A3_HISTORY_PRESERVED', $this->entityManager->getConnection()->fetchOne(
            'SELECT action FROM audit_log WHERE action = ?',
            ['A3_HISTORY_PRESERVED'],
        ));
        self::assertNull($this->entityManager->getConnection()->fetchOne(
            'SELECT actor_id FROM audit_log WHERE action = ?',
            ['A3_HISTORY_PRESERVED'],
        ));
    }

    public function testDeletePreservesAssignmentHistoryWhenUserIsAssignedBy(): void
    {
        $target = $this->createUser('delete-assigned-by@users.test', 'ROLE_ADMIN');
        $destination = $this->createUser('delete-assigned-by-destination@users.test', 'ROLE_COMMERCIAL');
        $stage = $this->createStage('Delete assigned-by stage', 1);
        $lead = $this->createLead($destination, $stage);
        $assignment = (new Assignment())
            ->setLead($lead)
            ->setAssignee($destination)
            ->setAssignedBy($target)
            ->setReason('TEST_ASSIGNED_BY_HISTORY');
        $this->entityManager->persist($assignment);
        $this->entityManager->flush();
        $assignmentId = $assignment->getId();
        $leadId = $lead->getId();
        $historicalAudit = (new AuditLog())
            ->setActor($target)
            ->setAction('A3_ASSIGNED_BY_HISTORY_PRESERVED')
            ->setEntityType('User')
            ->setEntityId($target->getId());
        $this->entityManager->persist($historicalAudit);
        $this->entityManager->flush();
        $targetId = $target->getId();

        $this->request('DELETE', '/api/v1/users/'.$targetId, $this->adminToken);

        self::assertResponseStatusCodeSame(204);
        $targetCount = (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM users WHERE id = ?',
            [$targetId],
        );
        self::assertSame(0, $targetCount);

        $this->entityManager->clear();
        $preservedAssignment = $this->entityManager->getRepository(Assignment::class)->find($assignmentId);
        self::assertInstanceOf(Assignment::class, $preservedAssignment);
        self::assertSame('TEST_ASSIGNED_BY_HISTORY', $preservedAssignment->getReason());
        self::assertNull($preservedAssignment->getAssignedBy());
        self::assertNotNull($preservedAssignment->getAssignee());
        self::assertInstanceOf(Lead::class, $this->entityManager->getRepository(Lead::class)->find($leadId));
        self::assertSame(1, (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM audit_log WHERE action = ?',
            ['A3_ASSIGNED_BY_HISTORY_PRESERVED'],
        ));
        self::assertNull($this->entityManager->getConnection()->fetchOne(
            'SELECT actor_id FROM audit_log WHERE action = ?',
            ['A3_ASSIGNED_BY_HISTORY_PRESERVED'],
        ));
        self::assertSame(1, $this->entityManager->getRepository(AuditLog::class)->count(['action' => 'USER_DELETED']));
    }

    public function testDeleteHandlesTaskInteractionImportBatchAndStageHistoryReferences(): void
    {
        $target = $this->createUser('delete-history@users.test', 'ROLE_COMMERCIAL');
        $stage = $this->createStage('Delete history stage', 1);
        $lead = $this->createLead($target, $stage);

        $task = (new Task())
            ->setLead($lead)
            ->setAssignee($target)
            ->setTitle('Delete history task');
        $interaction = (new Interaction())
            ->setLead($lead)
            ->setCreatedBy($target)
            ->setType('NOTE')
            ->setDirection('INTERNAL')
            ->setContent('Delete history interaction');
        $importBatch = (new ImportBatch())
            ->setFileName('delete-history.csv')
            ->setCreatedBy($target)
            ->setStatus('COMPLETED');
        $stageHistory = (new StageHistory())
            ->setLead($lead)
            ->setToStage($stage)
            ->setChangedBy($target);
        $historicalAudit = (new AuditLog())
            ->setActor($target)
            ->setAction('A3_DELETE_HISTORY_PRESERVED')
            ->setEntityType('User')
            ->setEntityId($target->getId());

        $this->entityManager->persist($task);
        $this->entityManager->persist($interaction);
        $this->entityManager->persist($importBatch);
        $this->entityManager->persist($stageHistory);
        $this->entityManager->persist($historicalAudit);
        $this->entityManager->flush();
        $taskId = $task->getId();
        $interactionId = $interaction->getId();
        $stageHistoryId = $stageHistory->getId();
        $leadId = $lead->getId();
        $targetId = $target->getId();

        $this->request('DELETE', '/api/v1/users/'.$targetId, $this->adminToken);

        self::assertResponseStatusCodeSame(204);
        $targetCount = (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM users WHERE id = ?',
            [$targetId],
        );
        self::assertSame(0, $targetCount);

        $this->entityManager->clear();
        $preservedTask = $this->entityManager->getRepository(Task::class)->find($taskId);
        self::assertInstanceOf(Task::class, $preservedTask);
        self::assertSame($taskId, $preservedTask->getId());
        self::assertNull($preservedTask->getAssignee());

        $preservedInteraction = $this->entityManager->getRepository(Interaction::class)->find($interactionId);
        self::assertInstanceOf(Interaction::class, $preservedInteraction);
        self::assertSame($interactionId, $preservedInteraction->getId());
        self::assertNull($preservedInteraction->getCreatedBy());

        $preservedStageHistory = $this->entityManager->getRepository(StageHistory::class)->find($stageHistoryId);
        self::assertInstanceOf(StageHistory::class, $preservedStageHistory);
        self::assertSame($stageHistoryId, $preservedStageHistory->getId());
        self::assertNull($preservedStageHistory->getChangedBy());

        self::assertSame(1, (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM import_batch WHERE file_name = ?',
            ['delete-history.csv'],
        ));
        self::assertNull($this->entityManager->getConnection()->fetchOne(
            'SELECT created_by_id FROM import_batch WHERE file_name = ?',
            ['delete-history.csv'],
        ));
        self::assertInstanceOf(Lead::class, $this->entityManager->getRepository(Lead::class)->find($leadId));
        self::assertNull($this->entityManager->getConnection()->fetchOne(
            'SELECT assigned_to_id FROM leads WHERE id = ?',
            [$leadId],
        ));
        self::assertSame(1, (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM audit_log WHERE action = ?',
            ['A3_DELETE_HISTORY_PRESERVED'],
        ));
        self::assertNull($this->entityManager->getConnection()->fetchOne(
            'SELECT actor_id FROM audit_log WHERE action = ?',
            ['A3_DELETE_HISTORY_PRESERVED'],
        ));
        self::assertSame(1, $this->entityManager->getRepository(AuditLog::class)->count(['action' => 'USER_DELETED']));
    }

    private function resetSchema(): void
    {
        if ($this->isMySql()) {
            throw new \LogicException('SchemaTool drop/create is forbidden for MySQL tests.');
        }

        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    private function isMySql(): bool
    {
        return $this->entityManager->getConnection()->getDatabasePlatform() instanceof MySQLPlatform;
    }

    private function assertA3MySqlDatabase(): void
    {
        $connection = $this->entityManager->getConnection();
        $params = $connection->getParams();
        $database = $params['dbname'] ?? null;
        $host = $params['host'] ?? null;

        self::assertSame('yallead_a3_test', $database);
        self::assertSame('mysql-test', $host);

        $identity = $connection->fetchAssociative(
            'SELECT DATABASE() AS database_name, @@hostname AS mysql_hostname',
        );
        self::assertSame('yallead_a3_test', $identity['database_name'] ?? null);
        self::assertSame('a3-mysql-test-db', $identity['mysql_hostname'] ?? null);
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

    private function createLead(User $owner, PipelineStage $stage, bool $deleted = false): Lead
    {
        $lead = (new Lead())
            ->setFirstName('Lead')
            ->setLastName('Test')
            ->setStage($stage)
            ->setAssignedTo($owner);
        if ($deleted) {
            $lead->setDeletedAt(new \DateTimeImmutable());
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

    private function findListedUser(array $items, string $id): array
    {
        foreach ($items as $item) {
            if ($id === $item['id']) {
                return $item;
            }
        }

        self::fail(sprintf('User %s was not present in the list response.', $id));
    }
}
