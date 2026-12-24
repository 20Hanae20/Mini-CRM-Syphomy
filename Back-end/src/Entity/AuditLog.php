<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class AuditLog
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: true)] private ?User $actor = null;
    #[ORM\Column(length: 100)] private string $action = '';
    #[ORM\Column(length: 100)] private string $entityType = '';
    #[ORM\Column(nullable: true)] private ?int $entityId = null;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $beforeValue = null;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $afterValue = null;
    #[ORM\Column] private \DateTimeImmutable $createdAt;
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getActor(): ?User
    {
        return $this->actor;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): ?int
    {
        return $this->entityId;
    }

    public function getBeforeValue(): ?string
    {
        return $this->beforeValue;
    }

    public function getAfterValue(): ?string
    {
        return $this->afterValue;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setActor(?User $v): static
    {
        $this->actor = $v;

        return $this;
    }

    public function setAction(string $v): static
    {
        $this->action = $v;

        return $this;
    }

    public function setEntityType(string $v): static
    {
        $this->entityType = $v;

        return $this;
    }

    public function setEntityId(?int $v): static
    {
        $this->entityId = $v;

        return $this;
    }

    public function setBeforeValue(?string $v): static
    {
        $this->beforeValue = $v;

        return $this;
    }

    public function setAfterValue(?string $v): static
    {
        $this->afterValue = $v;

        return $this;
    }
}
