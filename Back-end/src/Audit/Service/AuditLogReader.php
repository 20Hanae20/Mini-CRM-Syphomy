<?php

namespace App\Audit\Service;

use App\Audit\Enum\AuditAction;
use App\Audit\Enum\AuditEntityType;
use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class AuditLogReader
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function list(?string $entityType = null, ?string $search = null): array
    {
        $repository = $this->entityManager->getRepository(AuditLog::class);
        $qb = $repository->createQueryBuilder('a')
            ->leftJoin('a.actor', 'actor')
            ->addSelect('actor')
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC');

        $normalizedType = null !== $entityType ? trim($entityType) : '';
        if ('' !== $normalizedType) {
            $types = $this->expandEntityType($normalizedType);
            $qb->andWhere('a.entityType IN (:entityTypes)')
                ->setParameter('entityTypes', $types);
        }

        /** @var list<AuditLog> $rows */
        $rows = $qb->getQuery()->getResult();
        $items = [];
        foreach ($rows as $row) {
            $item = $this->serialize($row);
            if (null !== $search && '' !== trim($search)) {
                $haystack = mb_strtolower(
                    $item['actorName'].' '.$item['action'].' '.$item['entityLabel'].' '.$item['entityType'],
                );
                if (!str_contains($haystack, mb_strtolower(trim($search)))) {
                    continue;
                }
            }
            $items[] = $item;
        }

        return $items;
    }

    /** @return list<string> */
    private function expandEntityType(string $entityType): array
    {
        $normalized = AuditEntityType::normalize($entityType);

        return match ($normalized) {
            AuditEntityType::USER => ['User', 'USER', 'Auth', 'AUTH'],
            AuditEntityType::LEAD => ['Lead', 'LEAD'],
            AuditEntityType::SETTINGS => ['Assignment', 'ASSIGNMENT', 'AssignmentSettings', 'AppSettings', 'Settings', 'SETTINGS'],
            default => [$entityType, $normalized],
        };
    }

    /** @return array<string, mixed> */
    private function serialize(AuditLog $log): array
    {
        $actor = $log->getActor();
        $actorName = $actor instanceof User
            ? (trim($actor->getFirstName().' '.$actor->getLastName()) ?: $actor->getEmail())
            : 'Systeme';

        $before = $this->decodeSnapshot($log->getBeforeValue());
        $after = $this->decodeSnapshot($log->getAfterValue());
        $entityType = AuditEntityType::normalize($log->getEntityType());
        $entityId = $log->getEntityId();
        $entityLabel = AuditEntityType::labelFromPayload($entityType, $after)
            ?: AuditEntityType::labelFromPayload($entityType, $before)
            ?: AuditEntityType::labelFromEntity($entityType, $entityId, $this->entityManager);

        $action = AuditAction::normalize($log->getAction());
        if ('USER_STATUS_UPDATED' === $log->getAction()) {
            $active = $after['isActive'] ?? ($before['isActive'] ?? null);
            $action = false === $active ? AuditAction::DESACTIVATION_UTILISATEUR : AuditAction::ACTIVATION_UTILISATEUR;
        }

        return [
            'id' => (string) $log->getId(),
            'actorId' => $actor instanceof User ? (string) $actor->getId() : null,
            'actorName' => $actorName,
            'action' => $action,
            'entityType' => $entityType,
            'entityId' => null !== $entityId ? (string) $entityId : null,
            'entityLabel' => $entityLabel,
            'before' => $before,
            'after' => $after,
            'createdAt' => $log->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    /** @return array<string, mixed>|null */
    private function decodeSnapshot(?string $value): ?array
    {
        if (null === $value || '' === trim($value)) {
            return null;
        }
        try {
            $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return ['value' => $value];
        }
        if (!is_array($decoded)) {
            return ['value' => $decoded];
        }
        unset($decoded[AuditLogger::IP_META_KEY]);

        return [] === $decoded ? null : $decoded;
    }
}
