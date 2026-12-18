<?php

namespace App\Demo\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LeadDemoController extends AbstractController
{
    #[Route('/demo/leads', name: 'demo_leads', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('demo/leads.html.twig', [
            'prenom' => 'Nouhail',
        ]);
    }
}
