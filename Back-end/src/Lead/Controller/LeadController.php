<?php

namespace App\Lead\Controller;

use App\Entity\AppSettings;
use App\Entity\Assignment;
use App\Entity\AssignmentSettings;
use App\Entity\Interaction;
use App\Lead\LeadProvider;
use App\Entity\Lead;
use App\Entity\StageHistory;
use App\Entity\Task;
use App\Repository\LeadRepository;
use App\Repository\UserRepository;
use App\User\DemoUserProvider;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class LeadController extends AbstractController
{
    /** @var array<string, true> */
    private static array $deletedDemoLeads = [];
    /** @var array<string, array<string, mixed>> */
    private static array $anonymizedDemoLeads = [];

    #[Route('/api/v1/leads', name: 'api_v1_leads_index', methods: ['GET'])]
    public function index(
        Request $request,
        LeadProvider $leadProvider,
        DemoUserProvider $userProvider,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
    ): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, min(100, (int) $request->query->get('limit', 20)));
        $sortBy = (string) $request->query->get('sortBy', 'updatedAt');
        $sortDir = strtolower((string) $request->query->get('sortDir', 'desc'));

        $allowedSortFields = [
            'id', 'firstName', 'lastName', 'company', 'email', 'phone', 'city', 'country',
            'source', 'estimatedAmount', 'stageId', 'assigneeId', 'version', 'score',
            'scoreCategory', 'outboundCount', 'createdAt', 'updatedAt', 'lastActivityAt', 'firstContactedAt',
        ];
        if (!in_array($sortBy, $allowedSortFields, true)) {
            $sortBy = 'updatedAt';
        }
        if (!in_array($sortDir, ['asc', 'desc'], true)) {
            $sortDir = 'desc';
        }

        try {
            $actorId = $request->headers->get('X-User-Id')
                ?? $request->headers->get('X-Actor-Id')
                ?? $request->query->get('actorId')
                ?? $request->query->get('userId');
            $actorRole = $request->headers->get('X-User-Role')
                ?? $request->headers->get('X-Actor-Role')
                ?? $request->query->get('role');
            $commercial = strtoupper((string) $actorRole) === 'ROLE_COMMERCIAL';

            $filters = [
                'actorId' => null,
                'commercial' => $commercial,
                'stageId' => $request->query->get('stageId'),
                'source' => trim((string) $request->query->get('source', '')),
                'assigneeId' => trim((string) $request->query->get('assigneeId', '')),
                'category' => trim((string) $request->query->get('category', '')),
                'dateFrom' => trim((string) $request->query->get('dateFrom', '')),
                'dateTo' => trim((string) $request->query->get('dateTo', '')),
                'minAmount' => $request->query->get('minAmount'),
                'maxAmount' => $request->query->get('maxAmount'),
                'search' => trim((string) $request->query->get('search', '')),
                'sortBy' => $sortBy,
                'sortDir' => $sortDir,
                'page' => $page,
                'limit' => $limit,
            ];

            if ($commercial) {
                $user = null;
                if (is_numeric($actorId)) {
                    $user = $userRepository->find((int) $actorId);
                } elseif ($actorId === 'usr-2' || $actorId === null) {
                    $user = $userRepository->findOneBy(['email' => 'commercial@crm.ma']);
                } elseif (is_string($actorId)) {
                    $user = $userRepository->findOneBy(['email' => $actorId]);
                }
                $filters['actorId'] = $user?->getId();
            }

            $result = $leadRepository->search($filters);
            $items = array_map(fn (Lead $lead): array => [
                'id' => (string) $lead->getId(),
                'firstName' => $lead->getFirstName(),
                'lastName' => $lead->getLastName(),
                'company' => $lead->getCompany(),
                'email' => $lead->getEmail(),
                'phone' => $lead->getPhone(),
                'city' => $lead->getCity(),
                'country' => $lead->getCountry(),
                'source' => $lead->getSource(),
                'estimatedAmount' => $lead->getEstimatedAmount() === null ? null : (float) $lead->getEstimatedAmount(),
                'stageId' => $lead->getStage()->getId(),
                'lostReason' => $lead->getLostReason(),
                'notes' => $lead->getNotes(),
                'assigneeId' => $lead->getAssignedTo() ? (string) $lead->getAssignedTo()->getId() : null,
                'version' => $lead->getVersion(),
                'score' => $lead->getScore(),
                'scoreCategory' => $lead->getScoreCategory(),
                'outboundCount' => $lead->getOutboundCount(),
                'isAnonymized' => $lead->getAnonymizedAt() !== null,
                'createdAt' => $lead->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
                'updatedAt' => $lead->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
                'lastActivityAt' => $lead->getLastActivityAt()?->format('Y-m-d\TH:i:s\Z'),
                'firstContactedAt' => $lead->getFirstContactedAt()?->format('Y-m-d\TH:i:s\Z'),
            ], $result['items']);

            $users = array_map(
                static fn ($user): array => [
                    'id' => (string) $user->getId(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'role' => $user->getRole(),
                    'isActive' => $user->isActive(),
                ],
                $userRepository->findBy([], ['id' => 'ASC']),
            );

            $totalPages = max(1, (int) ceil($result['total'] / $limit));
            return $this->json([
                'items' => $items,
                'total' => $result['total'],
                'page' => $page,
                'limit' => $limit,
                'totalPages' => $totalPages,
                'users' => $users,
            ]);
        } catch (DBALException) {
            // Fall back to the demo provider when Doctrine is not initialized.
        }

        $actor = $this->resolveActor($request, $userProvider);
        $leads = $leadProvider->getLeads();
        if ($actor !== null && $actor['role'] === 'ROLE_COMMERCIAL') {
            $leads = array_values(array_filter(
                $leads,
                static fn (array $lead): bool => $lead['assigneeId'] === $actor['id'],
            ));
        }

        $search = trim((string) $request->query->get('search', ''));
        $stageId = $request->query->get('stageId');
        $source = trim((string) $request->query->get('source', ''));
        $assigneeId = trim((string) $request->query->get('assigneeId', ''));
        $category = trim((string) $request->query->get('category', ''));
        $dateFrom = trim((string) $request->query->get('dateFrom', ''));
        $dateTo = trim((string) $request->query->get('dateTo', ''));
        $minAmount = $request->query->get('minAmount');
        $maxAmount = $request->query->get('maxAmount');

        $searchLower = mb_strtolower($search);
        $filtered = array_values(array_filter($leads, static function (array $lead) use (
            $searchLower,
            $stageId,
            $source,
            $assigneeId,
            $category,
            $dateFrom,
            $dateTo,
            $minAmount,
            $maxAmount,
        ): bool {
            if ($stageId !== null && $stageId !== '' && $lead['stageId'] !== (int) $stageId) {
                return false;
            }
            if ($source !== '' && $lead['source'] !== $source) {
                return false;
            }
            if ($assigneeId === 'UNASSIGNED' && $lead['assigneeId'] !== null) {
                return false;
            }
            if ($assigneeId !== '' && $assigneeId !== 'UNASSIGNED' && $lead['assigneeId'] !== $assigneeId) {
                return false;
            }
            if ($category !== '' && $lead['scoreCategory'] !== $category) {
                return false;
            }
            if ($minAmount !== null && $minAmount !== '' && $lead['estimatedAmount'] < (float) $minAmount) {
                return false;
            }
            if ($maxAmount !== null && $maxAmount !== '' && $lead['estimatedAmount'] > (float) $maxAmount) {
                return false;
            }
            if ($dateFrom !== '' && $lead['createdAt'] < $dateFrom) {
                return false;
            }
            if ($dateTo !== '' && $lead['createdAt'] > substr($dateTo, 0, 10) . 'T23:59:59Z') {
                return false;
            }
            if ($searchLower !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $lead['firstName'], $lead['lastName'], $lead['company'],
                    $lead['email'], $lead['phone'], $lead['city'], $lead['country'],
                ]));
                if (!str_contains($haystack, $searchLower)) {
                    return false;
                }
            }
            return true;
        }));

        usort($filtered, static function (array $a, array $b) use ($sortBy, $sortDir): int {
            $left = $a[$sortBy] ?? null;
            $right = $b[$sortBy] ?? null;
            if (in_array($sortBy, ['estimatedAmount', 'stageId', 'version', 'score', 'outboundCount'], true)) {
                $comparison = ((float) ($left ?? 0) <=> (float) ($right ?? 0));
            } else {
                $comparison = strcmp((string) ($left ?? ''), (string) ($right ?? ''));
            }
            return $sortDir === 'asc' ? $comparison : -$comparison;
        });

        $total = count($filtered);
        $totalPages = max(1, (int) ceil($total / $limit));
        $items = array_slice($filtered, ($page - 1) * $limit, $limit);

        $users = array_map(
            static fn (array $user): array => [
                'id' => $user['id'],
                'firstName' => $user['firstName'],
                'lastName' => $user['lastName'],
                'role' => $user['role'],
                'isActive' => $user['isActive'],
            ],
            $userProvider->getUsers(),
        );

        return $this->json([
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => $totalPages,
            'users' => $users,
        ]);
    }

    #[Route('/api/v1/leads/{id}', name: 'api_v1_leads_show', methods: ['GET'])]
    public function show(
        string $id,
        Request $request,
        DemoUserProvider $userProvider,
        LeadRepository $leadRepository,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
    ): JsonResponse {
        $actor = $this->resolveRequestActor($request, $userProvider);

        if (is_numeric($id)) {
            try {
                $lead = $leadRepository->find((int) $id);
                if ($lead === null || $lead->getDeletedAt() !== null) {
                    throw new NotFoundHttpException('Lead introuvable.');
                }
                if ($actor['role'] === 'ROLE_COMMERCIAL') {
                    $actorId = $this->resolveDoctrineActorId($actor, $userRepository);
                    if ($lead->getAssignedTo() === null || $lead->getAssignedTo()->getId() !== $actorId) {
                        throw new AccessDeniedHttpException('Vous n’avez pas accès à ce lead.');
                    }
                }
                return $this->json($this->buildDoctrineDetail($lead, $entityManager));
            } catch (DBALException) {
                // Fall back to the demo provider when Doctrine is not initialized.
            }
        }

        $demoLead = null;
        foreach ($leadProviderLeads = (new LeadProvider())->getLeads() as $candidate) {
            if ($candidate['id'] === $id) {
                $demoLead = $candidate;
                break;
            }
        }
        if ($demoLead === null || isset(self::$deletedDemoLeads[$id])) {
            throw new NotFoundHttpException('Lead introuvable.');
        }
        if ($actor['role'] === 'ROLE_COMMERCIAL' && $demoLead['assigneeId'] !== $actor['id']) {
            throw new AccessDeniedHttpException('Vous n’avez pas accès à ce lead.');
        }
        if (isset(self::$anonymizedDemoLeads[$id])) {
            $demoLead = array_replace($demoLead, self::$anonymizedDemoLeads[$id]);
        }

        $followUps = [];
        for ($i = 1; $i <= 3; ++$i) {
            $offset = $i * 6;
            $followUps[] = [
                'id' => 'int-' . $offset,
                'interactionId' => 'int-' . $offset,
                'leadId' => $id,
                'userId' => $demoLead['assigneeId'] ?? 'usr-2',
                'note' => 'Suivi commercial du lead',
                'dueAt' => gmdate('Y-m-d\TH:i:s\Z', strtotime($demoLead['updatedAt']) + ($i * 86400)),
                'completedAt' => null,
                'status' => 'PENDING',
            ];
        }

        $interactions = [];
        for ($i = 1; $i <= 3; ++$i) {
            $interactions[] = [
                'id' => 'int-' . ($i * 6),
                'leadId' => $id,
                'userId' => $demoLead['assigneeId'] ?? 'usr-2',
                'type' => ['CALL', 'EMAIL', 'NOTE'][$i - 1],
                'direction' => $i === 3 ? 'INTERNAL' : 'OUTBOUND',
                'summary' => 'Interaction commerciale associée au lead',
                'createdAt' => $demoLead['updatedAt'],
            ];
        }

        $tasks = [[
            'id' => 'task-' . substr((string) abs(crc32($id)), 0, 8),
            'leadId' => $id,
            'userId' => $demoLead['assigneeId'] ?? 'usr-2',
            'title' => 'Préparer le suivi du lead',
            'dueAt' => gmdate('Y-m-d\TH:i:s\Z', strtotime($demoLead['updatedAt']) + 172800),
            'status' => 'TODO',
        ]];

        $assignee = null;
        foreach ($userProvider->getUsers() as $user) {
            if ($user['id'] === $demoLead['assigneeId']) {
                $assignee = $user;
                break;
            }
        }

        return $this->json([
            'lead' => $demoLead,
            'assignee' => $assignee,
            'interactions' => $interactions,
            'followUps' => $followUps,
            'tasks' => $tasks,
            'stageHistory' => [],
            'assignmentHistory' => [],
            'users' => array_map(static fn (array $user): array => [
                'id' => $user['id'],
                'firstName' => $user['firstName'],
                'lastName' => $user['lastName'],
                'role' => $user['role'],
                'isActive' => $user['isActive'],
            ], $userProvider->getUsers()),
            'settings' => [
                'assignmentMode' => 'ROUND_ROBIN',
                'roundRobinCursor' => 0,
                'scoreAmountThreshold' => 25000,
                'retentionMonths' => 24,
            ],
        ]);
    }

    #[Route('/api/v1/leads/{id}', name: 'api_v1_leads_delete', methods: ['DELETE'])]
    public function delete(
        string $id,
        Request $request,
        DemoUserProvider $userProvider,
        LeadRepository $leadRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $actor = $this->resolveRequestActor($request, $userProvider);
        if ($actor['role'] !== 'ROLE_ADMIN') {
            throw new AccessDeniedHttpException('Seul un administrateur peut supprimer un lead.');
        }

        if (is_numeric($id)) {
            try {
                $lead = $leadRepository->find((int) $id);
                if ($lead === null || $lead->getDeletedAt() !== null) {
                    throw new NotFoundHttpException('Lead introuvable.');
                }
                $lead->setDeletedAt(new \DateTimeImmutable());
                $lead->setUpdatedAt(new \DateTimeImmutable());
                $entityManager->flush();
                return $this->json(['deleted' => true]);
            } catch (DBALException) {
                // Fall back to the demo provider when Doctrine is not initialized.
            }
        }

        $demoLead = null;
        foreach ((new LeadProvider())->getLeads() as $candidate) {
            if ($candidate['id'] === $id) {
                $demoLead = $candidate;
                break;
            }
        }
        if ($demoLead === null || isset(self::$deletedDemoLeads[$id])) {
            throw new NotFoundHttpException('Lead introuvable.');
        }
        self::$deletedDemoLeads[$id] = true;
        return $this->json(['deleted' => true]);
    }

    #[Route('/api/v1/leads/{id}/anonymize', name: 'api_v1_leads_anonymize', methods: ['POST'])]
    public function anonymize(
        string $id,
        Request $request,
        DemoUserProvider $userProvider,
        LeadRepository $leadRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $actor = $this->resolveRequestActor($request, $userProvider);
        if ($actor['role'] !== 'ROLE_ADMIN') {
            throw new AccessDeniedHttpException('Seul un administrateur peut anonymiser un lead.');
        }

        if (is_numeric($id)) {
            try {
                $lead = $leadRepository->find((int) $id);
                if ($lead === null || $lead->getDeletedAt() !== null) {
                    throw new NotFoundHttpException('Lead introuvable.');
                }
                $lead->setFirstName('');
                $lead->setLastName('');
                $lead->setEmail(null);
                $lead->setPhone(null);
                $lead->setNotes(null);
                $lead->setAnonymizedAt(new \DateTimeImmutable());
                $lead->setUpdatedAt(new \DateTimeImmutable());
                $entityManager->flush();
                return $this->json($this->buildLeadArray($lead));
            } catch (DBALException) {
                // Fall back to the demo provider when Doctrine is not initialized.
            }
        }

        $demoLead = null;
        foreach ((new LeadProvider())->getLeads() as $candidate) {
            if ($candidate['id'] === $id) {
                $demoLead = $candidate;
                break;
            }
        }
        if ($demoLead === null || isset(self::$deletedDemoLeads[$id])) {
            throw new NotFoundHttpException('Lead introuvable.');
        }
        $amount = $demoLead['estimatedAmount'];
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $anonymized = [
            'firstName' => '',
            'lastName' => '',
            'email' => null,
            'phone' => null,
            'notes' => null,
            'estimatedAmount' => $amount,
            'isAnonymized' => true,
            'updatedAt' => $now,
        ];
        self::$anonymizedDemoLeads[$id] = $anonymized;
        return $this->json(array_replace($demoLead, $anonymized));
    }

    /** @return array{id: string, role: string} */
    private function resolveRequestActor(Request $request, DemoUserProvider $userProvider): array
    {
        $role = $request->headers->get('X-User-Role')
            ?? $request->headers->get('X-Actor-Role')
            ?? $request->query->get('role');
        $id = $request->headers->get('X-User-Id')
            ?? $request->headers->get('X-Actor-Id')
            ?? $request->query->get('actorId')
            ?? $request->query->get('userId');

        if ($role === null && $id === null) {
            $current = $userProvider->getCurrentUser();
            return ['id' => (string) $current['id'], 'role' => (string) $current['role']];
        }

        $normalizedRole = strtoupper((string) $role);
        if ($normalizedRole !== '' && !str_starts_with($normalizedRole, 'ROLE_')) {
            $normalizedRole = 'ROLE_' . $normalizedRole;
        }
        if ($normalizedRole === '') {
            $normalizedRole = 'ROLE_ADMIN';
        }
        return [
            'id' => (string) ($id ?? ($normalizedRole === 'ROLE_COMMERCIAL' ? 'usr-2' : 'usr-1')),
            'role' => $normalizedRole,
        ];
    }

    private function resolveDoctrineActorId(array $actor, UserRepository $userRepository): ?int
    {
        if (is_numeric($actor['id'])) {
            return (int) $actor['id'];
        }
        $emailByDemoId = [
            'usr-2' => 'commercial@crm.ma',
            'usr-3' => 'youssef.amrani@crm.ma',
            'usr-4' => 'nadia.tazi@crm.ma',
            'usr-5' => 'karim.bennani@crm.ma',
        ];
        $email = $emailByDemoId[$actor['id']] ?? null;
        return $email === null ? null : $userRepository->findOneBy(['email' => $email])?->getId();
    }

    /** @return array<string, mixed> */
    private function buildDoctrineDetail(Lead $lead, EntityManagerInterface $entityManager): array
    {
        $interactions = $entityManager->getRepository(Interaction::class)->findBy(
            ['lead' => $lead],
            ['createdAt' => 'DESC'],
        );
        $tasks = $entityManager->getRepository(Task::class)->findBy(
            ['lead' => $lead],
            ['dueAt' => 'ASC'],
        );
        $stageHistory = $entityManager->getRepository(StageHistory::class)->findBy(
            ['lead' => $lead],
            ['changedAt' => 'DESC'],
        );
        $assignmentHistory = $entityManager->getRepository(Assignment::class)->findBy(
            ['lead' => $lead],
            ['assignedAt' => 'DESC'],
        );
        $users = $entityManager->getRepository(\App\Entity\User::class)->findBy([], ['id' => 'ASC']);

        $interactionRows = [];
        $followUps = [];
        foreach ($interactions as $interaction) {
            if ($interaction->getDeletedAt() !== null) {
                continue;
            }
            $interactionRows[] = [
                'id' => 'int-' . $interaction->getId(),
                'leadId' => (string) $lead->getId(),
                'userId' => (string) $interaction->getCreatedBy()->getId(),
                'type' => $interaction->getType(),
                'direction' => $interaction->getDirection(),
                'summary' => $interaction->getContent(),
                'createdAt' => $interaction->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            ];
            if ($interaction->getNextFollowUpAt() !== null) {
                $followUps[] = [
                    'id' => 'int-' . $interaction->getId(),
                    'interactionId' => 'int-' . $interaction->getId(),
                    'leadId' => (string) $lead->getId(),
                    'userId' => (string) $interaction->getCreatedBy()->getId(),
                    'note' => $interaction->getFollowUpNote() ?? '',
                    'dueAt' => $interaction->getNextFollowUpAt()->format('Y-m-d\TH:i:s\Z'),
                    'completedAt' => $interaction->getFollowUpCompletedAt()?->format('Y-m-d\TH:i:s\Z'),
                    'status' => $interaction->isFollowUpDone() ? 'DONE' : 'PENDING',
                ];
            }
        }

        $taskRows = [];
        foreach ($tasks as $task) {
            if ($task->getDeletedAt() !== null) {
                continue;
            }
            $taskRows[] = [
                'id' => 'task-' . $task->getId(),
                'leadId' => (string) $lead->getId(),
                'userId' => (string) $task->getAssignee()->getId(),
                'title' => $task->getTitle(),
                'description' => $task->getDescription(),
                'dueAt' => $task->getDueAt()->format('Y-m-d\TH:i:s\Z'),
                'status' => $task->getStatus(),
                'completedAt' => $task->getCompletedAt()?->format('Y-m-d\TH:i:s\Z'),
                'createdAt' => $task->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            ];
        }

        $stageRows = [];
        foreach ($stageHistory as $history) {
            $stageRows[] = [
                'id' => 'sh-' . $history->getId(),
                'leadId' => (string) $lead->getId(),
                'fromStageId' => $history->getFromStage()?->getId(),
                'toStageId' => $history->getToStage()->getId(),
                'actorId' => (string) $history->getChangedBy()->getId(),
                'actorName' => $history->getChangedBy()->getFirstName() . ' ' . $history->getChangedBy()->getLastName(),
                'reason' => $history->getReason(),
                'createdAt' => $history->getChangedAt()?->format('Y-m-d\TH:i:s\Z'),
            ];
        }

        $assignmentRows = [];
        foreach ($assignmentHistory as $history) {
            $assignmentRows[] = [
                'id' => 'ah-' . $history->getId(),
                'leadId' => (string) $lead->getId(),
                'fromUserId' => $history->getAssignedBy() ? (string) $history->getAssignedBy()->getId() : null,
                'toUserId' => (string) $history->getAssignee()->getId(),
                'mode' => $history->getReason(),
                'createdAt' => $history->getAssignedAt()->format('Y-m-d\TH:i:s\Z'),
            ];
        }

        $appSettings = $entityManager->getRepository(AppSettings::class)->findOneBy([], ['id' => 'ASC']);
        $assignmentSettings = $entityManager->getRepository(AssignmentSettings::class)->findOneBy([], ['id' => 'ASC']);
        $settings = [
            'assignmentMode' => $assignmentSettings?->getMode() ?? 'ROUND_ROBIN',
            'roundRobinCursor' => 0,
            'scoreAmountThreshold' => $appSettings?->getScoreAmountThreshold() ?? 25000,
            'retentionMonths' => $appSettings?->getRetentionMonths() ?? 24,
        ];

        $assignee = $lead->getAssignedTo();
        $userRows = array_map(static fn ($user): array => [
            'id' => (string) $user->getId(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'role' => $user->getRole(),
            'isActive' => $user->isActive(),
        ], $users);

        return [
            'lead' => $this->buildLeadArray($lead),
            'assignee' => $assignee === null ? null : [
                'id' => (string) $assignee->getId(),
                'firstName' => $assignee->getFirstName(),
                'lastName' => $assignee->getLastName(),
                'role' => $assignee->getRole(),
                'isActive' => $assignee->isActive(),
            ],
            'interactions' => $interactionRows,
            'followUps' => $followUps,
            'tasks' => $taskRows,
            'stageHistory' => $stageRows,
            'assignmentHistory' => $assignmentRows,
            'users' => $userRows,
            'settings' => $settings,
        ];
    }

    /** @return array<string, mixed> */
    private function buildLeadArray(Lead $lead): array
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
            'estimatedAmount' => $lead->getEstimatedAmount() === null ? null : (float) $lead->getEstimatedAmount(),
            'stageId' => $lead->getStage()->getId(),
            'lostReason' => $lead->getLostReason(),
            'notes' => $lead->getNotes(),
            'assigneeId' => $lead->getAssignedTo() ? (string) $lead->getAssignedTo()->getId() : null,
            'version' => $lead->getVersion(),
            'score' => $lead->getScore(),
            'scoreCategory' => $lead->getScoreCategory(),
            'outboundCount' => $lead->getOutboundCount(),
            'isAnonymized' => $lead->getAnonymizedAt() !== null,
            'createdAt' => $lead->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            'updatedAt' => $lead->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
            'lastActivityAt' => $lead->getLastActivityAt()?->format('Y-m-d\TH:i:s\Z'),
            'firstContactedAt' => $lead->getFirstContactedAt()?->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    /** @return array<string, mixed>|null */
    private function resolveActor(Request $request, DemoUserProvider $userProvider): ?array
    {
        $role = $request->headers->get('X-User-Role')
            ?? $request->headers->get('X-Actor-Role')
            ?? $request->query->get('role');
        $id = $request->headers->get('X-User-Id')
            ?? $request->headers->get('X-Actor-Id')
            ?? $request->query->get('actorId')
            ?? $request->query->get('userId');

        if ($role === null && $id === null) {
            return $userProvider->getCurrentUser();
        }

        foreach ($userProvider->getUsers() as $user) {
            if ($id !== null && $user['id'] === $id) {
                return $user;
            }
        }

        if (strtoupper((string) $role) === 'ROLE_COMMERCIAL') {
            return [
                'id' => $id ?? 'usr-2',
                'role' => 'ROLE_COMMERCIAL',
            ];
        }

        return $userProvider->getCurrentUser();
    }
}