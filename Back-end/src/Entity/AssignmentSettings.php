<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class AssignmentSettings
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30)]
    private string $mode = 'ROUND_ROBIN';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $lastAssignedUser = null;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function setMode(string $v): static
    {
        $this->mode = $v;

        return $this;
    }

    public function getLastAssignedUser(): ?User
    {
        return $this->lastAssignedUser;
    }

    public function setLastAssignedUser(?User $v): static
    {
        $this->lastAssignedUser = $v;

        return $this;
    }

    public function setUpdatedAt(\DateTimeImmutable $v): static
    {
        $this->updatedAt = $v;

        return $this;
    }
}
