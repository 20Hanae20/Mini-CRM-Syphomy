<?php

namespace App\Lead\Export;

use App\Entity\Lead;

final class LeadCsvExporter
{
    public function export(array $leads): string
    {
        $stream = fopen('php://temp', 'w+');
        if (false === $stream) {
            throw new \RuntimeException('Impossible de créer le fichier CSV.');
        }

        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, [
            'ID',
            'Prénom',
            'Nom',
            'Entreprise',
            'Email',
            'Téléphone',
            'Ville',
            'Pays',
            'Source',
            'Montant estimé',
            'Étape',
            'Commercial',
            'Score',
            'Catégorie',
            'Notes',
            'Motif perte',
            'Créé le',
            'Mis à jour le',
        ], ';');

        foreach ($leads as $lead) {
            if (!$lead instanceof Lead) {
                continue;
            }
            $assignee = $lead->getAssignedTo();
            fputcsv($stream, [
                $this->neutralize((string) $lead->getId()),
                $this->neutralize($lead->getFirstName()),
                $this->neutralize($lead->getLastName()),
                $this->neutralize($lead->getCompany()),
                $this->neutralize($lead->getEmail()),
                $this->neutralize($lead->getPhone()),
                $this->neutralize($lead->getCity()),
                $this->neutralize($lead->getCountry()),
                $this->neutralize($lead->getSource()),
                $this->neutralize($lead->getEstimatedAmount()),
                $this->neutralize($lead->getStage()->getName()),
                $this->neutralize(null === $assignee ? '' : $assignee->getFirstName().' '.$assignee->getLastName()),
                (string) $lead->getScore(),
                $this->neutralize($lead->getScoreCategory()),
                $this->neutralize($lead->getNotes()),
                $this->neutralize($lead->getLostReason()),
                $lead->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
                $lead->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
            ], ';');
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return false === $csv ? '' : $csv;
    }

    private function neutralize(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=\+\-\@]/', $value) ? "'".$value : $value;
    }
}
