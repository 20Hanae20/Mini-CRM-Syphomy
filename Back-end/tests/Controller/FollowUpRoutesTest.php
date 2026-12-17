<?php

namespace App\Tests\Controller;

use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class FollowUpRoutesTest extends WebTestCase
{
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

    public function testFollowUpsReturnsFixedData(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/follow-ups');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(['followUps', 'tasks', 'leads'], array_keys($data));
        self::assertSame('fu-1', $data['followUps'][0]['id']);
        self::assertSame('task-1', $data['tasks'][0]['id']);
        self::assertSame('lead-1', $data['leads'][0]['id']);
    }

    public function testNotificationsReturnsTwoFixedNotifications(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/notifications');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $notifications = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertCount(2, $notifications);
        self::assertSame('notif-1', $notifications[0]['id']);
        self::assertSame('notif-2', $notifications[1]['id']);
    }
}
