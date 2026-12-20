<?php

namespace App\Tests\Controller;

use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\StageHistory;
use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class InteractionRoutesTest extends WebTestCase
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

    /** @return array{interaction: array, lead: array} */
    private function createInteraction($client, string $token, int $leadId, array $payload): array
    {
        $client->request(
            'POST',
            '/api/v1/leads/'.$leadId.'/interactions',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$token,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode($payload)
        );

        self::assertResponseStatusCodeSame(201);

        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('interaction', $body);
        self::assertArrayHasKey('lead', $body);

        return $body;
    }

    private function freshEntityManager(): \Doctrine\ORM\EntityManagerInterface
    {
        return static::getContainer()->get('doctrine')->getManager();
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
            // Schema may not exist (e.g. bootSchema failed); leave the database as-is.
        }
        parent::tearDown();
    }

    public function testOutgoingCallOnNewLeadCreatesInteractionAndTransitionsToContacte(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.c1@crm.test', 'ROLE_COMMERCIAL');

        $nouveau = $this->createStage('Nouveau', 1);
        $contacte = $this->createStage('Contacté', 2);
        self::assertSame(1, $nouveau->getId());
        self::assertSame(2, $contacte->getId());

        $lead = (new Lead())
            ->setFirstName('Lina')
            ->setLastName('Mansouri')
            ->setEmail('lina.mansouri@crm.test')
            ->setCity('Agadir')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($nouveau)
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();
        $leadId = $lead->getId();

        $token = $this->login($client, $commercial->getEmail());

        $body = $this->createInteraction($client, $token, $leadId, [
            'type' => 'CALL',
            'direction' => 'OUTBOUND',
            'summary' => 'Appel découverte',
            'followUpDueAt' => '2026-12-20T10:00:00Z',
            'followUpNote' => 'Envoyer devis',
        ]);

        $interaction = $body['interaction'];
        self::assertSame('CALL', $interaction['type']);
        self::assertSame('OUTBOUND', $interaction['direction']);
        self::assertSame('Appel découverte', $interaction['summary']);
        self::assertNotEmpty($interaction['id']);
        self::assertSame((string) $leadId, $interaction['leadId']);
        self::assertNotEmpty($interaction['userId']);
        self::assertNotEmpty($interaction['createdAt']);

        $leadBody = $body['lead'];
        self::assertSame(2, $leadBody['stageId']); // Nouveau -> Contacté
        self::assertNotNull($leadBody['firstContactedAt']);
        self::assertNotNull($leadBody['lastActivityAt']);
        self::assertSame(1, $leadBody['outboundCount']);
        self::assertSame(10, $leadBody['score']); // 10 points for one outbound interaction
        self::assertSame('FROID', $leadBody['scoreCategory']);

        // A stage history row must record the automatic transition.
        $em = $this->freshEntityManager();
        $histories = $em->getRepository(StageHistory::class)->findBy(['lead' => $lead]);
        self::assertCount(1, $histories);
        self::assertSame($nouveau->getId(), $histories[0]->getFromStage()->getId());
        self::assertSame($contacte->getId(), $histories[0]->getToStage()->getId());
    }

    public function testOutgoingEmailOnNewLeadTransitionsToContacte(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.c2@crm.test', 'ROLE_COMMERCIAL');
        $nouveau = $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);

        $lead = (new Lead())
            ->setFirstName('Omar')
            ->setLastName('Fassi')
            ->setEmail('omar.fassi@crm.test')
            ->setCity('Tanger')
            ->setCountry('Maroc')
            ->setSource('LinkedIn')
            ->setScore(60)
            ->setScoreCategory('TIEDE')
            ->setOutboundCount(0)
            ->setStage($nouveau)
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();
        $leadId = $lead->getId();

        $token = $this->login($client, $commercial->getEmail());

        $body = $this->createInteraction($client, $token, $leadId, [
            'type' => 'EMAIL',
            'direction' => 'OUTBOUND',
            'summary' => 'Envoi proposition',
        ]);

        $leadBody = $body['lead'];
        self::assertSame(2, $leadBody['stageId']);
        self::assertNotNull($leadBody['firstContactedAt']);
        self::assertSame(1, $leadBody['outboundCount']);
        self::assertSame(10, $leadBody['score']); // Rules are recomputed from lead attributes
        self::assertSame('FROID', $leadBody['scoreCategory']);
    }

    public function testMeetingDoesNotTriggerAutomaticTransition(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.c3@crm.test', 'ROLE_COMMERCIAL');
        $nouveau = $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);

        $lead = (new Lead())
            ->setFirstName('Sara')
            ->setLastName('El Amrani')
            ->setEmail('sara.elamrani@crm.test')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($nouveau)
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();
        $leadId = $lead->getId();

        $token = $this->login($client, $commercial->getEmail());

        $body = $this->createInteraction($client, $token, $leadId, [
            'type' => 'MEETING',
            'direction' => 'OUTBOUND',
            'summary' => 'Réunion découverte',
        ]);

        self::assertSame(1, $body['lead']['stageId']); // no automatic transition for MEETING
        self::assertNull($body['lead']['firstContactedAt']);
        self::assertSame(10, $body['lead']['score']); // no outbound bonus for MEETING
        self::assertSame(1, $body['lead']['outboundCount']); // MEETING is still outbound
    }

    public function testIncomingCallDoesNotTriggerAutomaticTransition(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.c4@crm.test', 'ROLE_COMMERCIAL');
        $nouveau = $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);

        $lead = (new Lead())
            ->setFirstName('Youssef')
            ->setLastName('Bennani')
            ->setEmail('youssef.bennani@crm.test')
            ->setCity('Rabat')
            ->setCountry('Maroc')
            ->setSource('Appel entrant')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($nouveau)
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();
        $leadId = $lead->getId();

        $token = $this->login($client, $commercial->getEmail());

        $body = $this->createInteraction($client, $token, $leadId, [
            'type' => 'CALL',
            'direction' => 'INBOUND',
            'summary' => 'Appel entrant prospect',
        ]);

        self::assertSame(1, $body['lead']['stageId']); // no automatic transition for INBOUND
        self::assertNull($body['lead']['firstContactedAt']);
        self::assertSame(0, $body['lead']['score']); // no identity or outbound points
        self::assertSame(0, $body['lead']['outboundCount']);
    }

    public function testNoteIsForcedToInternalAndDoesNotCountAsOutbound(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.c5@crm.test', 'ROLE_COMMERCIAL');
        $nouveau = $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);

        $lead = (new Lead())
            ->setFirstName('Imane')
            ->setLastName('Kabbaj')
            ->setEmail('imane.kabbaj@crm.test')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Recommandation')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($nouveau)
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();
        $leadId = $lead->getId();

        $token = $this->login($client, $commercial->getEmail());

        $body = $this->createInteraction($client, $token, $leadId, [
            'type' => 'NOTE',
            'direction' => 'OUTBOUND', // must be overridden to INTERNAL
            'summary' => 'Note interne',
        ]);

        self::assertSame('INTERNAL', $body['interaction']['direction']);
        self::assertSame(1, $body['lead']['stageId']);
        self::assertNull($body['lead']['firstContactedAt']);
        self::assertSame(0, $body['lead']['score']);
        self::assertSame(0, $body['lead']['outboundCount']);
    }

    public function testOnlyAssignedUserOrAdminCanCreateInteraction(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $owner = $this->createUser('commercial.owner@crm.test', 'ROLE_COMMERCIAL');
        $stranger = $this->createUser('commercial.stranger@crm.test', 'ROLE_COMMERCIAL');

        $nouveau = $this->createStage('Nouveau', 1);
        $lead = (new Lead())
            ->setFirstName('Hamza')
            ->setLastName('Alami')
            ->setEmail('hamza.alami@crm.test')
            ->setCity('Fes')
            ->setCountry('Maroc')
            ->setSource('Salon')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($nouveau)
            ->setAssignedTo($owner);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();
        $leadId = $lead->getId();

        $strangerToken = $this->login($client, $stranger->getEmail());

        $client->request(
            'POST',
            '/api/v1/leads/'.$leadId.'/interactions',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$strangerToken,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['type' => 'CALL', 'direction' => 'OUTBOUND', 'summary' => 'Tentative intrusion'])
        );

        self::assertResponseStatusCodeSame(403);
    }

    public function testMissingSummaryIsRejected(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $commercial = $this->createUser('commercial.c6@crm.test', 'ROLE_COMMERCIAL');
        $nouveau = $this->createStage('Nouveau', 1);

        $lead = (new Lead())
            ->setFirstName('Mehdi')
            ->setLastName('Cherkaoui')
            ->setEmail('mehdi.cherkaoui@crm.test')
            ->setCity('Casablanca')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($nouveau)
            ->setAssignedTo($commercial);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();
        $leadId = $lead->getId();

        $token = $this->login($client, $commercial->getEmail());

        $client->request(
            'POST',
            '/api/v1/leads/'.$leadId.'/interactions',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$token,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['type' => 'CALL', 'direction' => 'OUTBOUND'])
        );

        self::assertResponseStatusCodeSame(422);
    }

    public function testAuthorAndAdminCanPatchAndDeleteNonAuthorAndAdminCannot(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $author = $this->createUser('commercial.author@crm.test', 'ROLE_COMMERCIAL');
        $intruder = $this->createUser('commercial.intruder@crm.test', 'ROLE_COMMERCIAL');
        $admin = $this->createUser('admin.patch@crm.test', 'ROLE_ADMIN');

        $nouveau = $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);
        $lead = (new Lead())
            ->setFirstName('Nadia')
            ->setLastName('Tazi')
            ->setEmail('nadia.tazi@crm.test')
            ->setCity('Marrakech')
            ->setCountry('Maroc')
            ->setSource('Site web')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($nouveau)
            ->setAssignedTo($author);
        $em = $this->freshEntityManager();
        $em->persist($lead);
        $em->flush();
        $leadId = $lead->getId();

        $authorToken = $this->login($client, $author->getEmail());
        $intruderToken = $this->login($client, $intruder->getEmail());
        $adminToken = $this->login($client, $admin->getEmail());

        $body = $this->createInteraction($client, $authorToken, $leadId, [
            'type' => 'EMAIL',
            'direction' => 'OUTBOUND',
            'summary' => 'Premier contact',
        ]);
        $interactionId = $body['interaction']['id'];

        // The author can update.
        $client->request(
            'PATCH',
            '/api/v1/interactions/'.$interactionId,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$authorToken,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['summary' => 'Premier contact (relancé)'])
        );
        self::assertResponseStatusCodeSame(200);
        $updated = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Premier contact (relancé)', $updated['interaction']['summary']);

        // A non-author, non-admin cannot update.
        $client->request(
            'PATCH',
            '/api/v1/interactions/'.$interactionId,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$intruderToken,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['summary' => 'Intrusion'])
        );
        self::assertResponseStatusCodeSame(403);

        // An admin can update.
        $client->request(
            'PATCH',
            '/api/v1/interactions/'.$interactionId,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer '.$adminToken,
                'HTTP_CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['summary' => 'Modification admin'])
        );
        self::assertResponseStatusCodeSame(200);

        // A non-author, non-admin cannot delete.
        $client->request(
            'DELETE',
            '/api/v1/interactions/'.$interactionId,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$intruderToken]
        );
        self::assertResponseStatusCodeSame(403);

        // The author can delete.
        $client->request(
            'DELETE',
            '/api/v1/interactions/'.$interactionId,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$authorToken]
        );
        self::assertResponseStatusCodeSame(200);
        $deleted = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['deleted' => true], $deleted);

        // The interaction is soft-deleted and no longer listed.
        $client->request(
            'GET',
            '/api/v1/leads/'.$leadId.'/interactions',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer '.$authorToken]
        );
        self::assertResponseIsSuccessful();
        $listed = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([], $listed);
    }
}
