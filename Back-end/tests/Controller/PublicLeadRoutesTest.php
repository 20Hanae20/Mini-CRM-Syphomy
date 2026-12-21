<?php

namespace App\Tests\Controller;

use App\Entity\AssignmentSettings;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PublicLeadRoutesTest extends WebTestCase
{
    private const API_KEY = 'test-public-api-key';

    private function bootSchema(): void
    {
        // On vide le cache du limiteur pour isoler chaque test.
        static::getContainer()->get('cache.app')->clear();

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
        }
        parent::tearDown();
    }

    private function createUser(string $email, string $role = 'ROLE_COMMERCIAL', bool $active = true): User
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $user = (new User())
            ->setFirstName('Commercial')
            ->setLastName('Test')
            ->setEmail($email)
            ->setRole($role)
            ->setIsActive($active)
            ->setApprovalStatus('ACTIVE');
        $user->setPasswordHash('hash');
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

    /** @return array{accepted: bool, reference: ?string, message: string} */
    private function submit($client, array $payload, array $server = []): array
    {
        $headers = array_merge([
            'HTTP_X_API_KEY' => self::API_KEY,
            'HTTP_CONTENT_TYPE' => 'application/json',
        ], $server);

        $client->request('POST', '/api/v1/public/leads', [], [], $headers, json_encode($payload));

        return json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }

    private function freshEntityManager(): \Doctrine\ORM\EntityManagerInterface
    {
        return static::getContainer()->get('doctrine')->getManager();
    }

    public function testPublicLeadAcceptsAnonymousHoneypotRequest(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('POST', '/api/v1/public/leads', [], [], ['HTTP_CONTENT_TYPE' => 'application/json'], json_encode([
            'email' => 'visiteur@exemple.ma',
            'consentCndp' => true,
            'website' => 'spam.example',
        ]));

        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($body['accepted']);
        self::assertNull($body['reference']);
    }

    public function testInvalidApiKeyReturns401(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('POST', '/api/v1/public/leads', [], [], [
            'HTTP_X_API_KEY' => 'wrong-key',
            'HTTP_CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'email' => 'visiteur@exemple.ma',
            'consentCndp' => true,
        ]));

        self::assertResponseStatusCodeSame(401);
    }

    public function testT11NewLeadIsCreatedWithCorrectFields(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);
        $commercial = $this->createUser('commercial@c3.test');

        $settings = (new AssignmentSettings())->setLastAssignedUser(null);
        $em = $this->freshEntityManager();
        $em->persist($settings);
        $em->flush();

        $body = $this->submit($client, [
            'firstName' => 'Sara',
            'lastName' => 'El Amrani',
            'company' => 'Atlas Digital',
            'email' => 'sara.c3@exemple.ma',
            'phone' => '+212 6 12 34 56 78',
            'city' => 'Casablanca',
            'notes' => 'Intéressé par le CRM',
            'consentCndp' => true,
        ]);

        self::assertResponseStatusCodeSame(200);
        self::assertTrue($body['accepted']);
        self::assertNotNull($body['reference']);
        self::assertSame('Votre demande a été enregistrée. Nous vous contacterons bientôt.', $body['message']);

        $em = $this->freshEntityManager();
        $lead = $em->getRepository(Lead::class)->find((int) $body['reference']);
        self::assertInstanceOf(Lead::class, $lead);
        self::assertSame('sara.c3@exemple.ma', $lead->getEmail());
        self::assertSame('Site web', $lead->getSource());
        self::assertNull($lead->getEstimatedAmount());
        self::assertNotNull($lead->getConsentGivenAt());
        self::assertSame(1, $lead->getStage()->getId());
        self::assertNotNull($lead->getAssignedTo());
        self::assertSame($commercial->getId(), $lead->getAssignedTo()->getId());
    }

    public function testKnownContactAddsNoteWithoutCreatingNewLead(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $nouveau = $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);
        $commercial = $this->createUser('commercial.known@c3.test');

        $existingLead = (new Lead())
            ->setFirstName('Omar')
            ->setLastName('Bennani')
            ->setEmail('omar.known@exemple.ma')
            ->setCompany('Bennani Consulting')
            ->setCity('Rabat')
            ->setCountry('Maroc')
            ->setSource('LinkedIn')
            ->setScore(10)
            ->setScoreCategory('FROID')
            ->setOutboundCount(0)
            ->setStage($nouveau)
            ->setAssignedTo($commercial)
            ->setNotes('Note existante');
        $em = $this->freshEntityManager();
        $em->persist($existingLead);
        $em->flush();
        $existingId = $existingLead->getId();

        $body = $this->submit($client, [
            'firstName' => 'Omar',
            'lastName' => 'Bennani',
            'email' => 'omar.known@exemple.ma',
            'notes' => 'Nouvelle demande via formulaire',
            'consentCndp' => true,
        ]);

        self::assertResponseStatusCodeSame(200);
        self::assertTrue($body['accepted']);
        self::assertSame((string) $existingId, $body['reference']);

        $em = $this->freshEntityManager();
        $leads = $em->getRepository(Lead::class)->findBy(['emailNormalized' => 'omar.known@exemple.ma']);
        self::assertCount(1, $leads);
        self::assertStringContainsString('Note existante', $leads[0]->getNotes());
        self::assertStringContainsString('Nouvelle demande via formulaire', $leads[0]->getNotes());
    }

    public function testHoneypotWebsiteReturnsSuccessWithoutWriting(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $this->createStage('Nouveau', 1);

        $body = $this->submit($client, [
            'email' => 'spam@exemple.ma',
            'consentCndp' => true,
            'website' => 'http://spam-site.com',
        ]);

        self::assertResponseStatusCodeSame(200);
        self::assertTrue($body['accepted']);
        self::assertNull($body['reference']);

        $em = $this->freshEntityManager();
        $leads = $em->getRepository(Lead::class)->findAll();
        self::assertCount(0, $leads);
    }

    public function testMissingEmailOrConsentReturnsAcceptedFalse(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $this->createStage('Nouveau', 1);

        $body = $this->submit($client, ['consentCndp' => true]);
        self::assertFalse($body['accepted']);
        self::assertNull($body['reference']);

        $body = $this->submit($client, ['email' => 'visiteur@exemple.ma']);
        self::assertFalse($body['accepted']);
    }

    public function testInvalidPhoneReturnsAcceptedFalse(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $this->createStage('Nouveau', 1);

        $body = $this->submit($client, [
            'email' => 'visiteur.phone@exemple.ma',
            'phone' => '0612345678',
            'consentCndp' => true,
        ]);

        self::assertFalse($body['accepted']);
        self::assertSame('Le numéro de téléphone doit commencer par +212.', $body['message']);
    }

    public function testSameResponseForNewAndKnownContact(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $nouveau = $this->createStage('Nouveau', 1);
        $this->createStage('Contacté', 2);
        $commercial = $this->createUser('commercial.same@c3.test');
        $settings = (new AssignmentSettings())->setLastAssignedUser(null);
        $em = $this->freshEntityManager();
        $em->persist($settings);
        $em->flush();

        $payload = [
            'firstName' => 'Lina',
            'lastName' => 'Mansouri',
            'email' => 'lina.same@exemple.ma',
            'consentCndp' => true,
        ];

        $first = $this->submit($client, $payload);
        $second = $this->submit($client, $payload);

        self::assertSame($first['message'], $second['message']);
        self::assertTrue($first['accepted']);
        self::assertTrue($second['accepted']);
        self::assertSame($first['reference'], $second['reference']);
    }

    public function testRateLimitAfterTenRequestsPerIp(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $this->createStage('Nouveau', 1);

        $payload = [
            'email' => 'rate@exemple.ma',
            'consentCndp' => true,
            'website' => 'spam', // honeypot : évite d'écrire des leads
        ];

        for ($i = 0; $i < 10; ++$i) {
            $this->submit($client, $payload, ['REMOTE_ADDR' => '192.0.2.55']);
            self::assertResponseStatusCodeSame(200);
        }

        $this->submit($client, $payload, ['REMOTE_ADDR' => '192.0.2.55']);
        self::assertResponseStatusCodeSame(429);
    }
}
