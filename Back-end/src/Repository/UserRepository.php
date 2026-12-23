<?php

namespace App\Repository;

use App\Entity\Lead;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * @return list<array{0: User, leadsCount: int|string, activeLeadsCount: int|string}>
     */
    public function findAllWithLeadCounts(?User $onlyUser = null): array
    {
        $queryBuilder = $this->createQueryBuilder('u')
            ->select(
                'u, COUNT(l.id) AS leadsCount, '
                .'COALESCE(SUM(CASE WHEN stage.position BETWEEN 1 AND 4 THEN 1 ELSE 0 END), 0) AS activeLeadsCount',
            )
            ->leftJoin(Lead::class, 'l', Join::WITH, 'l.assignedTo = u AND l.deletedAt IS NULL')
            ->leftJoin('l.stage', 'stage')
            ->groupBy('u.id')
            ->orderBy('u.id', 'ASC');

        if (null !== $onlyUser) {
            $queryBuilder->andWhere('u = :user')->setParameter('user', $onlyUser);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
