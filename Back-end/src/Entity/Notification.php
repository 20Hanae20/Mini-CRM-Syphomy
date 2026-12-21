<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Notification
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)] private User $recipient;
    #[ORM\Column(length: 50)] private string $type = '';
    #[ORM\Column(length: 180)] private string $title = '';
    #[ORM\Column(type: 'text')] private string $message = '';
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: true)] private ?Lead $lead = null;
    #[ORM\Column] private bool $isRead = false;
    #[ORM\Column] private \DateTimeImmutable $createdAt;
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function setRecipient(User $v): static
    {
        $this->recipient = $v;

        return $this;
    }

    public function setType(string $v): static
    {
        $this->type = $v;

        return $this;
    }

    public function setTitle(string $v): static
    {
        $this->title = $v;

        return $this;
    }

    public function setMessage(string $v): static
    {
        $this->message = $v;

        return $this;
    }

    public function setLead(?Lead $v): static
    {
        $this->lead = $v;

        return $this;
    }

    public function setIsRead(bool $v): static
    {
        $this->isRead = $v;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRecipient(): User
    {
        return $this->recipient;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getLead(): ?Lead
    {
        return $this->lead;
    }

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
