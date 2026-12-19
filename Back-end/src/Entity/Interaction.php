<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
class Interaction {
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)] private Lead $lead;
    #[ORM\Column(length: 30)] private string $type = 'NOTE';
    #[ORM\Column(length: 20)] private string $direction = 'INTERNAL';
    #[ORM\Column(type: 'text')] private string $content = '';
    #[ORM\Column] private \DateTimeImmutable $occurredAt;
    #[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)] private User $createdBy;
    #[ORM\Column(nullable: true)] private ?\DateTimeImmutable $nextFollowUpAt = null;
    #[ORM\Column(type: 'text', nullable: true)] private ?string $followUpNote = null;
    #[ORM\Column] private bool $followUpDone = false;
    #[ORM\Column(nullable: true)] private ?\DateTimeImmutable $followUpCompletedAt = null;
    #[ORM\Column(nullable: true)] private ?\DateTimeImmutable $deletedAt = null;
    #[ORM\Column] private \DateTimeImmutable $createdAt;
    public function __construct(){ $now=new \DateTimeImmutable(); $this->occurredAt=$now; $this->createdAt=$now; }
    public function getId(): ?int{return $this->id;} public function setLead(Lead $v):static{$this->lead=$v;return $this;} public function setType(string $v):static{$this->type=$v;return $this;} public function setDirection(string $v):static{$this->direction=$v;return $this;} public function setContent(string $v):static{$this->content=$v;return $this;} public function setOccurredAt(\DateTimeImmutable $v):static{$this->occurredAt=$v;return $this;} public function setCreatedBy(User $v):static{$this->createdBy=$v;return $this;}
    public function setNextFollowUpAt(?\DateTimeImmutable $v):static{$this->nextFollowUpAt=$v;return $this;} public function setFollowUpNote(?string $v):static{$this->followUpNote=$v;return $this;} public function setFollowUpDone(bool $v):static{$this->followUpDone=$v;return $this;} public function setFollowUpCompletedAt(?\DateTimeImmutable $v):static{$this->followUpCompletedAt=$v;return $this;}
    public function getLead(): Lead{return $this->lead;} public function getType(): string{return $this->type;} public function getDirection(): string{return $this->direction;} public function getContent(): string{return $this->content;} public function getCreatedBy(): User{return $this->createdBy;} public function getOccurredAt(): \DateTimeImmutable{return $this->occurredAt;} public function getNextFollowUpAt(): ?\DateTimeImmutable{return $this->nextFollowUpAt;} public function getFollowUpNote(): ?string{return $this->followUpNote;} public function isFollowUpDone(): bool{return $this->followUpDone;} public function getFollowUpCompletedAt(): ?\DateTimeImmutable{return $this->followUpCompletedAt;} public function getDeletedAt(): ?\DateTimeImmutable{return $this->deletedAt;} public function getCreatedAt(): \DateTimeImmutable{return $this->createdAt;}
}
