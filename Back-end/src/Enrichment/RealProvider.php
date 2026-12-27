<?php

namespace App\Enrichment;

use App\Entity\Lead;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fournisseur d'enrichissement reel (mode ENRICHISSEMENT_MODE=real).
 * Appelle la Hunter API (domain-search) et la REST Countries
 * (lookup du pays). Les cles API sont lues depuis l'environnement
 * (HUNTER_API_KEY, RESTCOUNTRIES_API_KEY) et ne doivent jamais
 * etre versionnees dans Git.
 */
final class RealProvider implements EnrichmentProviderInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function enrich(Lead $lead): array
    {
        $domain = $this->resolveDomain($lead);
        if (null === $domain) {
            throw new \RuntimeException('Aucun domaine identifiable pour le lead.');
        }

        $hunterKey = $_ENV['HUNTER_API_KEY'] ?? '';
        if ('' === $hunterKey) {
            throw new \RuntimeException('HUNTER_API_KEY manquant.');
        }

        $restCountriesKey = $_ENV['RESTCOUNTRIES_API_KEY'] ?? '';
        if ('' === $restCountriesKey) {
            throw new \RuntimeException('RESTCOUNTRIES_API_KEY manquant.');
        }

        // Hunter: domain-search (email ou domaine uniquement)
        $hunterUrl = 'https://api.hunter.io/v2/domain-search?domain='.urlencode($domain).'&api_key='.urlencode($hunterKey);
        $hunterResponse = $this->httpClient->request('GET', $hunterUrl, ['headers' => ['Accept' => 'application/json']])->getContent();
        $hunterData = json_decode($hunterResponse, true);
        $organization = $hunterData['data']['organization'] ?? null;
        if (!\is_string($organization)) {
            $organization = null;
        }
        $hunterEmails = $hunterData['data']['emails'] ?? [];

        // REST Countries: le lead peut contenir "Maroc", converti en "Morocco"
        $countryCode = $this->normalizeCountry($lead->getCountry());
        $restUrl = 'https://api.restcountries.com/countries/v5/names.common/'.rawurlencode($countryCode);
        $restResponse = $this->httpClient->request('GET', $restUrl, ['headers' => ['Authorization' => 'Bearer '.$restCountriesKey]])->getContent();
        $restData = json_decode($restResponse, true);
        $countryData = \is_array($restData) ? ($restData[0] ?? null) : null;

        return [
            'company' => $organization,
            'industry' => null,
            'country' => $countryCode,
            'website' => null,
            'hunter_emails' => $hunterEmails,
            'country_data' => $countryData,
        ];
    }

    private function normalizeCountry(string $country): string
    {
        $country = trim($country);
        if ('Maroc' === $country) {
            return 'Morocco';
        }

        return $country;
    }

    private function resolveDomain(Lead $lead): ?string
    {
        if (null !== $lead->getEmail() && str_contains($lead->getEmail(), '@')) {
            return substr($lead->getEmail(), (int) strrpos($lead->getEmail(), '@') + 1);
        }

        $company = $lead->getCompany();
        if (null !== $company && '' !== trim($company)) {
            $domain = trim(preg_replace('#^https?://#', '', $company));
            $domain = trim((string) preg_replace('#^www\.#', '', $domain));
            $domain = basename((string) strtok($domain, '/'));
            if ('' !== $domain) {
                return $domain;
            }
        }

        return null;
    }
}
