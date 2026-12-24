<?php

namespace App\Assignment\Controller;

use App\Assignment\Service\AssignmentService;
use App\Entity\User;
use App\Lead\Security\LeadVoter;
use App\Shared\Exception\ApiException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class AssignmentController extends AbstractController
{
    public function __construct(private readonly AssignmentService $service)
    {
    }

    #[Route('/settings/assignment', name: 'api_v1_assignment_settings_get', methods: ['GET'])]
    public function getSettings(): JsonResponse
    {
        return $this->json($this->service->getOverview());
    }

    #[Route('/settings/assignment', name: 'api_v1_assignment_settings_put', methods: ['PUT'])]
    public function updateSettings(Request $request, TokenStorageInterface $security): JsonResponse
    {
        $actor = $this->resolveActor($security);
        if ('ROLE_ADMIN' !== $actor?->getRole()) {
            throw new ApiException(403, 'Acces interdit.');
        }

        $payload = $this->readPayload($request);
        $mode = $payload['mode'] ?? null;
        if (!is_string($mode) || '' === trim($mode)) {
            throw new ApiException(422, 'Le champ mode est obligatoire.');
        }

        $modeValue = $this->service->updateMode($mode, $actor);

        return $this->json(['assignmentMode' => $modeValue]);
    }

    #[Route('/leads/{id}/assignee', name: 'api_v1_assignment_assignee', methods: ['PUT'])]
    public function assignAssignee(string $id, Request $request, TokenStorageInterface $security): JsonResponse
    {
        $actor = $this->resolveActor($security);
        $lead = $this->service->findLead($id);
        $this->denyAccessUnlessGranted(LeadVoter::ASSIGN, $lead);

        $payload = $this->readPayload($request);
        $assigneeId = $payload['assigneeId'] ?? null;
        if (null === $assigneeId || (is_string($assigneeId) && '' === trim($assigneeId))) {
            throw new ApiException(422, 'Le champ assigneeId est obligatoire.');
        }

        $assignee = $this->service->findActiveCommercial($assigneeId);
        $this->service->assignLead($lead, $assignee, 'MANUAL', $actor);

        return $this->json($this->service->serializeLead($lead));
    }

    #[Route('/leads/bulk-assign', name: 'api_v1_assignment_bulk', methods: ['POST'])]
    public function bulkAssign(Request $request, TokenStorageInterface $security): JsonResponse
    {
        $actor = $this->resolveActor($security);
        if ('ROLE_ADMIN' !== $actor?->getRole()) {
            throw new ApiException(403, 'Acces interdit.');
        }

        $payload = $this->readPayload($request);
        $leadIds = $payload['leadIds'] ?? null;
        if (!is_array($leadIds)) {
            throw new ApiException(422, 'leadIds invalide.');
        }
        $assigneeId = $payload['assigneeId'] ?? null;
        if (is_int($assigneeId)) {
            $assigneeId = (string) $assigneeId;
        }
        $mode = $payload['mode'] ?? null;

        $count = $this->service->bulkAssign($leadIds, $assigneeId, $mode, $actor);

        return $this->json(['assignedCount' => $count]);
    }

    #[Route('/leads/{id}/assignments', name: 'api_v1_assignment_history', methods: ['GET'])]
    public function getHistory(string $id, TokenStorageInterface $security): JsonResponse
    {
        $lead = $this->service->findLead($id);
        $this->denyAccessUnlessGranted(LeadVoter::VIEW, $lead);

        return $this->json($this->service->getHistory($lead));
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

    private function resolveActor(TokenStorageInterface $security): ?User
    {
        $actor = $security->getToken()?->getUser();

        return $actor instanceof User ? $actor : null;
    }
}
