<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class AppSettings
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\Column] private int $scoreAmountThreshold = 25000;
    #[ORM\Column] private int $retentionMonths = 24;
    #[ORM\Column] private \DateTimeImmutable $updatedAt;
    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getScoreAmountThreshold(): int
    {
        return $this->scoreAmountThreshold;
    }

    public function setScoreAmountThreshold(int $v): static
    {
        $this->scoreAmountThreshold = $v;

        return $this;
    }

    public function getRetentionMonths(): int
    {
        return $this->retentionMonths;
    }

    public function setRetentionMonths(int $v): static
    {
        $this->retentionMonths = $v;

        return $this;
    }
}
