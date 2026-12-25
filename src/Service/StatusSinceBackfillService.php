<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Service;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\UptimeMonitorBundle\Doctrine\UptimeRowLock;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Transaction\UptimeTransactionRunner;

use function array_map;
use function array_values;
use function count;
use function is_array;
use function max;

/**
 * Since 1.47: fills the time of the last status change (`uptime_monitor.status_changed_at`) of monitors stored before
 * 1.47, once, from their kept check results (`nowo:uptime:backfill-status-since`).
 *
 * The time is the first check after the latest one with another status. A monitor whose kept results all share its
 * status (the change is older than `retention.detail_days`, or it never changed) stays null: "at least since the oldest
 * kept check" is not a change time, and the page then shows no "since" until the next change.
 *
 * Each monitor is one unit of work of the bundle's runner (replayed on a deadlock or lock wait): the monitor row is
 * locked and read again ({@see UptimeRowLock}) and only a still-null time is filled. A check of that monitor commits
 * its result and its own change time under the same row lock, so the results read under the lock are consistent, and a
 * check that committed meanwhile wins (the time is no longer null). The unit only updates the locked row: no insert,
 * no locking read of another table. Stateless (worker mode).
 */
final readonly class StatusSinceBackfillService
{
    /** Monitors listed per keyset page. */
    public const BATCH_SIZE = 200;

    /**
     * @param UptimeTransactionRunner|null $transactionRunner The bundle's runner (null = one on $entityManager)
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ?UptimeTransactionRunner $transactionRunner = null,
    ) {
    }

    /**
     * Fills the null change times of the monitors (of one tenant, or of every tenant).
     *
     * @param string|null $tenantSlug Tenant slug; null = every tenant
     * @param int $batchSize Monitors listed per keyset page (at least 1)
     *
     * @return array{scanned: int, filled: int} Monitors looked at and change times written
     */
    public function backfill(?string $tenantSlug = null, int $batchSize = self::BATCH_SIZE): array
    {
        $scanned = 0;
        $filled  = 0;
        $afterId = 0;
        do {
            $ids = $this->candidateIds($tenantSlug, $afterId, max(1, $batchSize));
            foreach ($ids as $id) {
                ++$scanned;
                if ($this->runner()->runRetrying(fn (): bool => $this->fillOne($id))) {
                    ++$filled;
                }
                $afterId = $id;
            }
            // The bundle's own manager: the monitors and results this page loaded are released before the next one.
            $this->entityManager->clear();
        } while (count($ids) >= max(1, $batchSize));

        return ['scanned' => $scanned, 'filled' => $filled];
    }

    /**
     * Whether a tenant with this slug exists (the command refuses an unknown `--tenant`).
     */
    public function tenantExists(string $slug): bool
    {
        return $this->entityManager->getRepository(Tenant::class)->findOneBy(['slug' => $slug]) instanceof Tenant;
    }

    /**
     * The unit of one monitor: row locked and read again, then the time computed from its results and stored.
     */
    private function fillOne(int $id): bool
    {
        $monitor = UptimeRowLock::lock($this->entityManager, Monitor::class, $id);
        $status  = $monitor?->getLastKnownStatus();
        if (!$monitor instanceof Monitor || !$status instanceof CheckStatus || $monitor->getStatusChangedAt() instanceof DateTimeImmutable) {
            return false;
        }

        $since = $this->changeTime($monitor, $status);
        if (!$since instanceof DateTimeImmutable) {
            return false;
        }
        // @igor-ignore - Doctrine entity locked for this unit of work; not a shared service.
        $monitor->setStatusChangedAt($since);

        return true;
    }

    /**
     * First kept check after the latest one whose status differs from `$status`; null when none differs. Both reads
     * are `ORDER BY checked_at, id … LIMIT 1` on the monitor's results (a scan of its `(monitor, checked_at)` index
     * that stops at the first row, not an aggregate over every kept result), under the monitor row lock. The id breaks
     * ties on the same second: results are inserted under that lock, so the id order is the commit order.
     */
    private function changeTime(Monitor $monitor, CheckStatus $status): ?DateTimeImmutable
    {
        $other = $this->entityManager->createQueryBuilder()
            ->select('r.checkedAt AS at', 'r.id AS id')
            ->from(CheckResult::class, 'r')
            ->where('r.monitor = :monitor')
            ->andWhere('r.status <> :status')
            ->setParameter('monitor', $monitor)
            ->setParameter('status', $status->value)
            ->orderBy('r.checkedAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult(AbstractQuery::HYDRATE_ARRAY);
        if (!is_array($other)) {
            return null;
        }

        $first = $this->entityManager->createQueryBuilder()
            ->select('r.checkedAt AS at')
            ->from(CheckResult::class, 'r')
            ->where('r.monitor = :monitor')
            ->andWhere('r.checkedAt > :at OR (r.checkedAt = :at AND r.id > :id)')
            ->setParameter('monitor', $monitor)
            ->setParameter('at', $this->time($other['at']), Types::DATETIME_IMMUTABLE)
            ->setParameter('id', (int) $other['id'])
            ->orderBy('r.checkedAt', 'ASC')
            ->addOrderBy('r.id', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult(AbstractQuery::HYDRATE_ARRAY);

        return is_array($first) ? $this->time($first['at']) : null;
    }

    /**
     * A selected `checkedAt` as a PHP time (the hydrator converts mapped fields; a raw value is converted here).
     */
    private function time(mixed $value): DateTimeImmutable
    {
        return $value instanceof DateTimeImmutable
            ? $value
            : $this->entityManager->getConnection()->convertToPHPValue($value, Types::DATETIME_IMMUTABLE);
    }

    /**
     * Ids of the monitors with a known status and no change time, after `$afterId` (keyset, plain read).
     *
     * @return list<int>
     */
    private function candidateIds(?string $tenantSlug, int $afterId, int $limit): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('m.id')
            ->from(Monitor::class, 'm')
            ->where('m.id > :after')
            ->andWhere('m.statusChangedAt IS NULL')
            ->andWhere('m.lastKnownStatus IS NOT NULL')
            ->setParameter('after', $afterId)
            ->orderBy('m.id', 'ASC')
            ->setMaxResults($limit);
        if ($tenantSlug !== null) {
            $qb->join('m.tenant', 't')->andWhere('t.slug = :slug')->setParameter('slug', $tenantSlug);
        }

        return array_values(array_map(static fn (mixed $id): int => (int) $id, $qb->getQuery()->getSingleColumnResult()));
    }

    /**
     * The bundle's runner of every write.
     */
    private function runner(): UptimeTransactionRunner
    {
        return $this->transactionRunner ?? new UptimeTransactionRunner($this->entityManager);
    }
}
