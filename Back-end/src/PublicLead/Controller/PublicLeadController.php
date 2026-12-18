<?php

namespace App\PublicLead\Controller;

use App\PublicLead\Service\PublicLeadManager;
use App\PublicLead\Service\PublicLeadRateLimiter;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class PublicLeadController extends AbstractController
{
    public function __construct(
        private readonly PublicLeadManager $manager,
        private readonly PublicLeadRateLimiter $rateLimiter,
    ) {
    }

    #[Route('/api/v1/public/leads', name: 'api_v1_public_leads_create', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/public/leads',
        summary: 'Create a public lead from the website form',
        tags: ['PublicLeads'],
        security: [['ApiKey' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['email', 'consentCndp'],
            properties: [
                new OA\Property(property: 'firstName', type: 'string'),
                new OA\Property(property: 'lastName', type: 'string'),
                new OA\Property(property: 'company', type: 'string', nullable: true),
                new OA\Property(property: 'email', type: 'string', format: 'email'),
                new OA\Property(property: 'phone', type: 'string', nullable: true),
                new OA\Property(property: 'city', type: 'string', nullable: true),
                new OA\Property(property: 'notes', type: 'string', nullable: true),
                new OA\Property(property: 'consentCndp', type: 'boolean'),
                new OA\Property(property: 'website', type: 'string', nullable: true),
            ],
        )),
        responses: [
            new OA\Response(response: 200, description: 'Lead accepted'),
            new OA\Response(response: 401, description: 'Missing or invalid API key'),
            new OA\Response(response: 429, description: 'Too many requests'),
            new OA\Response(response: 'default', description: 'Standard API error', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function create(Request $request): JsonResponse
    {
        $ip = $request->getClientIp() ?? 'unknown';
        if (!$this->rateLimiter->isAllowed($ip)) {
            return $this->json(
                ['code' => 'HTTP_429', 'message' => 'Trop de requêtes. Veuillez réessayer plus tard.'],
                JsonResponse::HTTP_TOO_MANY_REQUESTS,
                ['Retry-After' => 60],
            );
        }

        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->json(
                ['code' => 'HTTP_400', 'message' => 'Request body must be valid JSON.'],
                JsonResponse::HTTP_BAD_REQUEST,
            );
        }
        if (!is_array($payload)) {
            return $this->json(
                ['code' => 'HTTP_400', 'message' => 'Request body must be a JSON object.'],
                JsonResponse::HTTP_BAD_REQUEST,
            );
        }

        $result = $this->manager->process($payload);

        return $this->json([
            'accepted' => $result['accepted'],
            'reference' => $result['reference'],
            'message' => $result['message'],
        ]);
    }
}
