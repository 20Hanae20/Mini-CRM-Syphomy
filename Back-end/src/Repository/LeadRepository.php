<?php

namespace App\Repository;

use App\Entity\Lead;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

class LeadRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Lead::class);
    }

    /** @param array<string, mixed> $filters */
    public function export(array $filters): array
    {
        $qb = $this->createQueryBuilder('l')
            ->leftJoin('l.assignedTo', 'assignee')
            ->addSelect('assignee')
            ->leftJoin('l.stage', 'stage')
            ->addSelect('stage')
            ->andWhere('l.deletedAt IS NULL');

        if (!empty($filters['actorId']) && !empty($filters['commercial'])) {
            $qb->andWhere('l.assignedTo = :actorId')
                ->setParameter('actorId', $filters['actorId']);
        }
        if (!empty($filters['stageId'])) {
            $qb->andWhere('l.stage = :stageId')->setParameter('stageId', (int) $filters['stageId']);
        }
        if (!empty($filters['source'])) {
            $qb->andWhere('l.source = :source')->setParameter('source', $filters['source']);
        }
        if (!empty($filters['assigneeId']) && 'UNASSIGNED' === $filters['assigneeId']) {
            $qb->andWhere('l.assignedTo IS NULL');
        } elseif (!empty($filters['assigneeId'])) {
            $qb->andWhere('l.assignedTo = :assigneeId')->setParameter('assigneeId', (int) $filters['assigneeId']);
        }
        if (!empty($filters['category'])) {
            $qb->andWhere('l.scoreCategory = :category')->setParameter('category', $filters['category']);
        }
        if (null !== ($filters['minAmount'] ?? null) && '' !== $filters['minAmount']) {
            $qb->andWhere('l.estimatedAmount >= :minAmount')->setParameter('minAmount', (string) $filters['minAmount']);
        }
        if (null !== ($filters['maxAmount'] ?? null) && '' !== $filters['maxAmount']) {
            $qb->andWhere('l.estimatedAmount <= :maxAmount')->setParameter('maxAmount', (string) $filters['maxAmount']);
        }
        if (!empty($filters['dateFrom'])) {
            $qb->andWhere('l.createdAt >= :dateFrom')->setParameter('dateFrom', new \DateTimeImmutable($filters['dateFrom'].'T00:00:00Z'));
        }
        if (!empty($filters['dateTo'])) {
            $qb->andWhere('l.createdAt <= :dateTo')->setParameter('dateTo', new \DateTimeImmutable(substr($filters['dateTo'], 0, 10).'T23:59:59Z'));
        }
        if (!empty($filters['search'])) {
            $search = '%'.mb_strtolower($filters['search']).'%';
            $qb->andWhere($qb->expr()->orX(
                'LOWER(l.firstName) LIKE :search',
                'LOWER(l.lastName) LIKE :search',
                'LOWER(l.company) LIKE :search',
                'LOWER(l.email) LIKE :search',
                'LOWER(l.phone) LIKE :search',
                'LOWER(l.city) LIKE :search',
                'LOWER(l.country) LIKE :search',
            ))->setParameter('search', $search);
        }

        $sortFields = [
            'id' => 'l.id',
            'firstName' => 'l.firstName',
            'lastName' => 'l.lastName',
            'company' => 'l.company',
            'email' => 'l.email',
            'phone' => 'l.phone',
            'city' => 'l.city',
            'country' => 'l.country',
            'source' => 'l.source',
            'estimatedAmount' => 'l.estimatedAmount',
            'stageId' => 'l.stage',
            'assigneeId' => 'l.assignedTo',
            'version' => 'l.version',
            'score' => 'l.score',
            'scoreCategory' => 'l.scoreCategory',
            'outboundCount' => 'l.outboundCount',
            'createdAt' => 'l.createdAt',
            'updatedAt' => 'l.updatedAt',
            'lastActivityAt' => 'l.lastActivityAt',
            'firstContactedAt' => 'l.firstContactedAt',
        ];
        $sortField = $sortFields[$filters['sortBy'] ?? 'updatedAt'] ?? 'l.updatedAt';
        $sortDir = 'asc' === ($filters['sortDir'] ?? 'desc') ? 'ASC' : 'DESC';

        return $qb->orderBy($sortField, $sortDir)->getQuery()->getResult();
    }

    public function findDuplicate(?string $emailNormalized, ?string $phoneNormalized, ?string $excludeId = null): ?Lead
    {
        if (null === $emailNormalized && null === $phoneNormalized) {
            return null;
        }

        $qb = $this->createQueryBuilder('l')
            ->andWhere('l.deletedAt IS NULL')
            ->setMaxResults(1);

        $conditions = [];
        if (null !== $emailNormalized) {
            $conditions[] = 'l.emailNormalized = :email';
            $qb->setParameter('email', $emailNormalized);
        }
        if (null !== $phoneNormalized) {
            $conditions[] = 'l.phoneNormalized = :phone';
            $qb->setParameter('phone', $phoneNormalized);
        }
        $qb->andWhere(implode(' OR ', $conditions));

        if (null !== $excludeId && is_numeric($excludeId)) {
            $qb->andWhere('l.id != :excludeId')->setParameter('excludeId', (int) $excludeId);
        }

        $result = $qb->getQuery()->getOneOrNullResult();

        return $result instanceof Lead ? $result : null;
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{items: array<int, Lead>, total: int}
     */
    public function search(array $filters, User $actor): array
    {
        $qb = $this->applyActorFilter(
            $this->createQueryBuilder('l')->andWhere('l.deletedAt IS NULL'),
            $actor,
        );
        if (!empty($filters['stageId'])) {
            $qb->andWhere('l.stage = :stageId')
                ->setParameter('stageId', (int) $filters['stageId']);
        }
        if (!empty($filters['source'])) {
            $qb->andWhere('l.source = :source')
                ->setParameter('source', $filters['source']);
        }
        if (!empty($filters['assigneeId']) && 'UNASSIGNED' === $filters['assigneeId']) {
            $qb->andWhere('l.assignedTo IS NULL');
        } elseif (!empty($filters['assigneeId'])) {
            $qb->andWhere('l.assignedTo = :assigneeId')
                ->setParameter('assigneeId', (int) $filters['assigneeId']);
        }
        if (!empty($filters['category'])) {
            $qb->andWhere('l.scoreCategory = :category')
                ->setParameter('category', $filters['category']);
        }
        if (null !== $filters['minAmount'] && '' !== $filters['minAmount']) {
            $qb->andWhere('l.estimatedAmount >= :minAmount')
                ->setParameter('minAmount', (string) $filters['minAmount']);
        }
        if (null !== $filters['maxAmount'] && '' !== $filters['maxAmount']) {
            $qb->andWhere('l.estimatedAmount <= :maxAmount')
                ->setParameter('maxAmount', (string) $filters['maxAmount']);
        }
        if (!empty($filters['dateFrom'])) {
            $qb->andWhere('l.createdAt >= :dateFrom')
                ->setParameter('dateFrom', new \DateTimeImmutable($filters['dateFrom'].'T00:00:00Z'));
        }
        if (!empty($filters['dateTo'])) {
            $qb->andWhere('l.createdAt <= :dateTo')
                ->setParameter('dateTo', new \DateTimeImmutable(substr($filters['dateTo'], 0, 10).'T23:59:59Z'));
        }
        if (!empty($filters['search'])) {
            $search = '%'.mb_strtolower($filters['search']).'%';
            $qb->andWhere(
                $qb->expr()->orX(
                    'LOWER(l.firstName) LIKE :search',
                    'LOWER(l.lastName) LIKE :search',
                    'LOWER(l.company) LIKE :search',
                    'LOWER(l.email) LIKE :search',
                    'LOWER(l.phone) LIKE :search',
                    'LOWER(l.city) LIKE :search',
                    'LOWER(l.country) LIKE :search',
                ),
            )->setParameter('search', $search);
        }

        $countQb = clone $qb;
        $total = (int) $countQb->select('COUNT(l.id)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult();

        $allowedSortFields = [
            'id' => 'l.id',
            'firstName' => 'l.firstName',
            'lastName' => 'l.lastName',
            'company' => 'l.company',
            'email' => 'l.email',
            'phone' => 'l.phone',
            'city' => 'l.city',
            'country' => 'l.country',
            'source' => 'l.source',
            'estimatedAmount' => 'l.estimatedAmount',
            'stageId' => 'l.stage',
            'assigneeId' => 'l.assignedTo',
            'version' => 'l.version',
            'score' => 'l.score',
            'scoreCategory' => 'l.scoreCategory',
            'outboundCount' => 'l.outboundCount',
            'createdAt' => 'l.createdAt',
            'updatedAt' => 'l.updatedAt',
            'lastActivityAt' => 'l.lastActivityAt',
            'firstContactedAt' => 'l.firstContactedAt',
        ];
        $sortField = $allowedSortFields[$filters['sortBy']] ?? 'l.updatedAt';
        $sortDir = 'asc' === $filters['sortDir'] ? 'ASC' : 'DESC';

        $items = $qb->orderBy($sortField, $sortDir)
            ->setFirstResult(($filters['page'] - 1) * $filters['limit'])
            ->setMaxResults($filters['limit'])
            ->getQuery()
            ->getResult();

        return ['items' => $items, 'total' => $total];
    }

    /** @return array<int, Lead> */
    public function findForActor(User $actor): array
    {
        return $this->applyActorFilter(
            $this->createQueryBuilder('l')->andWhere('l.deletedAt IS NULL'),
            $actor,
        )
            ->orderBy('l.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function applyActorFilter(QueryBuilder $queryBuilder, User $actor, string $alias = 'l'): QueryBuilder
    {
        if (1 !== preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $alias)) {
            throw new \InvalidArgumentException('The lead query alias is invalid.');
        }

        if ('ROLE_ADMIN' === $actor->getRole()) {
            return $queryBuilder;
        }

        if ('ROLE_COMMERCIAL' === $actor->getRole()) {
            return $queryBuilder
                ->andWhere(sprintf('%s.assignedTo = :leadActor', $alias))
                ->setParameter('leadActor', $actor);
        }

        return $queryBuilder->andWhere(sprintf('%s.id IS NULL', $alias));
    }
}
