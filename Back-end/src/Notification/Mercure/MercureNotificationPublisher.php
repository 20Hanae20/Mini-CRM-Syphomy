<?php

namespace App\Notification\Mercure;

use App\Entity\Notification;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

/**
 * Publishes every persisted notification on the recipient's private Mercure topic.
 *
 * The hub is optional: when Mercure is not running, notifications are still
 * stored in database and later served by the polling fallback.
 */
#[AsDoctrineListener(event: Events::postPersist, priority: 0, connection: 'default')]
final class MercureNotificationPublisher
{
    public function __construct(
        private readonly HubInterface $hub,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $notification = $args->getObject();
        if (!$notification instanceof Notification) {
            return;
        }

        $recipient = $notification->getRecipient();
        $recipientId = $recipient?->getId();
        if (null === $recipientId) {
            return;
        }

        $topic = MercureTopic::forUser($recipientId);
        $payload = json_encode([
            'id' => (string) $notification->getId(),
            'type' => $notification->getType(),
            'title' => $notification->getTitle(),
            'message' => $notification->getMessage(),
            'leadId' => null !== $notification->getLead() ? (string) $notification->getLead()->getId() : null,
            'read' => $notification->isRead(),
            'createdAt' => $notification->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
        ], JSON_THROW_ON_ERROR);

        try {
            $this->hub->publish(new Update($topic, $payload, private: true));
        } catch (\Throwable $exception) {
            $this->logger->warning('Mercure publication failed for notification {id}: {error}', [
                'id' => $notification->getId(),
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
