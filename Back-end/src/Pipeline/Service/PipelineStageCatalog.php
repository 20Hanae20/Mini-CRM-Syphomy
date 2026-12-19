<?php

namespace App\Pipeline\Service;

final class PipelineStageCatalog
{
    private const STAGES = [
        ['id' => 1, 'key' => 'NOUVEAU', 'label' => 'Nouveau', 'shortLabel' => 'Nouveau', 'color' => '#0284C7', 'order' => 1],
        ['id' => 2, 'key' => 'CONTACTE', 'label' => 'Contacté', 'shortLabel' => 'Contacté', 'color' => '#4F46E5', 'order' => 2],
        ['id' => 3, 'key' => 'QUALIFICATION', 'label' => 'Qualification', 'shortLabel' => 'Qualif.', 'color' => '#7C3AED', 'order' => 3],
        ['id' => 4, 'key' => 'PROPOSITION', 'label' => 'Proposition / Devis', 'shortLabel' => 'Devis', 'color' => '#D97706', 'order' => 4],
        ['id' => 5, 'key' => 'GAGNE', 'label' => 'Gagné', 'shortLabel' => 'Gagné', 'color' => '#16A34A', 'order' => 5],
        ['id' => 6, 'key' => 'PERDU', 'label' => 'Perdu', 'shortLabel' => 'Perdu', 'color' => '#E11D48', 'order' => 6],
    ];

    /** @return list<array{id: int, key: string, label: string, shortLabel: string, color: string, order: int}> */
    public function all(): array
    {
        return self::STAGES;
    }
}
