<?php

namespace App\Interaction\Controller;

use App\Entity\Interaction;
use App\Entity\Lead;
use App\Entity\User;
use App\Interaction\Normalizer\InteractionNormalizer;
use App\Interaction\Service\InteractionManager;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class InteractionController extends AbstractController
{
    #[Route('/api/v1/leads/{leadId}/interactions', name: 'api_v1_lead_interactions_index', requirements: ['leadId' => '\d+'], methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/leads/{leadId}/interactions',
        summary: 'List interactions for a lead',
        tags: ['Interactions'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'leadId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'Interaction list'),
            new OA\Response(response: 'default', description: 'Standard API error', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function index(
        int $leadId,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        InteractionManager $manager,
        InteractionNormalizer $normalizer,
    ): JsonResponse {
        $lead = $entityManager->getRepository(Lead::class)->find($leadId);
        if (!$lead instanceof Lead || $lead->getDeletedAt() !== null) {
            throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Lead not found.');
        }
        $manager->assertCanCreateOn($lead, $this->currentUser($security));

        $interactions = $entityManager->getRepository(Interaction::class)->findBy(
            ['lead' => $lead, 'deletedAt' => null],
            ['createdAt' => 'DESC'],
        );

        return $this->json(array_map($normalizer->normalize(...), $interactions));
    }

    #[Route('/api/v1/leads/{leadId}/interactions', name: 'api_v1_lead_interactions_create', requirements: ['leadId' => '\d+'], methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/leads/{leadId}/interactions',
        summary: 'Create a lead interaction',
        tags: ['Interactions'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'leadId', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['type', 'direction', 'summary'],
            properties: [
                new OA\Property(property: 'type', type: 'string', enum: ['CALL', 'EMAIL', 'MEETING', 'NOTE']),
                new OA\Property(property: 'direction', type: 'string', enum: ['INBOUND', 'OUTBOUND', 'INTERNAL']),
                new OA\Property(property: 'summary', type: 'string'),
                new OA\Property(property: 'followUpDueAt', type: 'string', format: 'date-time', nullable: true),
                new OA\Property(property: 'followUpNote', type: 'string', nullable: true),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'Interaction created'),
            new OA\Response(response: 'default', description: 'Standard API error', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function create(
        int $leadId,
        Request $request,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        InteractionManager $manager,
        InteractionNormalizer $normalizer,
    ): JsonResponse {
        $lead = $entityManager->getRepository(Lead::class)->find($leadId);
        if (!$lead instanceof Lead || $lead->getDeletedAt() !== null) {
            throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Lead not found.');
        }
        $actor = $this->currentUser($security);
        $manager->assertCanCreateOn($lead, $actor);
        $interaction = $manager->create($lead, $actor, $this->jsonPayload($request));

        return $this->json([
            'interaction' => $normalizer->normalize($interaction),
            'lead' => [
                'id' => (string) $lead->getId(),
                'stageId' => $lead->getStage()->getId(),
                'firstContactedAt' => \App\Shared\Normalizer\ApiValueNormalizer::utcDate($lead->getFirstContactedAt()),
                'lastActivityAt' => \App\Shared\Normalizer\ApiValueNormalizer::utcDate($lead->getLastActivityAt()),
                'outboundCount' => $lead->getOutboundCount(),
                'score' => $lead->getScore(),
                'scoreCategory' => $lead->getScoreCategory(),
            ],
        ], JsonResponse::HTTP_CREATED);
    }

    #[Route('/api/v1/interactions/{id}', name: 'api_v1_interactions_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[OA\Patch(
        path: '/api/v1/interactions/{id}',
        summary: 'Update an interaction as its author or an admin',
        tags: ['Interactions'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'type', type: 'string', enum: ['CALL', 'EMAIL', 'MEETING', 'NOTE']),
                new OA\Property(property: 'direction', type: 'string', enum: ['INBOUND', 'OUTBOUND', 'INTERNAL']),
                new OA\Property(property: 'summary', type: 'string'),
                new OA\Property(property: 'followUpDueAt', type: 'string', format: 'date-time', nullable: true),
                new OA\Property(property: 'followUpNote', type: 'string', nullable: true),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Interaction updated'),
            new OA\Response(response: 403, description: 'Only the author or an admin may update the interaction'),
            new OA\Response(response: 'default', description: 'Standard API error', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function update(
        int $id,
        Request $request,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        InteractionManager $manager,
        InteractionNormalizer $normalizer,
    ): JsonResponse {
        $interaction = $this->findInteraction($entityManager, $id);
        $updated = $manager->update($interaction, $this->currentUser($security), $this->jsonPayload($request));

        return $this->json(['interaction' => $normalizer->normalize($updated)]);
    }

    #[Route('/api/v1/interactions/{id}', name: 'api_v1_interactions_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Delete(
        path: '/api/v1/interactions/{id}',
        summary: 'Delete an interaction as its author or an admin',
        tags: ['Interactions'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'Interaction deleted'),
            new OA\Response(response: 403, description: 'Only the author or an admin may delete the interaction'),
            new OA\Response(response: 'default', description: 'Standard API error', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function delete(
        int $id,
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
        InteractionManager $manager,
    ): JsonResponse {
        $interaction = $this->findInteraction($entityManager, $id);
        $manager->delete($interaction, $this->currentUser($security));

        return $this->json(['deleted' => true]);
    }

    private function currentUser(TokenStorageInterface $security): User
    {
        $token = $security->getToken();
        if (!$token) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }
        $user = $token->getUser();
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        return $user;
    }

    private function findInteraction(EntityManagerInterface $entityManager, int $id): Interaction
    {
        $interaction = $entityManager->getRepository(Interaction::class)->find($id);
        if (!$interaction instanceof Interaction || $interaction->getDeletedAt() !== null) {
            throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Interaction not found.');
        }

        return $interaction;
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
}
