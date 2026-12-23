<?php

namespace App\Scoring\Command;

use App\Entity\MlModelVersion;
use App\Repository\MlModelVersionRepository;
use App\Scoring\Service\MlClient;
use App\Scoring\Service\MlMetricsService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ml:retrain',
    description: 'Réentraîne le modèle ML et alerte si l’AUC des 100 derniers leads clos baisse de plus de 0,10',
)]
final class MlRetrainCommand extends Command
{
    private const AUC_ALERT_DROP = 0.10;
    private const AUC_SAMPLE_LIMIT = 100;

    public function __construct(
        private readonly MlClient $mlClient,
        private readonly MlMetricsService $metricsService,
        private readonly MlModelVersionRepository $modelRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $beforeAuc = $this->metricsService->aucForRecentClosedLeads(self::AUC_SAMPLE_LIMIT);
        $io->writeln(
            null === $beforeAuc
                ? 'AUC de référence indisponible (pas assez de leads clos scorés).'
                : sprintf('AUC des %d derniers leads clos : %.3f.', self::AUC_SAMPLE_LIMIT, $beforeAuc),
        );

        $result = $this->mlClient->retrain();
        if (null === $result) {
            $io->error('Service ML indisponible : réentraînement impossible.');

            return Command::FAILURE;
        }

        $version = $result['modelVersion'] ?? $result['version'] ?? null;
        if (!is_scalar($version) || '' === trim((string) $version)) {
            $version = 'ml-'.date('YmdHis');
        }
        $version = trim((string) $version);
        $metrics = is_array($result['metrics'] ?? null) ? $result['metrics'] : null;

        $model = $this->modelRepository->findOneBy(['version' => $version]) ?? new MlModelVersion();
        $model
            ->setVersion($version)
            ->setStatus(MlModelVersion::STATUS_CANDIDATE)
            ->setMetrics($metrics)
            ->setTrainedAt(new \DateTimeImmutable());
        $this->entityManager->persist($model);
        $this->entityManager->flush();

        $afterAuc = is_numeric($metrics['auc'] ?? null) ? (float) $metrics['auc'] : null;
        $io->writeln(sprintf('Modèle %s enregistré.', $version));

        $drop = $this->metricsService->alertDrop($beforeAuc, $afterAuc, self::AUC_ALERT_DROP);
        if (null !== $drop) {
            $io->warning(sprintf(
                'ALERTE : AUC en baisse de %.2f (%.3f → %.3f), au-delà du seuil de %.2f.',
                $drop,
                (float) $beforeAuc,
                (float) $afterAuc,
                self::AUC_ALERT_DROP,
            ));
        }

        return Command::SUCCESS;
    }
}
