<?php

namespace App\Task\Controller;

use App\Entity\Lead;
use App\Entity\Task;
use App\Entity\User;
use App\Lead\Security\LeadVoter;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class TaskController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TokenStorageInterface $tokenStorage,
    ) {
    }

    #[Route('/tasks', name: 'api_v1_tasks_create', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/tasks',
        summary: 'Create a task',
        tags: ['Tasks'],
        security: [['Bearer' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['title'],
            properties: [
                new OA\Property(property: 'title', type: 'string'),
                new OA\Property(property: 'leadId', type: 'string', nullable: true),
                new OA\Property(property: 'assigneeId', type: 'string', nullable: true),
                new OA\Property(property: 'dueAt', type: 'string', format: 'date-time', nullable: true),
                new OA\Property(property: 'description', type: 'string', nullable: true),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Task created'),
            new OA\Response(response: 'default', description: 'Standard API error', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function create(Request $request): JsonResponse
    {
        $user = $this->getCurrentUser();

        $payload = $this->jsonPayload($request);
        $title = $payload['title'] ?? null;
        if (!is_string($title) || '' === trim($title)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Task title is required.');
        }

        $task = (new Task())
            ->setTitle(trim($title))
            ->setAssignee($user);

        if (isset($payload['leadId']) && null !== $payload['leadId'] && '' !== $payload['leadId']) {
            $lead = $this->entityManager->getRepository(Lead::class)->find((int) $payload['leadId']);
            if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
                throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Lead not found.');
            }
            $this->denyAccessUnlessGranted(LeadVoter::VIEW, $lead);
            $task->setLead($lead);
        }

        $assignee = $user;
        if (isset($payload['assigneeId']) && null !== $payload['assigneeId'] && '' !== $payload['assigneeId']) {
            if ('ROLE_ADMIN' !== $user->getRole()) {
                throw new ApiException(JsonResponse::HTTP_FORBIDDEN, 'Only an admin can assign a task to another user.');
            }
            $assignee = $this->entityManager->getRepository(User::class)->find((int) $payload['assigneeId']);
            if (!$assignee instanceof User) {
                throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Assignee not found.');
            }
            $task->setAssignee($assignee);
        }

        if (isset($payload['dueAt']) && null !== $payload['dueAt'] && '' !== $payload['dueAt']) {
            $task->setDueAt($this->parseDate($payload['dueAt']));
        }

        if (isset($payload['description']) && null !== $payload['description']) {
            $task->setDescription(is_string($payload['description']) ? $payload['description'] : '');
        }

        $this->entityManager->persist($task);
        $this->entityManager->flush();

        return $this->json(['task' => $this->normalizeTask($task)], JsonResponse::HTTP_CREATED);
    }

    #[Route('/tasks/{id}', name: 'api_v1_tasks_update', methods: ['PATCH'])]
    #[OA\Patch(
        path: '/api/v1/tasks/{id}',
        summary: 'Update a task (empty body toggles TODO/DONE)',
        tags: ['Tasks'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'title', type: 'string', nullable: true),
                new OA\Property(property: 'leadId', type: 'string', nullable: true),
                new OA\Property(property: 'assigneeId', type: 'string', nullable: true),
                new OA\Property(property: 'dueAt', type: 'string', format: 'date-time', nullable: true),
                new OA\Property(property: 'description', type: 'string', nullable: true),
                new OA\Property(property: 'status', type: 'string', enum: ['TODO', 'DONE'], nullable: true),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Task updated'),
            new OA\Response(response: 403, description: 'Only the assignee or an admin may update the task'),
            new OA\Response(response: 'default', description: 'Standard API error', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function update(Request $request, int $id): JsonResponse
    {
        $task = $this->findTask($id);
        $user = $this->getCurrentUser();

        $this->assertCanManageTask($task, $user);

        $content = trim((string) $request->getContent());
        if ('' === $content) {
            // Empty body: toggle TODO/DONE
            $newStatus = 'TODO' === $task->getStatus() ? 'DONE' : 'TODO';
            $task->setStatus($newStatus);
            if ('DONE' === $newStatus) {
                $task->setCompletedAt(new \DateTimeImmutable());
            } else {
                $task->setCompletedAt(null);
            }
            $this->entityManager->flush();

            return $this->json(['task' => $this->normalizeTask($task)]);
        }

        $payload = $this->jsonPayload($request);

        if (isset($payload['title']) && null !== $payload['title']) {
            if (!is_string($payload['title']) || '' === trim($payload['title'])) {
                throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Task title must be a non-empty string.');
            }
            $task->setTitle(trim((string) $payload['title']));
        }

        if (isset($payload['description'])) {
            $task->setDescription(is_string($payload['description']) ? $payload['description'] : '');
        }

        if (isset($payload['dueAt']) && null !== $payload['dueAt'] && '' !== $payload['dueAt']) {
            $task->setDueAt($this->parseDate($payload['dueAt']));
        } elseif (isset($payload['dueAt']) && null === $payload['dueAt']) {
            $task->setDueAt(new \DateTimeImmutable());
        }

        if (isset($payload['status'])) {
            $task->setStatus($payload['status']);
            if ('DONE' === $payload['status']) {
                $task->setCompletedAt(new \DateTimeImmutable());
            } else {
                $task->setCompletedAt(null);
            }
        }

        if (isset($payload['leadId'])) {
            if (null === $payload['leadId'] || '' === $payload['leadId']) {
                $task->setLead(null);
            } else {
                $lead = $this->entityManager->getRepository(Lead::class)->find((int) $payload['leadId']);
                if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
                    throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Lead not found.');
                }
                $this->denyAccessUnlessGranted(LeadVoter::VIEW, $lead);
                $task->setLead($lead);
            }
        }

        if (isset($payload['assigneeId']) && null !== $payload['assigneeId']) {
            if ('ROLE_ADMIN' !== $user->getRole()) {
                throw new ApiException(JsonResponse::HTTP_FORBIDDEN, 'Only an admin can change the assignee.');
            }
            $assignee = $this->entityManager->getRepository(User::class)->find((int) $payload['assigneeId']);
            if (!$assignee instanceof User) {
                throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Assignee not found.');
            }
            $task->setAssignee($assignee);
        }

        $this->entityManager->flush();

        return $this->json(['task' => $this->normalizeTask($task)]);
    }

    #[Route('/tasks/{id}', name: 'api_v1_tasks_delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: '/api/v1/tasks/{id}',
        summary: 'Delete a task as its assignee or an admin',
        tags: ['Tasks'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'Task deleted'),
            new OA\Response(response: 403, description: 'Only the assignee or an admin may delete the task'),
            new OA\Response(response: 'default', description: 'Standard API error', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function delete(int $id): JsonResponse
    {
        $task = $this->findTask($id);
        $user = $this->getCurrentUser();

        $this->assertCanManageTask($task, $user);

        $task->setDeletedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $this->json(['deleted' => true]);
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

    private function findTask(int $id): Task
    {
        $task = $this->entityManager->getRepository(Task::class)->find($id);
        if (!$task instanceof Task || null !== $task->getDeletedAt()) {
            throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Task not found.');
        }

        return $task;
    }

    private function assertCanManageTask(Task $task, User $user): void
    {
        if ('ROLE_ADMIN' !== $user->getRole() && $task->getAssignee()?->getId() !== $user->getId()) {
            throw new ApiException(JsonResponse::HTTP_FORBIDDEN, 'Only the assignee or an admin can manage this task.');
        }
    }

    /** @return array<string, mixed> */
    private function normalizeTask(Task $task, ?\DateTimeImmutable $now = null, ?\DateTimeImmutable $today = null): array
    {
        $now = $now ?? new \DateTimeImmutable('now', new \DateTimeZone('Africa/Casablanca'));
        $today = $today ?? $now->setTime(0, 0, 0);

        $status = $task->getStatus();
        $bucket = $this->computeBucket($now, $today, $task->getDueAt(), $status);

        return [
            'id' => (string) $task->getId(),
            'leadId' => $task->getLead() ? (string) $task->getLead()->getId() : null,
            'userId' => $task->getAssignee() ? (string) $task->getAssignee()->getId() : null,
            'title' => $task->getTitle(),
            'dueAt' => $task->getDueAt() ? $task->getDueAt()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z') : null,
            'status' => $status,
            'bucket' => $bucket,
            'completedAt' => $task->getCompletedAt() ? $task->getCompletedAt()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z') : null,
            'leadCompany' => $task->getLead() ? $task->getLead()->getCompany() : null,
        ];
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

        if ($dueInCasablanca < $now) {
            return 'OVERDUE';
        }
        if ($dueDate === $today) {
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
