<?php

namespace App\Enrichment;

use App\Entity\Lead;

/**
 * Fournisseur d'enrichissement factice (mode ENRICHISSEMENT_MODE=mock).
 * Retourne des donnees fixes pour permettre de tester le pipeline
 * d'enrichissement (message, handler, table lead_enrichment) sans API.
 */
final class MockProvider implements EnrichmentProviderInterface
{
    public function enrich(Lead $lead): array
    {
        $company = $lead->getCompany() ?? trim($lead->getFirstName().' '.$lead->getLastName());

        return [
            'company' => $company,
            'industry' => 'Information Technology',
            'country' => 'Morocco',
            'website' => null,
            'hunter_organization' => $company,
            'hunter_emails' => [],
            'country_data' => [
                'name' => 'Morocco',
                'capital' => 'Rabat',
            ],
        ];
    }
}
