<?php

namespace App\Enrichment\Controller;

use App\Enrichment\Service\CurrencyConverter;
use App\Enrichment\Service\GeoService;
use App\Entity\Lead;
use App\Entity\User;
use App\Repository\LeadEnrichmentRepository;
use App\Repository\LeadRepository;
use App\Shared\Exception\ApiException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class EnrichmentController extends AbstractController
{
    public function __construct(
        private readonly CurrencyConverter $currencyConverter,
        private readonly GeoService $geoService,
    ) {
    }

    #[Route('/leads/{id}/enrichment', name: 'api_v1_lead_enrichment_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(
        string $id,
        TokenStorageInterface $security,
        LeadRepository $leadRepository,
        LeadEnrichmentRepository $enrichmentRepository,
    ): JsonResponse {
        $user = $this->requireUser($security);
        $lead = $this->findLead($id, $leadRepository, $user);

        $record = $enrichmentRepository->findForLead((int) $lead->getId());

        $estimatedAmount = null;
        $rawAmount = $lead->getEstimatedAmount();
        if (null !== $rawAmount && is_numeric($rawAmount)) {
            $estimatedAmount = $this->currencyConverter->convert((float) $rawAmount);
        }

        $city = trim($lead->getCity());
        $location = '' !== $city ? $this->geoService->geocodeCity($city) : null;

        return $this->json([
            'leadId' => (string) $lead->getId(),
            'status' => $record?->getStatus() ?? 'pending',
            'data' => $record?->getData(),
            'attempts' => $record?->getAttempts() ?? 0,
            'updatedAt' => $record?->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
            'estimatedAmount' => $estimatedAmount,
            'location' => $location,
            'attribution' => [
                'map' => GeoService::ATTRIBUTION,
                'currency' => CurrencyConverter::SOURCE_URL,
            ],
        ]);
    }

    #[Route('/leads/map', name: 'api_v1_leads_map', methods: ['GET'])]
    public function map(
        TokenStorageInterface $security,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $user = $this->requireUser($security);
        $isAdmin = 'ROLE_ADMIN' === $user->getRole();

        $qb = $entityManager->createQueryBuilder()
            ->select('l')
            ->from(Lead::class, 'l')
            ->where('l.deletedAt IS NULL')
            ->orderBy('l.id', 'ASC');
        if (!$isAdmin) {
            $qb->andWhere('l.assignedTo = :assignee')->setParameter('assignee', $user);
        }
        /** @var list<Lead> $leads */
        $leads = $qb->getQuery()->getResult();

        $points = [];
        $unmapped = [];
        $geocodedCities = [];
        $rates = $this->currencyConverter->rates();
        foreach ($leads as $lead) {
            $city = trim($lead->getCity());
            if ('' === $city) {
                continue;
            }

            $cityKey = mb_strtolower($city);
            if (!array_key_exists($cityKey, $geocodedCities)) {
                $geocodedCities[$cityKey] = $this->geoService->geocodeCity($city);
            }

            $location = $geocodedCities[$cityKey];
            if (null === $location) {
                $unmapped[] = [
                    'leadId' => (string) $lead->getId(),
                    'city' => $city,
                    'company' => $lead->getCompany(),
                ];

                continue;
            }

            $amount = $lead->getEstimatedAmount();
            $converted = null === $amount
                ? null
                : $this->currencyConverter->convert((float) $amount);
            $points[] = [
                'leadId' => (string) $lead->getId(),
                'city' => $city,
                'company' => $lead->getCompany(),
                'lat' => $location['lat'],
                'lon' => $location['lon'],
                'estimatedAmount' => null === $amount ? null : (float) $amount,
                'converted' => $converted,
            ];
        }

        return $this->json([
            'points' => $points,
            'unmapped' => $unmapped,
            'rates' => [
                'eur' => $rates['eur'],
                'usd' => $rates['usd'],
                'updatedAt' => $rates['updatedAt'],
                'fallback' => $rates['fallback'],
                'source' => CurrencyConverter::SOURCE_URL,
            ],
            'attribution' => GeoService::ATTRIBUTION,
            'source' => GeoService::NOMINATIM_URL,
        ]);
    }

    private function requireUser(TokenStorageInterface $security): User
    {
        $user = $security->getToken()?->getUser();
        if (!$user instanceof User) {
            throw new ApiException(JsonResponse::HTTP_UNAUTHORIZED, 'Authentification requise.');
        }

        return $user;
    }

    private function findLead(string $id, LeadRepository $repository, User $user): Lead
    {
        $lead = $repository->find((int) $id);
        if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
            throw new ApiException(404, 'Lead introuvable.');
        }
        if ('ROLE_ADMIN' !== $user->getRole() && $lead->getAssignedTo()?->getId() !== $user->getId()) {
            throw new ApiException(403, 'Acces interdit a ce lead.');
        }

        return $lead;
    }
}
