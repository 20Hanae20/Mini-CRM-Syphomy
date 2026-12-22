<?php

namespace App\Tests\Scoring;

use App\DataFixtures\AppFixtures;
use App\Entity\Lead;
use App\Repository\LeadRepository;
use App\Scoring\Message\LeadClosedHandler;
use App\Scoring\Message\LeadClosedMessage;
use App\Scoring\Service\LeadScoringService;
use App\Scoring\Service\MlClient;
use Doctrine\ORM\Tools\SchemaTool;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class LeadClosedHandlerTest extends WebTestCase
{
    public function testLearnsFromClosedLeadThenRescoresOpenLeads(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        (new AppFixtures($hasher))->load($entityManager);

        $ml = new class extends MlClient {
            /** @var list<string> */
            public array $paths = [];

            protected function request(string $method, string $path, ?array $payload = null): ?array
            {
                $this->paths[] = $path;

                return ['score' => 90, 'modelVersion' => 'test-model'];
            }
        };

        $lead = $entityManager->getRepository(Lead::class)->findOneBy([], ['id' => 'ASC']);
        self::assertNotNull($lead);
        $leadId = $lead->getId();

        $handler = new LeadClosedHandler(
            $entityManager,
            static::getContainer()->get(LeadRepository::class),
            new LeadScoringService($ml),
            $ml,
            new NullLogger(),
        );
        $handler(new LeadClosedMessage($leadId, true));

        self::assertContains('/learn', $ml->paths);
        self::assertGreaterThan(1, count($ml->paths));

        $entityManager->clear();
        $reloaded = $entityManager->getRepository(Lead::class)->find($leadId);
        self::assertSame(90, $reloaded->getMlScore());
        self::assertSame('test-model', $reloaded->getMlModelVersion());
    }
}
