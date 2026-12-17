<?php

namespace App\Tests\Shared;

use App\Shared\Normalizer\LeadNormalizer;
use App\Shared\Normalizer\UserNormalizer;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class NormalizerTest extends TestCase
{
    public function testUserNormalizerReturnsContractFieldsWithoutSecrets(): void
    {
        $user = (new UserNormalizer())->normalize([
            'id' => 12,
            'firstName' => 'Hanae',
            'lastName' => 'Example',
            'email' => 'hanae@example.test',
            'role' => 'ROLE_ADMIN',
            'phone' => '+212600000000',
            'city' => 'Rabat',
            'isActive' => true,
            'approvalStatus' => 'APPROVED',
            'createdAt' => new DateTimeImmutable('2026-01-10 09:00:00', new DateTimeZone('Africa/Casablanca')),
            'password_hash' => 'must-not-leak',
        ]);

        self::assertSame('12', $user['id']);
        self::assertSame('2026-01-10T08:00:00Z', $user['createdAt']);
        self::assertArrayNotHasKey('password_hash', $user);
        self::assertSame([
            'id', 'firstName', 'lastName', 'email', 'role', 'phone', 'city',
            'isActive', 'approvalStatus', 'createdAt',
        ], array_keys($user));
    }

    public function testLeadNormalizerPreservesFrontendNamesAndNumericStageId(): void
    {
        $lead = (new LeadNormalizer())->normalize([
            'id' => 12,
            'stageId' => '3',
            'estimatedAmount' => 1250,
            'assigneeId' => 7,
            'notes' => 'Interested',
            'score' => 80,
            'scoreCategory' => 'HOT',
            'outboundCount' => 2,
            'isAnonymized' => false,
            'consentAt' => '2026-01-10T09:00:00+01:00',
        ]);

        self::assertSame('12', $lead['id']);
        self::assertSame(3, $lead['stageId']);
        self::assertSame('7', $lead['assigneeId']);
        self::assertSame('2026-01-10T08:00:00Z', $lead['consentAt']);
        self::assertArrayHasKey('estimatedAmount', $lead);
        self::assertArrayHasKey('scoreCategory', $lead);
        self::assertArrayHasKey('outboundCount', $lead);
        self::assertArrayHasKey('isAnonymized', $lead);
    }

    public function testLeadNormalizerRejectsStageOutsideTheContractRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new LeadNormalizer())->normalize(['id' => 'lead-1', 'stageId' => 7]);
    }
}
