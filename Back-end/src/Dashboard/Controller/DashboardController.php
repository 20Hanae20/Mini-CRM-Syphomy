<?php

namespace App\Dashboard\Controller;

use App\Dashboard\Service\DashboardDataProvider;
use App\Entity\User;
use App\Shared\Exception\ApiException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/dashboard/summary', name: 'api_v1_dashboard_summary', methods: ['GET'])]
    public function summary(
        Request $request,
        Security $security,
        DashboardDataProvider $dashboard,
    ): JsonResponse {
        $data = $dashboard->getData($this->currentActor($security), $this->period($request));

        return $this->json([
            'kpis' => $data['kpis'],
            'stageSummary' => $data['stageSummary'],
            'recentLeads' => $data['recentLeads'],
        ]);
    }

    #[Route('/dashboard/by-source', name: 'api_v1_dashboard_by_source', methods: ['GET'])]
    public function bySource(Request $request, Security $security, DashboardDataProvider $dashboard): JsonResponse
    {
        return $this->json($dashboard->getData($this->currentActor($security), $this->period($request))['bySource']);
    }

    #[Route('/dashboard/by-user', name: 'api_v1_dashboard_by_user', methods: ['GET'])]
    public function byUser(Request $request, Security $security, DashboardDataProvider $dashboard): JsonResponse
    {
        return $this->json($dashboard->getData($this->currentActor($security), $this->period($request))['leaderboard']);
    }

    #[Route('/dashboard/trend', name: 'api_v1_dashboard_trend', methods: ['GET'])]
    public function trend(Request $request, Security $security, DashboardDataProvider $dashboard): JsonResponse
    {
        return $this->json($dashboard->getData($this->currentActor($security), $this->period($request))['trend']);
    }

    #[Route('/dashboard/lost-reasons', name: 'api_v1_dashboard_lost_reasons', methods: ['GET'])]
    public function lostReasons(Request $request, Security $security, DashboardDataProvider $dashboard): JsonResponse
    {
        return $this->json($dashboard->getData($this->currentActor($security), $this->period($request))['lostReasons']);
    }

    private function currentActor(Security $security): User
    {
        $actor = $security->getUser();
        if (!$actor instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        return $actor;
    }

    private function period(Request $request): string
    {
        $period = $request->query->get('period', '30d');
        if (!is_string($period) || !in_array($period, ['7d', '30d', '90d', 'all'], true)) {
            throw new ApiException(JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Period must be 7d, 30d, 90d, or all.');
        }

        return $period;
    }
}
