<?php

namespace App\Interaction\Service;

use App\Entity\Interaction;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\StageHistory;
use App\Entity\User;
use App\Shared\Contract\ScoringInterface;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

final class InteractionManager
{
    private const TYPES = ['CALL', 'EMAIL', 'MEETING', 'NOTE'];
    private const DIRECTIONS = ['INBOUND', 'OUTBOUND'];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ScoringInterface $scoring,
    ) {
    }

    /** @param array<string, mixed> $payload */
    public function create(Lead $lead, User $author, array $payload): Interaction
    {
        $type = $this->normalizeType($payload['type'] ?? null, 'NOTE');
        $direction = $this->normalizeDirection($type, $payload['direction'] ?? 'OUTBOUND');
        $summary = $this->normalizeSummary($payload['summary'] ?? null);
        $now = new \DateTimeImmutable();

        $interaction = (new Interaction())
            ->setLead($lead)
            ->setCreatedBy($author)
            ->setType($type)
            ->setDirection($direction)
            ->setContent($summary)
            ->setOccurredAt($now)
            ->setNextFollowUpAt($this->parseDate($payload['followUpDueAt'] ?? null))
            ->setFollowUpNote($this->normalizeOptionalNote($payload['followUpNote'] ?? null));

        $this->entityManager->persist($interaction);
        $this->updateLeadActivity($lead, $type, $direction, $now);
        if (1 === $lead->getStage()->getId() && $this->isFirstContact($type, $direction)) {
            $this->advanceToContacted($lead, $author, $now);
        }

        $this->entityManager->flush();

        return $interaction;
    }

    /** @param array<string, mixed> $payload */
    public function update(Interaction $interaction, User $actor, array $payload): Interaction
    {
        $this->assertCanManage($interaction, $actor);
        $type = array_key_exists('type', $payload)
            ? $this->normalizeType($payload['type'], $interaction->getType())
            : $interaction->getType();
        $direction = array_key_exists('direction', $payload) || $type !== $interaction->getType()
            ? $this->normalizeDirection($type, $payload['direction'] ?? $interaction->getDirection())
            : $interaction->getDirection();

        if (array_key_exists('summary', $payload)) {
            $interaction->setContent($this->normalizeSummary($payload['summary']));
        }
        $interaction->setType($type)->setDirection($direction);

        if (array_key_exists('followUpDueAt', $payload)) {
            $interaction->setNextFollowUpAt($this->parseDate($payload['followUpDueAt']));
        }
        if (array_key_exists('followUpNote', $payload)) {
            $interaction->setFollowUpNote($this->normalizeOptionalNote($payload['followUpNote']));
        }

        $interaction->getLead()->setLastActivityAt(new \DateTimeImmutable());
        $interaction->getLead()->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $interaction;
    }

    public function delete(Interaction $interaction, User $actor): void
    {
        $this->assertCanManage($interaction, $actor);
        $interaction->setDeletedAt(new \DateTimeImmutable());
        $this->entityManager->flush();
    }

    public function assertCanCreateOn(Lead $lead, User $actor): void
    {
        if ('ROLE_ADMIN' !== $actor->getRole() && $lead->getAssignedTo()?->getId() !== $actor->getId()) {
            throw new ApiException(JsonResponse::HTTP_FORBIDDEN, 'You cannot add interactions to this lead.');
        }
    }

    public function assertCanManage(Interaction $interaction, User $actor): void
    {
        if (
            'ROLE_ADMIN' !== $actor->getRole()
            && $interaction->getCreatedBy()?->getId() !== $actor->getId()
        ) {
            throw new ApiException(JsonResponse::HTTP_FORBIDDEN, 'Only the author or an admin can modify this interaction.');
        }
    }

    private function updateLeadActivity(Lead $lead, string $type, string $direction, \DateTimeImmutable $now): void
    {
        $outbound = 'OUTBOUND' === $direction;
        $outboundCount = $lead->getOutboundCount() + ($outbound ? 1 : 0);
        $score = $this->scoring->compute([
            'phone' => $lead->getPhone(),
            'company' => $lead->getCompany(),
            'estimatedAmount' => $lead->getEstimatedAmount(),
            'stageId' => $lead->getStage()->getId(),
            'outboundCount' => $outboundCount,
            'lastActivityAt' => $now->format(\DATE_ATOM),
            'nowMs' => (float) $now->getTimestamp() * 1000,
        ]);
        if (!isset($score['score'], $score['category']) || !is_int($score['score']) || !is_string($score['category'])) {
            throw new \UnexpectedValueException('ScoringInterface::compute must return integer score and string category.');
        }

        $lead->setLastActivityAt($now)
            ->setUpdatedAt($now)
            ->setOutboundCount($outboundCount)
            ->setScore($score['score'])
            ->setScoreCategory($score['category']);
    }

    private function advanceToContacted(Lead $lead, User $actor, \DateTimeImmutable $now): void
    {
        $fromStage = $lead->getStage();
        $toStage = $this->entityManager->getRepository(PipelineStage::class)->find(2);
        if (!$toStage instanceof PipelineStage) {
            throw new \LogicException('The Contacté pipeline stage (id 2) is not configured.');
        }

        $lead->setStage($toStage);
        if (null === $lead->getFirstContactedAt()) {
            $lead->setFirstContactedAt($now);
        }
        $this->entityManager->persist(
            (new StageHistory())
                ->setLead($lead)
                ->setFromStage($fromStage)
                ->setToStage($toStage)
                ->setChangedBy($actor)
                ->setChangedAt($now)
                ->setReason('Automatic transition after an outbound interaction.'),
        );
    }

    private function isFirstContact(string $type, string $direction): bool
    {
        return 'OUTBOUND' === $direction && in_array($type, ['CALL', 'EMAIL'], true);
    }

    private function normalizeType(mixed $type, string $default): string
    {
        if (null === $type) {
            return $default;
        }
        if (!is_string($type) || !in_array(strtoupper($type), self::TYPES, true)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Interaction type must be CALL, EMAIL, MEETING, or NOTE.');
        }

        return strtoupper($type);
    }

    private function normalizeDirection(string $type, mixed $direction): string
    {
        if ('NOTE' === $type) {
            return 'INTERNAL';
        }
        if (!is_string($direction) || !in_array(strtoupper($direction), self::DIRECTIONS, true)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Direction must be INBOUND or OUTBOUND.');
        }

        return strtoupper($direction);
    }

    private function normalizeSummary(mixed $summary): string
    {
        if (!is_string($summary) || '' === trim($summary)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Interaction summary is required.');
        }

        return trim($summary);
    }

    private function normalizeOptionalNote(mixed $note): ?string
    {
        if (null === $note || '' === $note) {
            return null;
        }
        if (!is_string($note)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Follow-up note must be a string.');
        }

        return trim($note) ?: null;
    }

    private function parseDate(mixed $date): ?\DateTimeImmutable
    {
        if (null === $date || '' === $date) {
            return null;
        }
        if (!is_string($date)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Follow-up date must be an ISO 8601 string.');
        }
        try {
            return (new \DateTimeImmutable($date))->setTimezone(new \DateTimeZone('UTC'));
        } catch (\Exception) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Follow-up date must be a valid ISO 8601 date.');
        }
    }
}
