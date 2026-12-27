<?php

namespace App\Tests\Enrichment;

use App\Enrichment\Service\CurrencyConverter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CurrencyConverterTest extends TestCase
{
    public function testConvertsMadToEurAndUsdAndCachesRates(): void
    {
        $requests = 0;
        $client = new MockHttpClient(function () use (&$requests): MockResponse {
            ++$requests;

            return new MockResponse(json_encode([
                'rates' => ['EUR' => 0.09, 'USD' => 0.1],
                'time_last_update_unix' => 1700000000,
            ], \JSON_THROW_ON_ERROR));
        });

        $converter = new CurrencyConverter($client, new ArrayAdapter());

        $first = $converter->convert(1000.0);
        self::assertSame(1000.0, $first['mad']);
        self::assertSame(90.0, $first['eur']);
        self::assertSame(100.0, $first['usd']);
        self::assertFalse($first['fallback']);
        self::assertSame(CurrencyConverter::SOURCE_URL, $first['source']);
        self::assertNotNull($first['updatedAt']);

        $converter->convert(2000.0);
        self::assertSame(1, $requests, 'Les taux doivent etre mis en cache.');
    }

    public function testFallsBackWhenApiIsUnavailable(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['http_code' => 503]));
        $converter = new CurrencyConverter($client, new ArrayAdapter());

        $result = $converter->convert(1000.0);

        self::assertTrue($result['fallback']);
        self::assertGreaterThan(0.0, $result['eur']);
        self::assertGreaterThan(0.0, $result['usd']);
        self::assertNull($result['updatedAt']);
    }
}
