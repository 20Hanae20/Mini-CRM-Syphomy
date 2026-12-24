<?php

namespace App\Audit\Service;

use App\Entity\AuditLog;
use App\Entity\User;
use App\Shared\Contract\AuditLoggerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Records who did what, with before/after snapshots and the client IP.
 *
 * Context keys:
 * - actor: ?User
 * - entityType: string (normalized to the Front-end codes: LEAD, USER, SETTINGS)
 * - entityId: int|string|null
 * - before / beforeValue: array|string|null
 * - after / afterValue: array|string|null
 * - ip: ?string (defaults to the current request client IP)
 */
final class AuditLogger implements AuditLoggerInterface
{
    public const IP_META_KEY = '_ip';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ?RequestStack $requestStack = null,
    ) {
    }

    public function log(string $action, array $context = []): void
    {
        $actor = $context['actor'] ?? null;
        $entityType = isset($context['entityType']) ? (string) $context['entityType'] : 'Auth';
        $entityId = $context['entityId'] ?? null;
        $before = $this->encodeSnapshot($context['before'] ?? $context['beforeValue'] ?? null);
        $after = $this->encodeSnapshot($context['after'] ?? $context['afterValue'] ?? null);

        $ip = $context['ip'] ?? $this->requestStack?->getCurrentRequest()?->getClientIp();
        if (is_string($ip) && '' !== trim($ip)) {
            $before = $this->withIp($before, trim($ip));
        }

        $auditLog = (new AuditLog())
            ->setAction($action)
            ->setEntityType($entityType)
            ->setEntityId(is_numeric($entityId) ? (int) $entityId : null)
            ->setActor($actor instanceof User ? $actor : null)
            ->setBeforeValue($before)
            ->setAfterValue($after);

        $this->entityManager->persist($auditLog);
        $this->entityManager->flush();
    }

    private function encodeSnapshot(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }
        if (is_string($value)) {
            return '' === trim($value) ? null : $value;
        }
        if (!is_array($value)) {
            return json_encode(['value' => $value], JSON_THROW_ON_ERROR);
        }

        return json_encode($value, JSON_THROW_ON_ERROR);
    }

    private function withIp(?string $snapshot, string $ip): string
    {
        $decoded = null !== $snapshot ? json_decode($snapshot, true) : null;
        if (!is_array($decoded)) {
            $decoded = null !== $snapshot && '' !== $snapshot ? ['value' => $snapshot] : [];
        }
        $decoded[self::IP_META_KEY] = $ip;

        return json_encode($decoded, JSON_THROW_ON_ERROR);
    }
}
