<?php

namespace App\Repository;

use App\Entity\MlModelVersion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MlModelVersion>
 */
class MlModelVersionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MlModelVersion::class);
    }

    public function findActive(): ?MlModelVersion
    {
        return $this->findOneBy(
            ['status' => MlModelVersion::STATUS_ACTIVE],
            ['id' => 'DESC'],
        );
    }
}
