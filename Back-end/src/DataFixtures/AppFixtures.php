<?php

namespace App\DataFixtures;

use App\Entity\AppSettings;
use App\Entity\AssignmentSettings;
use App\Entity\Interaction;
use App\Entity\Lead;
use App\Entity\PipelineStage;
use App\Entity\Task;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $users = [];
        $userData = [
            ['Kawtar', 'Saydi', 'admin@crm.ma', 'ROLE_ADMIN', 'Casablanca', true, 'ACTIVE', 'Admin123'],
            ['Salma', 'El Fassi', 'commercial@crm.ma', 'ROLE_COMMERCIAL', 'Casablanca', true, 'ACTIVE', 'Commercial123'],
            ['Youssef', 'Amrani', 'youssef.amrani@crm.ma', 'ROLE_COMMERCIAL', 'Rabat', true, 'ACTIVE', 'Commercial123'],
            ['Nadia', 'Tazi', 'nadia.tazi@crm.ma', 'ROLE_COMMERCIAL', 'Marrakech', true, 'ACTIVE', 'Commercial123'],
            ['Karim', 'Bennani', 'karim.bennani@crm.ma', 'ROLE_COMMERCIAL', 'Tanger', false, 'DISABLED', 'Commercial123'],
        ];
        foreach ($userData as $index => $data) {
            [$firstName, $lastName, $email, $role, $city, $active, $approval, $plainPassword] = $data;
            $user = (new User())
                ->setFirstName($firstName)
                ->setLastName($lastName)
                ->setEmail($email)
                ->setRole($role)
                ->setCity($city)
                ->setIsActive($active)
                ->setApprovalStatus($approval)
                ->setPhone('+212 6 ' . str_pad((string) (61 + $index), 2, '0', STR_PAD_LEFT) . ' 10 20 30');
            $user->setPasswordHash($this->passwordHasher->hashPassword($user, $plainPassword));
            $manager->persist($user);
            $users[$email] = $user;
        }

        $stageNames = ['Nouveau', 'Qualification', 'Proposition / Devis', 'Negociation', 'Gagne', 'Perdu'];
        $stages = [];
        foreach ($stageNames as $position => $name) {
            $stage = (new PipelineStage())->setName($name)->setPosition($position + 1)->setIsActive(true);
            $manager->persist($stage);
            $stages[$position + 1] = $stage;
        }

        $anchor = new \DateTimeImmutable('2026-12-12 10:00:00');
        $contacts = [
            ['Sara', 'El Amrani', 'Atlas Digital', 'Casablanca'],
            ['Youssef', 'Bennani', 'Bennani Consulting', 'Rabat'],
            ['Imane', 'Kabbaj', 'Kabbaj Logistics', 'Casablanca'],
            ['Omar', 'Fassi', 'Maroc Solutions', 'Tanger'],
            ['Nadia', 'Tazi', 'Tazi Immobilier', 'Marrakech'],
            ['Hamza', 'Alami', 'Alami Industrie', 'Fes'],
            ['Lina', 'Mansouri', 'Mansouri Services', 'Agadir'],
            ['Mehdi', 'Cherkaoui', 'Cherkaoui Tech', 'Casablanca'],
        ];
        $sources = ['Site web', 'LinkedIn', 'Recommandation', 'Salon', 'Appel entrant'];
        $commercials = [$users['commercial@crm.ma'], $users['youssef.amrani@crm.ma'], $users['nadia.tazi@crm.ma']];
        $distribution = array_merge(array_fill(0, 16, 1), array_fill(0, 15, 2), array_fill(0, 15, 3), array_fill(0, 14, 4), array_fill(0, 12, 5), array_fill(0, 8, 6));

        for ($i = 0; $i < 80; $i++) {
            $contact = $contacts[$i % count($contacts)];
            $variant = intdiv($i, count($contacts));
            $firstName = $contact[0];
            $lastName = $variant === 0 ? $contact[1] : $contact[1] . ' ' . ($variant + 1);
            $company = $variant === 0 ? $contact[2] : $contact[2] . ' ' . ['Maroc', 'Plus', 'Group', 'Pro'][$variant % 4];
            $city = $contact[3];
            $stageId = $distribution[$i];
            $assignee = $i % 16 === 15 ? null : $commercials[$i % count($commercials)];
            $emailSlug = strtolower(preg_replace('/[^a-z0-9.]/', '', str_replace(' ', '.', $firstName . '.' . $contact[1])));
            $companySlug = strtolower(preg_replace('/[^a-z0-9]/', '', $company));
            $email = $emailSlug . ($variant ? ($variant + 1) : '') . '@' . $companySlug . '.ma';
            $amount = 12000 + (($i * 13500) % 165000);
            $score = min(100, 20 + (($i % 5) * 12) + ($stageId * 5) + ($amount >= 25000 ? 15 : 0));
            $category = $score >= 70 ? 'CHAUD' : ($score >= 40 ? 'TIEDE' : 'FROID');

            $lead = (new Lead())
                ->setFirstName($firstName)
                ->setLastName($lastName)
                ->setCompany($company)
                ->setEmail($email)
                ->setCity($city)
                ->setCountry('Maroc')
                ->setSource($sources[$i % count($sources)])
                ->setEstimatedAmount((float) $amount)
                ->setNotes("Projet d'equipement CRM et suivi commercial pour {$company} a {$city}.")
                ->setScore($score)
                ->setScoreCategory($category)
                ->setOutboundCount($stageId === 1 ? ($i % 2) : min(3, $stageId - 1 + ($i % 2)))
                ->setStage($stages[$stageId])
                ->setAssignedTo($assignee);
            if ($i % 9 !== 0) {
                $digits = 10000000 + (($i * 7919) % 89999999);
                $lead->setPhone('+212 6 ' . substr((string) $digits, 0, 2) . ' ' . substr((string) $digits, 2, 2) . ' ' . substr((string) $digits, 4, 2) . ' ' . substr((string) $digits, 6, 2));
            }
            if ($stageId === 6) {
                $lead->setLostReason(['Budget insuffisant', 'Concurrent', 'Delais trop longs'][$i % 3]);
            }
            $manager->persist($lead);

            if ($i < 24) {
                $interaction = (new Interaction())
                    ->setLead($lead)
                    ->setType(['CALL', 'EMAIL', 'MEETING', 'NOTE'][$i % 4])
                    ->setDirection($i % 4 === 3 ? 'INTERNAL' : 'OUTBOUND')
                    ->setContent("Premier echange qualification avec {$firstName} ({$company})")
                    ->setOccurredAt($anchor->modify('-' . ($i % 4) . ' days'))
                    ->setCreatedBy($assignee ?? $users['commercial@crm.ma']);
                $hours = $i < 6 ? -28 : ($i < 14 ? 4 : 48);
                $interaction->setNextFollowUpAt($anchor->modify(($hours >= 0 ? '+' : '') . $hours . ' hours'));
                $interaction->setFollowUpNote($i < 6 ? "Relance urgente devis {$company}" : "Suivi proposition {$company}");
                $interaction->setFollowUpDone($i >= 20);
                if ($i >= 20) {
                    $interaction->setFollowUpCompletedAt($anchor->modify('-1 hour'));
                }
                $manager->persist($interaction);
            }
            if ($i < 12) {
                $task = (new Task())
                    ->setLead($lead)
                    ->setAssignee($assignee ?? $users['commercial@crm.ma'])
                    ->setTitle("Preparer devis personnalise pour {$company}")
                    ->setDescription("Preparation commerciale du devis.")
                    ->setDueAt($anchor->modify(($i - 3) . ' days'))
                    ->setStatus($i % 4 === 0 ? 'DONE' : 'TODO');
                if ($i % 4 === 0) {
                    $task->setCompletedAt($anchor);
                }
                $manager->persist($task);
            }
        }
        $manager->persist((new AppSettings())->setScoreAmountThreshold(25000)->setRetentionMonths(24));
        $manager->persist((new AssignmentSettings())->setMode('ROUND_ROBIN')->setLastAssignedUser(null));
        $manager->flush();
    }
}
