<?php

namespace App\Shared\Service;

use App\Entity\AssignmentSettings;
use App\Entity\User;
use App\Shared\Contract\LeadAssignerInterface;
use Doctrine\ORM\EntityManagerInterface;

final class RoundRobinLeadAssigner implements LeadAssignerInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /** @param array<string, mixed> $lead */
    public function pickNext(array $lead): ?string
    {
        $settings = $this->entityManager->getRepository(AssignmentSettings::class)->find(1);
        if (!$settings instanceof AssignmentSettings) {
            return null;
        }

        $users = $this->entityManager->getRepository(User::class)
            ->findBy(['isActive' => true, 'approvalStatus' => 'ACTIVE'], ['id' => 'ASC']);

        if (0 === count($users)) {
            return null;
        }

        $lastId = $settings->getLastAssignedUser()?->getId();
        $startIndex = 0;
        if (null !== $lastId) {
            foreach ($users as $index => $user) {
                if ($user->getId() === $lastId) {
                    $startIndex = ($index + 1) % count($users);
                    break;
                }
            }
        }

        $nextUser = $users[$startIndex];
        $settings->setLastAssignedUser($nextUser)->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($settings);
        $this->entityManager->flush();

        return (string) $nextUser->getId();
    }
}
