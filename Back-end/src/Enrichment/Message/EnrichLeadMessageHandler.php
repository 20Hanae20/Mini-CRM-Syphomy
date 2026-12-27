<?php

namespace App\Enrichment\Message;

use App\Enrichment\EnrichmentProviderRegistry;
use App\Entity\Lead;
use App\Entity\LeadEnrichment;
use App\Repository\LeadEnrichmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

#[AsMessageHandler]
final class EnrichLeadMessageHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LeadEnrichmentRepository $leadEnrichmentRepository,
        private readonly EnrichmentProviderRegistry $registry,
        private readonly MessageBusInterface $bus,
    ) {
    }

    public function __invoke(EnrichLeadMessage $message): void
    {
        $lead = $this->entityManager->getRepository(Lead::class)->find($message->leadId);
        if (!$lead instanceof Lead) {
            return;
        }

        // Cache: si le lead est deja enrichi avec succes, on ne refait rien.
        $existing = $this->leadEnrichmentRepository->findForLead($message->leadId);
        if ($existing instanceof LeadEnrichment && LeadEnrichment::STATUS_SUCCESS === $existing->getStatus()) {
            return;
        }

        try {
            $data = $this->registry->getProvider()->enrich($lead);

            $record = $existing ?? new LeadEnrichment();
            $record->setLeadId($message->leadId);
            $record->setStatus(LeadEnrichment::STATUS_SUCCESS);
            $record->setData($data);
            $record->setAttempts(1);
            $this->entityManager->persist($record);
            $this->entityManager->flush();

            return;
        } catch (\Throwable $exception) {
            $attempts = ($existing?->getAttempts() ?? 0) + 1;

            if ($attempts < 2) {
                // 2e tentative: on reessaie plus tard via un nouveau message (delai max 5 secondes).
                $envelope = new Envelope(new EnrichLeadMessage($message->leadId));
                $envelope = $envelope->with(new DelayStamp(new \DateInterval('PT5S')));
                $this->bus->dispatch($envelope);

                return;
            }

            $record = $existing ?? new LeadEnrichment();
            $record->setLeadId($message->leadId);
            $record->setStatus(LeadEnrichment::STATUS_FAILED);
            $record->setData([]);
            $record->setAttempts($attempts);
            $this->entityManager->persist($record);
            $this->entityManager->flush();
        }
    }
}
