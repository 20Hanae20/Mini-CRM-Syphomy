<?php

namespace App\Lead\Controller;

use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\User;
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
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class LeadController extends AbstractController
{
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
