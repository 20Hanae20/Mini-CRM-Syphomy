<?php

namespace App\Demo\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class FollowUpDemoController extends AbstractController
{
    #[Route('/demo/relances', name: 'demo_relances', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('demo/relances.html.twig', [
            'prenom' => 'Hanae',
        ]);
    }
}
