<?php

namespace App\Tests\Scoring;

use App\DataFixtures\AppFixtures;
use App\Entity\Lead;
use App\Entity\MlModelVersion;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class MlRoutesTest extends WebTestCase
{
    private function bootSchema(): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        (new AppFixtures($hasher))->load($entityManager);
    }

    private function login($client, string $email, string $password): string
    {
        $client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['HTTP_CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => $email, 'password' => $password], \JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(200);

        $payload = json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('accessToken', $payload);

        return $payload['accessToken'];
    }

    private function firstLeadId(): int
    {
        $lead = static::getContainer()->get('doctrine')->getManager()
            ->getRepository(Lead::class)
            ->findOneBy([], ['id' => 'ASC']);
        self::assertNotNull($lead);

        return $lead->getId();
    }

    public function testLeadScoreReturnsRulesWhenMlIsNotConfigured(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $token = $this->login($client, 'admin@crm.ma', 'Admin123');
        $leadId = $this->firstLeadId();

        $client->request('GET', '/api/v1/leads/'.$leadId.'/score', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame((string) $leadId, $data['leadId']);
        self::assertSame('RULES', $data['source']);
        self::assertFalse($data['mlAvailable']);
        self::assertFalse($data['mlConfigured']);
        self::assertNull($data['ml']);
        self::assertArrayHasKey('score', $data['rules']);
        self::assertArrayHasKey('category', $data['rules']);
    }

    public function testRescoreNeverBlocksWhenMlServiceIsDown(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $token = $this->login($client, 'admin@crm.ma', 'Admin123');
        $leadId = $this->firstLeadId();

        $client->request('POST', '/api/v1/leads/'.$leadId.'/rescore', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);

        self::assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('RULES', $data['source']);
        self::assertFalse($data['mlAvailable']);
    }

    public function testLeadScoreRequiresAuthentication(): void
    {
        $client = static::createClient();
        $this->bootSchema();

        $client->request('GET', '/api/v1/leads/'.$this->firstLeadId().'/score');

        self::assertResponseStatusCodeSame(401);
    }

    public function testMlRegistryEndpointsExposeLocalState(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $token = $this->login($client, 'admin@crm.ma', 'Admin123');
        $headers = ['HTTP_AUTHORIZATION' => 'Bearer '.$token];

        $client->request('GET', '/api/v1/ml/models', [], [], $headers);
        self::assertResponseIsSuccessful();
        $models = json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame([], $models['items']);
        self::assertNull($models['activeId']);
        self::assertFalse($models['mlConfigured']);

        $client->request('GET', '/api/v1/ml/metrics', [], [], $headers);
        self::assertResponseIsSuccessful();
        $metrics = json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertNull($metrics['modelVersion']);
        self::assertNull($metrics['metrics']);

        $client->request('POST', '/api/v1/ml/retrain', [], [], $headers);
        self::assertResponseStatusCodeSame(503);
    }

    public function testActivateRequiresAdminAndActivatesModelLocally(): void
    {
        $client = static::createClient();
        $this->bootSchema();
        $entityManager = static::getContainer()->get('doctrine')->getManager();

        $model = (new MlModelVersion())
            ->setVersion('ml-v1')
            ->setStatus(MlModelVersion::STATUS_CANDIDATE)
            ->setMetrics(['accuracy' => 0.84])
            ->setTrainedAt(new \DateTimeImmutable());
        $entityManager->persist($model);
        $entityManager->flush();
        $modelId = $model->getId();
        self::assertNotNull($modelId);

        $commercialToken = $this->login($client, 'commercial@crm.ma', 'Commercial123');
        $client->request('POST', '/api/v1/ml/models/'.$modelId.'/activate', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$commercialToken,
        ]);
        self::assertResponseStatusCodeSame(403);

        $adminToken = $this->login($client, 'admin@crm.ma', 'Admin123');
        $adminHeaders = ['HTTP_AUTHORIZATION' => 'Bearer '.$adminToken];
        $client->request('POST', '/api/v1/ml/models/'.$modelId.'/activate', [], [], $adminHeaders);

        self::assertResponseIsSuccessful();
        $activated = json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(MlModelVersion::STATUS_ACTIVE, $activated['active']['status']);
        self::assertFalse($activated['mlServiceSynced']);

        $client->request('GET', '/api/v1/ml/models', [], [], $adminHeaders);
        $models = json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame((string) $modelId, $models['activeId']);

        $client->request('GET', '/api/v1/ml/metrics', [], [], $adminHeaders);
        $metrics = json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('ml-v1', $metrics['modelVersion']);
        self::assertSame(['accuracy' => 0.84], $metrics['metrics']);
    }
}
