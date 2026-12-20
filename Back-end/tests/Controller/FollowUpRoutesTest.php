<?php

namespace App\Tests\Controller;

use App\Entity\Interaction;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class FollowUpRoutesTest extends WebTestCase
{
    private const PASSWORD = 'Password123';

    private function bootSchema(): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    private function dropSchema(): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
    }

    protected function tearDown(): void
    {
        try {
            $this->dropSchema();
        } catch (\Throwable) {
            // Schema may not exist; leave the database as-is.
        }
        parent::tearDown();
    }

    private function createUser(string $email, string $role): User
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = (new User())
            ->setFirstName('Test')
            ->setLastName('User')
            ->setEmail($email)
            ->setRole($role)
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $user->setPasswordHash($passwordHasher->hashPassword($user, self::PASSWORD));

        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }

    private function createStage(string $name, int $position): PipelineStage
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();

        $stage = (new PipelineStage())
            ->setName($name)
            ->setPosition($position)
            ->setIsActive(true);
        $entityManager->persist($stage);
        $entityManager->flush();

        return $stage;
    }

    private function login($client, string $email): string
    {
        $client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => $email, 'password' => self::PASSWORD])
        );

        self::assertResponseStatusCodeSame(200);

        $payload = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('accessToken', $payload);

        return $payload['accessToken'];
    }

    private function freshEntityManager(): \Doctrine\ORM\EntityManagerInterface
    {
        return static::getContainer()->get('doctrine')->getManager();
    }

    public function testRelancesPageRendersTwigTemplate(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        try {
            $assignee = (new User())
                ->setFirstName('Hanae')
                ->setLastName('Test')
                ->setEmail('hanae.test@example.test')
                ->setPasswordHash('test-hash');
            $overdueTask = (new Task())
                ->setAssignee($assignee)
                ->setTitle('Relancer le prospect')
                ->setDueAt(new \DateTimeImmutable('-2 days'));
            $futureTask = (new Task())
                ->setAssignee($assignee)
                ->setTitle('Appeler demain')
                ->setDueAt(new \DateTimeImmutable('+2 days'));
            $completedTask = (new Task())
                ->setAssignee($assignee)
                ->setTitle('Relance terminée')
                ->setDueAt(new \DateTimeImmutable('-3 days'))
                ->setStatus('DONE')
                ->setCompletedAt(new \DateTimeImmutable('-1 day'));
            $entityManager->persist($assignee);
            $entityManager->persist($overdueTask);
            $entityManager->persist($futureTask);
            $entityManager->persist($completedTask);
            $entityManager->flush();

            $client->request('GET', '/demo/relances');

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('h1', 'Relances');
            self::assertSelectorTextContains('p.text-secondary', 'Bonjour Hanae');
            self::assertSelectorExists('nav a[href="/demo/comptes"]');
            self::assertSelectorExists('nav a[href="/demo/leads"]');
            self::assertSelectorExists('nav a[href="/demo/relances"].active');
            self::assertSelectorTextContains('tbody', 'Relancer le prospect');
            self::assertSelectorTextContains('tbody', 'En retard');
            self::assertSelectorTextContains('tbody', 'Appeler demain');
            self::assertSelectorTextContains('tbody', 'Relance terminée');
            self::assertSelectorCount(1, 'tr.table-danger');
        } finally {
            $entityManager->clear();
            $schemaTool->dropSchema($metadata);
        }
    }

    public function testFollowUpsReturnsRealDataWithProperStructure(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.fu@crm.test', 'ROLE_COMMERCIAL');
        $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);

        $lead = (new Lead())
            ->setFirstName('Mehdi')
            ->setLastName('Berrada')
            ->setEmail('mehdi.berrada@crm.test')
            ->setCompany('Atlas Digital Studio')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($this->freshEntityManager()->getRepository(PipelineStage::class)->find(1))
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();
        $leadId = $lead->getId();

        $interaction = (new Interaction())
            ->setLead($lead)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel de suivi')
            ->setOccurredAt(new \DateTimeImmutable('-2 days'))
            ->setCreatedBy($commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('yesterday'))
            ->setFollowUpNote('Relancer pour devis');
        $em->persist($interaction);
        $em->flush();
        $interactionId = $interaction->getId();

        $token = $this->login($client, $commercial->getEmail());

        $client->request(
            'GET',
            '/api/v1/follow-ups',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$token]
        );

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['followUps', 'tasks', 'leads'], array_keys($data));

        self::assertCount(1, $data['followUps']);
        $followUp = $data['followUps'][0];
        self::assertSame((string) $interactionId, $followUp['id']);
        self::assertSame((string) $interactionId, $followUp['interactionId']);
        self::assertSame((string) $leadId, $followUp['leadId']);
        self::assertSame((string) $commercial->getId(), $followUp['userId']);
        self::assertSame('Relancer pour devis', $followUp['note']);
        self::assertSame('PENDING', $followUp['status']);
        self::assertSame('OVERDUE', $followUp['bucket']);
        self::assertSame('Atlas Digital Studio', $followUp['leadCompany']);
        self::assertSame('Mehdi Berrada', $followUp['leadContact']);
        self::assertSame('Test User', $followUp['ownerName']);
        self::assertNotEmpty($followUp['dueAt']);
        self::assertNull($followUp['completedAt']);

        // Leads for selector
        self::assertCount(1, $data['leads']);
        self::assertSame((string) $leadId, $data['leads'][0]['id']);
        self::assertSame('Atlas Digital Studio', $data['leads'][0]['company']);
    }

    public function testFollowUpDueYesterdayIsOverdueT12(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.t12@crm.test', 'ROLE_COMMERCIAL');
        $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);

        $lead = (new Lead())
            ->setFirstName('Youssef')
            ->setLastName('Bennani')
            ->setEmail('youssef.bennani@crm.test')
            ->setCompany('Bennani Consulting')
            ->setCity('Rabat')
            ->setCountry('Maroc')
            ->setSource('LinkedIn')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($this->freshEntityManager()->getRepository(PipelineStage::class)->find(1))
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();

        // A follow-up due yesterday (overdue)
        $interaction = (new Interaction())
            ->setLead($lead)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel de relance')
            ->setOccurredAt(new \DateTimeImmutable('-3 days'))
            ->setCreatedBy($commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('yesterday'))
            ->setFollowUpNote('Relancer urgently');
        $em->persist($interaction);
        $em->flush();

        $token = $this->login($client, $commercial->getEmail());

        $client->request(
            'GET',
            '/api/v1/follow-ups',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$token]
        );

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertCount(1, $data['followUps']);
        self::assertSame('OVERDUE', $data['followUps'][0]['bucket']);
        self::assertSame('PENDING', $data['followUps'][0]['status']);
    }

    public function testFollowUpBucketsTodayUpcomingDone(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.bucket@crm.test', 'ROLE_COMMERCIAL');
        $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);

        $stageRepo = $this->freshEntityManager()->getRepository(PipelineStage::class);

        // Today follow-up
        $leadToday = (new Lead())
            ->setFirstName('Today')
            ->setLastName('Lead')
            ->setEmail('today@crm.test')
            ->setCompany('Today Co')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($stageRepo->find(1))
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($leadToday);
        $em->flush();

        $interactionToday = (new Interaction())
            ->setLead($leadToday)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel aujourd hui')
            ->setOccurredAt(new \DateTimeImmutable())
            ->setCreatedBy($commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('today', new \DateTimeZone('Africa/Casablanca')))
            ->setFollowUpNote('Relance aujourd hui');
        $em->persist($interactionToday);

        // Upcoming follow-up
        $leadUpcoming = (new Lead())
            ->setFirstName('Upcoming')
            ->setLastName('Lead')
            ->setEmail('upcoming@crm.test')
            ->setCompany('Upcoming Co')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($stageRepo->find(1))
            ->setAssignedTo($commercial);
        $em->persist($leadUpcoming);
        $em->flush();

        $interactionUpcoming = (new Interaction())
            ->setLead($leadUpcoming)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel futur')
            ->setOccurredAt(new \DateTimeImmutable())
            ->setCreatedBy($commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('+10 days'))
            ->setFollowUpNote('Relance future');
        $em->persist($interactionUpcoming);

        // Overdue follow-up
        $leadOverdue = (new Lead())
            ->setFirstName('Overdue')
            ->setLastName('Lead')
            ->setEmail('overdue@crm.test')
            ->setCompany('Overdue Co')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($stageRepo->find(1))
            ->setAssignedTo($commercial);
        $em->persist($leadOverdue);
        $em->flush();

        $interactionOverdue = (new Interaction())
            ->setLead($leadOverdue)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel en retard')
            ->setOccurredAt(new \DateTimeImmutable('-5 days'))
            ->setCreatedBy($commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('-2 days'))
            ->setFollowUpNote('Relance en retard');
        $em->persist($interactionOverdue);

        // Done follow-up
        $leadDone = (new Lead())
            ->setFirstName('Done')
            ->setLastName('Lead')
            ->setEmail('done@crm.test')
            ->setCompany('Done Co')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($stageRepo->find(1))
            ->setAssignedTo($commercial);
        $em->persist($leadDone);
        $em->flush();

        $interactionDone = (new Interaction())
            ->setLead($leadDone)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel termin')
            ->setOccurredAt(new \DateTimeImmutable('-5 days'))
            ->setCreatedBy($commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('-1 day'))
            ->setFollowUpNote('Relance terminee')
            ->setFollowUpDone(true)
            ->setFollowUpCompletedAt(new \DateTimeImmutable('-1 hour'));
        $em->persist($interactionDone);
        $em->flush();

        $token = $this->login($client, $commercial->getEmail());

        $client->request(
            'GET',
            '/api/v1/follow-ups',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$token]
        );

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertCount(4, $data['followUps']);

        $buckets = array_column($data['followUps'], 'bucket');
        self::assertSame('TODAY', $data['followUps'][0]['bucket'] ?? null);
        self::assertContains('UPCOMING', $buckets);
        self::assertContains('DONE', $buckets);
        self::assertContains('OVERDUE', $buckets);

        // Verify DONE follow-up has completedAt
        $doneFollowUp = null;
        foreach ($data['followUps'] as $fu) {
            if ('DONE' === $fu['bucket']) {
                $doneFollowUp = $fu;
                break;
            }
        }
        self::assertNotNull($doneFollowUp);
        self::assertSame('DONE', $doneFollowUp['status']);
        self::assertNotNull($doneFollowUp['completedAt']);
    }

    public function testFollowUpUserFilteringCommercialSeesOnlyOwn(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $owner = $this->createUser('commercial.owner.fu@crm.test', 'ROLE_COMMERCIAL');
        $other = $this->createUser('commercial.other.fu@crm.test', 'ROLE_COMMERCIAL');
        $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);

        $stageRepo = $this->freshEntityManager()->getRepository(PipelineStage::class);

        // Lead owned by $owner
        $leadOwner = (new Lead())
            ->setFirstName('Owner')
            ->setLastName('Lead')
            ->setEmail('owner.lead@crm.test')
            ->setCompany('Owner Co')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($stageRepo->find(1))
            ->setAssignedTo($owner);
        $em = $this->freshEntityManager();
        $em->persist($leadOwner);
        $em->flush();
        $leadOwnerId = $leadOwner->getId();

        // Follow-up created by $owner
        $interactionOwner = (new Interaction())
            ->setLead($leadOwner)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel proprietaire')
            ->setOccurredAt(new \DateTimeImmutable())
            ->setCreatedBy($owner)
            ->setNextFollowUpAt(new \DateTimeImmutable('+2 days'))
            ->setFollowUpNote('Relance proprietaire');
        $em->persist($interactionOwner);

        // Follow-up created by $other on a lead assigned to $owner (should NOT be visible to $owner)
        $leadOther = (new Lead())
            ->setFirstName('Other')
            ->setLastName('Lead')
            ->setEmail('other.lead@crm.test')
            ->setCompany('Other Co')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($stageRepo->find(1))
            ->setAssignedTo($owner);
        $em->persist($leadOther);
        $em->flush();

        $interactionOther = (new Interaction())
            ->setLead($leadOther)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel autre')
            ->setOccurredAt(new \DateTimeImmutable())
            ->setCreatedBy($other)
            ->setNextFollowUpAt(new \DateTimeImmutable('+2 days'))
            ->setFollowUpNote('Relance autre');
        $em->persist($interactionOther);
        $em->flush();

        $ownerToken = $this->login($client, $owner->getEmail());

        $client->request(
            'GET',
            '/api/v1/follow-ups',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$ownerToken]
        );

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        // $owner sees only their own follow-up (createdBy = $owner)
        self::assertCount(1, $data['followUps']);
        self::assertSame('Owner Co', $data['followUps'][0]['leadCompany']);
    }

    public function testPatchFollowUpMarkDone(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.patch@crm.test', 'ROLE_COMMERCIAL');
        $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);

        $lead = (new Lead())
            ->setFirstName('Patch')
            ->setLastName('Lead')
            ->setEmail('patch.lead@crm.test')
            ->setCompany('Patch Co')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($this->freshEntityManager()->getRepository(PipelineStage::class)->find(1))
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();

        $interaction = (new Interaction())
            ->setLead($lead)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel a relancer')
            ->setOccurredAt(new \DateTimeImmutable())
            ->setCreatedBy($commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('+2 days'))
            ->setFollowUpNote('Relance a faire');
        $em->persist($interaction);
        $em->flush();
        $interactionId = $interaction->getId();

        $token = $this->login($client, $commercial->getEmail());

        $client->request(
            'PATCH',
            '/api/v1/interactions/'.$interactionId.'/follow-up',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$token,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['status' => 'DONE'])
        );

        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($body['interaction']['followUpDone']);
        self::assertNotNull($body['interaction']['followUpCompletedAt']);
    }

    public function testPatchFollowUpChangeDueDate(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.due@crm.test', 'ROLE_COMMERCIAL');
        $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);

        $lead = (new Lead())
            ->setFirstName('Due')
            ->setLastName('Lead')
            ->setEmail('due.lead@crm.test')
            ->setCompany('Due Co')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($this->freshEntityManager()->getRepository(PipelineStage::class)->find(1))
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();

        $interaction = (new Interaction())
            ->setLead($lead)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel a relancer')
            ->setOccurredAt(new \DateTimeImmutable())
            ->setCreatedBy($commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('+2 days'))
            ->setFollowUpNote('Relance a faire');
        $em->persist($interaction);
        $em->flush();
        $interactionId = $interaction->getId();

        $token = $this->login($client, $commercial->getEmail());

        $client->request(
            'PATCH',
            '/api/v1/interactions/'.$interactionId.'/follow-up',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$token,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['dueAt' => '2026-12-25T10:00:00Z'])
        );

        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('2026-12-25T10:00:00Z', $body['interaction']['nextFollowUpAt']);
    }

    public function testCreateTask(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.task@crm.test', 'ROLE_COMMERCIAL');
        $this->createStage('Nouveau', 1);

        $lead = (new Lead())
            ->setFirstName('Task')
            ->setLastName('Lead')
            ->setEmail('task.lead@crm.test')
            ->setCompany('Task Co')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($this->freshEntityManager()->getRepository(PipelineStage::class)->find(1))
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();
        $leadId = $lead->getId();

        $token = $this->login($client, $commercial->getEmail());

        $client->request(
            'POST',
            '/api/v1/tasks',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$token,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode([
                'title' => 'Preparer devis',
                'leadId' => (string) $leadId,
                'dueAt' => '2026-12-20T10:00:00Z',
                'description' => 'Devis pour le client',
            ])
        );

        self::assertResponseStatusCodeSame(201);
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('task', $body);
        self::assertSame('Preparer devis', $body['task']['title']);
        self::assertSame((string) $leadId, $body['task']['leadId']);
        self::assertSame((string) $commercial->getId(), $body['task']['userId']);
        self::assertSame('TODO', $body['task']['status']);
    }

    public function testCommercialCannotCreateOrAttachTaskToAnotherCommercialsLead(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.task-owner@crm.test', 'ROLE_COMMERCIAL');
        $otherCommercial = $this->createUser('other.task-owner@crm.test', 'ROLE_COMMERCIAL');
        $stage = $this->createStage('Nouveau', 1);
        $entityManager = $this->freshEntityManager();
        $foreignLead = (new Lead())
            ->setFirstName('Private')
            ->setLastName('Lead')
            ->setCompany('Private Company')
            ->setStage($stage)
            ->setAssignedTo($otherCommercial);
        $task = (new Task())
            ->setAssignee($commercial)
            ->setTitle('Owned task')
            ->setDueAt(new \DateTimeImmutable('+2 days'));
        $entityManager->persist($foreignLead);
        $entityManager->persist($task);
        $entityManager->flush();

        $token = $this->login($client, $commercial->getEmail());
        $headers = [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'HTTP_CONTENT_TYPE' => 'application/json',
        ];

        $client->request(
            'POST',
            '/api/v1/tasks',
            [],
            [],
            $headers,
            json_encode(['title' => 'Private lead task', 'leadId' => (string) $foreignLead->getId()]),
        );
        self::assertResponseStatusCodeSame(403);

        $client->request(
            'PATCH',
            '/api/v1/tasks/'.$task->getId(),
            [],
            [],
            $headers,
            json_encode(['leadId' => (string) $foreignLead->getId()]),
        );
        self::assertResponseStatusCodeSame(403);
    }

    public function testFollowUpListHidesTasksAndInteractionsForAnotherCommercialsLead(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.foreign-followup@crm.test', 'ROLE_COMMERCIAL');
        $otherCommercial = $this->createUser('other.foreign-followup@crm.test', 'ROLE_COMMERCIAL');
        $stage = $this->createStage('Nouveau', 1);
        $entityManager = $this->freshEntityManager();
        $foreignLead = (new Lead())
            ->setFirstName('Private')
            ->setLastName('Lead')
            ->setCompany('Private Company')
            ->setStage($stage)
            ->setAssignedTo($otherCommercial);
        $task = (new Task())
            ->setAssignee($commercial)
            ->setTitle('Legacy foreign task')
            ->setLead($foreignLead)
            ->setDueAt(new \DateTimeImmutable('+2 days'));
        $interaction = (new Interaction())
            ->setLead($foreignLead)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Legacy foreign follow-up')
            ->setOccurredAt(new \DateTimeImmutable())
            ->setCreatedBy($commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('+2 days'))
            ->setFollowUpNote('Private follow-up');
        $entityManager->persist($foreignLead);
        $entityManager->persist($task);
        $entityManager->persist($interaction);
        $entityManager->flush();

        $token = $this->login($client, $commercial->getEmail());
        $client->request('GET', '/api/v1/follow-ups', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([], $data['followUps']);
        self::assertSame([], $data['tasks']);
        self::assertSame([], $data['leads']);
    }

    public function testPatchTaskTogglesTodoDone(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.toggle@crm.test', 'ROLE_COMMERCIAL');

        $task = (new Task())
            ->setAssignee($commercial)
            ->setTitle('Tache a basculer')
            ->setDueAt(new \DateTimeImmutable('+2 days'));
        $em = $this->freshEntityManager();
        $em->persist($task);
        $em->flush();
        $taskId = $task->getId();

        $token = $this->login($client, $commercial->getEmail());

        $client->request(
            'PATCH',
            '/api/v1/tasks/'.$taskId,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$token]
        );

        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('DONE', $body['task']['status']);
        self::assertNotNull($body['task']['completedAt']);

        // Toggle back
        $client->request(
            'PATCH',
            '/api/v1/tasks/'.$taskId,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$token]
        );

        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('TODO', $body['task']['status']);
        self::assertNull($body['task']['completedAt']);
    }

    public function testPatchTaskUpdatesFields(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.update@crm.test', 'ROLE_COMMERCIAL');

        $task = (new Task())
            ->setAssignee($commercial)
            ->setTitle('Titre original')
            ->setDueAt(new \DateTimeImmutable('+2 days'));
        $em = $this->freshEntityManager();
        $em->persist($task);
        $em->flush();
        $taskId = $task->getId();

        $token = $this->login($client, $commercial->getEmail());

        $client->request(
            'PATCH',
            '/api/v1/tasks/'.$taskId,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$token,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['title' => 'Titre modifie', 'dueAt' => '2026-12-30T14:00:00Z'])
        );

        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Titre modifie', $body['task']['title']);
        self::assertSame('2026-12-30T14:00:00Z', $body['task']['dueAt']);
    }

    public function testDeleteTask(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.delete@crm.test', 'ROLE_COMMERCIAL');

        $task = (new Task())
            ->setAssignee($commercial)
            ->setTitle('Tache a supprimer')
            ->setDueAt(new \DateTimeImmutable('+2 days'));
        $em = $this->freshEntityManager();
        $em->persist($task);
        $em->flush();
        $taskId = $task->getId();

        $token = $this->login($client, $commercial->getEmail());

        $client->request(
            'DELETE',
            '/api/v1/tasks/'.$taskId,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$token]
        );

        self::assertResponseStatusCodeSame(200);
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['deleted' => true], $body);

        // Task is soft-deleted and no longer listed
        $client->request(
            'GET',
            '/api/v1/follow-ups',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$token]
        );
        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $found = false;
        foreach ($data['tasks'] as $t) {
            if ($t['id'] === (string) $taskId) {
                $found = true;
                break;
            }
        }
        self::assertFalse($found);
    }

    public function testNonAssigneeCannotManageTask(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $assignee = $this->createUser('commercial.assignee@crm.test', 'ROLE_COMMERCIAL');
        $intruder = $this->createUser('commercial.intruder.task@crm.test', 'ROLE_COMMERCIAL');

        $task = (new Task())
            ->setAssignee($assignee)
            ->setTitle('Tache privee')
            ->setDueAt(new \DateTimeImmutable('+2 days'));
        $em = $this->freshEntityManager();
        $em->persist($task);
        $em->flush();
        $taskId = $task->getId();

        $intruderToken = $this->login($client, $intruder->getEmail());

        // PATCH by non-assignee -> 403
        $client->request(
            'PATCH',
            '/api/v1/tasks/'.$taskId,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$intruderToken,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['title' => 'Intrusion'])
        );
        self::assertResponseStatusCodeSame(403);

        // DELETE by non-assignee -> 403
        $client->request(
            'DELETE',
            '/api/v1/tasks/'.$taskId,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$intruderToken]
        );
        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminCanManageAnyTask(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $assignee = $this->createUser('commercial.any@crm.test', 'ROLE_COMMERCIAL');
        $admin = $this->createUser('admin.task@crm.test', 'ROLE_ADMIN');

        $task = (new Task())
            ->setAssignee($assignee)
            ->setTitle('Tache admin')
            ->setDueAt(new \DateTimeImmutable('+2 days'));
        $em = $this->freshEntityManager();
        $em->persist($task);
        $em->flush();
        $taskId = $task->getId();

        $adminToken = $this->login($client, $admin->getEmail());

        // Admin can delete
        $client->request(
            'DELETE',
            '/api/v1/tasks/'.$taskId,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$adminToken]
        );
        self::assertResponseStatusCodeSame(200);
    }
}
