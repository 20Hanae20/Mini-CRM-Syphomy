<?php

namespace App\Notification\Controller;

use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class NotificationController extends AbstractController
{
    #[Route('/api/v1/notifications', name: 'api_v1_notifications_index', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/notifications',
        summary: 'List notifications',
        tags: ['Notifications'],
        responses: [
            new OA\Response(response: 200, description: 'Notifications for the current user'),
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
            [
                'id' => 'notif-1',
                'userId' => 'usr-1',
                'type' => 'LEAD_OVERDUE',
                'title' => 'Relance en retard',
                'message' => 'Atlas Digital Studio (Casablanca) attend une relance depuis hier.',
                'messageKey' => 'notifications.seed.notif-1',
                'leadId' => 'lead-1',
                'read' => false,
                'createdAt' => '2026-12-12T08:00:00+00:00',
            ],
            [
                'id' => 'notif-2',
                'userId' => 'usr-1',
                'type' => 'FOLLOWUP_TODAY',
                'title' => 'Relance du jour',
                'message' => '3 relances commerciales programmées aujourd’hui (heure de Casablanca).',
                'messageKey' => 'notifications.seed.notif-2',
                'leadId' => 'lead-7',
                'read' => false,
                'createdAt' => '2026-12-12T06:00:00+00:00',
            ],
        ]);
    }
}
