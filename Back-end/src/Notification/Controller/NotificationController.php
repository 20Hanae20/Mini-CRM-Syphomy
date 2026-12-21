<?php

namespace App\Notification\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Cloche de notifications de l'utilisateur connecté.
 *
 * Chaque utilisateur ne voit que ses propres notifications.
 */
final class NotificationController extends AbstractController
{
    #[Route('/notifications', name: 'api_v1_notifications_index', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/notifications',
        summary: 'List notifications',
        tags: ['Notifications'],
        responses: [
            new OA\Response(response: 200, description: 'Notifications for the current user'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function index(Security $security, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $this->currentUser($security);

        return $this->json($this->serializeList($user, $entityManager));
    }

    #[Route('/notifications/{id}/read', name: 'api_v1_notifications_read', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    #[OA\Patch(
        path: '/api/v1/notifications/{id}/read',
        summary: 'Mark one notification as read',
        tags: ['Notifications'],
        responses: [
            new OA\Response(response: 200, description: 'Full notification list for the current user'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function markRead(int $id, Security $security, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $this->currentUser($security);
        $notification = $entityManager->getRepository(Notification::class)->find($id);
        if (!$notification instanceof Notification || $notification->getRecipient()->getId() !== $user->getId()) {
            throw new ApiException(JsonResponse::HTTP_NOT_FOUND, 'Notification introuvable.');
        }

        $notification->setIsRead(true);
        $entityManager->flush();

        return $this->json($this->serializeList($user, $entityManager));
    }

    #[Route('/notifications/read-all', name: 'api_v1_notifications_read_all', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/notifications/read-all',
        summary: 'Mark every notification as read',
        tags: ['Notifications'],
        responses: [
            new OA\Response(response: 200, description: 'Full notification list for the current user'),
            new OA\Response(
                response: 'default',
                description: 'Standard API error',
                content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
            ),
        ],
    )]
    public function markAllRead(Security $security, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $this->currentUser($security);
        foreach ($entityManager->getRepository(Notification::class)->findBy(['recipient' => $user, 'isRead' => false]) as $notification) {
            $notification->setIsRead(true);
        }
        $entityManager->flush();

        return $this->json($this->serializeList($user, $entityManager));
    }

    private function currentUser(Security $security): User
    {
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        return $user;
    }

    /** @return list<array<string, mixed>> */
    private function serializeList(User $user, EntityManagerInterface $entityManager): array
    {
        $notifications = $entityManager->getRepository(Notification::class)->findBy(
            ['recipient' => $user],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
        );

        return array_map($this->serialize(...), $notifications);
    }

    /** @return array<string, mixed> */
    private function serialize(Notification $notification): array
    {
        return [
            'id' => (string) $notification->getId(),
            'userId' => (string) $notification->getRecipient()->getId(),
            'type' => $notification->getType(),
            'title' => $notification->getTitle(),
            'message' => $notification->getMessage(),
            'leadId' => $notification->getLead() ? (string) $notification->getLead()->getId() : null,
            'read' => $notification->isRead(),
            'createdAt' => $notification->getCreatedAt()->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
