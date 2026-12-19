<?php

namespace App\Lead\Controller;

use App\Entity\Lead;
use App\Entity\User;
use App\Lead\LeadProvider;
use App\Lead\Security\LeadVoter;
use App\Repository\LeadRepository;
use App\Repository\UserRepository;
use App\Shared\Exception\ApiException;
use App\User\DemoUserProvider;
use Doctrine\DBAL\Exception as DBALException;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class LeadController extends AbstractController
{
    #[Route('/leads/{id}', name: 'api_v1_leads_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/leads/{id}',
        summary: 'Get a lead by ID',
        tags: ['Leads'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Lead details'),
            new OA\Response(response: 401, description: 'Authentication required'),
            new OA\Response(response: 403, description: 'The actor cannot view this lead'),
            new OA\Response(response: 404, description: 'Lead not found'),
            new OA\Response(response: 'default', description: 'Standard API error', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function show(int $id, LeadRepository $leadRepository): JsonResponse
    {
        $lead = $leadRepository->findOneBy(['id' => $id, 'deletedAt' => null]);
        if (!$lead instanceof Lead) {
            throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Lead not found.');
        }

        $this->denyAccessUnlessGranted(LeadVoter::VIEW, $lead);

        return $this->json([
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
        ]);
    }

    #[Route('/leads', name: 'api_v1_leads_index', methods: ['GET'])]
    public function index(
        Request $request,
        LeadProvider $leadProvider,
        DemoUserProvider $userProvider,
        LeadRepository $leadRepository,
        UserRepository $userRepository,
        Security $security,
    ): JsonResponse {
        $actor = $security->getUser();
        if (!$actor instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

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
            $filters = [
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

            $result = $leadRepository->search($filters, $actor);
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

            $visibleUsers = 'ROLE_ADMIN' === $actor->getRole()
                ? $userRepository->findBy([], ['id' => 'ASC'])
                : [$actor];
            $users = array_map(
                static fn ($user): array => [
                    'id' => (string) $user->getId(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'role' => $user->getRole(),
                    'isActive' => $user->isActive(),
                ],
                $visibleUsers,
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

        $demoActor = $this->resolveActor($actor, $userProvider);
        $leads = $leadProvider->getLeads();
        if ('ROLE_ADMIN' !== $actor->getRole() && 'ROLE_COMMERCIAL' === $actor->getRole()) {
            $leads = array_values(array_filter(
                $leads,
                static fn (array $lead): bool => $lead['assigneeId'] === $demoActor['id'],
            ));
        } elseif ('ROLE_ADMIN' !== $actor->getRole()) {
            $leads = [];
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

        $visibleUsers = 'ROLE_ADMIN' === $actor->getRole()
            ? $userProvider->getUsers()
            : [$demoActor];
        $users = array_map(
            static fn (array $user): array => [
                'id' => $user['id'],
                'firstName' => $user['firstName'],
                'lastName' => $user['lastName'],
                'role' => $user['role'],
                'isActive' => $user['isActive'],
            ],
            $visibleUsers,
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

    /** @return array<string, mixed> */
    private function resolveActor(User $actor, DemoUserProvider $userProvider): array
    {
        foreach ($userProvider->getUsers() as $user) {
            if ($user['email'] === $actor->getUserIdentifier()) {
                return [...$user, 'role' => $actor->getRole()];
            }
        }

        return [
            'id' => (string) $actor->getId(),
            'role' => $actor->getRole(),
        ];
    }
}
