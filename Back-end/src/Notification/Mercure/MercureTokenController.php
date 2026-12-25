<?php

namespace App\Notification\Mercure;

use App\Entity\User;
use App\Shared\Exception\ApiException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class MercureTokenController extends AbstractController
{
    public function __construct(
        private readonly MercureSubscriberTokenFactory $tokenFactory,
        private readonly string $mercurePublicUrl,
        private readonly string $mercureJwtSecret,
    ) {
    }

    #[Route('/notifications/mercure-token', name: 'api_v1_notifications_mercure_token', methods: ['GET'])]
    public function __invoke(TokenStorageInterface $security): JsonResponse
    {
        $user = $security->getToken()?->getUser();
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        if ('' === trim($this->mercurePublicUrl) || '' === trim($this->mercureJwtSecret)) {
            return $this->json(['hubUrl' => null, 'topic' => null, 'token' => null]);
        }

        $topic = MercureTopic::forUser((string) $user->getId());

        return $this->json([
            'hubUrl' => $this->mercurePublicUrl,
            'topic' => $topic,
            'token' => $this->tokenFactory->forTopic($topic),
        ]);
    }
}
