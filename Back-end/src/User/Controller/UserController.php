<?php

namespace App\User\Controller;

use App\Shared\Exception\ApiException;
use App\Shared\Normalizer\UserNormalizer;
use App\User\DemoUserProvider;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class UserController extends AbstractController
{
    #[Route('/api/v1/users', name: 'api_v1_users_index', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/users',
        summary: 'List users',
        tags: ['Users'],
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
    public function index(Request $request, DemoUserProvider $users, UserNormalizer $normalizer): JsonResponse
    {
        $page = $this->positiveInteger($request->query->get('page', '1'), 'page');
        $limit = $this->positiveInteger($request->query->get('limit', '20'), 'limit');
        if ($limit > 100) {
            throw new ApiException(JsonResponse::HTTP_BAD_REQUEST, 'limit must not exceed 100.');
        }

        $allUsers = array_map($normalizer->normalize(...), $users->getUsers());
        $total = count($allUsers);
        $pageOffset = $page - 1;
        $offset = $pageOffset > intdiv(PHP_INT_MAX, $limit)
            ? PHP_INT_MAX
            : $pageOffset * $limit;
        $items = array_slice($allUsers, $offset, $limit);

        return $this->json([
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => (int) ceil($total / $limit),
            'users' => $items,
        ]);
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
