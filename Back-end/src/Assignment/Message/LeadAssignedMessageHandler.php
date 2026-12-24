<?php

namespace App\Assignment\Message;

use App\Entity\Lead;
use App\Entity\User;
use App\Notification\Event\LeadAssigned;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class LeadAssignedMessageHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
    }

    public function __invoke(LeadAssignedMessage $message): void
    {
        $lead = $this->entityManager->getRepository(Lead::class)->find($message->leadId);
        $assignee = $this->entityManager->getRepository(User::class)->find($message->assigneeId);

        if (!$lead instanceof Lead || !$assignee instanceof User) {
            return;
        }

        $this->eventDispatcher->dispatch(new LeadAssigned($lead, $assignee));
    }
}
