<?php

namespace App\Notification\Mercure;

use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;

/**
 * Signs Mercure subscriber JWTs granting read access to a single private topic.
 */
final class MercureSubscriberTokenFactory
{
    public function __construct(private readonly string $secret)
    {
    }

    public function forTopic(string $topic, int $lifetimeSeconds = 3600): string
    {
        $configuration = Configuration::forSymmetricSigner(new Sha256(), InMemory::plainText($this->secret));
        $now = new \DateTimeImmutable();

        return $configuration->builder()
            ->issuedAt($now)
            ->expiresAt($now->modify('+'.$lifetimeSeconds.' seconds'))
            ->withClaim('mercure', ['subscribe' => [$topic]])
            ->getToken($configuration->signer(), $configuration->signingKey())
            ->toString();
    }
}
