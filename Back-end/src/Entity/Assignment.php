<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Assignment
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)] private Lead $lead;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)] private User $assignee;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: true)] private ?User $assignedBy = null;
    #[ORM\Column] private \DateTimeImmutable $assignedAt;
    #[ORM\Column(length: 30)] private string $reason = 'MANUAL';
    public function __construct()
    {
        $this->assignedAt = new \DateTimeImmutable();
    }

    public function setLead(Lead $v): static
    {
        $this->lead = $v;

        return $this;
    }

    public function setAssignee(User $v): static
    {
        $this->assignee = $v;

        return $this;
    }

    public function setAssignedBy(?User $v): static
    {
        $this->assignedBy = $v;

        return $this;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function setReason(string $v): static
    {
        $this->reason = $v;

        return $this;
    }
}
