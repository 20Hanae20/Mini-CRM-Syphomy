<?php

namespace App\Enrichment\Service;

use Psr\Cache\CacheItemInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Convertit un montant en MAD vers EUR et USD via open.er-api.com.
 * Les taux sont mis en cache 24 h ; si l'API est indisponible, des taux
 * de secours sont utilises pour ne jamais bloquer l'interface.
 */
final class CurrencyConverter
{
    public const SOURCE_URL = 'https://open.er-api.com/v6/latest/MAD';

    private const CACHE_KEY = 'enrichment.currency.rates.mad';
    private const CACHE_TTL = 86400;
    private const FALLBACK_TTL = 300;

    /** Taux de secours (1 MAD en EUR / USD) si l'API est injoignable. */
    private const FALLBACK_RATES = ['EUR' => 0.092, 'USD' => 0.10];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @return array{mad: float, eur: float, usd: float, source: string, updatedAt: string|null, fallback: bool}
     */
    public function convert(float $amountMad): array
    {
        $rates = $this->rates();

        return [
            'mad' => round($amountMad, 2),
            'eur' => round($amountMad * $rates['eur'], 2),
            'usd' => round($amountMad * $rates['usd'], 2),
            'source' => self::SOURCE_URL,
            'updatedAt' => $rates['updatedAt'],
            'fallback' => $rates['fallback'],
        ];
    }

    /**
     * @return array{eur: float, usd: float, updatedAt: string|null, fallback: bool}
     */
    public function rates(): array
    {
        return $this->cache->get(self::CACHE_KEY, function (CacheItemInterface $item): array {
            $fetched = $this->fetchRates();
            $item->expiresAfter($fetched['fallback'] ? self::FALLBACK_TTL : self::CACHE_TTL);

            return $fetched;
        });
    }

    /**
     * @return array{eur: float, usd: float, updatedAt: string|null, fallback: bool}
     */
    private function fetchRates(): array
    {
        try {
            $response = $this->httpClient->request('GET', self::SOURCE_URL, [
                'headers' => ['Accept' => 'application/json'],
                'timeout' => 5,
            ]);
            $data = $response->toArray(false);
            $rates = is_array($data['rates'] ?? null) ? $data['rates'] : [];
            $eur = $rates['EUR'] ?? null;
            $usd = $rates['USD'] ?? null;

            if (is_numeric($eur) && is_numeric($usd) && (float) $eur > 0 && (float) $usd > 0) {
                return [
                    'eur' => (float) $eur,
                    'usd' => (float) $usd,
                    'updatedAt' => $this->formatUpdatedAt($data['time_last_update_utc'] ?? ($data['time_last_update_unix'] ?? null)),
                    'fallback' => false,
                ];
            }
        } catch (\Throwable) {
            // Taux de secours ci-dessous.
        }

        return [
            'eur' => self::FALLBACK_RATES['EUR'],
            'usd' => self::FALLBACK_RATES['USD'],
            'updatedAt' => null,
            'fallback' => true,
        ];
    }

    private function formatUpdatedAt(mixed $value): ?string
    {
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return gmdate('Y-m-d\TH:i:s\Z', (int) $value);
        }
        if (is_string($value) && '' !== trim($value)) {
            $timestamp = strtotime($value);

            return false !== $timestamp ? gmdate('Y-m-d\TH:i:s\Z', $timestamp) : null;
        }

        return null;
    }
}
