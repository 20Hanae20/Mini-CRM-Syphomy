<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Index(name: 'idx_password_reset_token', columns: ['token'])]
class PasswordResetToken
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)] private User $user;
    #[ORM\Column(length: 255, unique: true)] private string $token = '';
    #[ORM\Column] private \DateTimeImmutable $expiresAt;
    #[ORM\Column(nullable: true)] private ?\DateTimeImmutable $usedAt = null;
    #[ORM\Column] private \DateTimeImmutable $createdAt;
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function setUser(User $v): static
    {
        $this->user = $v;

        return $this;
    }

    public function setToken(string $v): static
    {
        $this->token = $v;

        return $this;
    }

    public function setExpiresAt(\DateTimeImmutable $v): static
    {
        $this->expiresAt = $v;

        return $this;
    }

    public function setUsedAt(?\DateTimeImmutable $v): static
    {
        $this->usedAt = $v;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getUsedAt(): ?\DateTimeImmutable
    {
        return $this->usedAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
