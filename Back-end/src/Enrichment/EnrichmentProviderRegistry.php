<?php

namespace App\Enrichment;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Selectionne le fournisseur d'enrichissement en fonction de
 * ENRICHISSEMENT_MODE (mock par defaut, real si "real").
 */
final class EnrichmentProviderRegistry
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function getProvider(): EnrichmentProviderInterface
    {
        $mode = $_ENV['ENRICHISSEMENT_MODE'] ?? 'mock';

        if ('real' === $mode) {
            return new RealProvider($this->httpClient);
        }

        return new MockProvider();
    }
}
