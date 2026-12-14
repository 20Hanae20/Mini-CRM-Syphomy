<?php

namespace App\Auth\Controller;

use App\User\DemoUserProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class MeController extends AbstractController
{
    #[Route('/api/v1/auth/me', name: 'api_v1_auth_me', methods: ['GET'])]
    public function __invoke(DemoUserProvider $users): JsonResponse
    {
        return $this->json($users->getCurrentUser());
    }
}
