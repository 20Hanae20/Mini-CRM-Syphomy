<?php

namespace App\Tests\Lead\Controller;

use App\Auth\Service\ApiTokenManager;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LeadControllerSecurityTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    protected function tearDown(): void
    {
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        (new SchemaTool($this->entityManager))->dropSchema($metadata);
        parent::tearDown();
    }

    public function testCommercialListIsScopedToAuthenticatedActorDespiteRequestHints(): void
    {
        $commercial = $this->createUser('commercial@example.test', 'ROLE_COMMERCIAL');
        $otherCommercial = $this->createUser('other@example.test', 'ROLE_COMMERCIAL');
        $stage = $this->createStage();
        $this->createLead('Owned lead', $stage, $commercial);
        $this->createLead('Other lead', $stage, $otherCommercial);
        $this->createLead('Unassigned lead', $stage);

        $accessToken = static::getContainer()->get(ApiTokenManager::class)->issuePair($commercial)['accessToken'];
        $this->client->request(
            'GET',
            '/api/v1/leads?actorId='.$otherCommercial->getId().'&role=ROLE_ADMIN',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$accessToken,
                'HTTP_X_USER_ID' => (string) $otherCommercial->getId(),
                'HTTP_X_USER_ROLE' => 'ROLE_ADMIN',
            ],
        );

        self::assertResponseIsSuccessful();
        $payload = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(1, $payload['total']);
        self::assertSame(['Owned lead'], array_column($payload['items'], 'firstName'));
        self::assertCount(1, $payload['users']);
        self::assertSame((string) $commercial->getId(), $payload['users'][0]['id']);
    }

    public function testAdministratorCanListLeadsAcrossAssignees(): void
    {
        $admin = $this->createUser('admin@example.test', 'ROLE_ADMIN');
        $commercial = $this->createUser('commercial@example.test', 'ROLE_COMMERCIAL');
        $stage = $this->createStage();
        $this->createLead('Assigned lead', $stage, $commercial);
        $this->createLead('Unassigned lead', $stage);

        $accessToken = static::getContainer()->get(ApiTokenManager::class)->issuePair($admin)['accessToken'];
        $this->client->request('GET', '/api/v1/leads', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$accessToken,
        ]);

        self::assertResponseIsSuccessful();
        $payload = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(2, $payload['total']);
        self::assertCount(2, $payload['users']);
    }

    public function testCommercialCannotViewAnotherCommercialsLead(): void
    {
        $commercial = $this->createUser('commercial@example.test', 'ROLE_COMMERCIAL');
        $otherCommercial = $this->createUser('other@example.test', 'ROLE_COMMERCIAL');
        $lead = $this->createLead('Other lead', $this->createStage(), $otherCommercial);
        $accessToken = static::getContainer()->get(ApiTokenManager::class)->issuePair($commercial)['accessToken'];

        $this->client->request('GET', '/api/v1/leads/'.$lead->getId(), [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$accessToken,
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testCommercialCannotReadAnotherCommercialLeadThroughDuplicateEndpoints(): void
    {
        $commercial = $this->createUser('commercial@example.test', 'ROLE_COMMERCIAL');
        $otherCommercial = $this->createUser('other@example.test', 'ROLE_COMMERCIAL');
        $stage = $this->createStage();
        $otherLead = $this->createLead('Private lead', $stage, $otherCommercial);
        $otherLead->setEmail('private@example.test');
        $ownLead = $this->createLead('Owned lead', $stage, $commercial);
        $ownLead->setEmail('owned@example.test');
        $this->entityManager->flush();

        $accessToken = static::getContainer()->get(ApiTokenManager::class)->issuePair($commercial)['accessToken'];
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$accessToken];

        $this->client->request(
            'GET',
            '/api/v1/leads/duplicate-check?email=private%40example.test',
            [],
            [],
            $headers,
        );
        self::assertResponseIsSuccessful();
        $duplicateCheck = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($duplicateCheck['duplicateExists']);
        self::assertNull($duplicateCheck['duplicate']);

        $this->client->request(
            'POST',
            '/api/v1/leads',
            [],
            [],
            array_merge(['HTTP_CONTENT_TYPE' => 'application/json'], $headers),
            json_encode([
                'firstName' => 'New',
                'lastName' => 'Contact',
                'email' => 'private@example.test',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(409);
        $createError = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayNotHasKey('existingLead', $createError);

        $this->client->request(
            'PATCH',
            '/api/v1/leads/'.$ownLead->getId(),
            [],
            [],
            array_merge(['HTTP_CONTENT_TYPE' => 'application/json'], $headers),
            json_encode(['email' => 'private@example.test'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(409);
        $updateError = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayNotHasKey('existingLead', $updateError);
    }

    public function testBoardAndDashboardListsUseTheAuthenticatedActorFilter(): void
    {
        $commercial = $this->createUser('commercial@example.test', 'ROLE_COMMERCIAL');
        $otherCommercial = $this->createUser('other@example.test', 'ROLE_COMMERCIAL');
        $stage = $this->createStage();
        $this->createLead('Owned lead', $stage, $commercial);
        $this->createLead('Other lead', $stage, $otherCommercial);
        $this->createLead('Unassigned lead', $stage);

        $accessToken = static::getContainer()->get(ApiTokenManager::class)->issuePair($commercial)['accessToken'];
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$accessToken];

        $this->client->request('GET', '/api/v1/pipeline/board', [], [], $headers);
        self::assertResponseIsSuccessful();
        $board = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $boardLeads = array_merge(...array_column($board['columns'], 'items'));
        self::assertSame(['Owned lead'], array_column($boardLeads, 'firstName'));
        self::assertCount(1, $board['users']);

        $this->client->request('GET', '/api/v1/dashboard/summary?period=all', [], [], $headers);
        self::assertResponseIsSuccessful();
        $dashboard = json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(1, $dashboard['kpis']['totalLeads']);
        self::assertSame(1, $dashboard['stageSummary'][0]['count']);
        self::assertSame(['Owned lead'], array_column($dashboard['recentLeads'], 'firstName'));
    }

    private function createUser(string $email, string $role): User
    {
        $user = (new User())
            ->setFirstName('Test')
            ->setLastName('User')
            ->setEmail($email)
            ->setRole($role)
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function createStage(): PipelineStage
    {
        $stage = (new PipelineStage())->setName('New')->setPosition(1);
        $this->entityManager->persist($stage);
        $this->entityManager->flush();

        return $stage;
    }

    private function createLead(string $firstName, PipelineStage $stage, ?User $assignee = null): Lead
    {
        $lead = (new Lead())
            ->setFirstName($firstName)
            ->setLastName('Contact')
            ->setStage($stage)
            ->setAssignedTo($assignee);
        $this->entityManager->persist($lead);
        $this->entityManager->flush();

        return $lead;
    }
}
