<?php

namespace App\Scoring\Command;

use App\Entity\AppSettings;
use App\Entity\Lead;
use App\Scoring\Service\LeadScoringService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:scores:recalculate', description: 'Recalcule quotidiennement les scores des leads')]
final class RecalculateScoresCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LeadScoringService $scoringService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $settings = $this->entityManager->getRepository(AppSettings::class)->findOneBy([], ['id' => 'ASC']);
        $threshold = $settings?->getScoreAmountThreshold() ?? 25000;
        $now = microtime(true) * 1000;
        $count = 0;

        foreach ($this->entityManager->getRepository(Lead::class)->findBy(['deletedAt' => null]) as $lead) {
            $result = $this->scoringService->computeForLead($lead, $threshold, $lead->getOutboundCount(), $now);
            $lead->setScore($result['score'])->setScoreCategory($result['category']);
            $lead->setUpdatedAt(new \DateTimeImmutable());
            ++$count;
        }
        $this->entityManager->flush();
        $output->writeln(sprintf('Scores recalcules pour %d lead(s).', $count));

        return Command::SUCCESS;
    }
}
