<?php

namespace App\Assignment\Service;

use App\Assignment\Enum\AssignmentMode;
use App\Assignment\Message\LeadAssignedMessage;
use App\Entity\Assignment;
use App\Entity\Lead;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Shared\Contract\AuditLoggerInterface;
use App\Shared\Contract\LeadAssignerInterface;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final class AssignmentService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AssignmentSettingsManager $settingsManager,
        private readonly LeadAssignerInterface $assigner,
        private readonly UserRepository $userRepository,
        private readonly MessageBusInterface $bus,
        private readonly AuditLoggerInterface $auditLogger,
    ) {
    }

    public function getOverview(): array
    {
        $settings = $this->settingsManager->current();
        $commercials = [];
        foreach ($this->userRepository->findAllWithLeadCounts() as $row) {
            $user = $row[0];
            if (!$user instanceof User || 'ROLE_COMMERCIAL' !== $user->getRole()) {
                continue;
            }

            $commercials[] = [
                'id' => (string) $user->getId(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'email' => $user->getEmail(),
                'phone' => $user->getPhone(),
                'city' => $user->getCity(),
                'role' => $user->getRole(),
                'isActive' => $user->isActive(),
                'activeLeads' => (int) $row['activeLeadsCount'],
                'totalLeads' => (int) $row['leadsCount'],
            ];
        }

        $unassigned = $this->entityManager->getRepository(Lead::class)
            ->findBy(['assignedTo' => null, 'deletedAt' => null], ['id' => 'ASC']);

        return [
            'mode' => $settings->getMode(),
            'commercials' => $commercials,
            'unassignedLeads' => array_map(
                fn (Lead $lead): array => $this->serializeLead($lead),
                $unassigned,
            ),
        ];
    }

    public function updateMode(string $modeValue, ?User $actor = null): string
    {
        return $this->settingsManager->updateMode($modeValue, $actor);
    }

    /**
     * Assigns the lead to the given assignee (or removes the assignee when null).
     *
     * @return bool true when the assignment changed the lead
     */
    public function assignLead(Lead $lead, ?User $assignee, string $reason, ?User $actor = null): bool
    {
        $current = $lead->getAssignedTo();
        if ($assignee === $current) {
            return false;
        }

        $lead->setAssignedTo($assignee)->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($lead);

        if (null !== $assignee) {
            $assignment = (new Assignment())
                ->setLead($lead)
                ->setAssignee($assignee)
                ->setAssignedBy($actor)
                ->setReason($reason);
            $this->entityManager->persist($assignment);

            $this->auditLogger->log('LEAD_ASSIGNED', [
                'actor' => $actor,
                'entityType' => 'Lead',
                'entityId' => $lead->getId(),
                'beforeValue' => json_encode(['assignedToId' => null !== $current ? $current->getId() : null], JSON_THROW_ON_ERROR),
                'afterValue' => json_encode(['assignedToId' => $assignee->getId(), 'reason' => $reason], JSON_THROW_ON_ERROR),
            ]);

            $this->bus->dispatch(new LeadAssignedMessage((int) $lead->getId(), (int) $assignee->getId()));
        }

        return true;
    }

    /**
     * @param array<int, mixed> $leadIds
     */
    public function bulkAssign(array $leadIds, ?string $assigneeId, ?string $mode, ?User $actor = null): int
    {
        if ([] === $leadIds) {
            throw new ApiException(422, 'leadIds invalide.');
        }

        $leads = [];
        foreach ($leadIds as $leadId) {
            $leads[] = $this->findLead($leadId);
        }

        $modeEnum = null;
        if (null !== $mode && '' !== $mode) {
            $modeEnum = AssignmentMode::fromValue($mode);
        }
        if (null === $assigneeId && null === $modeEnum) {
            throw new ApiException(422, 'assigneeId ou mode requis.');
        }

        $count = 0;
        foreach ($leads as $lead) {
            if (null !== $assigneeId) {
                $assignee = $this->findActiveCommercial($assigneeId);
                if ($this->assignLead($lead, $assignee, 'MANUAL', $actor)) {
                    ++$count;
                }
            } elseif (AssignmentMode::MANUAL === $modeEnum) {
                throw new ApiException(422, 'Le mode MANUAL ne permet pas d\'assignation automatique.');
            } else {
                $pickedId = $this->assigner->pickNext(['lead' => $lead->getId()]);
                if (null === $pickedId) {
                    continue;
                }
                $assignee = $this->entityManager->getRepository(User::class)->find((int) $pickedId);
                if (!$assignee instanceof User) {
                    continue;
                }
                if ($this->assignLead($lead, $assignee, $modeEnum->value, $actor)) {
                    ++$count;
                }
            }
        }

        $this->auditLogger->log('ASSIGNMENT_MASSE', [
            'actor' => $actor,
            'entityType' => 'Assignment',
            'entityId' => null,
            'afterValue' => json_encode(['assignedCount' => $count], JSON_THROW_ON_ERROR),
        ]);

        return $count;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getHistory(Lead $lead): array
    {
        $rows = $this->entityManager->getRepository(Assignment::class)
            ->findBy(['lead' => $lead], ['assignedAt' => 'DESC']);

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'id' => 'ah-'.$row->getId(),
                'leadId' => (string) $row->getLead()->getId(),
                'fromUserId' => null !== $row->getAssignedBy() ? (string) $row->getAssignedBy()->getId() : null,
                'toUserId' => null !== $row->getAssignee() ? (string) $row->getAssignee()->getId() : null,
                'mode' => $row->getReason(),
                'createdAt' => $row->getAssignedAt()->format('Y-m-d\TH:i:s\Z'),
            ];
        }

        return $result;
    }

    /**
     * Assigns unassigned leads according to the configured mode.
     */
    public function assignPending(): int
    {
        $settings = $this->settingsManager->current();
        if (AssignmentMode::MANUAL === AssignmentMode::fromValue($settings->getMode())) {
            return 0;
        }

        $leads = $this->entityManager->getRepository(Lead::class)
            ->findBy(['assignedTo' => null, 'deletedAt' => null], ['id' => 'ASC']);

        $count = 0;
        foreach ($leads as $lead) {
            $pickedId = $this->assigner->pickNext(['lead' => $lead->getId()]);
            if (null === $pickedId) {
                continue;
            }
            $assignee = $this->entityManager->getRepository(User::class)->find((int) $pickedId);
            if (!$assignee instanceof User) {
                continue;
            }
            if ($this->assignLead($lead, $assignee, $settings->getMode(), null)) {
                ++$count;
            }
        }

        return $count;
    }

    public function findLead(mixed $id): Lead
    {
        $leadId = $this->resolveId($id);
        $lead = null !== $leadId ? $this->entityManager->getRepository(Lead::class)->find($leadId) : null;
        if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
            throw new ApiException(404, 'Lead introuvable.');
        }

        return $lead;
    }

    public function findActiveCommercial(mixed $assigneeId): User
    {
        $userId = $this->resolveId($assigneeId);
        if (null === $userId) {
            throw new ApiException(422, 'Utilisateur invalide.');
        }

        $user = $this->entityManager->getRepository(User::class)->find($userId);
        if (
            !$user instanceof User
            || !$user->isActive()
            || 'ACTIVE' !== $user->getApprovalStatus()
            || 'ROLE_COMMERCIAL' !== $user->getRole()
        ) {
            throw new ApiException(422, 'Le commercial selectionne est inactif ou introuvable.');
        }

        return $user;
    }

    private function resolveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        throw new ApiException(422, 'Identifiant invalide.');
    }

    /** @return array<string, mixed> */
    public function serializeLead(Lead $lead): array
    {
        return [
            'id' => (string) $lead->getId(),
            'firstName' => $lead->getFirstName(),
            'lastName' => $lead->getLastName(),
            'company' => $lead->getCompany(),
            'email' => $lead->getEmail(),
            'phone' => $lead->getPhone(),
            'city' => $lead->getCity(),
            'country' => $lead->getCountry(),
            'source' => $lead->getSource(),
            'estimatedAmount' => null === $lead->getEstimatedAmount() ? null : (float) $lead->getEstimatedAmount(),
            'stageId' => $lead->getStage()->getId(),
            'lostReason' => $lead->getLostReason(),
            'notes' => $lead->getNotes(),
            'assigneeId' => $lead->getAssignedTo() ? (string) $lead->getAssignedTo()->getId() : null,
            'version' => $lead->getVersion(),
            'score' => $lead->getScore(),
            'scoreCategory' => $lead->getScoreCategory(),
            'outboundCount' => $lead->getOutboundCount(),
            'isAnonymized' => null !== $lead->getAnonymizedAt(),
            'createdAt' => $lead->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            'updatedAt' => $lead->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
            'lastActivityAt' => $lead->getLastActivityAt()?->format('Y-m-d\TH:i:s\Z'),
            'firstContactedAt' => $lead->getFirstContactedAt()?->format('Y-m-d\TH:i:s\Z'),
            'closedAt' => $lead->getClosedAt()?->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
