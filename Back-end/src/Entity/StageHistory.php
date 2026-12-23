<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class StageHistory
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)] private Lead $lead;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: true)] private ?PipelineStage $fromStage = null;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)] private PipelineStage $toStage;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')] private ?User $changedBy = null;
    #[ORM\Column(nullable: true)] private ?\DateTimeImmutable $changedAt = null;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $reason = null;
    public function __construct()
    {
        $this->changedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChangedAt(): ?\DateTimeImmutable
    {
        return $this->changedAt;
    }

    public function setChangedAt(?\DateTimeImmutable $changedAt): static
    {
        $this->changedAt = $changedAt;

        return $this;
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

    public function getFromStage(): ?PipelineStage
    {
        return $this->fromStage;
    }

    public function setFromStage(?PipelineStage $v): static
    {
        $this->fromStage = $v;

        return $this;
    }

    public function getToStage(): PipelineStage
    {
        return $this->toStage;
    }

    public function setToStage(PipelineStage $v): static
    {
        $this->toStage = $v;

        return $this;
    }

    public function getChangedBy(): ?User
    {
        return $this->changedBy;
    }

    public function setChangedBy(?User $v): static
    {
        $this->changedBy = $v;

        return $this;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $v): static
    {
        $this->reason = $v;

        return $this;
    }
}
