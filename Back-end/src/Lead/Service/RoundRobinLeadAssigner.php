<?php

namespace App\Lead\Service;

use App\Entity\AssignmentSettings;
use App\Repository\UserRepository;
use App\Shared\Contract\LeadAssignerInterface;
use Doctrine\ORM\EntityManagerInterface;

final class RoundRobinLeadAssigner implements LeadAssignerInterface
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function pickNext(array $lead): ?string
    {
        $commercials = $this->userRepository->createQueryBuilder('u')
            ->andWhere('u.role = :role')
            ->andWhere('u.isActive = :active')
            ->andWhere('u.approvalStatus = :status')
            ->setParameter('role', 'ROLE_COMMERCIAL')
            ->setParameter('active', true)
            ->setParameter('status', 'ACTIVE')
            ->orderBy('u.id', 'ASC')
            ->getQuery()
            ->getResult();

        if ([] === $commercials) {
            return null;
        }

        $settings = $this->entityManager->getRepository(AssignmentSettings::class)->findOneBy([]);
        $lastId = $settings?->getLastAssignedUser()?->getId();
        $next = $commercials[0];
        if (null !== $lastId) {
            $found = false;
            foreach ($commercials as $commercial) {
                if ($found) {
                    $next = $commercial;
                    $found = false;
                    break;
                }
                if ($commercial->getId() === $lastId) {
                    $found = true;
                }
            }
            if ($found) {
                $next = $commercials[0];
            }
        }

        if (null === $settings) {
            $settings = new AssignmentSettings();
            $this->entityManager->persist($settings);
        }
        $settings->setLastAssignedUser($next);

        return (string) $next->getId();
    }
}
