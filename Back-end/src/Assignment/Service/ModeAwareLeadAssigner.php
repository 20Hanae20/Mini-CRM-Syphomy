<?php

namespace App\Assignment\Service;

use App\Assignment\Enum\AssignmentMode;
use App\Entity\Assignment;
use App\Entity\AssignmentSettings;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Shared\Contract\LeadAssignerInterface;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Implémente LeadAssignerInterface (pickNext) en fonction du mode configuré :
 * - MANUAL : aucune affectation automatique ;
 * - ROUND_ROBIN : tourne sur les commerciaux actifs triés par id (verrou pessimiste sur les settings) ;
 * - LOAD_BALANCING : choisit le commercial avec le moins de leads actifs
 *   (en cas d'égalité : attribution la plus ancienne, puis plus petit id).
 */
final class ModeAwareLeadAssigner implements LeadAssignerInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AssignmentSettingsManager $settingsManager,
        private readonly ActiveCommercials $activeCommercials,
        private readonly UserRepository $userRepository,
    ) {
    }

    public function pickNext(array $lead): ?string
    {
        $settings = $this->settingsManager->current();
        $mode = AssignmentMode::fromValue($settings->getMode());

        if (AssignmentMode::MANUAL === $mode) {
            return null;
        }

        $commercials = $this->activeCommercials->findAll();
        if ([] === $commercials) {
            return null;
        }

        return AssignmentMode::ROUND_ROBIN === $mode
            ? $this->pickRoundRobin($commercials, $settings)
            : $this->pickLoadBalancing($commercials);
    }

    /**
     * @param list<User> $commercials
     */
    private function pickRoundRobin(array $commercials, AssignmentSettings $settings): string
    {
        $settingsId = $settings->getId();
        $connection = $this->entityManager->getConnection();
        $canLock = null !== $settingsId && $connection->isTransactionActive();
        $locked = $canLock
            ? $this->entityManager->getRepository(AssignmentSettings::class)->find($settingsId, LockMode::PESSIMISTIC_WRITE)
            : null;
        $settings = $locked ?? $settings;

        $count = count($commercials);
        $index = 0;
        $lastId = $settings->getLastAssignedUser()?->getId();
        if (null !== $lastId) {
            foreach ($commercials as $i => $commercial) {
                if ($commercial->getId() === $lastId) {
                    $index = ($i + 1) % $count;

                    break;
                }
            }
        }

        $next = $commercials[$index % $count];
        $settings->setLastAssignedUser($next)->setUpdatedAt(new \DateTimeImmutable());

        return (string) $next->getId();
    }

    /**
     * @param list<User> $commercials
     */
    private function pickLoadBalancing(array $commercials): string
    {
        $activeCounts = [];
        foreach ($this->userRepository->findAllWithLeadCounts() as $row) {
            $activeCounts[$row[0]->getId()] = (int) $row['activeLeadsCount'];
        }

        $candidates = [];
        foreach ($commercials as $commercial) {
            $candidates[] = [
                'user' => $commercial,
                'activeLeads' => $activeCounts[$commercial->getId()] ?? 0,
            ];
        }

        usort($candidates, function (array $a, array $b): int {
            if ($a['activeLeads'] !== $b['activeLeads']) {
                return $a['activeLeads'] <=> $b['activeLeads'];
            }

            $aLast = $this->lastAssignmentAt($a['user']) ?? PHP_INT_MIN;
            $bLast = $this->lastAssignmentAt($b['user']) ?? PHP_INT_MIN;
            if ($aLast !== $bLast) {
                return $aLast <=> $bLast;
            }

            return $a['user']->getId() <=> $b['user']->getId();
        });

        return (string) $candidates[0]['user']->getId();
    }

    private function lastAssignmentAt(User $user): ?int
    {
        $last = $this->entityManager->getRepository(Assignment::class)
            ->findOneBy(['assignee' => $user], ['assignedAt' => 'DESC']);

        return null === $last ? null : $last->getAssignedAt()->getTimestamp();
    }
}
