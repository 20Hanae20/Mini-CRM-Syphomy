<?php

namespace App\Demo\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AccountDemoController extends AbstractController
{
    #[Route('/demo/comptes', name: 'demo_comptes', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('demo/comptes.html.twig', [
            'prenom' => 'Kawtar',
        ]);
    }
}
