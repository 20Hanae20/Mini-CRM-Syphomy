<?php

namespace App\Assignment\Service;

use App\Assignment\Enum\AssignmentMode;
use App\Entity\AssignmentSettings;
use App\Entity\User;
use App\Shared\Contract\AuditLoggerInterface;
use Doctrine\ORM\EntityManagerInterface;

final class AssignmentSettingsManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AuditLoggerInterface $auditLogger,
    ) {
    }

    public function current(): AssignmentSettings
    {
        $settings = $this->entityManager->getRepository(AssignmentSettings::class)
            ->findOneBy([], ['id' => 'ASC']);

        if ($settings instanceof AssignmentSettings) {
            return $settings;
        }

        $settings = (new AssignmentSettings())->setMode(AssignmentMode::default()->value);
        $this->entityManager->persist($settings);
        $this->entityManager->flush();

        return $settings;
    }

    public function updateMode(string $modeValue, ?User $actor = null): string
    {
        $mode = AssignmentMode::fromValue($modeValue);
        $settings = $this->current();
        $before = $settings->getMode();

        if ($before !== $mode->value) {
            $settings->setMode($mode->value)->setUpdatedAt(new \DateTimeImmutable());
            $this->entityManager->flush();

            $this->auditLogger->log('CHANGEMENT_MODE_ASSIGNATION', [
                'actor' => $actor,
                'entityType' => 'AssignmentSettings',
                'entityId' => $settings->getId(),
                'beforeValue' => $before,
                'afterValue' => $mode->value,
            ]);
        }

        return $mode->value;
    }
}
