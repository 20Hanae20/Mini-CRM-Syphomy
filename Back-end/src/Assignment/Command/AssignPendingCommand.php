<?php

namespace App\Assignment\Command;

use App\Assignment\Service\AssignmentService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:leads:assign-pending', description: 'Affecte les leads restés sans commercial selon le mode configuré')]
final class AssignPendingCommand extends Command
{
    public function __construct(private readonly AssignmentService $service)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = $this->service->assignPending();
        $output->writeln(sprintf('%d lead(s) assigné(s).', $count));

        return Command::SUCCESS;
    }
}
