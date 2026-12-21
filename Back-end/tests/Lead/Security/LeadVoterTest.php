<?php

namespace App\Tests\Lead\Security;

use App\Entity\Lead;
use App\Entity\User;
use App\Lead\Security\LeadVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class LeadVoterTest extends TestCase
{
    public function testAdministratorCanPerformAllLeadActions(): void
    {
        $admin = $this->createUser(1, 'ROLE_ADMIN');
        $lead = new Lead();
        $voter = new LeadVoter();
        $token = new UsernamePasswordToken($admin, 'api');

        foreach ([LeadVoter::VIEW, LeadVoter::EDIT, LeadVoter::ASSIGN, LeadVoter::DELETE] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $lead, [$attribute]));
        }
    }

    public function testAssignedCommercialCanViewAndEditOnlyTheirLead(): void
    {
        $commercial = $this->createUser(2, 'ROLE_COMMERCIAL');
        $otherCommercial = $this->createUser(3, 'ROLE_COMMERCIAL');
        $assignedLead = (new Lead())->setAssignedTo($commercial);
        $otherLead = (new Lead())->setAssignedTo($otherCommercial);
        $unassignedLead = new Lead();
        $transientCommercial = (new User())->setRole('ROLE_COMMERCIAL');
        $transientLead = (new Lead())->setAssignedTo($transientCommercial);
        $voter = new LeadVoter();
        $token = new UsernamePasswordToken($commercial, 'api');
        $transientToken = new UsernamePasswordToken($transientCommercial, 'api');

        foreach ([LeadVoter::VIEW, LeadVoter::EDIT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($token, $assignedLead, [$attribute]));
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $otherLead, [$attribute]));
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $unassignedLead, [$attribute]));
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $transientLead, [$attribute]));
        }

        foreach ([LeadVoter::ASSIGN, LeadVoter::DELETE] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($token, $assignedLead, [$attribute]));
        }
        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $voter->vote($transientToken, $transientLead, [LeadVoter::VIEW]),
        );
    }

    private function createUser(int $id, string $role): User
    {
        $user = (new User())
            ->setEmail(sprintf('user%d@example.test', $id))
            ->setRole($role);
        (new \ReflectionProperty(User::class, 'id'))->setValue($user, $id);

        return $user;
    }
}
