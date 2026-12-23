<?php

namespace App\Notification\EventListener;

use App\Notification\Event\LeadAssigned;
use App\Shared\Contract\NotifierInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Notifie le nouvel assigné d'un lead dans la cloche de l'application.
 */
#[AsEventListener(event: LeadAssigned::class)]
final class LeadAssignedListener
{
    public function __construct(private readonly NotifierInterface $notifier)
    {
    }

    public function __invoke(LeadAssigned $event): void
    {
        $lead = $event->lead;
        $assignee = $event->assignee;

        $this->notifier->notify(
            (string) $assignee->getId(),
            sprintf(
                'Le lead %s %s%s vous a été assigné.',
                $lead->getFirstName(),
                $lead->getLastName(),
                null !== $lead->getCompany() ? ' ('.$lead->getCompany().')' : '',
            ),
            [
                'type' => 'LEAD_ASSIGNED',
                'title' => 'Nouveau lead assigné',
                'leadId' => (string) $lead->getId(),
            ],
        );
    }
}
