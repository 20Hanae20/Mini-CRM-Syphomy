<?php

namespace App\Audit\Enum;

use App\Entity\Lead;
use App\Entity\User;

/**
 * Entity type codes shared with Front-end/src/shared/theme/tokens.js (AUDIT_ENTITY_LABELS).
 */
final class AuditEntityType
{
    public const LEAD = 'LEAD';
    public const USER = 'USER';
    public const SETTINGS = 'SETTINGS';
    public const ASSIGNMENT = 'SETTINGS';

    /**
     * @var array<string, string>
     */
    private const MAP = [
        'Lead' => self::LEAD,
        'LEAD' => self::LEAD,
        'User' => self::USER,
        'USER' => self::USER,
        'Assignment' => self::ASSIGNMENT,
        'ASSIGNMENT' => self::ASSIGNMENT,
        'AssignmentSettings' => self::SETTINGS,
        'AppSettings' => self::SETTINGS,
        'Settings' => self::SETTINGS,
        'SETTINGS' => self::SETTINGS,
        'Auth' => self::USER,
        'AUTH' => self::USER,
    ];

    public static function normalize(string $entityType): string
    {
        return self::MAP[$entityType] ?? strtoupper($entityType);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function labelFromPayload(string $entityType, ?array $payload): string
    {
        if (null === $payload) {
            return '';
        }
        if (
            self::LEAD === self::normalize($entityType)
            && isset($payload['company']) && is_scalar($payload['company'])
            && '' !== trim((string) $payload['company'])
        ) {
            return trim((string) $payload['company']);
        }
        $firstName = isset($payload['firstName']) && is_scalar($payload['firstName']) ? trim((string) $payload['firstName']) : '';
        $lastName = isset($payload['lastName']) && is_scalar($payload['lastName']) ? trim((string) $payload['lastName']) : '';
        $fullName = trim($firstName.' '.$lastName);
        if ('' !== $fullName) {
            return $fullName;
        }
        if (isset($payload['company']) && is_scalar($payload['company']) && '' !== trim((string) $payload['company'])) {
            return trim((string) $payload['company']);
        }
        if (isset($payload['email']) && is_scalar($payload['email']) && '' !== trim((string) $payload['email'])) {
            return trim((string) $payload['email']);
        }

        return '';
    }

    public static function labelFromEntity(string $entityType, ?int $entityId, \Doctrine\ORM\EntityManagerInterface $entityManager): string
    {
        if (null === $entityId) {
            return '';
        }
        $entity = match (self::normalize($entityType)) {
            self::USER => $entityManager->getRepository(User::class)->find($entityId),
            self::LEAD => $entityManager->getRepository(Lead::class)->find($entityId),
            default => null,
        };

        if ($entity instanceof User) {
            return trim($entity->getFirstName().' '.$entity->getLastName()) ?: $entity->getEmail();
        }
        if ($entity instanceof Lead) {
            $name = trim($entity->getFirstName().' '.$entity->getLastName());

            return '' !== $entity->getCompany() ? $entity->getCompany().($name ? ' ('.$name.')' : '') : $name;
        }

        return '';
    }
}
