<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class ImportError
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)] private ImportBatch $batch;
    #[ORM\Column(name: '`row_number`')] private int $rowNumber = 0;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $rawData = null;
    #[ORM\Column(type: 'text')] private string $message = '';
    #[ORM\Column] private \DateTimeImmutable $createdAt;
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function setBatch(ImportBatch $v): static
    {
        $this->batch = $v;

        return $this;
    }

    public function setRowNumber(int $v): static
    {
        $this->rowNumber = $v;

        return $this;
    }

    public function setRawData(?string $v): static
    {
        $this->rawData = $v;

        return $this;
    }

    public function setMessage(string $v): static
    {
        $this->message = $v;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBatch(): ImportBatch
    {
        return $this->batch;
    }

    public function getRowNumber(): int
    {
        return $this->rowNumber;
    }

    public function getRawData(): ?string
    {
        return $this->rawData;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
