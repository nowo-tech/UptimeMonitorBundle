<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Servers;

use DateTimeImmutable;
use Nowo\UptimeMonitorBundle\Check\PushCheckRunner;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Form\TenantFormType;
use Nowo\UptimeMonitorBundle\Push\PushMetricsSeries;
use Nowo\UptimeMonitorBundle\Push\PushThresholds;
use Nowo\UptimeMonitorBundle\Query\LatestSample;
use Nowo\UptimeMonitorBundle\Repository\CheckResultRepository;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Search\MonitorSearchTenantResolverInterface;
use Nowo\UptimeMonitorBundle\Search\MonitorSearchTenantsResolverInterface;
use Nowo\UptimeMonitorBundle\Security\MonitorAwareUptimeMonitorAccessCheckerInterface;
use Nowo\UptimeMonitorBundle\Security\MonitorViewDecision;
use Nowo\UptimeMonitorBundle\Security\TenantAwareUptimeMonitorAccessCheckerInterface;
use Nowo\UptimeMonitorBundle\Security\UptimeMonitorAccessCheckerInterface;
use stdClass;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

use function array_fill_keys;
use function array_filter;
use function array_map;
use function array_search;
use function array_unique;
use function array_values;
use function in_array;
use function is_object;
use function is_string;
use function mb_stripos;
use function preg_match;
use function strnatcasecmp;
use function usort;

/**
 * The servers overview (since 1.41): the push (server health) monitors of the viewer's tenants, each with its status,
 * last push and metrics against the monitor's own thresholds, filtered and sorted. Two queries whatever the number of
 * servers: the monitors with their tenants, and the latest check of every one of them
 * ({@see CheckResultRepository::findLatestSamplesByMonitorIds()}).
 *
 * Scope, deny by default: the tenants come from the host's resolver (the `search_kit.tenant_resolver` contract:
 * {@see MonitorSearchTenantsResolverInterface}, or the single-tenant 1.32 one), keys that are not valid tenant slugs are
 * dropped, no tenant reads nothing (never every monitor), a viewer without a security token sees nothing unless
 * `security.allow_unauthenticated`, and every monitor is then decided by the bundle's access checker exactly as the
 * monitor list decides it (monitor-aware `canViewMonitor`, else tenant-aware `canAccessTenant`, else
 * `canAccessDashboard`) and compared to the scope byte for byte. Levels come from {@see PushMetricsSeries}, never
 * recomputed here. Stateless: the viewer is read from the token storage on each call (FrankenPHP worker mode).
 */
final readonly class ServersOverview
{
    /** Most servers read in one request; the overview is meant for a fleet, not a platform (the rest is not shown). */
    public const MAX_SERVERS = 500;

    private const RANK = ['critical' => 2, 'warn' => 1, 'ok' => 0];

    /**
     * @param MonitorSearchTenantResolverInterface|MonitorSearchTenantsResolverInterface $resolver The host's tenant resolver
     * @param MonitorRepository $monitors Reads the push monitors of the tenants
     * @param CheckResultRepository $checks Reads the latest check of each monitor
     * @param PushMetricsSeries $series Computes the levels
     * @param UptimeMonitorAccessCheckerInterface $accessChecker The bundle's access checker
     * @param TokenStorageInterface|null $tokenStorage Token storage (null without SecurityBundle)
     * @param bool $allowUnauthenticated `security.allow_unauthenticated`: the checks are skipped
     * @param ClockInterface $clock Reference clock of the "no data" rule
     */
    public function __construct(
        private MonitorSearchTenantResolverInterface|MonitorSearchTenantsResolverInterface $resolver,
        private MonitorRepository $monitors,
        private CheckResultRepository $checks,
        private PushMetricsSeries $series,
        private UptimeMonitorAccessCheckerInterface $accessChecker,
        private ?TokenStorageInterface $tokenStorage = null,
        private bool $allowUnauthenticated = false,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    /**
     * The servers the viewer may see, filtered and sorted.
     *
     * @return list<ServerRow>
     */
    public function servers(ServersCriteria $criteria): array
    {
        $token = $this->tokenStorage?->getToken();
        if (!$this->allowUnauthenticated && $token === null) {
            return [];
        }
        $user    = $token?->getUser();
        $user    = is_object($user) ? $user : new stdClass();
        $tenants = $this->tenants($token?->getUserIdentifier() ?? '');
        if ($tenants === []) {
            return [];
        }

        $decided  = [];
        $monitors = array_values(array_filter(
            $this->monitors->findPushByTenantSlugs($tenants, self::MAX_SERVERS),
            function (Monitor $monitor) use ($tenants, $user, &$decided): bool {
                return in_array($monitor->getTenant()->getSlug(), $tenants, true) && $this->canSee($monitor, $user, $decided);
            },
        ));
        if ($monitors === []) {
            return [];
        }

        $latest = $this->checks->findLatestSamplesByMonitorIds(array_map(static fn (Monitor $monitor): int => (int) $monitor->getId(), $monitors));
        $now    = $this->clock->now();
        $rows   = [];
        foreach ($monitors as $monitor) {
            $row = $this->row($monitor, $latest[(int) $monitor->getId()] ?? null, $now);
            if ($this->matches($row, $criteria)) {
                $rows[] = $row;
            }
        }
        usort($rows, fn (ServerRow $a, ServerRow $b): int => $this->compare($a, $b, $criteria));

        return $rows;
    }

    /**
     * The tenant slugs of the viewer: the resolver's keys that are valid slugs.
     *
     * @return list<string>
     */
    private function tenants(string $userIdentifier): array
    {
        $keys = $this->resolver instanceof MonitorSearchTenantsResolverInterface
            ? $this->resolver->resolveTenants($userIdentifier)
            : [$this->resolver->resolve($userIdentifier)];

        return array_values(array_unique(array_filter($keys, static fn (mixed $key): bool => is_string($key) && preg_match(TenantFormType::SLUG_PATTERN, $key) === 1)));
    }

    /**
     * The monitor list's decision for one monitor; a tenant-wide decision is asked once per tenant.
     *
     * @param array<string, bool> $decided Tenant decisions already asked in this call
     */
    private function canSee(Monitor $monitor, object $user, array &$decided): bool
    {
        if ($this->allowUnauthenticated) {
            return true;
        }
        $checker = $this->accessChecker;
        if ($checker instanceof MonitorAwareUptimeMonitorAccessCheckerInterface) {
            return MonitorViewDecision::canView($checker, $user, $monitor);
        }
        $slug = $monitor->getTenant()->getSlug();
        if (!$checker instanceof TenantAwareUptimeMonitorAccessCheckerInterface) {
            // The dashboard permission is the viewer's, not the tenant's: asked once.
            return $decided[''] ??= $checker->canAccessDashboard($user);
        }

        return $decided[$slug] ??= $checker->canAccessTenant($user, $slug);
    }

    private function row(Monitor $monitor, ?LatestSample $latest, DateTimeImmutable $now): ServerRow
    {
        $last  = $monitor->getPushLastAt();
        $stale = $last === null || $now->getTimestamp() - $last->getTimestamp() > $monitor->getIntervalSeconds() + PushCheckRunner::graceSeconds($monitor);
        // The latest check's sample; right after a push the check that judges it may not have run yet (or a silence was the last check).
        $gauges = $stale ? null : $this->series->gaugesOf($latest->metadata ?? $monitor->getPushSample(), PushThresholds::fromConfig($monitor->getConfig()));

        $metrics = array_fill_keys(ServerRow::METRICS, null);
        foreach ($gauges['metrics'] ?? [] as $metric) {
            $metrics[$metric['key']] = ['value' => $metric['value'], 'level' => $metric['level']];
        }
        $mount   = null;
        $breach  = [];
        $busiest = null;
        foreach ($gauges['disks'] ?? [] as $disk) {
            if ($disk['level'] !== 'ok') {
                $breach[] = 'disk';
            }
            $rank = self::RANK[$disk['level']];
            if ($disk['used'] !== null && ($busiest === null || [$rank, $disk['used']] > [$busiest[0], $busiest[1]])) {
                $busiest = [$rank, $disk['used'], $disk['level'], $disk['mount']];
            }
        }
        if ($busiest !== null) {
            $metrics['disk'] = ['value' => $busiest[1], 'level' => $busiest[2]];
            $mount           = $busiest[3];
        }
        foreach ($metrics as $key => $metric) {
            if ($metric !== null && $metric['level'] !== 'ok') {
                $breach[] = $key;
            }
        }

        return new ServerRow(
            (int) $monitor->getId(),
            $monitor->getTenant()->getSlug(),
            $monitor->getTenant()->getName(),
            $monitor->getName(),
            $this->status($monitor, $stale, $latest),
            $last,
            $metrics,
            $mount,
            array_values(array_unique($breach)),
        );
    }

    private function status(Monitor $monitor, bool $stale, ?LatestSample $latest): ServerStatus
    {
        if ($monitor->isPaused()) {
            return ServerStatus::Paused;
        }

        return match ($stale ? null : ($monitor->getLastKnownStatus() ?? $latest?->status)) {
            CheckStatus::Up       => ServerStatus::Up,
            CheckStatus::Degraded => ServerStatus::Degraded,
            CheckStatus::Down     => ServerStatus::Down,
            default               => ServerStatus::NoData,
        };
    }

    private function matches(ServerRow $row, ServersCriteria $criteria): bool
    {
        if ($criteria->status !== null && $row->status !== $criteria->status) {
            return false;
        }
        if ($criteria->breach !== null && !($criteria->breach === ServersBreach::Any ? $row->isBreached() : in_array($criteria->breach->value, $row->breached, true))) {
            return false;
        }

        return $criteria->name === '' || mb_stripos($row->name, $criteria->name) !== false;
    }

    private function compare(ServerRow $a, ServerRow $b, ServersCriteria $criteria): int
    {
        $result = match ($criteria->sort) {
            ServersSort::Problem  => $this->rank($a) <=> $this->rank($b),
            ServersSort::Status   => $this->statusIndex($a) <=> $this->statusIndex($b),
            ServersSort::Name     => strnatcasecmp($a->name, $b->name),
            ServersSort::LastPush => ($a->lastPushAt?->getTimestamp() ?? 0) <=> ($b->lastPushAt?->getTimestamp() ?? 0),
            ServersSort::Cpu      => $this->metric($a, $b, 'cpu', $criteria->descending),
            ServersSort::Memory   => $this->metric($a, $b, 'memory', $criteria->descending),
            ServersSort::Load     => $this->metric($a, $b, 'load', $criteria->descending),
            ServersSort::Disk     => $this->metric($a, $b, 'disk', $criteria->descending),
        };
        $reverse = $criteria->descending && in_array($criteria->sort, [ServersSort::Name, ServersSort::Status, ServersSort::LastPush], true);

        // Ties (and the default order's last key): name, then id, always ascending, so a page boundary is stable.
        return ($reverse ? -$result : $result) ?: strnatcasecmp($a->name, $b->name) ?: $a->id <=> $b->id;
    }

    /**
     * Order of the default list: no data, down, breached (or degraded), the rest, paused.
     */
    private function rank(ServerRow $row): int
    {
        return match (true) {
            $row->status === ServerStatus::NoData                         => 0,
            $row->status === ServerStatus::Down                           => 1,
            $row->status === ServerStatus::Paused                         => 4,
            $row->status === ServerStatus::Degraded || $row->isBreached() => 2,
            default                                                       => 3,
        };
    }

    private function statusIndex(ServerRow $row): int
    {
        return (int) array_search($row->status, ServerStatus::cases(), true);
    }

    /**
     * Compares one metric; a server without the value always comes last, whatever the direction.
     */
    private function metric(ServerRow $a, ServerRow $b, string $key, bool $descending): int
    {
        $x = $a->metrics[$key]['value'] ?? null;
        $y = $b->metrics[$key]['value'] ?? null;
        if ($x === null || $y === null) {
            return ($x === null) <=> ($y === null);
        }
        $order = $x <=> $y;

        return $descending ? -$order : $order;
    }
}
