<?php

namespace App\User\Controller;

use App\User\DemoUserProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class UserController extends AbstractController
{
    #[Route('/api/v1/users', name: 'api_v1_users_index', methods: ['GET'])]
    public function index(DemoUserProvider $users): JsonResponse
    {
        return $this->json($users->getUsers());
    }
}
