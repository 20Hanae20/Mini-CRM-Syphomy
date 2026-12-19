<?php

namespace App\Tests\Scoring;

use App\Scoring\Service\LeadScoringService;
use PHPUnit\Framework\TestCase;

final class LeadScoringServiceTest extends TestCase
{
    public function testHotLeadMatchesFrontRules(): void
    {
        $service = new LeadScoringService();
        $nowMs = (new \DateTimeImmutable('2026-12-12T12:00:00Z'))->getTimestamp() * 1000;
        $result = $service->compute([
            'phone' => '+212612345678',
            'company' => 'Atlas Tech',
            'estimatedAmount' => 50000,
            'stageId' => 3,
            'outboundCount' => 3,
            'scoreAmountThreshold' => 25000,
            'lastActivityAt' => '2026-12-10T12:00:00Z',
            'nowMs' => $nowMs,
        ]);

        self::assertSame(85, $result['score']);
        self::assertSame('CHAUD', $result['category']);
    }

    public function testInactiveLeadLosesFifteenPointsOnlyInStagesOneToFour(): void
    {
        $service = new LeadScoringService();
        $nowMs = (new \DateTimeImmutable('2026-12-12T12:00:00Z'))->getTimestamp() * 1000;
        $base = [
            'phone' => '+212612345678',
            'company' => 'Atlas',
            'estimatedAmount' => 50000,
            'outboundCount' => 1,
            'scoreAmountThreshold' => 25000,
            'lastActivityAt' => '2026-11-01T12:00:00Z',
            'nowMs' => $nowMs,
        ];

        $active = $service->compute($base + ['stageId' => 4]);
        $closed = $service->compute($base + ['stageId' => 5]);

        self::assertSame(50, $active['score']);
        self::assertSame('TIEDE', $active['category']);
        self::assertSame(65, $closed['score']);
        self::assertSame('TIEDE', $closed['category']);
    }

    public function testOutboundBonusIsCappedAtThirtyAndScoreIsBounded(): void
    {
        $service = new LeadScoringService();
        $result = $service->compute([
            'phone' => '+212612345678',
            'company' => 'Atlas',
            'estimatedAmount' => 50000,
            'outboundCount' => 100,
            'stageId' => 5,
            'scoreAmountThreshold' => 25000,
        ]);

        self::assertSame(85, $result['score']);
        self::assertSame('CHAUD', $result['category']);
    }

    public function testCategories(): void
    {
        $service = new LeadScoringService();
        $cold = $service->compute(['stageId' => 5, 'outboundCount' => 0]);
        $warm = $service->compute(['phone' => '1', 'company' => 'Atlas', 'outboundCount' => 1, 'stageId' => 5]);
        $hot = $service->compute([
            'phone' => '1',
            'company' => 'Atlas',
            'estimatedAmount' => 50000,
            'outboundCount' => 3,
            'stageId' => 5,
            'scoreAmountThreshold' => 25000,
        ]);

        self::assertSame('FROID', $cold['category']);
        self::assertSame('TIEDE', $warm['category']);
        self::assertSame('CHAUD', $hot['category']);
    }
}
