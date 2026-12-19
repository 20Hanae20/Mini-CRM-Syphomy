<?php

namespace App\Demo\Controller;

use App\Entity\Lead;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LeadDemoController extends AbstractController
{
    #[Route('/demo/leads', name: 'demo_leads', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $leads = $em->getRepository(Lead::class)->findAll();

        return $this->render('demo/leads.html.twig', [
            'leads' => $leads,
        ]);
    }
}
