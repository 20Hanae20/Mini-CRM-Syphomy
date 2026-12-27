<?php

namespace App\Enrichment\Service;

use Psr\Cache\CacheItemInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Geocode une ville via Nominatim (OpenStreetMap).
 * - User-Agent explicite exige par la politique d'usage Nominatim
 * - 1 requete maximum par seconde
 * - resultats mis en cache 30 jours (echecs 1 h).
 */
final class GeoService
{
    public const ATTRIBUTION = '© OpenStreetMap contributors';
    public const NOMINATIM_URL = 'https://nominatim.openstreetmap.org/search';
    public const USER_AGENT = 'Mini-CRM-Syphomy';

    private const CACHE_TTL = 2592000;
    private const MISS_TTL = 60;
    private const MIN_INTERVAL_SECONDS = 1.0;

    private static float $lastRequestAt = 0.0;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly float $minIntervalSeconds = self::MIN_INTERVAL_SECONDS,
    ) {
    }

    /**
     * @return array{city: string, lat: float, lon: float, displayName: string|null, attribution: string}|null
     */
    public function geocodeCity(string $city): ?array
    {
        $city = trim($city);
        if ('' === $city) {
            return null;
        }

        $key = 'enrichment.geo.v2.'.md5(mb_strtolower($city));
        /** @var array{city: string, lat: float, lon: float, displayName: string|null, attribution: string}|array{} $result */
        $result = $this->cache->get($key, function (CacheItemInterface $item) use ($city): array {
            $coords = $this->fetchCoordinates($city);
            $item->expiresAfter(null === $coords ? self::MISS_TTL : self::CACHE_TTL);

            return $coords ?? [];
        });

        return [] === $result ? null : $result;
    }

    /**
     * @return array{city: string, lat: float, lon: float, displayName: string|null, attribution: string}|null
     */
    private function fetchCoordinates(string $city): ?array
    {
        $this->throttle();

        try {
            $response = $this->httpClient->request('GET', self::NOMINATIM_URL, [
                'query' => [
                    'q' => $city,
                    'format' => 'jsonv2',
                    'limit' => 1,
                ],
                'headers' => [
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'application/json',
                    'Accept-Language' => 'fr',
                ],
                'timeout' => 5,
            ]);
            $data = $response->toArray(false);
            $first = $data[0] ?? null;
            if (!is_array($first) || !is_numeric($first['lat'] ?? null) || !is_numeric($first['lon'] ?? null)) {
                return null;
            }

            $displayName = $first['display_name'] ?? null;

            return [
                'city' => $city,
                'lat' => (float) $first['lat'],
                'lon' => (float) $first['lon'],
                'displayName' => is_string($displayName) ? $displayName : null,
                'attribution' => self::ATTRIBUTION,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function throttle(): void
    {
        if ($this->minIntervalSeconds <= 0.0) {
            self::$lastRequestAt = microtime(true);

            return;
        }

        $now = microtime(true);
        $elapsed = $now - self::$lastRequestAt;
        if (self::$lastRequestAt > 0.0 && $elapsed < $this->minIntervalSeconds) {
            usleep((int) ceil(($this->minIntervalSeconds - $elapsed) * 1_000_000));
        }
        self::$lastRequestAt = microtime(true);
    }
}
