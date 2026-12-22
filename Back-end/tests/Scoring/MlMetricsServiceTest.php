<?php

namespace App\Tests\Scoring;

use App\Scoring\Service\MlMetricsService;
use PHPUnit\Framework\TestCase;

final class MlMetricsServiceTest extends TestCase
{
    public function testAucSeparatesWonAndLostLeads(): void
    {
        $service = new MlMetricsService($this->createStub(\App\Repository\LeadRepository::class));

        $perfect = $service->auc([
            ['score' => 90.0, 'label' => 1],
            ['score' => 80.0, 'label' => 1],
            ['score' => 30.0, 'label' => 0],
            ['score' => 10.0, 'label' => 0],
        ]);
        self::assertSame(1.0, $perfect);

        $inverted = $service->auc([
            ['score' => 10.0, 'label' => 1],
            ['score' => 90.0, 'label' => 0],
        ]);
        self::assertSame(0.0, $inverted);

        $tied = $service->auc([
            ['score' => 50.0, 'label' => 1],
            ['score' => 50.0, 'label' => 0],
        ]);
        self::assertSame(0.5, $tied);
    }

    public function testAucNeedsBothClasses(): void
    {
        $service = new MlMetricsService($this->createStub(\App\Repository\LeadRepository::class));

        self::assertNull($service->auc([]));
        self::assertNull($service->auc([['score' => 80.0, 'label' => 1]]));
    }

    public function testAlertOnlyWhenDropExceedsThreshold(): void
    {
        $service = new MlMetricsService($this->createStub(\App\Repository\LeadRepository::class));

        self::assertEqualsWithDelta(0.15, $service->alertDrop(0.80, 0.65), 1e-9);
        self::assertNull($service->alertDrop(0.80, 0.72));
        self::assertNull($service->alertDrop(0.80, 0.70));
        self::assertNull($service->alertDrop(null, 0.70));
        self::assertNull($service->alertDrop(0.80, null));
    }
}
