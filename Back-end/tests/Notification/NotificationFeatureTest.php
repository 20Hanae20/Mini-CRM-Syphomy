<?php

namespace App\Tests\Notification;

use App\Auth\Service\ApiTokenManager;
use App\Entity\Interaction;
use App\Entity\Lead;
use App\Entity\Notification;
use App\Entity\PipelineStage;
use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class NotificationFeatureTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private User $admin;
    private User $commercial;
    private User $otherCommercial;
    private PipelineStage $stage;

    private function bootSchema(): void
    {
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $this->stage = (new PipelineStage())->setName('Nouveau')->setPosition(1)->setIsActive(true);
        $this->admin = $this->createUser('admin@crm.ma', 'ROLE_ADMIN', 'Admin');
        $this->commercial = $this->createUser('commercial@crm.ma', 'ROLE_COMMERCIAL', 'Commercial');
        $this->otherCommercial = $this->createUser('autre@crm.ma', 'ROLE_COMMERCIAL', 'Autre');

        $this->entityManager->persist($this->stage);
        $this->entityManager->flush();
    }

    private function createUser(string $email, string $role, string $firstName): User
    {
        $user = (new User())
            ->setFirstName($firstName)
            ->setLastName('CRM')
            ->setEmail($email)
            ->setRole($role)
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $user->setPasswordHash('test');
        $this->entityManager->persist($user);

        return $user;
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

    private function bootClient(): KernelBrowser
    {
        $client = static::createClient();
        // Garde le même conteneur/EntityManager entre les requêtes du test.
        $client->disableReboot();

        return $client;
    }

    private function accessToken(User $user): string
    {
        // Les services Doctrine peuvent être réinitialisés entre deux requêtes :
        // on recharge l'utilisateur dans l'EntityManager courant avant d'émettre le jeton.
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $managed = $entityManager->getRepository(User::class)->find($user->getId());
        self::assertInstanceOf(User::class, $managed);

        return static::getContainer()->get(ApiTokenManager::class)->issuePair($managed)['accessToken'];
    }

    /** @return array<string, string> */
    private function auth(User $user): array
    {
        return ['HTTP_AUTHORIZATION' => 'Bearer '.$this->accessToken($user)];
    }

    private function createNotification(
        User $recipient,
        string $type = 'TEST',
        string $title = 'Titre',
        string $message = 'Message',
        ?Lead $lead = null,
        bool $read = false,
    ): Notification {
        $notification = (new Notification())
            ->setRecipient($recipient)
            ->setType($type)
            ->setTitle($title)
            ->setMessage($message)
            ->setLead($lead)
            ->setIsRead($read);
        $this->entityManager->persist($notification);
        $this->entityManager->flush();

        return $notification;
    }

    private function createLead(User $assignee): Lead
    {
        $lead = (new Lead())
            ->setFirstName('Sara')
            ->setLastName('El Amrani')
            ->setCompany('Atlas Digital')
            ->setEmail('sara'.uniqid().'@example.ma')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setStage($this->stage)
            ->setAssignedTo($assignee);
        $this->entityManager->persist($lead);
        $this->entityManager->flush();

        return $lead;
    }

    /** @return array<int, array<string, mixed>> */
    private function decodeList(KernelBrowser $client): array
    {
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        return $body;
    }

    // ------------------------------------------------------------------
    // Un utilisateur ne voit que ses notifications
    // ------------------------------------------------------------------
    public function testUserOnlySeesOwnNotifications(): void
    {
        $client = $this->bootClient();
        $this->bootSchema();

        $lead = $this->createLead($this->commercial);
        $this->createNotification($this->commercial, 'FOLLOWUP_TODAY', 'Une', 'Pour le commercial', $lead);
        $this->createNotification($this->commercial, 'LEAD_ASSIGNED', 'Deux', 'Pour le commercial aussi');
        $this->createNotification($this->otherCommercial, 'FOLLOWUP_TODAY', 'Trois', 'Pour un autre');
        $this->createNotification($this->admin, 'FOLLOWUP_TODAY', 'Quatre', 'Pour admin');

        $client->request('GET', '/api/v1/notifications', server: $this->auth($this->commercial));
        self::assertResponseIsSuccessful();
        $list = $this->decodeList($client);
        self::assertCount(2, $list);
        foreach ($list as $item) {
            self::assertSame((string) $this->commercial->getId(), $item['userId']);
            self::assertSame(
                ['id', 'userId', 'type', 'title', 'message', 'leadId', 'read', 'createdAt'],
                array_keys($item),
            );
        }
        self::assertContains($lead->getId(), array_map(
            static fn (array $item): ?int => null !== $item['leadId'] ? (int) $item['leadId'] : null,
            $list,
        ));

        $client->request('GET', '/api/v1/notifications', server: $this->auth($this->otherCommercial));
        self::assertCount(1, $this->decodeList($client));

        $client->request('GET', '/api/v1/notifications');
        self::assertResponseStatusCodeSame(401);
    }

    public function testMarkOneAsReadReturnsTheFullList(): void
    {
        $client = $this->bootClient();
        $this->bootSchema();

        $first = $this->createNotification($this->commercial, 'A', 'Première');
        $this->createNotification($this->commercial, 'B', 'Seconde');
        $foreign = $this->createNotification($this->otherCommercial, 'C', 'Pas à moi');

        $client->request('PATCH', '/api/v1/notifications/'.$first->getId().'/read', server: $this->auth($this->commercial));
        self::assertResponseIsSuccessful();
        $list = $this->decodeList($client);
        self::assertCount(2, $list);
        $byId = [];
        foreach ($list as $item) {
            $byId[$item['id']] = $item;
        }
        self::assertTrue($byId[(string) $first->getId()]['read']);
        $second = $this->entityManager->getRepository(Notification::class)->findOneBy(['type' => 'B']);
        self::assertInstanceOf(Notification::class, $second);
        self::assertFalse($byId[(string) $second->getId()]['read']);

        // La notification d'un autre utilisateur est introuvable.
        $client->request('PATCH', '/api/v1/notifications/'.$foreign->getId().'/read', server: $this->auth($this->commercial));
        self::assertResponseStatusCodeSame(404);

        $client->request('PATCH', '/api/v1/notifications/999999/read', server: $this->auth($this->commercial));
        self::assertResponseStatusCodeSame(404);
    }

    public function testMarkAllAsReadReturnsTheFullList(): void
    {
        $client = $this->bootClient();
        $this->bootSchema();

        $this->createNotification($this->commercial, 'A', 'Une');
        $this->createNotification($this->commercial, 'B', 'Deux');
        $this->createNotification($this->commercial, 'C', 'Déjà lue', read: true);
        $foreign = $this->createNotification($this->otherCommercial, 'D', 'Autre');

        $client->request('POST', '/api/v1/notifications/read-all', server: $this->auth($this->commercial));
        self::assertResponseIsSuccessful();
        $list = $this->decodeList($client);
        self::assertCount(3, $list);
        foreach ($list as $item) {
            self::assertTrue($item['read']);
        }

        $this->entityManager->clear();
        $reloaded = $this->entityManager->getRepository(Notification::class)->find($foreign->getId());
        self::assertInstanceOf(Notification::class, $reloaded);
        self::assertFalse($reloaded->isRead());
    }

    // ------------------------------------------------------------------
    // LeadAssigned → notification de l'assigné
    // ------------------------------------------------------------------
    public function testLeadAssignmentCreatesOneNotificationPerNewAssignee(): void
    {
        $client = $this->bootClient();
        $this->bootSchema();
        $lead = $this->createLead($this->otherCommercial);

        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId(),
            server: $this->auth($this->admin) + ['HTTP_CONTENT_TYPE' => 'application/json'],
            content: json_encode(['assigneeId' => (string) $this->commercial->getId()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $client->request('GET', '/api/v1/notifications', server: $this->auth($this->commercial));
        $list = $this->decodeList($client);
        self::assertCount(1, $list);
        self::assertSame('LEAD_ASSIGNED', $list[0]['type']);
        self::assertSame((string) $lead->getId(), $list[0]['leadId']);
        self::assertFalse($list[0]['read']);

        // Réassigner au même utilisateur ne crée pas de doublon.
        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId(),
            server: $this->auth($this->admin) + ['HTTP_CONTENT_TYPE' => 'application/json'],
            content: json_encode(['assigneeId' => (string) $this->commercial->getId()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $client->request('GET', '/api/v1/notifications', server: $this->auth($this->commercial));
        self::assertCount(1, $this->decodeList($client));

        // Nouvelle assignation → notification pour le nouveau destinataire.
        $client->request(
            'PATCH',
            '/api/v1/leads/'.$lead->getId(),
            server: $this->auth($this->admin) + ['HTTP_CONTENT_TYPE' => 'application/json'],
            content: json_encode(['assigneeId' => (string) $this->otherCommercial->getId()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $client->request('GET', '/api/v1/notifications', server: $this->auth($this->otherCommercial));
        self::assertCount(1, $this->decodeList($client));
    }

    // ------------------------------------------------------------------
    // Commande des relances du jour / en retard, sans doublon
    // ------------------------------------------------------------------
    public function testFollowUpCommandCreatesNotificationsWithoutDuplicates(): void
    {
        $client = $this->bootClient();
        $this->bootSchema();
        self::assertNotNull($client);
        $lead = $this->createLead($this->commercial);

        $overdueInteraction = (new Interaction())
            ->setLead($lead)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel en retard')
            ->setOccurredAt(new \DateTimeImmutable('-3 days'))
            ->setCreatedBy($this->commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('-2 days'))
            ->setFollowUpNote('Relancer')
            ->setFollowUpDone(false);
        $todayInteraction = (new Interaction())
            ->setLead($lead)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Appel du jour')
            ->setOccurredAt(new \DateTimeImmutable('-1 hour'))
            ->setCreatedBy($this->commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('today 18:00'))
            ->setFollowUpNote('Rappeler')
            ->setFollowUpDone(false);
        $doneInteraction = (new Interaction())
            ->setLead($lead)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Déjà faite')
            ->setOccurredAt(new \DateTimeImmutable('-4 days'))
            ->setCreatedBy($this->commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('-3 days'))
            ->setFollowUpDone(true);
        $futureInteraction = (new Interaction())
            ->setLead($lead)
            ->setType('CALL')
            ->setDirection('OUTBOUND')
            ->setContent('Plus tard')
            ->setOccurredAt(new \DateTimeImmutable())
            ->setCreatedBy($this->commercial)
            ->setNextFollowUpAt(new \DateTimeImmutable('+5 days'))
            ->setFollowUpDone(false);
        $this->entityManager->persist($overdueInteraction);
        $this->entityManager->persist($todayInteraction);
        $this->entityManager->persist($doneInteraction);
        $this->entityManager->persist($futureInteraction);

        $overdueTask = (new Task())
            ->setAssignee($this->commercial)
            ->setTitle('Tâche en retard')
            ->setDueAt(new \DateTimeImmutable('-1 day'))
            ->setStatus('TODO');
        $todayTask = (new Task())
            ->setAssignee($this->commercial)
            ->setTitle('Tâche du jour')
            ->setDueAt(new \DateTimeImmutable('today 09:00'))
            ->setStatus('TODO');
        $doneTask = (new Task())
            ->setAssignee($this->commercial)
            ->setTitle('Tâche terminée')
            ->setDueAt(new \DateTimeImmutable('-1 day'))
            ->setStatus('DONE')
            ->setCompletedAt(new \DateTimeImmutable('-1 hour'));
        $futureTask = (new Task())
            ->setAssignee($this->commercial)
            ->setTitle('Tâche future')
            ->setDueAt(new \DateTimeImmutable('+5 days'))
            ->setStatus('TODO');
        $this->entityManager->persist($overdueTask);
        $this->entityManager->persist($todayTask);
        $this->entityManager->persist($doneTask);
        $this->entityManager->persist($futureTask);
        $this->entityManager->flush();

        $application = new Application(static::$kernel);
        $tester = new CommandTester($application->find('app:notifications:follow-ups'));

        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('4 notification(s) créée(s)', $tester->getDisplay());

        // Deuxième exécution : aucune nouvelle notification.
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('0 notification(s) créée(s), 4 doublon(s) ignoré(s)', $tester->getDisplay());

        $notifications = $this->entityManager->getRepository(Notification::class)->findBy(
            ['recipient' => $this->commercial],
        );
        self::assertCount(4, $notifications);
        $types = array_map(static fn (Notification $n): string => $n->getType(), $notifications);
        self::assertContains('FOLLOWUP_OVERDUE', $types);
        self::assertContains('FOLLOWUP_TODAY', $types);
    }
}
