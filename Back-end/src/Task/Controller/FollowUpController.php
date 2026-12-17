<?php

namespace App\Task\Controller;

use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class FollowUpController extends AbstractController
{
    #[Route('/api/v1/follow-ups', name: 'api_v1_follow_ups_index', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/follow-ups',
        summary: 'List follow-ups, tasks, and their leads',
        tags: ['Follow-ups'],
        responses: [
            new OA\Response(response: 200, description: 'Follow-up dashboard data'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function index(): JsonResponse
    {
        return $this->json([
            'followUps' => [
                [
                    'id' => 'fu-1',
                    'interactionId' => 'int-1',
                    'leadId' => 'lead-1',
                    'userId' => 'usr-2',
                    'note' => 'Relance urgente devis Atlas Digital Studio',
                    'dueAt' => '2026-12-11T06:00:00+00:00',
                    'completedAt' => null,
                    'status' => 'PENDING',
                    'bucket' => 'OVERDUE',
                    'leadCompany' => 'Atlas Digital Studio',
                    'leadContact' => 'Mehdi Berrada',
                    'ownerName' => 'Salma El Fassi',
                ],
            ],
            'tasks' => [
                [
                    'id' => 'task-1',
                    'leadId' => 'lead-1',
                    'userId' => 'usr-2',
                    'title' => 'Préparer un devis personnalisé',
                    'dueAt' => '2026-12-11T10:00:00+00:00',
                    'status' => 'TODO',
                    'bucket' => 'OVERDUE',
                    'leadCompany' => 'Atlas Digital Studio',
                ],
            ],
            'leads' => [
                [
                    'id' => 'lead-1',
                    'firstName' => 'Mehdi',
                    'lastName' => 'Berrada',
                    'company' => 'Atlas Digital Studio',
                    'assigneeId' => 'usr-2',
                ],
            ],
        ]);
    }
}
