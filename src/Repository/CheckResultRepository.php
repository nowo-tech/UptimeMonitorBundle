<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Repository;

use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\ToOneOwningSideMapping;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Query\LatestSample;
use SortDirection;

use function array_filter;
use function array_unique;
use function array_values;
use function assert;
use function count;
use function is_array;
use function sprintf;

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
     * the highest id of the monitor (ids grow with time). A native derived-table join (the same SQL on SQLite, MySQL,
     * MariaDB and PostgreSQL): `MAX(id) … WHERE monitor_id IN (…) GROUP BY monitor_id` over the `(monitor_id, id)` index,
     * then one primary-key lookup per monitor; never a scan of the whole table (an `IN (SELECT MAX …)` makes MySQL scan
     * every row and probe the subquery). Table and columns come from the class metadata (`doctrine.table_prefix`).
     * Scalars only: no entity is loaded or managed.
     *
     * @param list<int> $monitorIds Monitor ids (invalid ids are dropped; an empty list reads nothing)
     *
     * @return array<int, LatestSample> keyed by monitor id; a monitor without a check is absent
     */
    public function findLatestSamplesByMonitorIds(array $monitorIds): array
    {
        $ids = array_values(array_unique(array_filter($monitorIds, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $em       = $this->getEntityManager();
        $metadata = $em->getClassMetadata(CheckResult::class);
        $platform = $em->getConnection()->getDatabasePlatform();
        $quotes   = $em->getConfiguration()->getQuoteStrategy();
        $table    = $quotes->getTableName($metadata, $platform);
        $id       = $quotes->getColumnName('id', $metadata, $platform);
        $mapping  = $metadata->getAssociationMapping('monitor');
        assert($mapping instanceof ToOneOwningSideMapping); // CheckResult::$monitor is a many-to-one (owning side)
        $monitor = $quotes->getJoinColumnName($mapping->joinColumns[0], $metadata, $platform);
        $sql     = sprintf(
            'SELECT c.%2$s AS monitor_id, c.%3$s AS checked_at, c.%4$s AS status, c.%5$s AS metadata FROM %1$s c INNER JOIN (SELECT MAX(%6$s) AS latest_id FROM %1$s WHERE %2$s IN (:ids) GROUP BY %2$s) m ON m.latest_id = c.%6$s',
            $table,
            $monitor,
            $quotes->getColumnName('checkedAt', $metadata, $platform),
            $quotes->getColumnName('status', $metadata, $platform),
            $quotes->getColumnName('metadata', $metadata, $platform),
            $id,
        );
        $mapping = (new ResultSetMapping())
            ->addScalarResult('monitor_id', 'monitorId', Types::INTEGER)
            ->addScalarResult('checked_at', 'checkedAt', Types::DATETIME_IMMUTABLE)
            ->addScalarResult('status', 'status', Types::STRING)
            ->addScalarResult('metadata', 'metadata', Types::JSON);

        /** @var list<array<string, mixed>> $rows */
        $rows = $em->createNativeQuery($sql, $mapping)
            ->setParameter('ids', $ids, ArrayParameterType::INTEGER)
            ->getArrayResult();

        $latest = [];
        foreach ($rows as $row) {
            $status   = CheckStatus::tryFrom((string) ($row['status'] ?? ''));
            $at       = $row['checkedAt'] ?? null;
            $metadata = $row['metadata'] ?? null;
            if ($status instanceof CheckStatus && $at instanceof DateTimeImmutable) {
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
