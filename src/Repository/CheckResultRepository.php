<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Repository;

use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Query\LatestSample;
use SortDirection;

use function array_filter;
use function array_values;
use function count;
use function is_array;

/**
 * @extends ServiceEntityRepository<CheckResult>
 */
class CheckResultRepository extends ServiceEntityRepository
{
    /**
     * Creates the repository of check results.
     *
     * @param ManagerRegistry $registry Doctrine registry
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CheckResult::class);
    }

    /**
     * Finds the most recent check result of a monitor, if any.
     */
    public function findLatestForMonitor(Monitor $monitor): ?CheckResult
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.monitor = :monitor')
            ->setParameter('monitor', $monitor)
            ->orderBy('c.checkedAt', SortDirection::Descending)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @param list<int> $monitorIds
     *
     * @return array<int, CheckResult> keyed by monitor id
     */
    public function findLatestByMonitorIds(array $monitorIds): array
    {
        if ($monitorIds === []) {
            return [];
        }

        /** @var list<CheckResult> $results */
        $results = $this->createQueryBuilder('c')
            ->innerJoin('c.monitor', 'm')
            ->andWhere('m.id IN (:ids)')
            ->setParameter('ids', $monitorIds)
            ->orderBy('c.checkedAt', SortDirection::Descending)
            ->getQuery()
            ->getResult();

        $latest = [];
        foreach ($results as $result) {
            $monitorId = $result->getMonitor()->getId();
            if ($monitorId !== null && !isset($latest[$monitorId])) {
                $latest[$monitorId] = $result;
            }
        }

        return $latest;
    }

    /**
     * The latest check of each of these monitors, in ONE query whatever the number of ids (since 1.41): the row with
     * the highest id of the monitor (`MAX(id)` over the `(monitor_id, id)` index; ids grow with time, and the same SQL
     * runs on SQLite, MySQL, MariaDB and PostgreSQL). Scalars only: no entity is loaded or managed.
     *
     * @param list<int> $monitorIds Monitor ids (invalid ids are dropped; an empty list reads nothing)
     *
     * @return array<int, LatestSample> keyed by monitor id; a monitor without a check is absent
     */
    public function findLatestSamplesByMonitorIds(array $monitorIds): array
    {
        $ids = array_values(array_filter($monitorIds, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(c.monitor) AS monitorId', 'c.checkedAt AS checkedAt', 'c.status AS status', 'c.metadata AS metadata')
            ->from(CheckResult::class, 'c')
            // Uncorrelated: one grouped MAX(id) pass over the (monitor_id, id) index; a correlated subquery runs once per row.
            ->andWhere('c.id IN (SELECT MAX(c2.id) FROM ' . CheckResult::class . ' c2 WHERE IDENTITY(c2.monitor) IN (:ids) GROUP BY c2.monitor)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getArrayResult();

        $latest = [];
        foreach ($rows as $row) {
            $status   = $row['status'] ?? null;
            $at       = $row['checkedAt'] ?? null;
            $metadata = $row['metadata'] ?? null;
            $status   = $status instanceof CheckStatus ? $status : CheckStatus::tryFrom((string) $status);
            $at       = $at instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($at) : new DateTimeImmutable((string) $at);
            if ($status instanceof CheckStatus) {
                $latest[(int) $row['monitorId']] = new LatestSample($at, $status, is_array($metadata) && $metadata !== [] ? $metadata : null);
            }
        }

        return $latest;
    }

    /**
     * @param list<int> $monitorIds
     *
     * @return array<int, list<CheckResult>> chronological (oldest first), capped per monitor
     */
    public function findRecentByMonitorIds(
        array $monitorIds,
        DateTimeImmutable $since,
        int $maxPerMonitor,
    ): array {
        if ($monitorIds === [] || $maxPerMonitor < 1) {
            return [];
        }

        /** @var list<CheckResult> $results */
        $results = $this->createQueryBuilder('c')
            ->innerJoin('c.monitor', 'm')
            ->andWhere('m.id IN (:ids)')
            ->andWhere('c.checkedAt >= :since')
            ->setParameter('ids', $monitorIds)
            ->setParameter('since', $since)
            ->orderBy('c.checkedAt', SortDirection::Descending)
            ->getQuery()
            ->getResult();

        return $this->groupAndCapChecks($results, $maxPerMonitor);
    }

    /**
     * @param list<int> $monitorIds
     *
     * @return array<int, list<CheckResult>>
     */
    public function findChecksSinceByMonitorIds(
        array $monitorIds,
        DateTimeImmutable $since,
    ): array {
        if ($monitorIds === []) {
            return [];
        }

        /** @var list<CheckResult> $results */
        $results = $this->createQueryBuilder('c')
            ->innerJoin('c.monitor', 'm')
            ->andWhere('m.id IN (:ids)')
            ->andWhere('c.checkedAt >= :since')
            ->setParameter('ids', $monitorIds)
            ->setParameter('since', $since)
            ->orderBy('c.checkedAt', SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        $grouped = [];
        foreach ($results as $result) {
            // Rows are loaded through their (persisted) monitor, so the id is never null.
            $monitorId             = (int) $result->getMonitor()->getId();
            $grouped[$monitorId][] = $result;
        }

        return $grouped;
    }

    /**
     * @return list<CheckResult> chronological (oldest first)
     */
    public function findRecentForMonitor(
        Monitor $monitor,
        ?DateTimeImmutable $since,
        int $limit,
    ): array {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('c.monitor = :monitor')
            ->setParameter('monitor', $monitor)
            ->orderBy('c.checkedAt', SortDirection::Descending)
            ->setMaxResults(max(1, $limit));

        if ($since instanceof DateTimeImmutable) {
            $qb->andWhere('c.checkedAt >= :since')
                ->setParameter('since', $since);
        }

        /** @var list<CheckResult> $results */
        $results = $qb->getQuery()->getResult();

        return array_reverse($results);
    }

    /**
     * @return list<CheckResult>
     */
    public function findChecksForMonitorSince(Monitor $monitor, DateTimeImmutable $since): array
    {
        /** @var list<CheckResult> $results */
        $results = $this->createQueryBuilder('c')
            ->andWhere('c.monitor = :monitor')
            ->andWhere('c.checkedAt >= :since')
            ->setParameter('monitor', $monitor)
            ->setParameter('since', $since)
            ->orderBy('c.checkedAt', SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        return $results;
    }

    /**
     * @return list<CheckResult> newest first
     */
    public function findRecentForTenant(string $tenantSlug, int $limit = 80): array
    {
        /** @var list<CheckResult> $results */
        $results = $this->createQueryBuilder('c')
            ->innerJoin('c.monitor', 'm')
            ->innerJoin('m.tenant', 't')
            ->andWhere('t.slug = :slug')
            ->setParameter('slug', $tenantSlug)
            ->orderBy('c.checkedAt', SortDirection::Descending)
            ->setMaxResults(max(1, $limit))
            ->getQuery()
            ->getResult();

        return $results;
    }

    /**
     * @param list<CheckResult> $results newest-first input
     *
     * @return array<int, list<CheckResult>> chronological per monitor
     */
    private function groupAndCapChecks(array $results, int $maxPerMonitor): array
    {
        $grouped = [];
        foreach ($results as $result) {
            // Rows are loaded through their (persisted) monitor, so the id is never null.
            $monitorId = (int) $result->getMonitor()->getId();

            $grouped[$monitorId] ??= [];

            if (count($grouped[$monitorId]) >= $maxPerMonitor) {
                continue;
            }

            $grouped[$monitorId][] = $result;
        }

        foreach ($grouped as $monitorId => $checks) {
            $grouped[$monitorId] = array_reverse($checks);
        }

        return $grouped;
    }
}
