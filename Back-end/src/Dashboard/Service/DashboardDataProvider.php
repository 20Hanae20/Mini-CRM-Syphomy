<?php

namespace App\Dashboard\Service;

use App\Entity\Interaction;
use App\Entity\Lead;
use App\Entity\User;
use App\Pipeline\Service\PipelineStageCatalog;
use App\Repository\LeadRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

final class DashboardDataProvider
{
    private const STAGE_WON = 5;
    private const STAGE_LOST = 6;

    public function __construct(
        private readonly LeadRepository $leads,
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $entityManager,
        private readonly PipelineStageCatalog $stages,
    ) {
    }

    /**
     * @return array{
     *   kpis: array<string, int|float>,
     *   stageSummary: array<int, array<string, int|float|string>>,
     *   bySource: array<int, array{source: string, count: int, amount: float}>,
     *   leaderboard: array<int, array<string, int|float|string|bool|null>>,
     *   trend: array<int, array{date: string, label: string, leads: int, won: int}>,
     *   lostReasons: array<int, array{reason: string, count: int}>,
     *   recentLeads: array<int, array<string, int|float|string|null>>
     * }
     */
    public function getData(User $actor, string $period): array
    {
        $allLeads = $this->leads->findForActor($actor);
        $periodLeads = $this->filterByPeriod($allLeads, $period);
        $followUpCounts = $this->getFollowUpCounts($actor);
        $wonLeads = array_filter($periodLeads, static fn (Lead $lead): bool => self::STAGE_WON === $lead->getStage()->getId());
        $lostLeads = array_filter($periodLeads, static fn (Lead $lead): bool => self::STAGE_LOST === $lead->getStage()->getId());
        $activeLeads = array_filter(
            $periodLeads,
            static fn (Lead $lead): bool => $lead->getStage()->getId() >= 1 && $lead->getStage()->getId() <= 4,
        );
        $totalLeads = count($periodLeads);
        $closedCount = count($wonLeads) + count($lostLeads);
        $wonAmount = $this->totalAmount($wonLeads);
        $openFollowUps = $followUpCounts['open'];

        return [
            'kpis' => [
                'totalLeads' => $totalLeads,
                'wonCount' => count($wonLeads),
                'lostCount' => count($lostLeads),
                'activeCount' => count($activeLeads),
                'globalConversion' => $totalLeads > 0 ? count($wonLeads) / $totalLeads * 100 : 0.0,
                'winRate' => $closedCount > 0 ? count($wonLeads) / $closedCount * 100 : 0.0,
                'avgFirstContactHours' => $this->averageFirstContactHours($periodLeads),
                'wonAmount' => $wonAmount,
                'pipelineAmount' => $this->totalAmount($activeLeads),
                'openFollowUpsCount' => $openFollowUps,
                'overdueFollowUpsCount' => $followUpCounts['overdue'],
                'overdueRatio' => $openFollowUps > 0 ? $followUpCounts['overdue'] / $openFollowUps * 100 : 0.0,
            ],
            'stageSummary' => $this->stageSummary($periodLeads),
            'bySource' => $this->groupBySource($periodLeads),
            'leaderboard' => $this->leaderboard($actor, $periodLeads),
            'trend' => $this->trend($periodLeads),
            'lostReasons' => $this->lostReasons($lostLeads),
            'recentLeads' => $this->recentLeads($periodLeads),
        ];
    }

    /** @param array<int, Lead> $leads
     * @return array<int, Lead>
     */
    private function filterByPeriod(array $leads, string $period): array
    {
        $days = match ($period) {
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            'all' => null,
            default => throw new \InvalidArgumentException('Unsupported dashboard period.'),
        };
        if (null === $days) {
            return $leads;
        }

        $timezone = new \DateTimeZone('Africa/Casablanca');
        $latestDate = new \DateTimeImmutable('now', $timezone);
        foreach ($leads as $lead) {
            if ($lead->getCreatedAt() > $latestDate) {
                $latestDate = $lead->getCreatedAt();
            }
        }
        $cutoff = $latestDate->modify(sprintf('-%d days', $days));

        return array_values(array_filter(
            $leads,
            static fn (Lead $lead): bool => $lead->getCreatedAt() >= $cutoff,
        ));
    }

    /** @param array<int, Lead> $leads
     * @return array<int, array<string, int|float|string>>
     */
    private function stageSummary(array $leads): array
    {
        return array_map(static function (array $stage) use ($leads): array {
            $items = array_filter(
                $leads,
                static fn (Lead $lead): bool => $lead->getStage()->getId() === $stage['id'],
            );

            return [
                ...$stage,
                'count' => count($items),
                'amount' => self::totalAmount($items),
            ];
        }, $this->stages->all());
    }

    /** @param array<int, Lead> $leads
     * @return array<int, array{source: string, count: int, amount: float}>
     */
    private function groupBySource(array $leads): array
    {
        $groups = [];
        foreach ($leads as $lead) {
            $source = '' !== $lead->getSource() ? $lead->getSource() : 'Autre';
            $groups[$source] ??= ['source' => $source, 'count' => 0, 'amount' => 0.0];
            ++$groups[$source]['count'];
            $groups[$source]['amount'] += (float) ($lead->getEstimatedAmount() ?? 0);
        }

        $result = array_values($groups);
        usort($result, static fn (array $left, array $right): int => $right['count'] <=> $left['count']);

        return $result;
    }

    /** @param array<int, Lead> $leads
     * @return array<int, array<string, int|float|string|bool|null>>
     */
    private function leaderboard(User $actor, array $leads): array
    {
        if ('ROLE_ADMIN' !== $actor->getRole()) {
            return [];
        }

        $rows = [];
        foreach ($this->users->findBy(['role' => 'ROLE_COMMERCIAL'], ['id' => 'ASC']) as $user) {
            $userLeads = array_filter(
                $leads,
                static fn (Lead $lead): bool => $lead->getAssignedTo()?->getId() === $user->getId(),
            );
            $won = array_filter($userLeads, static fn (Lead $lead): bool => self::STAGE_WON === $lead->getStage()->getId());
            $active = array_filter(
                $userLeads,
                static fn (Lead $lead): bool => $lead->getStage()->getId() >= 1 && $lead->getStage()->getId() <= 4,
            );

            $rows[] = [
                'id' => (string) $user->getId(),
                'name' => $user->getFirstName().' '.$user->getLastName(),
                'city' => $user->getCity(),
                'isActive' => $user->isActive(),
                'totalLeads' => count($userLeads),
                'activeCount' => count($active),
                'wonCount' => count($won),
                'wonAmount' => self::totalAmount($won),
                'conversion' => count($userLeads) > 0 ? count($won) / count($userLeads) * 100 : 0.0,
            ];
        }
        usort($rows, static fn (array $left, array $right): int => $right['wonAmount'] <=> $left['wonAmount']);

        return $rows;
    }

    /** @param array<int, Lead> $leads
     * @return array<int, array{date: string, label: string, leads: int, won: int}>
     */
    private function trend(array $leads): array
    {
        $timezone = new \DateTimeZone('Africa/Casablanca');
        $groups = [];
        foreach ($leads as $lead) {
            $date = $lead->getCreatedAt()->setTimezone($timezone)->format('Y-m-d');
            $groups[$date] ??= ['date' => $date, 'label' => substr($date, 5), 'leads' => 0, 'won' => 0];
            ++$groups[$date]['leads'];
            if (self::STAGE_WON === $lead->getStage()->getId()) {
                ++$groups[$date]['won'];
            }
        }
        ksort($groups);

        return array_slice(array_values($groups), -14);
    }

    /** @param array<int, Lead> $leads
     * @return array<int, array{reason: string, count: int}>
     */
    private function lostReasons(array $leads): array
    {
        $groups = [];
        foreach ($leads as $lead) {
            $reason = $lead->getLostReason() ?: 'Autre';
            $groups[$reason] = ($groups[$reason] ?? 0) + 1;
        }
        $rows = [];
        foreach ($groups as $reason => $count) {
            $rows[] = ['reason' => $reason, 'count' => $count];
        }
        usort($rows, static fn (array $left, array $right): int => $right['count'] <=> $left['count']);

        return $rows;
    }

    /** @param array<int, Lead> $leads
     * @return array<int, array<string, int|float|string|null>>
     */
    private function recentLeads(array $leads): array
    {
        usort(
            $leads,
            static fn (Lead $left, Lead $right): int => $right->getUpdatedAt() <=> $left->getUpdatedAt(),
        );

        return array_map(
            static fn (Lead $lead): array => [
                'id' => (string) $lead->getId(),
                'company' => $lead->getCompany(),
                'firstName' => $lead->getFirstName(),
                'lastName' => $lead->getLastName(),
                'city' => $lead->getCity(),
                'stageId' => $lead->getStage()->getId(),
                'score' => $lead->getScore(),
                'estimatedAmount' => null === $lead->getEstimatedAmount() ? null : (float) $lead->getEstimatedAmount(),
                'updatedAt' => $lead->getUpdatedAt()->format('Y-m-d\TH:i:s\Z'),
            ],
            array_slice($leads, 0, 6),
        );
    }

    /** @param array<int, Lead> $leads */
    private function averageFirstContactHours(array $leads): float
    {
        $contacted = array_filter($leads, static fn (Lead $lead): bool => null !== $lead->getFirstContactedAt());
        if ([] === $contacted) {
            return 0.0;
        }

        $totalHours = array_reduce(
            $contacted,
            static fn (float $sum, Lead $lead): float => $sum + max(
                0,
                ($lead->getFirstContactedAt()->getTimestamp() - $lead->getCreatedAt()->getTimestamp()) / 3600,
            ),
            0.0,
        );

        return $totalHours / count($contacted);
    }

    /** @param array<int, Lead> $leads */
    private static function totalAmount(array $leads): float
    {
        return array_reduce(
            $leads,
            static fn (float $total, Lead $lead): float => $total + (float) ($lead->getEstimatedAmount() ?? 0),
            0.0,
        );
    }

    /** @return array{open: int, overdue: int} */
    private function getFollowUpCounts(User $actor): array
    {
        $queryBuilder = $this->entityManager->getRepository(Interaction::class)->createQueryBuilder('i')
            ->andWhere('i.deletedAt IS NULL')
            ->andWhere('i.nextFollowUpAt IS NOT NULL');
        if ('ROLE_ADMIN' !== $actor->getRole()) {
            $queryBuilder->andWhere('i.createdBy = :actor')->setParameter('actor', $actor);
        }

        /** @var array<int, Interaction> $interactions */
        $interactions = $queryBuilder->getQuery()->getResult();
        $timezone = new \DateTimeZone('Africa/Casablanca');
        $now = new \DateTimeImmutable('now', $timezone);
        $today = $now->setTime(0, 0);
        $open = 0;
        $overdue = 0;
        foreach ($interactions as $interaction) {
            if ($interaction->isFollowUpDone() || null !== $interaction->getFollowUpCompletedAt()) {
                continue;
            }

            ++$open;
            $dueAt = $interaction->getNextFollowUpAt();
            if (null === $dueAt) {
                continue;
            }

            // Même règle que classifyFollowUp() du front : jour dépassé, ou
            // aujourd'hui avec une heure déjà passée.
            $dueLocal = $dueAt->setTimezone($timezone);
            $dueDay = $dueLocal->format('Y-m-d');
            $todayDay = $today->format('Y-m-d');
            if ($dueDay < $todayDay || ($dueDay === $todayDay && $dueLocal < $now)) {
                ++$overdue;
            }
        }

        return ['open' => $open, 'overdue' => $overdue];
    }
}
