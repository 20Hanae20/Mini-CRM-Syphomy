<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Interaction
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)] private Lead $lead;
    #[ORM\Column(length: 30)] private string $type = 'NOTE';
    #[ORM\Column(length: 20)] private string $direction = 'INTERNAL';
    #[ORM\Column(type: 'text')] private string $content = '';
    #[ORM\Column] private \DateTimeImmutable $occurredAt;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')] private ?User $createdBy = null;
    #[ORM\Column(nullable: true)] private ?\DateTimeImmutable $nextFollowUpAt = null;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $followUpNote = null;
    #[ORM\Column] private bool $followUpDone = false;
    #[ORM\Column(nullable: true)] private ?\DateTimeImmutable $followUpCompletedAt = null;
    #[ORM\Column(nullable: true)] private ?\DateTimeImmutable $deletedAt = null;
    #[ORM\Column] private \DateTimeImmutable $createdAt;
    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->occurredAt = $now;
        $this->createdAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLead(): Lead
    {
        return $this->lead;
    }

    public function setLead(Lead $lead): static
    {
        $this->lead = $lead;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getDirection(): string
    {
        return $this->direction;
    }

    public function setDirection(string $direction): static
    {
        $this->direction = $direction;

        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function setOccurredAt(\DateTimeImmutable $occurredAt): static
    {
        $this->occurredAt = $occurredAt;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getNextFollowUpAt(): ?\DateTimeImmutable
    {
        return $this->nextFollowUpAt;
    }

    public function setNextFollowUpAt(?\DateTimeImmutable $nextFollowUpAt): static
    {
        $this->nextFollowUpAt = $nextFollowUpAt;

        return $this;
    }

    public function getFollowUpNote(): ?string
    {
        return $this->followUpNote;
    }

    public function setFollowUpNote(?string $followUpNote): static
    {
        $this->followUpNote = $followUpNote;

        return $this;
    }

    public function isFollowUpDone(): bool
    {
        return $this->followUpDone;
    }

    public function setFollowUpDone(bool $followUpDone): static
    {
        $this->followUpDone = $followUpDone;

        return $this;
    }

    public function getFollowUpCompletedAt(): ?\DateTimeImmutable
    {
        return $this->followUpCompletedAt;
    }

    public function setFollowUpCompletedAt(?\DateTimeImmutable $followUpCompletedAt): static
    {
        $this->followUpCompletedAt = $followUpCompletedAt;

        return $this;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeImmutable $deletedAt): static
    {
        $this->deletedAt = $deletedAt;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
