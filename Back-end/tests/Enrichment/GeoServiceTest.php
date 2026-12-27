<?php

namespace App\Tests\Enrichment;

use App\Enrichment\Service\GeoService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class GeoServiceTest extends TestCase
{
    public function testGeocodesCityWithNominatimAndCachesResult(): void
    {
        $requests = 0;
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests): MockResponse {
            ++$requests;
            self::assertStringContainsString('nominatim.openstreetmap.org/search', $url);
            $flatHeaders = [];
            foreach ($options['headers'] ?? [] as $name => $value) {
                foreach ((array) $value as $item) {
                    $flatHeaders[] = \is_string($name) ? $name.': '.$item : (string) $item;
                }
            }
            self::assertStringContainsString('Mini-CRM-Syphomy', implode("\n", $flatHeaders));

            return new MockResponse(json_encode([
                ['lat' => '33.5731', 'lon' => '-7.5898', 'display_name' => 'Casablanca, Morocco'],
            ], \JSON_THROW_ON_ERROR));
        });

        $service = new GeoService($client, new ArrayAdapter(), 0.0);

        $first = $service->geocodeCity('Casablanca');
        self::assertNotNull($first);
        self::assertSame(33.5731, $first['lat']);
        self::assertSame(-7.5898, $first['lon']);
        self::assertSame('Casablanca, Morocco', $first['displayName']);
        self::assertSame(GeoService::ATTRIBUTION, $first['attribution']);

        $second = $service->geocodeCity('Casablanca');
        self::assertNotNull($second);
        self::assertSame(1, $requests, 'Le geocodage doit etre mis en cache.');
    }

    public function testReturnsNullForEmptyOrUnknownCity(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse('[]'));
        $service = new GeoService($client, new ArrayAdapter(), 0.0);

        self::assertNull($service->geocodeCity('   '));
        self::assertNull($service->geocodeCity('Ville inconnue'));
    }
}
