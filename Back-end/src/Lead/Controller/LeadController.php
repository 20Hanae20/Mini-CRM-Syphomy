<?php

namespace App\Lead\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class LeadController extends AbstractController
{
    #[Route('/api/v1/leads', name: 'api_v1_leads_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $items = [
            [
                'id' => 1,
                'firstName' => 'Sara',
                'lastName' => 'El Amrani',
                'company' => 'Atlas Digital',
                'email' => 'sara.elamrani@atlasdigital.ma',
                'phone' => '+212600000001',
                'source' => 'Site web',
                'stageId' => 1,
                'assigneeId' => 1,
                'estimatedAmount' => 25000,
                'temperature' => 'CHAUD',
            ],
            [
                'id' => 2,
                'firstName' => 'Youssef',
                'lastName' => 'Bennani',
                'company' => 'Bennani Consulting',
                'email' => 'y.bennani@bennani-consulting.ma',
                'phone' => '+212600000002',
                'source' => 'LinkedIn',
                'stageId' => 2,
                'assigneeId' => 2,
                'estimatedAmount' => 12000,
                'temperature' => 'TIEDE',
            ],
            [
                'id' => 3,
                'firstName' => 'Imane',
                'lastName' => 'Kabbaj',
                'company' => 'Kabbaj Logistics',
                'email' => 'imane.kabbaj@kabbajlog.ma',
                'phone' => '+212600000003',
                'source' => 'Recommandation',
                'stageId' => 4,
                'assigneeId' => 1,
                'estimatedAmount' => 48000,
                'temperature' => 'CHAUD',
            ],
        ];

        $users = [
            ['id' => 1, 'firstName' => 'Nouhail', 'lastName' => 'Admin', 'role' => 'ROLE_ADMIN'],
            ['id' => 2, 'firstName' => 'Kawtar', 'lastName' => 'Commercial', 'role' => 'ROLE_COMMERCIAL'],
        ];

        return $this->json([
            'items' => $items,
            'total' => count($items),
            'page' => 1,
            'limit' => 20,
            'totalPages' => 1,
            'users' => $users,
        ]);
    }
}
