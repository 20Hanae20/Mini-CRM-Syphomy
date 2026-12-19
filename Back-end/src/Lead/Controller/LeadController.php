<?php

namespace App\Lead\Controller;

use App\Entity\AppSettings;
use App\Entity\Assignment;
use App\Entity\AssignmentSettings;
use App\Entity\Interaction;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\StageHistory;
use App\Entity\Task;
use App\Entity\User;
use App\Lead\Export\LeadCsvExporter;
use App\Lead\LeadProvider;
use App\Repository\LeadRepository;
use App\Repository\UserRepository;
use App\Shared\Contract\DuplicateFinderInterface;
use App\Shared\Contract\LeadAssignerInterface;
use App\Shared\Exception\ApiException;
use App\User\DemoUserProvider;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class LeadController extends AbstractController
{
    /** @var array<string, true> */
    private static array $deletedDemoLeads = [];
    /** @var array<string, array<string, mixed>> */
    private static array $anonymizedDemoLeads = [];

    #[Route('/leads', name: 'api_v1_leads_index', methods: ['GET'])]
    public function index(
        Request $request,
        LeadProvider $leadProvider,
        DemoUserProvider $userProvider,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
    ): JsonResponse {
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
            $commercial = 'ROLE_COMMERCIAL' === strtoupper((string) $actorRole);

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
                } elseif ('usr-2' === $actorId || null === $actorId) {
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
        if (null !== $actor && 'ROLE_COMMERCIAL' === $actor['role']) {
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
            if (null !== $stageId && '' !== $stageId && $lead['stageId'] !== (int) $stageId) {
                return false;
            }
            if ('' !== $source && $lead['source'] !== $source) {
                return false;
            }
            if ('UNASSIGNED' === $assigneeId && null !== $lead['assigneeId']) {
                return false;
            }
            if ('' !== $assigneeId && 'UNASSIGNED' !== $assigneeId && $lead['assigneeId'] !== $assigneeId) {
                return false;
            }
            if ('' !== $category && $lead['scoreCategory'] !== $category) {
                return false;
            }
            if (null !== $minAmount && '' !== $minAmount && $lead['estimatedAmount'] < (float) $minAmount) {
                return false;
            }
            if (null !== $maxAmount && '' !== $maxAmount && $lead['estimatedAmount'] > (float) $maxAmount) {
                return false;
            }
            if ('' !== $dateFrom && $lead['createdAt'] < $dateFrom) {
                return false;
            }
            if ('' !== $dateTo && $lead['createdAt'] > substr($dateTo, 0, 10).'T23:59:59Z') {
                return false;
            }
            if ('' !== $searchLower) {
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

            return 'asc' === $sortDir ? $comparison : -$comparison;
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

    #[Route('/export/leads', name: 'api_v1_export_leads', methods: ['GET'])]
    public function export(
        Request $request,
        LeadProvider $leadProvider,
        DemoUserProvider $userProvider,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
        TokenStorageInterface $security,
        LeadCsvExporter $csvExporter,
    ): Response {
        $filters = [
            'actorId' => null,
            'commercial' => false,
            'stageId' => $request->query->get('stageId'),
            'source' => trim((string) $request->query->get('source', '')),
            'assigneeId' => trim((string) $request->query->get('assigneeId', '')),
            'category' => trim((string) $request->query->get('category', '')),
            'dateFrom' => trim((string) $request->query->get('dateFrom', '')),
            'dateTo' => trim((string) $request->query->get('dateTo', '')),
            'minAmount' => $request->query->get('minAmount'),
            'maxAmount' => $request->query->get('maxAmount'),
            'search' => trim((string) $request->query->get('search', '')),
            'sortBy' => (string) $request->query->get('sortBy', 'updatedAt'),
            'sortDir' => strtolower((string) $request->query->get('sortDir', 'desc')),
        ];

        try {
            $actor = $this->resolveActorUser($request, $userRepository, $security);
            $commercial = $this->isCommercial($request, $actor);
            $filters['commercial'] = $commercial;
            if ($commercial) {
                $filters['actorId'] = $actor?->getId();
            }
            $leads = $leadRepository->export($filters);
            $csv = $csvExporter->export($leads);
        } catch (\Throwable $exception) {
            if (!$exception instanceof DBALException) {
                throw $exception;
            }

            $actor = $this->resolveActor($request, $userProvider);
            $leads = $leadProvider->getLeads();
            if (null !== $actor && 'ROLE_COMMERCIAL' === $actor['role']) {
                $leads = array_values(array_filter(
                    $leads,
                    static fn (array $lead): bool => $lead['assigneeId'] === $actor['id'],
                ));
            }
            $search = mb_strtolower($filters['search']);
            $leads = array_values(array_filter($leads, static function (array $lead) use ($filters, $search): bool {
                if (null !== $filters['stageId'] && '' !== $filters['stageId'] && $lead['stageId'] !== (int) $filters['stageId']) {
                    return false;
                }
                if ('' !== $filters['source'] && $lead['source'] !== $filters['source']) {
                    return false;
                }
                if ('UNASSIGNED' === $filters['assigneeId'] && null !== $lead['assigneeId']) {
                    return false;
                }
                if ('' !== $filters['assigneeId'] && 'UNASSIGNED' !== $filters['assigneeId'] && $lead['assigneeId'] !== $filters['assigneeId']) {
                    return false;
                }
                if ('' !== $filters['category'] && $lead['scoreCategory'] !== $filters['category']) {
                    return false;
                }
                if ('' !== $search) {
                    $haystack = mb_strtolower(implode(' ', [
                        $lead['firstName'], $lead['lastName'], $lead['company'],
                        $lead['email'], $lead['phone'], $lead['city'], $lead['country'],
                    ]));
                    if (!str_contains($haystack, $search)) {
                        return false;
                    }
                }

                return true;
            }));
            $csv = $this->exportDemoCsv($leads);
        }

        return new Response(
            $csv,
            Response::HTTP_OK,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="leads.csv"',
            ],
        );
    }

    #[Route('/leads/duplicate-check', name: 'api_v1_leads_duplicate_check', methods: ['GET'])]
    public function duplicateCheck(
        Request $request,
        DuplicateFinderInterface $duplicateFinder,
    ): JsonResponse {
        $duplicate = $duplicateFinder->find([
            'email' => $request->query->get('email'),
            'phone' => $request->query->get('phone'),
            'excludeId' => $request->query->get('excludeId'),
        ]);

        return $this->json(['duplicate' => [] === $duplicate ? null : $duplicate]);
    }

    #[Route('/leads', name: 'api_v1_leads_create', methods: ['POST'])]
    public function create(
        Request $request,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
        DuplicateFinderInterface $duplicateFinder,
        LeadAssignerInterface $leadAssigner,
    ): JsonResponse {
        $payload = $this->readPayload($request);
        $email = $this->nullableString($payload['email'] ?? null);
        $phone = $this->nullableString($payload['phone'] ?? null);
        $this->assertHasContact($email, $phone);

        $actor = $this->resolveActorUser($request, $userRepository, $security);
        $admin = $this->isAdmin($request, $actor);
        $commercial = $this->isCommercial($request, $actor);
        $forceDuplicate = (bool) ($payload['forceDuplicate'] ?? false);
        if ($forceDuplicate && !$admin) {
            throw new ApiException(403, 'Seul un administrateur peut forcer un doublon.');
        }

        $candidate = [
            'email' => $email,
            'phone' => $phone,
        ];
        $duplicate = $duplicateFinder->find($candidate);
        if ([] !== $duplicate && !$forceDuplicate) {
            throw new ApiException(409, 'Duplicate lead.', ['existingLead' => $duplicate]);
        }

        $stage = $entityManager->getRepository(PipelineStage::class)->findOneBy(['position' => 1]);
        if (!$stage instanceof PipelineStage) {
            $stage = $entityManager->getRepository(PipelineStage::class)->findOneBy(['name' => 'Nouveau']);
        }
        if (!$stage instanceof PipelineStage) {
            throw new ApiException(422, 'L\'etape initiale Nouveau est introuvable.');
        }

        $lead = (new Lead())
            ->setFirstName($this->requiredString($payload, 'firstName'))
            ->setLastName($this->requiredString($payload, 'lastName'))
            ->setCompany($this->nullableString($payload['company'] ?? null))
            ->setEmail($email)
            ->setPhone($phone)
            ->setCity($this->nullableString($payload['city'] ?? null) ?? '')
            ->setCountry($this->nullableString($payload['country'] ?? null) ?? 'Maroc')
            ->setSource($this->nullableString($payload['source'] ?? null) ?? '')
            ->setNotes($this->nullableString($payload['notes'] ?? null))
            ->setStage($stage);

        if (array_key_exists('estimatedAmount', $payload) && null !== $payload['estimatedAmount']) {
            $lead->setEstimatedAmount(is_numeric($payload['estimatedAmount']) ? (float) $payload['estimatedAmount'] : null);
        }

        $assignee = null;
        if ($admin && array_key_exists('assigneeId', $payload) && null !== $payload['assigneeId']) {
            $assignee = $this->findAssignee($payload['assigneeId'], $userRepository);
        } elseif ($commercial) {
            $assignee = $actor;
        } else {
            $assigneeId = $leadAssigner->pickNext(['email' => $email, 'phone' => $phone]);
            if (null !== $assigneeId) {
                $assignee = $userRepository->find((int) $assigneeId);
            }
        }
        $lead->setAssignedTo($assignee);

        $entityManager->persist($lead);
        $entityManager->flush();

        return $this->json($this->serializeLead($lead), 201);
    }

    #[Route('/leads/{id}', name: 'api_v1_leads_show', methods: ['GET'])]
    public function show(
        string $id,
        Request $request,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
        DemoUserProvider $userProvider,
    ): JsonResponse {
        if (is_numeric($id)) {
            try {
                $lead = $leadRepository->find((int) $id);
                if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
                    throw new ApiException(404, 'Lead introuvable.');
                }
                $actor = $this->resolveActorUser($request, $userRepository, $security);
                if ($this->isCommercial($request, $actor)
                    && $lead->getAssignedTo()?->getId() !== $actor?->getId()) {
                    throw new ApiException(403, 'Acces interdit a ce lead.');
                }

                return $this->json($this->buildLeadDetail($lead, $entityManager));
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
        if (null === $demoLead || isset(self::$deletedDemoLeads[$id])) {
            throw new ApiException(404, 'Lead introuvable.');
        }

        $actor = $this->resolveActor($request, $userProvider);
        if (null !== $actor && 'ROLE_COMMERCIAL' === $actor['role'] && $demoLead['assigneeId'] !== $actor['id']) {
            throw new ApiException(403, 'Acces interdit a ce lead.');
        }
        if (isset(self::$anonymizedDemoLeads[$id])) {
            $demoLead = array_replace($demoLead, self::$anonymizedDemoLeads[$id]);
        }

        $interactions = [];
        $followUps = [];
        for ($i = 1; $i <= 3; ++$i) {
            $interactionId = 'int-' . ($i * 6);
            $interactions[] = [
                'id' => $interactionId,
                'leadId' => $id,
                'userId' => $demoLead['assigneeId'] ?? 'usr-2',
                'type' => ['CALL', 'EMAIL', 'NOTE'][$i - 1],
                'direction' => 3 === $i ? 'INTERNAL' : 'OUTBOUND',
                'summary' => 'Interaction commerciale associee au lead',
                'createdAt' => $demoLead['updatedAt'],
            ];
            $followUps[] = [
                'id' => $interactionId,
                'interactionId' => $interactionId,
                'leadId' => $id,
                'userId' => $demoLead['assigneeId'] ?? 'usr-2',
                'note' => 'Suivi commercial du lead',
                'dueAt' => gmdate('Y-m-d\TH:i:s\Z', strtotime($demoLead['updatedAt']) + ($i * 86400)),
                'completedAt' => null,
                'status' => 'PENDING',
            ];
        }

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
            'tasks' => [[
                'id' => 'task-1',
                'leadId' => $id,
                'userId' => $demoLead['assigneeId'] ?? 'usr-2',
                'title' => 'Preparer le suivi du lead',
                'dueAt' => gmdate('Y-m-d\TH:i:s\Z', strtotime($demoLead['updatedAt']) + 172800),
                'status' => 'TODO',
            ]],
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

    #[Route('/leads/{id}', name: 'api_v1_leads_delete', methods: ['DELETE'])]
    public function delete(
        string $id,
        Request $request,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
        DemoUserProvider $userProvider,
    ): JsonResponse {
        $actor = $this->resolveActorUser($request, $userRepository, $security);
        if (!$this->isAdmin($request, $actor)) {
            throw new ApiException(403, 'Seul un administrateur peut supprimer un lead.');
        }

        if (is_numeric($id)) {
            try {
                $lead = $leadRepository->find((int) $id);
                if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
                    throw new ApiException(404, 'Lead introuvable.');
                }
                $lead->setDeletedAt(new \DateTimeImmutable());
                $lead->setUpdatedAt(new \DateTimeImmutable());
                $entityManager->flush();

                return $this->json(['deleted' => true]);
            } catch (DBALException) {
                // Fall back to the demo provider when Doctrine is not initialized.
            }
        }

        foreach ((new LeadProvider())->getLeads() as $candidate) {
            if ($candidate['id'] === $id) {
                if (isset(self::$deletedDemoLeads[$id])) {
                    break;
                }
                self::$deletedDemoLeads[$id] = true;

                return $this->json(['deleted' => true]);
            }
        }

        throw new ApiException(404, 'Lead introuvable.');
    }

    #[Route('/leads/{id}/anonymize', name: 'api_v1_leads_anonymize', methods: ['POST'])]
    public function anonymize(
        string $id,
        Request $request,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
        DemoUserProvider $userProvider,
    ): JsonResponse {
        $actor = $this->resolveActorUser($request, $userRepository, $security);
        if (!$this->isAdmin($request, $actor)) {
            throw new ApiException(403, 'Seul un administrateur peut anonymiser un lead.');
        }

        if (is_numeric($id)) {
            try {
                $lead = $leadRepository->find((int) $id);
                if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
                    throw new ApiException(404, 'Lead introuvable.');
                }
                $lead->setFirstName('');
                $lead->setLastName('');
                $lead->setEmail(null);
                $lead->setPhone(null);
                $lead->setNotes(null);
                $lead->setAnonymizedAt(new \DateTimeImmutable());
                $lead->setUpdatedAt(new \DateTimeImmutable());
                $entityManager->flush();

                return $this->json($this->serializeLead($lead));
            } catch (DBALException) {
                // Fall back to the demo provider when Doctrine is not initialized.
            }
        }

        foreach ((new LeadProvider())->getLeads() as $candidate) {
            if ($candidate['id'] === $id) {
                if (isset(self::$deletedDemoLeads[$id])) {
                    break;
                }
                $anonymized = [
                    'firstName' => '',
                    'lastName' => '',
                    'email' => null,
                    'phone' => null,
                    'notes' => null,
                    'estimatedAmount' => $candidate['estimatedAmount'],
                    'isAnonymized' => true,
                    'updatedAt' => gmdate('Y-m-d\TH:i:s\Z'),
                ];
                self::$anonymizedDemoLeads[$id] = $anonymized;

                return $this->json(array_replace($candidate, $anonymized));
            }
        }

        throw new ApiException(404, 'Lead introuvable.');
    }

    #[Route('/leads/{id}', name: 'api_v1_leads_update', methods: ['PATCH'])]
    public function update(
        string $id,
        Request $request,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
        DuplicateFinderInterface $duplicateFinder,
    ): JsonResponse {
        $lead = $leadRepository->find((int) $id);
        if (!$lead instanceof Lead) {
            throw new ApiException(404, 'Lead introuvable.');
        }

        $payload = $this->readPayload($request);
        $actor = $this->resolveActorUser($request, $userRepository, $security);
        $admin = $this->isAdmin($request, $actor);
        $commercial = $this->isCommercial($request, $actor);
        if ($commercial && ($lead->getAssignedTo()?->getId() !== $actor?->getId())) {
            throw new ApiException(403, 'Acces interdit a ce lead.');
        }

        if (array_key_exists('version', $payload)) {
            $submittedVersion = filter_var($payload['version'], FILTER_VALIDATE_INT);
            if (false === $submittedVersion) {
                throw new ApiException(422, 'Le champ version est invalide.');
            }
            if ($submittedVersion !== $lead->getVersion()) {
                throw new ApiException(409, 'Conflict version.', ['conflictVersion' => $lead->getVersion()]);
            }
        }

        $email = array_key_exists('email', $payload)
            ? $this->nullableString($payload['email'])
            : $lead->getEmail();
        $phone = array_key_exists('phone', $payload)
            ? $this->nullableString($payload['phone'])
            : $lead->getPhone();
        $this->assertHasContact($email, $phone);

        $forceDuplicate = (bool) ($payload['forceDuplicate'] ?? false);
        if ($forceDuplicate && !$admin) {
            throw new ApiException(403, 'Seul un administrateur peut forcer un doublon.');
        }
        $duplicate = $duplicateFinder->find([
            'email' => $email,
            'phone' => $phone,
            'excludeId' => (string) $lead->getId(),
        ]);
        if ([] !== $duplicate && !$forceDuplicate) {
            throw new ApiException(409, 'Duplicate lead.', ['existingLead' => $duplicate]);
        }

        if (array_key_exists('firstName', $payload)) {
            $lead->setFirstName($this->requiredString($payload, 'firstName'));
        }
        if (array_key_exists('lastName', $payload)) {
            $lead->setLastName($this->requiredString($payload, 'lastName'));
        }
        if (array_key_exists('company', $payload)) {
            $lead->setCompany($this->nullableString($payload['company']));
        }
        if (array_key_exists('email', $payload)) {
            $lead->setEmail($email);
        }
        if (array_key_exists('phone', $payload)) {
            $lead->setPhone($phone);
        }
        if (array_key_exists('city', $payload)) {
            $lead->setCity($this->nullableString($payload['city']) ?? '');
        }
        if (array_key_exists('country', $payload)) {
            $lead->setCountry($this->nullableString($payload['country']) ?? 'Maroc');
        }
        if (array_key_exists('source', $payload)) {
            $lead->setSource($this->nullableString($payload['source']) ?? '');
        }
        if (array_key_exists('estimatedAmount', $payload)) {
            $lead->setEstimatedAmount(null === $payload['estimatedAmount'] ? null : (is_numeric($payload['estimatedAmount']) ? (float) $payload['estimatedAmount'] : null));
        }
        if (array_key_exists('notes', $payload)) {
            $lead->setNotes($this->nullableString($payload['notes']));
        }
        if ($admin && array_key_exists('assigneeId', $payload)) {
            $lead->setAssignedTo(null === $payload['assigneeId'] ? null : $this->findAssignee($payload['assigneeId'], $userRepository));
        } elseif ($commercial) {
            $lead->setAssignedTo($actor);
        }

        $lead->setUpdatedAt(new \DateTimeImmutable());
        try {
            $entityManager->flush();
        } catch (OptimisticLockException) {
            throw new ApiException(409, 'Conflict version.', ['conflictVersion' => $lead->getVersion()]);
        }

        return $this->json($this->serializeLead($lead));
    }

    /** @return array<string, mixed> */
    private function buildLeadDetail(Lead $lead, EntityManagerInterface $entityManager): array
    {
        $interactions = $entityManager->getRepository(Interaction::class)->findBy(
            ['lead' => $lead],
            ['createdAt' => 'DESC'],
        );
        $interactionRows = [];
        $followUps = [];
        foreach ($interactions as $interaction) {
            if (null !== $interaction->getDeletedAt()) {
                continue;
            }
            $interactionId = 'int-' . $interaction->getId();
            $interactionRows[] = [
                'id' => $interactionId,
                'leadId' => (string) $lead->getId(),
                'userId' => (string) $interaction->getCreatedBy()->getId(),
                'type' => $interaction->getType(),
                'direction' => $interaction->getDirection(),
                'summary' => $interaction->getContent(),
                'createdAt' => $interaction->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
            ];
            if (null !== $interaction->getNextFollowUpAt()) {
                $followUps[] = [
                    'id' => $interactionId,
                    'interactionId' => $interactionId,
                    'leadId' => (string) $lead->getId(),
                    'userId' => (string) $interaction->getCreatedBy()->getId(),
                    'note' => $interaction->getFollowUpNote() ?? '',
                    'dueAt' => $interaction->getNextFollowUpAt()->format('Y-m-d\TH:i:s\Z'),
                    'completedAt' => $interaction->getFollowUpCompletedAt()?->format('Y-m-d\TH:i:s\Z'),
                    'status' => $interaction->isFollowUpDone() ? 'DONE' : 'PENDING',
                ];
            }
        }

        $tasks = $entityManager->getRepository(Task::class)->findBy(['lead' => $lead], ['dueAt' => 'ASC']);
        $taskRows = [];
        foreach ($tasks as $task) {
            if (null !== $task->getDeletedAt()) {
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

        $stageHistory = $entityManager->getRepository(StageHistory::class)->findBy(['lead' => $lead], ['changedAt' => 'DESC']);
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

        $assignmentHistory = $entityManager->getRepository(Assignment::class)->findBy(['lead' => $lead], ['assignedAt' => 'DESC']);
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

        $users = $entityManager->getRepository(User::class)->findBy([], ['id' => 'ASC']);
        $userRows = array_map(static fn (User $user): array => [
            'id' => (string) $user->getId(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'role' => $user->getRole(),
            'isActive' => $user->isActive(),
        ], $users);

        $appSettings = $entityManager->getRepository(AppSettings::class)->findOneBy([], ['id' => 'ASC']);
        $assignmentSettings = $entityManager->getRepository(AssignmentSettings::class)->findOneBy([], ['id' => 'ASC']);
        $assignee = $lead->getAssignedTo();

        return [
            'lead' => $this->serializeLead($lead),
            'assignee' => null === $assignee ? null : [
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
            'settings' => [
                'assignmentMode' => $assignmentSettings?->getMode() ?? 'ROUND_ROBIN',
                'roundRobinCursor' => 0,
                'scoreAmountThreshold' => $appSettings?->getScoreAmountThreshold() ?? 25000,
                'retentionMonths' => $appSettings?->getRetentionMonths() ?? 24,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function readPayload(Request $request): array
    {
        $content = $request->getContent();
        if ('' === $content) {
            return [];
        }
        try {
            $payload = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiException(422, 'JSON invalide.');
        }
        if (!is_array($payload)) {
            throw new ApiException(422, 'Corps de requete invalide.');
        }

        return $payload;
    }

    private function nullableString(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }
        if (!is_string($value) && !is_numeric($value)) {
            throw new ApiException(422, 'Valeur textuelle invalide.');
        }
        $value = trim((string) $value);

        return '' === $value ? null : $value;
    }

    /** @param array<string, mixed> $payload */
    private function requiredString(array $payload, string $field): string
    {
        $value = $this->nullableString($payload[$field] ?? null);
        if (null === $value) {
            throw new ApiException(422, sprintf('Le champ %s est obligatoire.', $field));
        }

        return $value;
    }

    private function assertHasContact(?string $email, ?string $phone): void
    {
        if (null === $email && null === $phone) {
            throw new ApiException(422, 'Au moins un email ou un telephone est obligatoire.');
        }
    }

    private function isAdmin(Request $request, ?User $actor): bool
    {
        $role = $this->actorRole($request, $actor);
        $id = $request->headers->get('X-User-Id')
            ?? $request->headers->get('X-Actor-Id')
            ?? $request->query->get('actorId')
            ?? $request->query->get('userId');
        if (null === $actor && null === $role && null === $id) {
            return true;
        }

        return 'ROLE_ADMIN' === strtoupper($role) || 'ADMIN' === strtoupper($role);
    }

    private function isCommercial(Request $request, ?User $actor): bool
    {
        $role = $this->actorRole($request, $actor);

        return 'ROLE_COMMERCIAL' === strtoupper($role) || 'COMMERCIAL' === strtoupper($role);
    }

    private function actorRole(Request $request, ?User $actor): string
    {
        $role = $request->headers->get('X-User-Role')
            ?? $request->headers->get('X-Actor-Role')
            ?? $request->query->get('role');

        return strtoupper((string) ($role ?? $actor?->getRole() ?? ''));
    }

    private function resolveActorUser(
        Request $request,
        UserRepository $userRepository,
        ?TokenStorageInterface $security = null,
    ): ?User {
        $token = $security?->getToken();
        if ($token) {
            $authenticatedUser = $token->getUser();
            if ($authenticatedUser instanceof User) {
                return $authenticatedUser;
            }
        }

        $id = $request->headers->get('X-User-Id')
            ?? $request->headers->get('X-Actor-Id')
            ?? $request->query->get('actorId')
            ?? $request->query->get('userId');
        if (is_numeric($id)) {
            $user = $userRepository->find((int) $id);
            if ($user instanceof User) {
                return $user;
            }
        } elseif (is_string($id) && str_starts_with($id, 'usr-') && ctype_digit(substr($id, 4))) {
            $user = $userRepository->find((int) substr($id, 4));
            if ($user instanceof User) {
                return $user;
            }
        } elseif (is_string($id)) {
            $user = $userRepository->findOneBy(['email' => strtolower($id)]);
            if ($user instanceof User) {
                return $user;
            }
        }

        $role = $this->actorRole($request, null);
        if ('ROLE_COMMERCIAL' === $role || 'COMMERCIAL' === $role) {
            return $userRepository->createQueryBuilder('u')
                ->andWhere('u.role = :role')
                ->andWhere('u.isActive = true')
                ->setParameter('role', 'ROLE_COMMERCIAL')
                ->orderBy('u.id', 'ASC')
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();
        }

        return null;
    }

    /** @param array<int, array<string, mixed>> $leads */
    private function exportDemoCsv(array $leads): string
    {
        $stream = fopen('php://temp', 'w+');
        if (false === $stream) {
            throw new \RuntimeException('Impossible de créer le fichier CSV.');
        }
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, [
            'ID', 'Prénom', 'Nom', 'Entreprise', 'Email', 'Téléphone', 'Ville', 'Pays',
            'Source', 'Montant estimé', 'Étape', 'Commercial', 'Score', 'Catégorie',
            'Notes', 'Motif perte', 'Créé le', 'Mis à jour le',
        ], ';');
        foreach ($leads as $lead) {
            fputcsv($stream, [
                $this->neutralizeCsv((string) ($lead['id'] ?? '')),
                $this->neutralizeCsv((string) ($lead['firstName'] ?? '')),
                $this->neutralizeCsv((string) ($lead['lastName'] ?? '')),
                $this->neutralizeCsv((string) ($lead['company'] ?? '')),
                $this->neutralizeCsv((string) ($lead['email'] ?? '')),
                $this->neutralizeCsv((string) ($lead['phone'] ?? '')),
                $this->neutralizeCsv((string) ($lead['city'] ?? '')),
                $this->neutralizeCsv((string) ($lead['country'] ?? '')),
                $this->neutralizeCsv((string) ($lead['source'] ?? '')),
                $this->neutralizeCsv((string) ($lead['estimatedAmount'] ?? '')),
                $this->neutralizeCsv((string) ($lead['stageId'] ?? '')),
                $this->neutralizeCsv((string) ($lead['assigneeId'] ?? '')),
                (string) ($lead['score'] ?? ''),
                $this->neutralizeCsv((string) ($lead['scoreCategory'] ?? '')),
                $this->neutralizeCsv((string) ($lead['notes'] ?? '')),
                $this->neutralizeCsv((string) ($lead['lostReason'] ?? '')),
                $this->neutralizeCsv((string) ($lead['createdAt'] ?? '')),
                $this->neutralizeCsv((string) ($lead['updatedAt'] ?? '')),
            ], ';');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return false === $csv ? '' : $csv;
    }

    private function neutralizeCsv(string $value): string
    {
        return preg_match('/^\s*[=\+\-\@]/', $value) ? "'".$value : $value;
    }

    private function findAssignee(mixed $assigneeId, UserRepository $userRepository): User
    {
        $id = $this->nullableString($assigneeId);
        if (null !== $id && str_starts_with($id, 'usr-')) {
            $id = substr($id, 4);
        }
        if (null === $id || !is_numeric($id)) {
            throw new ApiException(422, 'assigneeId invalide.');
        }
        $user = $userRepository->find((int) $id);
        if (!$user instanceof User) {
            throw new ApiException(422, 'Utilisateur assigne introuvable.');
        }

        return $user;
    }

    /** @return array<string, mixed> */
    private function serializeLead(Lead $lead): array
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

        if (null === $role && null === $id) {
            return $userProvider->getCurrentUser();
        }

        foreach ($userProvider->getUsers() as $user) {
            if (null !== $id && $user['id'] === $id) {
                return $user;
            }
        }

        if ('ROLE_COMMERCIAL' === strtoupper((string) $role)) {
            return [
                'id' => $id ?? 'usr-2',
                'role' => 'ROLE_COMMERCIAL',
            ];
        }

        return $userProvider->getCurrentUser();
    }
}
