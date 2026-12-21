<?php

namespace App\Lead\Security;

use App\Entity\Lead;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class LeadVoter extends Voter
{
    public const VIEW = 'LEAD_VIEW';
    public const EDIT = 'LEAD_EDIT';
    public const ASSIGN = 'LEAD_ASSIGN';
    public const DELETE = 'LEAD_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Lead
            && in_array($attribute, [self::VIEW, self::EDIT, self::ASSIGN, self::DELETE], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $actor = $token->getUser();
        if (!$subject instanceof Lead || !$actor instanceof User) {
            return false;
        }

        if ('ROLE_ADMIN' === $actor->getRole()) {
            return true;
        }

        if (
            !in_array($attribute, [self::VIEW, self::EDIT], true)
            || 'ROLE_COMMERCIAL' !== $actor->getRole()
        ) {
            return false;
        }

        $actorId = $actor->getId();
        $assigneeId = $subject->getAssignedTo()?->getId();

        return null !== $actorId && $assigneeId === $actorId;
    }
}
