<?php

namespace App\Repository;

use App\Entity\LeadEnrichment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LeadEnrichment>
 */
class LeadEnrichmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LeadEnrichment::class);
    }

    public function findForLead(int $leadId): ?LeadEnrichment
    {
        return $this->findOneBy(
            ['leadId' => $leadId],
        );
    }
}
