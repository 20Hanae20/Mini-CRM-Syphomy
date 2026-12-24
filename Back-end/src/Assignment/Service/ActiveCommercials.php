<?php

namespace App\Assignment\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class ActiveCommercials
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * Commercials actifs (rôle ROLE_COMMERCIAL, utilisateur actif et statut ACTIVE),
     * triés par id.
     *
     * @return list<User>
     */
    public function findAll(): array
    {
        $users = $this->entityManager->getRepository(User::class)->findBy(
            ['role' => 'ROLE_COMMERCIAL', 'isActive' => true, 'approvalStatus' => 'ACTIVE'],
            ['id' => 'ASC'],
        );

        return array_values($users);
    }
}
