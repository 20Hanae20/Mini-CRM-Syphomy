<?php

namespace App\Tests\Enrichment;

use App\Enrichment\MockProvider;
use App\Entity\Lead;
use PHPUnit\Framework\TestCase;

final class MockProviderTest extends TestCase
{
    public function testReturnsFixedEnrichmentData(): void
    {
        $lead = (new Lead())
            ->setFirstName('Sara')
            ->setLastName('El Amrani')
            ->setCompany('Atlas Digital')
            ->setCountry('Maroc');

        $provider = new MockProvider();
        $data = $provider->enrich($lead);

        self::assertSame('Atlas Digital', $data['company']);
        self::assertSame('Information Technology', $data['industry']);
        self::assertSame('Morocco', $data['country']);
        self::assertNull($data['website']);
        self::assertSame([], $data['hunter_emails']);
    }
}
