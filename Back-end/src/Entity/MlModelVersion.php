<?php

namespace App\Entity;

use App\Repository\MlModelVersionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MlModelVersionRepository::class)]
#[ORM\Table(name: 'ml_model_version')]
#[ORM\UniqueConstraint(name: 'uniq_ml_model_version_version', columns: ['version'])]
class MlModelVersion
{
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_ARCHIVED = 'ARCHIVED';
    public const STATUS_CANDIDATE = 'CANDIDATE';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64)]
    private string $version = '';

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_CANDIDATE;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $metrics = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $trainedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $activatedAt = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    public function setVersion(string $value): static
    {
        $this->version = $value;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $value): static
    {
        $this->status = $value;

        return $this;
    }

    public function isActive(): bool
    {
        return self::STATUS_ACTIVE === $this->status;
    }

    /** @return array<string, mixed>|null */
    public function getMetrics(): ?array
    {
        return $this->metrics;
    }

    /** @param array<string, mixed>|null $value */
    public function setMetrics(?array $value): static
    {
        $this->metrics = $value;

        return $this;
    }

    public function getTrainedAt(): ?\DateTimeImmutable
    {
        return $this->trainedAt;
    }

    public function setTrainedAt(?\DateTimeImmutable $value): static
    {
        $this->trainedAt = $value;

        return $this;
    }

    public function getActivatedAt(): ?\DateTimeImmutable
    {
        return $this->activatedAt;
    }

    public function setActivatedAt(?\DateTimeImmutable $value): static
    {
        $this->activatedAt = $value;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
