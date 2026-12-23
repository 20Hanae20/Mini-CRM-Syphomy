<?php

namespace App\Task\Controller;

use App\Entity\Interaction;
use App\Entity\Task;
use App\Entity\User;
use App\Repository\LeadRepository;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class FollowUpController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly LeadRepository $leadRepository,
    ) {
    }

    #[Route('/follow-ups', name: 'api_v1_follow_ups_index', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/follow-ups',
        summary: 'List follow-ups, tasks, and leads for the selector',
        tags: ['Follow-ups'],
        security: [['Bearer' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Follow-up dashboard data'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function index(): JsonResponse
    {
        $user = $this->getCurrentUser();

        $now = new \DateTimeImmutable('now', new \DateTimeZone('Africa/Casablanca'));
        $today = $now->setTime(0, 0, 0);

        // Follow-ups: interactions that have a follow-up date
        $interactions = $this->getFollowUpInteractions($user);

        $followUps = [];
        $leadIds = [];
        foreach ($interactions as $interaction) {
            $followUps[] = $this->normalizeFollowUp($interaction, $now, $today);
            $leadIds[] = $interaction->getLead()->getId();
        }

        // Tasks
        $tasks = $this->getTasks($user);
        $taskList = [];
        foreach ($tasks as $task) {
            $taskList[] = $this->normalizeTask($task, $now, $today);
            if ($task->getLead()) {
                $leadIds[] = $task->getLead()->getId();
            }
        }

        // Leads for selector (deduplicated)
        $leads = $this->normalizeLeads($this->getLeads(array_unique($leadIds), $user));

        return $this->json([
            'followUps' => $followUps,
            'tasks' => $taskList,
            'leads' => $leads,
        ]);
    }

    #[Route('/interactions/{id}/follow-up', name: 'api_v1_interactions_follow_up', methods: ['PATCH'])]
    #[OA\Patch(
        path: '/api/v1/interactions/{id}/follow-up',
        summary: 'Update a follow-up: mark DONE or change due date',
        tags: ['Follow-ups'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', enum: ['DONE']),
                new OA\Property(property: 'dueAt', type: 'string', format: 'date-time', nullable: true),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Follow-up updated'),
            new OA\Response(response: 403, description: 'Only the author or an admin may update the follow-up'),
            new OA\Response(response: 'default', description: 'Standard API error', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function updateFollowUp(Request $request, int $id): JsonResponse
    {
        $interaction = $this->findInteraction($id);
        $user = $this->getCurrentUser();

        if ('ROLE_ADMIN' !== $user->getRole() && $interaction->getCreatedBy()?->getId() !== $user->getId()) {
            throw new ApiException(JsonResponse::HTTP_FORBIDDEN, 'Only the author or an admin can update this follow-up.');
        }

        $payload = $this->jsonPayload($request);
        $now = new \DateTimeImmutable();

        if (isset($payload['status']) && 'DONE' === $payload['status']) {
            $interaction->setFollowUpDone(true);
            $interaction->setFollowUpCompletedAt($now);
        }

        if (isset($payload['dueAt'])) {
            if (null === $payload['dueAt'] || '' === $payload['dueAt']) {
                $interaction->setNextFollowUpAt(null);
            } else {
                $interaction->setNextFollowUpAt($this->parseDate($payload['dueAt']));
            }
        }

        $this->entityManager->flush();

        return $this->json(['interaction' => $this->normalizeFollowUpSimple($interaction)]);
    }

    private function getCurrentUser(): User
    {
        $token = $this->tokenStorage->getToken();
        if (!$token) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }
        $user = $token->getUser();
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        return $user;
    }

    /**
     * @return array<int, Interaction>
     */
    private function getFollowUpInteractions(User $user): array
    {
        $qb = $this->entityManager->getRepository(Interaction::class)->createQueryBuilder('i')
            ->andWhere('i.deletedAt IS NULL')
            ->andWhere('i.nextFollowUpAt IS NOT NULL');

        if ('ROLE_ADMIN' !== $user->getRole()) {
            $qb->innerJoin('i.lead', 'lead')
                ->andWhere('i.createdBy = :actor')
                ->andWhere('lead.assignedTo = :actor')
                ->andWhere('lead.deletedAt IS NULL')
                ->setParameter('actor', $user);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<int, Task>
     */
    private function getTasks(User $user): array
    {
        $qb = $this->entityManager->getRepository(Task::class)->createQueryBuilder('t')
            ->andWhere('t.deletedAt IS NULL');

        if ('ROLE_ADMIN' !== $user->getRole()) {
            $qb->leftJoin('t.lead', 'lead')
                ->andWhere('t.assignee = :actor')
                ->andWhere('(t.lead IS NULL OR (lead.assignedTo = :actor AND lead.deletedAt IS NULL))')
                ->setParameter('actor', $user);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return array<int, array<string, mixed>> */
    private function getLeads(array $leadIds, User $actor): array
    {
        if (empty($leadIds)) {
            return [];
        }

        $qb = $this->leadRepository->createQueryBuilder('l')
            ->andWhere('l.deletedAt IS NULL')
            ->andWhere('l.id IN (:ids)')
            ->setParameter('ids', $leadIds);

        return $this->leadRepository->applyActorFilter($qb, $actor)->getQuery()->getResult();
    }

    private function findInteraction(int $id): Interaction
    {
        $interaction = $this->entityManager->getRepository(Interaction::class)->find($id);
        if (!$interaction instanceof Interaction || null !== $interaction->getDeletedAt()) {
            throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Interaction not found.');
        }

        return $interaction;
    }

    /** @return array<string, mixed> */
    private function normalizeFollowUp(Interaction $i, \DateTimeImmutable $now, \DateTimeImmutable $today): array
    {
        $lead = $i->getLead();
        $author = $i->getCreatedBy();
        $dueAt = $i->getNextFollowUpAt();
        $isDone = $i->isFollowUpDone();

        $status = $isDone ? 'DONE' : 'PENDING';
        $bucket = $this->computeBucket($now, $today, $dueAt, $isDone ? 'DONE' : 'PENDING');

        return [
            'id' => (string) $i->getId(),
            'interactionId' => (string) $i->getId(),
            'leadId' => (string) $lead->getId(),
            'userId' => $author ? (string) $author->getId() : null,
            'note' => $i->getFollowUpNote(),
            'dueAt' => $dueAt ? $dueAt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z') : null,
            'completedAt' => $i->getFollowUpCompletedAt() ? $i->getFollowUpCompletedAt()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z') : null,
            'status' => $status,
            'bucket' => $bucket,
            'leadCompany' => $lead->getCompany(),
            'leadContact' => $lead->getFirstName().' '.$lead->getLastName(),
            'ownerName' => $author ? $author->getFirstName().' '.$author->getLastName() : null,
        ];
    }

    /** @return array<string, mixed> */
    private function normalizeFollowUpSimple(Interaction $i): array
    {
        return [
            'id' => (string) $i->getId(),
            'type' => $i->getType(),
            'direction' => $i->getDirection(),
            'summary' => $i->getContent(),
            'nextFollowUpAt' => $i->getNextFollowUpAt() ? $i->getNextFollowUpAt()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z') : null,
            'followUpNote' => $i->getFollowUpNote(),
            'followUpDone' => $i->isFollowUpDone(),
            'followUpCompletedAt' => $i->getFollowUpCompletedAt() ? $i->getFollowUpCompletedAt()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z') : null,
        ];
    }

    /** @return array<string, mixed> */
    private function normalizeTask(Task $task, \DateTimeImmutable $now, \DateTimeImmutable $today): array
    {
        $status = $task->getStatus();
        $bucket = $this->computeBucket($now, $today, $task->getDueAt(), $status);
        $lead = $task->getLead();

        return [
            'id' => (string) $task->getId(),
            'leadId' => $lead ? (string) $lead->getId() : null,
            'userId' => $task->getAssignee() ? (string) $task->getAssignee()->getId() : null,
            'title' => $task->getTitle(),
            'dueAt' => $task->getDueAt() ? $task->getDueAt()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z') : null,
            'status' => $status,
            'bucket' => $bucket,
            'completedAt' => $task->getCompletedAt() ? $task->getCompletedAt()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z') : null,
            'leadCompany' => $lead ? $lead->getCompany() : null,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function normalizeLeads(array $leads): array
    {
        $result = [];
        foreach ($leads as $lead) {
            $result[] = [
                'id' => (string) $lead->getId(),
                'firstName' => $lead->getFirstName(),
                'lastName' => $lead->getLastName(),
                'company' => $lead->getCompany(),
                'email' => $lead->getEmail(),
                'phone' => $lead->getPhone(),
                'city' => $lead->getCity(),
                'stageId' => $lead->getStage()->getId(),
                'assigneeId' => $lead->getAssignedTo() ? (string) $lead->getAssignedTo()->getId() : null,
                'score' => $lead->getScore(),
                'scoreCategory' => $lead->getScoreCategory(),
                'createdAt' => $lead->getCreatedAt()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
                'updatedAt' => $lead->getUpdatedAt()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
            ];
        }

        return $result;
    }

    private function computeBucket(\DateTimeImmutable $now, \DateTimeImmutable $today, ?\DateTimeImmutable $dueAt = null, string $status = 'TODO'): string
    {
        if ('DONE' === $status) {
            return 'DONE';
        }
        if (null === $dueAt) {
            return 'UPCOMING';
        }
        $dueInCasablanca = $dueAt->setTimezone(new \DateTimeZone('Africa/Casablanca'));
        $dueDate = $dueInCasablanca->setTime(0, 0, 0);

        if ($dueDate < $today) {
            return 'OVERDUE';
        }
        if ($dueDate == $today) {
            return 'TODAY';
        }

        return 'UPCOMING';
    }

    /** @return array<string, mixed> */
    private function jsonPayload(Request $request): array
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, 'Request body must be valid JSON.');
        }
        if (!is_array($payload)) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, 'Request body must be a JSON object.');
        }

        return $payload;
    }

    private function parseDate(mixed $date): \DateTimeImmutable
    {
        if (!is_string($date)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Date must be an ISO 8601 string.');
        }
        try {
            return (new \DateTimeImmutable($date))->setTimezone(new \DateTimeZone('UTC'));
        } catch (\Exception) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Date must be a valid ISO 8601 date.');
        }
    }
}
