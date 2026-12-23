<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class ImportBatch
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\Column(length: 255)] private string $fileName = '';
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')] private ?User $createdBy = null;
    #[ORM\Column] private int $totalRows = 0;
    #[ORM\Column] private int $successRows = 0;
    #[ORM\Column] private int $errorRows = 0;
    #[ORM\Column(length: 20)] private string $status = 'PENDING';
    #[ORM\Column] private \DateTimeImmutable $createdAt;
    #[ORM\Column(nullable: true)] private ?\DateTimeImmutable $completedAt = null;
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function setFileName(string $v): static
    {
        $this->fileName = $v;

        return $this;
    }

    public function setCreatedBy(?User $v): static
    {
        $this->createdBy = $v;

        return $this;
    }

    public function setTotalRows(int $v): static
    {
        $this->totalRows = $v;

        return $this;
    }

    public function setStatus(string $v): static
    {
        $this->status = $v;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFileName(): string
    {
        return $this->fileName;
    }

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    public function getTotalRows(): int
    {
        return $this->totalRows;
    }

    public function getSuccessRows(): int
    {
        return $this->successRows;
    }

    public function setSuccessRows(int $v): static
    {
        $this->successRows = $v;

        return $this;
    }

    public function getErrorRows(): int
    {
        return $this->errorRows;
    }

    public function setErrorRows(int $v): static
    {
        $this->errorRows = $v;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function setCompletedAt(?\DateTimeImmutable $v): static
    {
        $this->completedAt = $v;

        return $this;
    }
}
