<?php

namespace App\User\Controller;

use App\Entity\User;
use App\Shared\Exception\ApiException;
use App\User\Service\UserManagementService;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UserController extends AbstractController
{
    public function __construct(private readonly UserManagementService $userManagement)
    {
    }

    #[Route('/users', name: 'api_v1_users_index', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/users',
        summary: 'List users with lead counts',
        tags: ['Users'],
        security: [['Bearer' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated users'),
            new OA\Response(response: 400, description: 'Invalid pagination parameters'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function index(Request $request): JsonResponse
    {
        $page = $this->positiveInteger($request->query->get('page', '1'), 'page');
        $limit = $this->positiveInteger($request->query->get('limit', '20'), 'limit');
        if ($limit > 100) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, 'limit must not exceed 100.');
        }

        return $this->json($this->userManagement->listUsers($page, $limit, $this->actor()));
    }

    #[Route('/users', name: 'api_v1_users_create', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/users',
        summary: 'Create a user',
        tags: ['Users'],
        security: [['Bearer' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['firstName', 'lastName', 'email', 'password', 'role'],
            properties: [
                new OA\Property(property: 'firstName', type: 'string'),
                new OA\Property(property: 'lastName', type: 'string'),
                new OA\Property(property: 'email', type: 'string', format: 'email'),
                new OA\Property(property: 'password', type: 'string', format: 'password'),
                new OA\Property(property: 'role', type: 'string', enum: ['ROLE_ADMIN', 'ROLE_COMMERCIAL']),
                new OA\Property(property: 'phone', type: 'string', nullable: true),
                new OA\Property(property: 'city', type: 'string', nullable: true),
            ],
        )),
        responses: [
            new OA\Response(response: 201, description: 'User created'),
            new OA\Response(response: 409, description: 'Email already exists'),
            new OA\Response(response: 422, description: 'Invalid user data'),
        ],
    )]
    public function create(Request $request): JsonResponse
    {
        return $this->json(
            $this->userManagement->createUser($this->jsonPayload($request), $this->actor()),
            JsonResponse::HTTP_CREATED,
        );
    }

    #[Route('/users/{id}', name: 'api_v1_users_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[OA\Patch(
        path: '/api/v1/users/{id}',
        summary: 'Update a user profile',
        tags: ['Users'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'firstName', type: 'string'),
                new OA\Property(property: 'lastName', type: 'string'),
                new OA\Property(property: 'email', type: 'string', format: 'email'),
                new OA\Property(property: 'password', type: 'string', format: 'password'),
                new OA\Property(property: 'role', type: 'string', enum: ['ROLE_ADMIN', 'ROLE_COMMERCIAL']),
                new OA\Property(property: 'phone', type: 'string', nullable: true),
                new OA\Property(property: 'city', type: 'string', nullable: true),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'User updated'),
            new OA\Response(response: 404, description: 'User not found'),
            new OA\Response(response: 409, description: 'Email already exists'),
            new OA\Response(response: 422, description: 'Invalid user data'),
        ],
    )]
    public function update(int $id, Request $request): JsonResponse
    {
        return $this->json($this->userManagement->updateUser($id, $this->jsonPayload($request), $this->actor()));
    }

    #[Route('/users/{id}/status', name: 'api_v1_users_status', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    #[OA\Patch(
        path: '/api/v1/users/{id}/status',
        summary: 'Activate or deactivate a user',
        tags: ['Users'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['isActive'],
            properties: [new OA\Property(property: 'isActive', type: 'boolean')],
        )),
        responses: [
            new OA\Response(response: 200, description: 'User status updated'),
            new OA\Response(response: 422, description: 'Invalid status or self-deactivation'),
        ],
    )]
    public function updateStatus(int $id, Request $request): JsonResponse
    {
        $payload = $this->jsonPayload($request);
        if (1 !== count($payload) || !array_key_exists('isActive', $payload) || !is_bool($payload['isActive'])) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'isActive must be a boolean.');
        }

        return $this->json($this->userManagement->setUserStatus($id, $payload['isActive'], $this->actor()));
    }

    #[Route('/users/{id}', name: 'api_v1_users_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[OA\Delete(
        path: '/api/v1/users/{id}',
        summary: 'Delete a non-pending user',
        tags: ['Users'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 204, description: 'User deleted'),
            new OA\Response(response: 422, description: 'Pending registrations cannot be deleted'),
        ],
    )]
    public function delete(int $id): Response
    {
        $this->userManagement->deleteUser($id, $this->actor());

        return new Response('', JsonResponse::HTTP_NO_CONTENT);
    }

    #[Route('/users/{id}/reassign-leads', name: 'api_v1_users_reassign_leads', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/users/{id}/reassign-leads',
        summary: "Reassign a user's leads to an active commercial",
        tags: ['Users'],
        security: [['Bearer' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['toUserId'],
            properties: [new OA\Property(property: 'toUserId', type: 'integer')],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Leads reassigned'),
            new OA\Response(response: 404, description: 'User not found'),
            new OA\Response(response: 422, description: 'Destination must be an active commercial'),
        ],
    )]
    public function reassignLeads(int $id, Request $request): JsonResponse
    {
        $payload = $this->jsonPayload($request);
        $toUserId = $payload['toUserId'] ?? null;
        if (
            1 !== count($payload)
            || (!is_int($toUserId) && (!is_string($toUserId) || !ctype_digit($toUserId)))
            || (int) $toUserId < 1
        ) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'toUserId must be a positive integer.');
        }

        return $this->json([
            'reassignedCount' => $this->userManagement->reassignLeads($id, (int) $toUserId, $this->actor()),
        ]);
    }

    private function actor(): User
    {
        $actor = $this->getUser();
        if (!$actor instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication is required.');
        }

        return $actor;
    }

    /** @return array<string, mixed> */
    private function jsonPayload(Request $request): array
    {
        try {
            $payload = json_decode($request->getContent(), false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, 'Request body must be valid JSON.');
        }

        if (!$payload instanceof \stdClass) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, 'Request body must be a JSON object.');
        }

        return get_object_vars($payload);
    }

    private function positiveInteger(mixed $value, string $name): int
    {
        if (!is_string($value) && !is_int($value)) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, sprintf('%s must be a positive integer.', $name));
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if (false === $integer || $integer < 1) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, sprintf('%s must be a positive integer.', $name));
        }

        return $integer;
    }
}
