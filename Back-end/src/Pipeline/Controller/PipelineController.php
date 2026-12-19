<?php

namespace App\Pipeline\Controller;

use App\Entity\Lead;
use App\Entity\User;
use App\Pipeline\Service\PipelineStageCatalog;
use App\Repository\LeadRepository;
use App\Repository\UserRepository;
use App\Shared\Exception\ApiException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class PipelineController extends AbstractController
{
    #[Route('/pipeline/stages', name: 'api_v1_pipeline_stages', methods: ['GET'])]
    public function stages(PipelineStageCatalog $stages): JsonResponse
    {
        return $this->json($stages->all());
    }

    #[Route('/pipeline/board', name: 'api_v1_pipeline_board', methods: ['GET'])]
    public function board(
        Security $security,
        PipelineStageCatalog $stages,
        LeadRepository $leads,
        UserRepository $users,
    ): JsonResponse {
        $actor = $security->getUser();
        if (!$actor instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        $visibleLeads = $leads->findForActor($actor);
        $columns = array_map(static function (array $stage) use ($visibleLeads): array {
            $items = array_values(array_filter(
                $visibleLeads,
                static fn (Lead $lead): bool => $lead->getStage()->getId() === $stage['id'],
            ));
            usort(
                $items,
                static fn (Lead $left, Lead $right): int => $right->getUpdatedAt() <=> $left->getUpdatedAt(),
            );

            return [
                ...$stage,
                'items' => array_map(self::normalizeBoardLead(...), $items),
                'count' => count($items),
                'totalAmount' => array_sum(array_map(
                    static fn (Lead $lead): float => (float) ($lead->getEstimatedAmount() ?? 0),
                    $items,
                )),
            ];
        }, $stages->all());

        $visibleUsers = 'ROLE_ADMIN' === $actor->getRole()
            ? $users->findBy([], ['id' => 'ASC'])
            : [$actor];

        return $this->json([
            'columns' => $columns,
            'users' => array_map(
                static fn (User $user): array => [
                    'id' => (string) $user->getId(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                ],
                $visibleUsers,
            ),
        ]);
    }

    /** @return array<string, int|float|string|null> */
    private static function normalizeBoardLead(Lead $lead): array
    {
        return [
            'id' => (string) $lead->getId(),
            'firstName' => $lead->getFirstName(),
            'lastName' => $lead->getLastName(),
            'company' => $lead->getCompany(),
            'city' => $lead->getCity(),
            'stageId' => $lead->getStage()->getId(),
            'estimatedAmount' => null === $lead->getEstimatedAmount() ? null : (float) $lead->getEstimatedAmount(),
            'score' => $lead->getScore(),
            'assigneeId' => $lead->getAssignedTo() ? (string) $lead->getAssignedTo()->getId() : null,
            'version' => $lead->getVersion(),
            'updatedAt' => $lead->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
