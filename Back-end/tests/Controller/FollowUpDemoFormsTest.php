<?php

namespace App\Tests\Controller;

use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class FollowUpDemoFormsTest extends WebTestCase
{
    private function bootSchema(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        return $entityManager;
    }

    protected function tearDown(): void
    {
        try {
            $entityManager = static::getContainer()->get('doctrine')->getManager();
            $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
            (new SchemaTool($entityManager))->dropSchema($metadata);
        } catch (\Throwable) {
            // Schema may not exist; leave the database as-is.
        }
        parent::tearDown();
    }

    private function createUser(EntityManagerInterface $entityManager, string $email = 'demo.form@crm.test'): User
    {
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = (new User())
            ->setFirstName('Hanae')
            ->setLastName('Demo')
            ->setEmail($email)
            ->setRole('ROLE_ADMIN')
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $user->setPasswordHash($passwordHasher->hashPassword($user, 'Password123'));
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }

    private function createTask(EntityManagerInterface $entityManager, User $assignee, string $title = 'Relancer le prospect'): Task
    {
        $task = (new Task())
            ->setAssignee($assignee)
            ->setTitle($title)
            ->setDueAt(new \DateTimeImmutable('+2 days'));
        $entityManager->persist($task);
        $entityManager->flush();

        return $task;
    }

    public function testNewPageRendersAndCreatesATask(): void
    {
        $client = static::createClient();
        $entityManager = $this->bootSchema();
        $this->createUser($entityManager);

        $crawler = $client->request('GET', '/demo/relances/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Nouvelle relance');
        self::assertSelectorExists('form input[name="task[title]"]');
        self::assertSelectorExists('form select[name="task[status]"]');
        self::assertSelectorExists('form select[name="task[lead]"]');

        $form = $crawler->selectButton('Ajouter')->form([
            'task[title]' => 'Rappeler Atlas Digital',
            'task[dueAt]' => '2026-12-20T10:00',
            'task[status]' => 'TODO',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/demo/relances');
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Rappeler Atlas Digital');

        $entityManager->clear();
        $tasks = static::getContainer()->get('doctrine')->getManager()->getRepository(Task::class)->findAll();
        self::assertCount(1, $tasks);
        self::assertSame('Rappeler Atlas Digital', $tasks[0]->getTitle());
        self::assertNotNull($tasks[0]->getAssignee());
    }

    public function testEditPageRendersAndUpdatesTheTask(): void
    {
        $client = static::createClient();
        $entityManager = $this->bootSchema();
        $assignee = $this->createUser($entityManager);
        $task = $this->createTask($entityManager, $assignee, 'Ancien titre');
        $taskId = $task->getId();

        $crawler = $client->request('GET', '/demo/relances/edit/'.$taskId);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Modifier la relance');
        self::assertSelectorExists('form input[name="task[title]"]');

        $form = $crawler->selectButton('Enregistrer')->form([
            'task[title]' => 'Titre modifié',
            'task[dueAt]' => '2026-12-24T09:30',
            'task[status]' => 'DONE',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/demo/relances');
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Titre modifié');

        $entityManager->clear();
        $updated = static::getContainer()->get('doctrine')->getManager()->getRepository(Task::class)->find($taskId);
        self::assertSame('Titre modifié', $updated->getTitle());
        self::assertSame('DONE', $updated->getStatus());
    }

    public function testDeletePageRemovesTheTaskOnlyWithAValidCsrfToken(): void
    {
        $client = static::createClient();
        $entityManager = $this->bootSchema();
        $assignee = $this->createUser($entityManager);
        $task = $this->createTask($entityManager, $assignee, 'Tâche à supprimer');
        $taskId = $task->getId();

        // Sans jeton CSRF, la suppression est refusée.
        $client->request('POST', '/demo/relances/delete/'.$taskId);
        self::assertResponseRedirects('/demo/relances');
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'Jeton CSRF invalide');

        $entityManager->clear();
        self::assertNull(static::getContainer()->get('doctrine')->getManager()->getRepository(Task::class)->find($taskId)->getDeletedAt());

        // Avec le jeton rendu dans la liste, la suppression est effectuée.
        $crawler = $client->request('GET', '/demo/relances');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter(sprintf('form[action="/demo/relances/delete/%d"]', $taskId))->form();
        $client->submit($form);

        self::assertResponseRedirects('/demo/relances');
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Tâche à supprimer');

        $entityManager->clear();
        self::assertNotNull(static::getContainer()->get('doctrine')->getManager()->getRepository(Task::class)->find($taskId)->getDeletedAt());
    }
}
