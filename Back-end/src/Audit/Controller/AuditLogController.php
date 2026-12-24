<?php

namespace App\Audit\Controller;

use App\Audit\Service\AuditLogReader;
use App\Entity\User;
use App\Shared\Exception\ApiException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class AuditLogController extends AbstractController
{
    #[Route('/audit-logs', name: 'api_v1_audit_logs', methods: ['GET'])]
    public function list(Request $request, TokenStorageInterface $security, AuditLogReader $reader): JsonResponse
    {
        $actor = $security->getToken()?->getUser();
        if (!$actor instanceof User || 'ROLE_ADMIN' !== $actor->getRole()) {
            throw new ApiException(JsonResponse::HTTP_FORBIDDEN, 'Acces interdit.');
        }

        $entityType = $request->query->get('entityType');
        $search = $request->query->get('search');

        return $this->json($reader->list(
            is_string($entityType) ? $entityType : null,
            is_string($search) ? $search : null,
        ));
    }
}
