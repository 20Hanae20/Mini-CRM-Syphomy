<?php

namespace App\Notification\Service;

use App\Entity\Lead;
use App\Entity\Notification;
use App\Entity\User;
use App\Shared\Contract\NotifierInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Implémentation de NotifierInterface : enregistre les notifications en base
 * pour qu'elles apparaissent dans la cloche de l'application.
 */
final class NotificationNotifier implements NotifierInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function notify(string $recipient, string $message, array $context = []): void
    {
        if (!ctype_digit($recipient)) {
            return;
        }

        $user = $this->entityManager->getRepository(User::class)->find((int) $recipient);
        if (!$user instanceof User) {
            return;
        }

        $lead = null;
        if (isset($context['leadId']) && is_numeric($context['leadId'])) {
            $candidate = $this->entityManager->getRepository(Lead::class)->find((int) $context['leadId']);
            $lead = $candidate instanceof Lead ? $candidate : null;
        }

        $notification = (new Notification())
            ->setRecipient($user)
            ->setType((string) ($context['type'] ?? 'GENERIC'))
            ->setTitle((string) ($context['title'] ?? $message))
            ->setMessage($message)
            ->setLead($lead)
            ->setIsRead(false);

        $this->entityManager->persist($notification);
        $this->entityManager->flush();
    }
}
