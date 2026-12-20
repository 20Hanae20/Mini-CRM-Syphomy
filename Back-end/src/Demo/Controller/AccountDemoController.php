<?php

namespace App\Demo\Controller;

use App\Entity\User;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AccountDemoController extends AbstractController
{
    #[Route('/demo/comptes', name: 'demo_comptes', methods: ['GET'])]
    public function index(ManagerRegistry $doctrine): Response
    {
        $users = $doctrine->getRepository(User::class)->findAll();

        return $this->render('demo/comptes.html.twig', [
            'users' => $users,
        ]);
    }
}
