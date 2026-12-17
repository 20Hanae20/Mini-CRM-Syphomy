<?php

namespace App\Lead;

final class LeadProvider
{
    /** @return array<int, array<string, mixed>> */
    public function getLeads(): array
    {
        $contacts = [
            ['Sara', 'El Amrani', 'Atlas Digital', 'Casablanca'],
            ['Youssef', 'Bennani', 'Bennani Consulting', 'Rabat'],
            ['Imane', 'Kabbaj', 'Kabbaj Logistics', 'Casablanca'],
            ['Mehdi', 'Berrada', 'Atlas Digital Studio', 'Casablanca'],
            ['Ghita', 'Chraibi', 'Casa Fintech', 'Casablanca'],
            ['Omar', 'Kettani', 'Rabat Cloud Services', 'Rabat'],
            ['Zineb', 'Benslimane', 'Kech Artisanat Export', 'Marrakech'],
            ['Hamza', 'Alaoui', 'Tanger Med Logistique', 'Tanger'],
            ['Soukaina', 'Idrissi', 'Souss Agro Distribution', 'Agadir'],
            ['Tariq', 'Lahlou', 'Fes Ceramique & Design', 'Fes'],
        ];
        $sources = ['Site web', 'WhatsApp Business', 'Recommandation', 'LinkedIn', 'Salon / Evenement', 'Import CSV', 'Appel entrant'];
        $lostReasons = ['Budget insuffisant', 'Sans reponse', 'Concurrent', 'Projet annule'];
        $categories = ['CHAUD', 'TIEDE', 'FROID'];
        $commercialIds = ['usr-2', 'usr-3', 'usr-4'];
        $leads = [];

        for ($i = 0; $i < 5000; ++$i) {
            $contact = $contacts[$i % count($contacts)];
            $variant = intdiv($i, count($contacts));
            $stageId = ($i % 6) + 1;
            $assigneeId = $i % 16 === 15 ? null : $commercialIds[$i % count($commercialIds)];
            $createdTimestamp = strtotime('2026-12-12T10:00:00Z') - (($i % 365) * 86400) - (($i % 7) * 3600);
            $updatedTimestamp = $createdTimestamp + ((($i % 12) + 1) * 3600);
            $firstContactedAt = $stageId >= 2 ? gmdate('Y-m-d\TH:i:s\Z', $createdTimestamp + 7200) : null;
            $estimatedAmount = 12000 + (($i * 13500) % 165001);
            $outboundCount = $stageId === 1 ? $i % 2 : min(3, $stageId - 1 + ($i % 2));
            $score = min(100, 20 + ($estimatedAmount > 25000 ? 25 : 0) + ($outboundCount * 10) + (($i % 4) * 5));
            $lastName = $variant === 0 ? $contact[1] : $contact[1] . ' ' . ($variant + 1);
            $company = $variant === 0 ? $contact[2] : $contact[2] . ' ' . ['Maroc', 'Plus', 'Group', 'Pro'][$variant % 4];
            $firstName = $contact[0];
            $emailName = strtolower($firstName . '.' . preg_replace('/[^a-z]/', '', strtolower(explode(' ', $contact[1])[0])));
            $email = $emailName . ($variant === 0 ? '' : $variant) . '@example.ma';

            $leads[] = [
                'id' => 'lead-' . ($i + 1),
                'firstName' => $firstName,
                'lastName' => $lastName,
                'company' => $company,
                'email' => $email,
                'phone' => $i % 9 === 0 ? '' : '+212 6 ' . sprintf('%02d', $i % 100) . ' ' . sprintf('%02d', ($i * 3) % 100) . ' ' . sprintf('%02d', ($i * 7) % 100) . ' ' . sprintf('%02d', ($i * 11) % 100),
                'city' => $contact[3],
                'country' => 'Maroc',
                'source' => $sources[$i % count($sources)],
                'estimatedAmount' => $estimatedAmount,
                'stageId' => $stageId,
                'lostReason' => $stageId === 6 ? $lostReasons[$i % count($lostReasons)] : null,
                'notes' => 'Projet d equipement CRM et suivi commercial pour ' . $company . ' a ' . $contact[3] . '.',
                'assigneeId' => $assigneeId,
                'version' => 1,
                'score' => $score,
                'scoreCategory' => $categories[min(2, intdiv($score, 40))],
                'outboundCount' => $outboundCount,
                'isAnonymized' => false,
                'createdAt' => gmdate('Y-m-d\TH:i:s\Z', $createdTimestamp),
                'updatedAt' => gmdate('Y-m-d\TH:i:s\Z', $updatedTimestamp),
                'lastActivityAt' => gmdate('Y-m-d\TH:i:s\Z', $updatedTimestamp),
                'firstContactedAt' => $firstContactedAt,
            ];
        }

        $leads[0] = array_replace($leads[0], [
            'firstName' => 'Sara',
            'lastName' => 'El Amrani',
            'company' => 'Atlas Digital',
            'email' => 'sara.elamrani@atlasdigital.ma',
            'phone' => '+212600000001',
            'city' => 'Casablanca',
            'source' => 'Site web',
            'estimatedAmount' => 25000,
            'stageId' => 1,
            'assigneeId' => 'usr-2',
            'updatedAt' => '2026-12-17T10:00:00Z',
            'lastActivityAt' => '2026-12-17T10:00:00Z',
        ]);
        $leads[1] = array_replace($leads[1], [
            'firstName' => 'Youssef',
            'lastName' => 'Bennani',
            'company' => 'Bennani Consulting',
            'email' => 'y.bennani@bennani-consulting.ma',
            'phone' => '+212600000002',
            'city' => 'Rabat',
            'source' => 'LinkedIn',
            'estimatedAmount' => 12000,
            'stageId' => 2,
            'assigneeId' => 'usr-3',
        ]);
        $leads[2] = array_replace($leads[2], [
            'firstName' => 'Imane',
            'lastName' => 'Kabbaj',
            'company' => 'Kabbaj Logistics',
            'email' => 'imane.kabbaj@kabbajlog.ma',
            'phone' => '+212600000003',
            'city' => 'Casablanca',
            'source' => 'Recommandation',
            'estimatedAmount' => 48000,
            'stageId' => 4,
            'assigneeId' => 'usr-2',
        ]);

        return $leads;
    }
}
