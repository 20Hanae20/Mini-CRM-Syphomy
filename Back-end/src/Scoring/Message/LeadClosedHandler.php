<?php

namespace App\Scoring\Message;

use App\Entity\AppSettings;
use App\Entity\Lead;
use App\Repository\LeadRepository;
use App\Scoring\Service\LeadScoringService;
use App\Scoring\Service\MlClient;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Met à jour le modèle ML avec le lead clos puis recalcule les leads ouverts.
 *
 * Handler volontairement tolérant aux pannes : une indisponibilité du service
 * ML ne doit jamais faire échouer la clôture du lead.
 */
#[AsMessageHandler]
final class LeadClosedHandler
{
    private const DEFAULT_THRESHOLD = 25000;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LeadRepository $leadRepository,
        private readonly LeadScoringService $scoringService,
        private readonly MlClient $mlClient,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(LeadClosedMessage $message): void
    {
        try {
            $lead = $this->leadRepository->find($message->leadId);
            if (!$lead instanceof Lead || null !== $lead->getDeletedAt()) {
                return;
            }

            $sample = $this->scoringService->features($lead);
            $sample['won'] = $message->won;
            $this->mlClient->learn($sample);

            $settings = $this->entityManager
                ->getRepository(AppSettings::class)
                ->findOneBy([], ['id' => 'ASC']);
            $threshold = $settings?->getScoreAmountThreshold() ?? self::DEFAULT_THRESHOLD;

            $openLeads = $this->leadRepository->createQueryBuilder('l')
                ->innerJoin('l.stage', 's')
                ->andWhere('l.deletedAt IS NULL')
                ->andWhere('s.id BETWEEN 1 AND 4')
                ->orderBy('l.id', 'ASC')
                ->getQuery()
                ->getResult();

            foreach ($openLeads as $openLead) {
                $this->scoringService->evaluate($openLead, $threshold);
            }
            $this->entityManager->flush();
        } catch (\Throwable $exception) {
            $this->logger->error('Échec du recalcul ML après clôture du lead.', [
                'leadId' => $message->leadId,
                'exception' => $exception,
            ]);
        }
    }
}
