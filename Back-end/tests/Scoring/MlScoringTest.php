<?php

namespace App\Tests\Scoring;

use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Scoring\Service\LeadScoringService;
use App\Scoring\Service\MlClient;
use PHPUnit\Framework\TestCase;

final class MlScoringTest extends TestCase
{
    private function mlClient(?array $response): MlClient
    {
        return new class($response) extends MlClient {
            public function __construct(private readonly ?array $response)
            {
                parent::__construct();
            }

            protected function request(string $method, string $path, ?array $payload = null): ?array
            {
                return $this->response;
            }
        };
    }

    private function lead(int $stagePosition = 1): Lead
    {
        $stage = (new PipelineStage())->setName('Nouveau')->setPosition($stagePosition);

        return (new Lead())
            ->setFirstName('Sara')
            ->setLastName('El Amrani')
            ->setStage($stage)
            ->setPhone('+212600000000')
            ->setCompany('Atlas');
    }

    public function testFallsBackToRulesWhenMlIsUnavailable(): void
    {
        $lead = $this->lead();
        $result = (new LeadScoringService($this->mlClient(null)))->evaluate($lead, 25000);

        self::assertSame('RULES', $result['source']);
        self::assertFalse($result['mlAvailable']);
        self::assertSame($result['rules']['score'], $result['score']);
        self::assertNull($lead->getMlScore());
    }

    public function testUsesMlScoreWhenServiceResponds(): void
    {
        $lead = $this->lead(3);
        $result = (new LeadScoringService(
            $this->mlClient(['score' => 81, 'modelVersion' => 'ml-v2']),
        ))->evaluate($lead, 25000);

        self::assertSame('ML', $result['source']);
        self::assertTrue($result['mlAvailable']);
        self::assertSame(81, $result['score']);
        self::assertSame('CHAUD', $result['category']);
        self::assertSame(81, $lead->getMlScore());
        self::assertSame('CHAUD', $lead->getMlCategory());
        self::assertSame('ml-v2', $lead->getMlModelVersion());
        self::assertNotNull($lead->getMlScoredAt());
    }

    public function testMlClientMapsProbabilityAndRejectsInvalidPayloads(): void
    {
        $mapped = $this->mlClient(['probability' => 0.78, 'model_version' => 'v3'])->score([]);

        self::assertNotNull($mapped);
        self::assertSame(78, $mapped['score']);
        self::assertSame('CHAUD', $mapped['category']);
        self::assertSame('v3', $mapped['modelVersion']);

        self::assertNull($this->mlClient(['unexpected' => true])->score([]));
        self::assertNull($this->mlClient(null)->score([]));
    }

    public function testRulesScoringIsUnchangedWithoutMl(): void
    {
        $lead = $this->lead(5)->setPhone(null)->setCompany(null);
        $rules = (new LeadScoringService())->computeForLead($lead, 25000, 2);

        self::assertSame(20, $rules['score']);
        self::assertSame('FROID', $rules['category']);
    }
}
