<?php

namespace App\Pipeline\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class PipelineController extends AbstractController
{
    #[Route('/api/v1/pipeline/stages', name: 'api_v1_pipeline_stages', methods: ['GET'])]
    public function stages(): JsonResponse
    {
        return $this->json([
            ['id' => 1, 'key' => 'NOUVEAU', 'label' => 'Nouveau', 'shortLabel' => 'Nouveau', 'color' => '#0284C7', 'order' => 1],
            ['id' => 2, 'key' => 'CONTACTE', 'label' => 'Contacté', 'shortLabel' => 'Contacté', 'color' => '#4F46E5', 'order' => 2],
            ['id' => 3, 'key' => 'QUALIFICATION', 'label' => 'Qualification', 'shortLabel' => 'Qualif.', 'color' => '#7C3AED', 'order' => 3],
            ['id' => 4, 'key' => 'PROPOSITION', 'label' => 'Proposition / Devis', 'shortLabel' => 'Devis', 'color' => '#D97706', 'order' => 4],
            ['id' => 5, 'key' => 'GAGNE', 'label' => 'Gagné', 'shortLabel' => 'Gagné', 'color' => '#16A34A', 'order' => 5],
            ['id' => 6, 'key' => 'PERDU', 'label' => 'Perdu', 'shortLabel' => 'Perdu', 'color' => '#E11D48', 'order' => 6],
        ]);
    }
}
