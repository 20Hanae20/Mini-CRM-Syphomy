<?php

namespace App\Tests\Notification;

use App\Auth\Service\ApiTokenManager;
use App\Entity\User;
use App\Notification\Mercure\MercureSubscriberTokenFactory;
use App\Notification\Mercure\MercureTopic;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MercureTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $entityManager;
    private User $commercial;
    private string $token;

    protected function setUp(): void
    {
        static::ensureKernelShutdown();
        parent::setUp();
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $schemaTool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $this->commercial = (new User())
            ->setFirstName('Salma')
            ->setLastName('El Fassi')
            ->setEmail('mercure@crm.test')
            ->setRole('ROLE_COMMERCIAL')
            ->setIsActive(true)
            ->setApprovalStatus('ACTIVE');
        $this->entityManager->persist($this->commercial);
        $this->entityManager->flush();

        $this->token = static::getContainer()->get(ApiTokenManager::class)
            ->issuePair($this->commercial)['accessToken'];
    }

    protected function tearDown(): void
    {
        static::ensureKernelShutdown();
        parent::tearDown();
    }

    public function testTopicIsPrivatePerUser(): void
    {
        $topic = MercureTopic::forUser($this->commercial->getId());
        self::assertSame('http://yallead.local/notifications/'.$this->commercial->getId(), $topic);
        self::assertSame((string) $this->commercial->getId(), MercureTopic::userIdFrom($topic));
        self::assertNull(MercureTopic::userIdFrom('http://yallead.local/notifications/abc'));
    }

    public function testSubscriberTokenGrantsOnlyUserTopic(): void
    {
        /** @var MercureSubscriberTokenFactory $factory */
        $factory = static::getContainer()->get(MercureSubscriberTokenFactory::class);
        $topic = MercureTopic::forUser($this->commercial->getId());
        $jwt = $factory->forTopic($topic);
        $parts = explode('.', $jwt);
        self::assertCount(3, $parts);

        $payload = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/'), true), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([$topic], $payload['mercure']['subscribe']);
    }

    public function testMercureTokenEndpointRequiresAuthAndReturnsPrivateTopic(): void
    {
        $this->client->request('GET', '/api/v1/notifications/mercure-token');
        self::assertResponseStatusCodeSame(401);

        $this->client->request('GET', '/api/v1/notifications/mercure-token', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$this->token,
        ]);
        self::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(MercureTopic::forUser($this->commercial->getId()), $data['topic']);
        self::assertNotEmpty($data['hubUrl']);
        self::assertNotEmpty($data['token']);
    }
}
