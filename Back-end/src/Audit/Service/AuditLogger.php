<?php

namespace App\Audit\Service;

use App\Entity\AuditLog;
use App\Entity\User;
use App\Shared\Contract\AuditLoggerInterface;
use Doctrine\ORM\EntityManagerInterface;

final class AuditLogger implements AuditLoggerInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function log(string $action, array $context = []): void
    {
        $actor = $context['actor'] ?? null;
        $auditLog = (new AuditLog())
            ->setAction($action)
            ->setEntityType((string) ($context['entityType'] ?? 'Auth'))
            ->setEntityId(isset($context['entityId']) ? (int) $context['entityId'] : null)
            ->setActor($actor instanceof User ? $actor : null)
            ->setBeforeValue(isset($context['beforeValue']) ? (string) $context['beforeValue'] : null)
            ->setAfterValue(isset($context['afterValue']) ? (string) $context['afterValue'] : null);

        $this->entityManager->persist($auditLog);
        $this->entityManager->flush();
    }
}
// The purpose is to keep a history of important actions performed in the application.
