<?php

namespace App\PublicLead\Service;

use Psr\Cache\CacheItemPoolInterface;

final class PublicLeadRateLimiter
{
    private const LIMIT = 10;
    private const WINDOW_SECONDS = 60;

    public function __construct(private readonly CacheItemPoolInterface $cache)
    {
    }

    public function isAllowed(string $ip): bool
    {
        $key = 'public_lead_rate_' . md5($ip);
        $now = time();

        $item = $this->cache->getItem($key);
        $timestamps = $item->isHit() ? (array) $item->get() : [];

        // On ne garde que les requêtes dans la fenêtre d'une minute.
        $timestamps = array_values(array_filter(
            $timestamps,
            static fn (int $ts): bool => ($now - $ts) < self::WINDOW_SECONDS,
        ));

        if (count($timestamps) >= self::LIMIT) {
            $item->set($timestamps)->expiresAfter(self::WINDOW_SECONDS);
            $this->cache->save($item);

            return false;
        }

        $timestamps[] = $now;
        $item->set($timestamps)->expiresAfter(self::WINDOW_SECONDS);
        $this->cache->save($item);

        return true;
    }
}
