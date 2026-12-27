<?php

namespace App\Enrichment;

use App\Entity\Lead;

interface EnrichmentProviderInterface
{
    /**
     * Enrichit une fiche lead avec les donnees des fournisseurs externes.
     *
     * @return array<string, mixed>
     */
    public function enrich(Lead $lead): array;
}
