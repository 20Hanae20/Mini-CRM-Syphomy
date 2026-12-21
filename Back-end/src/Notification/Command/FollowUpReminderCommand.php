<?php

namespace App\Notification\Command;

use App\Entity\Interaction;
use App\Entity\Notification;
use App\Entity\Task;
use App\Shared\Contract\NotifierInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Crée les notifications des relances du jour et en retard.
 *
 * Une même relance ne génère qu'une notification par jour et par destinataire :
 * relancer la commande ne crée pas de doublon.
 */
#[AsCommand(
    name: 'app:notifications:follow-ups',
    description: 'Crée les notifications des relances du jour et en retard (sans doublon)',
)]
final class FollowUpReminderCommand extends Command
{
    private const TYPE_OVERDUE = 'FOLLOWUP_OVERDUE';
    private const TYPE_TODAY = 'FOLLOWUP_TODAY';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly NotifierInterface $notifier,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $timezone = new \DateTimeZone('Africa/Casablanca');
        $todayStart = new \DateTimeImmutable('today', $timezone);
        $tomorrowStart = $todayStart->modify('+1 day');

        $knownKeys = $this->knownKeys($todayStart);
        $created = 0;
        $skipped = 0;

        foreach ($this->candidates($todayStart, $tomorrowStart, $timezone) as $candidate) {
            if (isset($knownKeys[$candidate['key']])) {
                ++$skipped;

                continue;
            }
            $knownKeys[$candidate['key']] = true;
            $this->notifier->notify($candidate['recipient'], $candidate['message'], [
                'type' => $candidate['type'],
                'title' => $candidate['title'],
                'leadId' => $candidate['leadId'],
            ]);
            ++$created;
        }

        $output->writeln(sprintf(
            '%d notification(s) créée(s), %d doublon(s) ignoré(s).',
            $created,
            $skipped,
        ));

        return Command::SUCCESS;
    }

    /**
     * @return list<array{
     *     key: string,
     *     recipient: string,
     *     type: string,
     *     title: string,
     *     message: string,
     *     leadId: string
     * }>
     */
    private function candidates(
        \DateTimeImmutable $todayStart,
        \DateTimeImmutable $tomorrowStart,
        \DateTimeZone $timezone,
    ): array {
        $candidates = [];

        /** @var list<Interaction> $interactions */
        $interactions = $this->entityManager->getRepository(Interaction::class)
            ->createQueryBuilder('i')
            ->andWhere('i.deletedAt IS NULL')
            ->andWhere('i.nextFollowUpAt IS NOT NULL')
            ->andWhere('i.followUpDone = false')
            ->getQuery()
            ->getResult();

        foreach ($interactions as $interaction) {
            $dueAt = $interaction->getNextFollowUpAt();
            if (null === $dueAt || $dueAt >= $tomorrowStart) {
                continue;
            }
            $lead = $interaction->getLead();
            $recipient = $lead->getAssignedTo() ?? $interaction->getCreatedBy();
            $type = $dueAt < $todayStart ? self::TYPE_OVERDUE : self::TYPE_TODAY;

            $candidates[] = [
                'key' => $this->key($recipient->getId(), $type, $lead->getId(), ''),
                'recipient' => (string) $recipient->getId(),
                'type' => $type,
                'title' => self::TYPE_OVERDUE === $type ? 'Relance en retard' : 'Relance du jour',
                'message' => sprintf(
                    '%s %s%s : relance prévue le %s.',
                    self::TYPE_OVERDUE === $type ? 'Relance en retard pour' : 'Relance du jour pour',
                    $lead->getFirstName(),
                    null !== $lead->getLastName() ? ' '.$lead->getLastName() : '',
                    $dueAt->setTimezone($timezone)->format('d/m/Y H:i'),
                ),
                'leadId' => (string) $lead->getId(),
            ];
        }

        /** @var list<Task> $tasks */
        $tasks = $this->entityManager->getRepository(Task::class)
            ->createQueryBuilder('t')
            ->andWhere('t.deletedAt IS NULL')
            ->andWhere('t.completedAt IS NULL')
            ->andWhere('t.dueAt < :tomorrow')
            ->setParameter('tomorrow', $tomorrowStart)
            ->getQuery()
            ->getResult();

        foreach ($tasks as $task) {
            $dueAt = $task->getDueAt();
            $recipient = $task->getAssignee();
            $type = $dueAt < $todayStart ? self::TYPE_OVERDUE : self::TYPE_TODAY;
            $message = sprintf(
                '%s : la tâche « %s » est prévue le %s.',
                self::TYPE_OVERDUE === $type ? 'Relance en retard' : 'Relance du jour',
                $task->getTitle(),
                $dueAt->setTimezone($timezone)->format('d/m/Y H:i'),
            );

            $candidates[] = [
                'key' => $this->key($recipient->getId(), $type, $task->getLead()?->getId(), $message),
                'recipient' => (string) $recipient->getId(),
                'type' => $type,
                'title' => self::TYPE_OVERDUE === $type ? 'Relance en retard' : 'Relance du jour',
                'message' => $message,
                'leadId' => null !== $task->getLead() ? (string) $task->getLead()->getId() : '',
            ];
        }

        return $candidates;
    }

    /** @return array<string, true> */
    private function knownKeys(\DateTimeImmutable $since): array
    {
        /** @var list<Notification> $notifications */
        $notifications = $this->entityManager->getRepository(Notification::class)
            ->createQueryBuilder('n')
            ->andWhere('n.createdAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getResult();

        $keys = [];
        foreach ($notifications as $notification) {
            $keys[$this->key(
                $notification->getRecipient()->getId(),
                $notification->getType(),
                $notification->getLead()?->getId(),
                $notification->getMessage(),
            )] = true;
        }

        return $keys;
    }

    private function key(?int $recipientId, string $type, ?int $leadId, string $message): string
    {
        return $recipientId.'|'.$type.'|'.(null !== $leadId ? 'lead:'.$leadId : 'msg:'.$message);
    }
}
