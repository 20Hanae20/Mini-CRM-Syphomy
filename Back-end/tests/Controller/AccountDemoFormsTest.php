<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccountDemoFormsTest extends WebTestCase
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

    private function createUser(
        EntityManagerInterface $entityManager,
        string $email = 'demo.account@crm.test',
        string $firstName = 'Salma',
        string $lastName = 'El Fassi',
    ): User {
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = (new User())
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setEmail($email)
            ->setRole('ROLE_COMMERCIAL')
            ->setCity('Rabat')
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $user->setPasswordHash($passwordHasher->hashPassword($user, 'Password123'));
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }

    public function testComptesPageShowsAddButtonEditLinkAndDeleteForm(): void
    {
        $client = static::createClient();
        $entityManager = $this->bootSchema();
        $user = $this->createUser($entityManager);

        $crawler = $client->request('GET', '/demo/comptes');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Comptes');
        self::assertSelectorExists('a[href="/demo/comptes/new"]');
        self::assertSelectorTextContains('a[href="/demo/comptes/new"]', 'Ajouter');
        self::assertSelectorExists('a[href="/demo/comptes/edit/'.$user->getId().'"]');
        self::assertSelectorTextContains('a[href="/demo/comptes/edit/'.$user->getId().'"]', 'Modifier');
        self::assertSelectorExists('form[action="/demo/comptes/delete/'.$user->getId().'"][method="post"] input[name="_token"]');
    }

    public function testNewPageRendersAndCreatesAUser(): void
    {
        $client = static::createClient();
        $entityManager = $this->bootSchema();

        $crawler = $client->request('GET', '/demo/comptes/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Nouveau compte');
        self::assertSelectorExists('form input[name="user[firstName]"]');
        self::assertSelectorExists('form input[name="user[lastName]"]');
        self::assertSelectorExists('form input[name="user[email]"]');
        self::assertSelectorExists('form select[name="user[role]"]');
        self::assertSelectorExists('form input[name="user[city]"]');

        $form = $crawler->selectButton('Ajouter')->form([
            'user[firstName]' => 'Yasmine',
            'user[lastName]' => 'Idrissi',
            'user[email]' => 'yasmine.idrissi@crm.ma',
            'user[role]' => 'ROLE_COMMERCIAL',
            'user[city]' => 'Marrakech',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/demo/comptes');
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Yasmine Idrissi');
        self::assertSelectorTextContains('tbody', 'yasmine.idrissi@crm.ma');

        $entityManager->clear();
        $users = static::getContainer()->get('doctrine')->getManager()->getRepository(User::class)->findAll();
        self::assertCount(1, $users);
        self::assertSame('Yasmine', $users[0]->getFirstName());
        self::assertSame('Idrissi', $users[0]->getLastName());
        self::assertSame('yasmine.idrissi@crm.ma', $users[0]->getEmail());
        self::assertSame('ROLE_COMMERCIAL', $users[0]->getRole());
        self::assertSame('Marrakech', $users[0]->getCity());
        self::assertTrue($users[0]->isActive());
        self::assertNotSame('', $users[0]->getPasswordHash());
    }

    public function testEditPageRendersAndUpdatesTheUser(): void
    {
        $client = static::createClient();
        $entityManager = $this->bootSchema();
        $user = $this->createUser($entityManager);
        $userId = $user->getId();

        $crawler = $client->request('GET', '/demo/comptes/edit/'.$userId);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Modifier le compte');
        self::assertSelectorExists('form input[name="user[firstName]"]');

        $form = $crawler->selectButton('Enregistrer')->form([
            'user[firstName]' => 'Salma',
            'user[lastName]' => 'Bennani',
            'user[email]' => 'salma.bennani@crm.ma',
            'user[role]' => 'ROLE_ADMIN',
            'user[city]' => 'Tanger',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/demo/comptes');
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Salma Bennani');
        self::assertSelectorTextContains('tbody', 'salma.bennani@crm.ma');

        $entityManager->clear();
        $updated = static::getContainer()->get('doctrine')->getManager()->getRepository(User::class)->find($userId);
        self::assertSame('Salma', $updated->getFirstName());
        self::assertSame('Bennani', $updated->getLastName());
        self::assertSame('salma.bennani@crm.ma', $updated->getEmail());
        self::assertSame('ROLE_ADMIN', $updated->getRole());
        self::assertSame('Tanger', $updated->getCity());
    }

    public function testDeletePageDeactivatesTheUserOnlyWithAValidCsrfToken(): void
    {
        $client = static::createClient();
        $entityManager = $this->bootSchema();
        $user = $this->createUser($entityManager);
        $userId = $user->getId();

        // Sans jeton CSRF, la désactivation est refusée.
        $client->request('POST', '/demo/comptes/delete/'.$userId);
        self::assertContains($client->getResponse()->getStatusCode(), [401, 403]);

        $entityManager->clear();
        $untouched = static::getContainer()->get('doctrine')->getManager()->getRepository(User::class)->find($userId);
        self::assertTrue($untouched->isActive());

        // Avec le jeton rendu dans la liste, le compte est désactivé (pas supprimé de la base).
        $crawler = $client->request('GET', '/demo/comptes');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter(sprintf('form[action="/demo/comptes/delete/%d"]', $userId))->form();
        $client->submit($form);

        self::assertResponseRedirects('/demo/comptes');
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Salma El Fassi');

        $entityManager->clear();
        $deleted = static::getContainer()->get('doctrine')->getManager()->getRepository(User::class)->find($userId);
        self::assertNotNull($deleted);
        self::assertFalse($deleted->isActive());
        self::assertSame('DISABLED', $deleted->getApprovalStatus());
    }
}
