<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: 'App\Repository\LeadRepository')]
#[ORM\Table(name: 'leads')]
#[ORM\Index(name: 'idx_leads_email_normalized', columns: ['email_normalized'])]
#[ORM\Index(name: 'idx_leads_phone_normalized', columns: ['phone_normalized'])]
#[ORM\Index(name: 'idx_leads_assigned_stage', columns: ['assigned_to_id', 'stage_id'])]
#[ORM\Index(name: 'idx_leads_created_at', columns: ['created_at'])]
class Lead
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $firstName = '';

    #[ORM\Column(length: 100)]
    private string $lastName = '';

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $company = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $emailNormalized = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phoneNormalized = null;

    #[ORM\Column(length: 100)]
    private string $city = '';

    #[ORM\Column(length: 100)]
    private string $country = 'Maroc';

    #[ORM\Column(length: 100)]
    private string $source = '';

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2, nullable: true)]
    private ?string $estimatedAmount = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $lostReason = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column]
    private int $score = 0;

    #[ORM\Column(length: 20)]
    private string $scoreCategory = 'FROID';

    #[ORM\Column]
    private int $outboundCount = 0;

    #[ORM\Column(nullable: true)]
    private ?int $mlScore = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $mlCategory = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $mlModelVersion = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $mlScoredAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $firstContactedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastActivityAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $consentGivenAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $anonymizedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $closedAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private PipelineStage $stage;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $assignedTo = null;

    #[ORM\Column(type: 'integer')]
    #[ORM\Version]
    private int $version = 1;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $value): static
    {
        $this->firstName = $value;

        return $this;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $value): static
    {
        $this->lastName = $value;

        return $this;
    }

    public function getCompany(): ?string
    {
        return $this->company;
    }

    public function setCompany(?string $value): static
    {
        $this->company = $value;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $value): static
    {
        $this->email = $value ? strtolower(trim($value)) : null;
        $this->emailNormalized = $this->email;

        return $this;
    }

    public function getEmailNormalized(): ?string
    {
        return $this->emailNormalized;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $value): static
    {
        if (null === $value || '' === trim($value)) {
            $this->phone = null;
            $this->phoneNormalized = null;

            return $this;
        }

        $digits = preg_replace('/\D+/', '', trim($value)) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '212'.substr($digits, 1);
        } elseif (9 === strlen($digits) && str_starts_with($digits, '6')) {
            $digits = '212'.$digits;
        }

        $normalized = '' === $digits ? null : '+'.$digits;
        $this->phone = $normalized;
        $this->phoneNormalized = $normalized;

        return $this;
    }

    public function getPhoneNormalized(): ?string
    {
        return $this->phoneNormalized;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $value): static
    {
        $this->city = $value;

        return $this;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $value): static
    {
        $this->country = $value;

        return $this;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function setSource(string $value): static
    {
        $this->source = $value;

        return $this;
    }

    public function getEstimatedAmount(): ?string
    {
        return $this->estimatedAmount;
    }

    public function setEstimatedAmount(?float $value): static
    {
        $this->estimatedAmount = null === $value ? null : number_format($value, 2, '.', '');

        return $this;
    }

    public function getLostReason(): ?string
    {
        return $this->lostReason;
    }

    public function setLostReason(?string $value): static
    {
        $this->lostReason = $value;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $value): static
    {
        $this->notes = $value;

        return $this;
    }

    public function getScore(): int
    {
        return $this->score;
    }

    public function setScore(int $value): static
    {
        $this->score = $value;

        return $this;
    }

    public function getScoreCategory(): string
    {
        return $this->scoreCategory;
    }

    public function setScoreCategory(string $value): static
    {
        $this->scoreCategory = $value;

        return $this;
    }

    public function getOutboundCount(): int
    {
        return $this->outboundCount;
    }

    public function setOutboundCount(int $value): static
    {
        $this->outboundCount = $value;

        return $this;
    }

    public function getMlScore(): ?int
    {
        return $this->mlScore;
    }

    public function setMlScore(?int $value): static
    {
        $this->mlScore = $value;

        return $this;
    }

    public function getMlCategory(): ?string
    {
        return $this->mlCategory;
    }

    public function setMlCategory(?string $value): static
    {
        $this->mlCategory = $value;

        return $this;
    }

    public function getMlModelVersion(): ?string
    {
        return $this->mlModelVersion;
    }

    public function setMlModelVersion(?string $value): static
    {
        $this->mlModelVersion = $value;

        return $this;
    }

    public function getMlScoredAt(): ?\DateTimeImmutable
    {
        return $this->mlScoredAt;
    }

    public function setMlScoredAt(?\DateTimeImmutable $value): static
    {
        $this->mlScoredAt = $value;

        return $this;
    }

    public function getStage(): PipelineStage
    {
        return $this->stage;
    }

    public function setStage(PipelineStage $stage): static
    {
        $this->stage = $stage;

        return $this;
    }

    public function getAssignedTo(): ?User
    {
        return $this->assignedTo;
    }

    public function setAssignedTo(?User $assignedTo): static
    {
        $this->assignedTo = $assignedTo;

        return $this;
    }

    public function getConsentGivenAt(): ?\DateTimeImmutable
    {
        return $this->consentGivenAt;
    }

    public function setConsentGivenAt(?\DateTimeImmutable $value): static
    {
        $this->consentGivenAt = $value;

        return $this;
    }

    public function getAnonymizedAt(): ?\DateTimeImmutable
    {
        return $this->anonymizedAt;
    }

    public function setAnonymizedAt(?\DateTimeImmutable $value): static
    {
        $this->anonymizedAt = $value;

        return $this;
    }

    public function getClosedAt(): ?\DateTimeImmutable
    {
        return $this->closedAt;
    }

    public function setClosedAt(?\DateTimeImmutable $value): static
    {
        $this->closedAt = $value;

        return $this;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeImmutable $value): static
    {
        $this->deletedAt = $value;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $value): static
    {
        $this->updatedAt = $value;

        return $this;
    }

    public function getFirstContactedAt(): ?\DateTimeImmutable
    {
        return $this->firstContactedAt;
    }

    public function setFirstContactedAt(?\DateTimeImmutable $value): static
    {
        $this->firstContactedAt = $value;

        return $this;
    }

    public function getLastActivityAt(): ?\DateTimeImmutable
    {
        return $this->lastActivityAt;
    }

    public function setLastActivityAt(?\DateTimeImmutable $value): static
    {
        $this->lastActivityAt = $value;

        return $this;
    }
}
