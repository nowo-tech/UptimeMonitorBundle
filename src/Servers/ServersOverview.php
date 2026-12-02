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
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

use function array_fill_keys;
use function array_filter;
use function array_map;
use function array_search;
use function array_slice;
use function array_unique;
use function array_values;
use function count;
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

    /**
     * Most keyset pages of `MAX_SERVERS + 1` monitors a monitor-aware checker's read goes through (since 1.42): the
     * bounded scan cap (2505 monitors, 5 queries) past which the overview stops looking for visible servers and says
     * the list is cut.
     */
    public const SCAN_PAGES = 5;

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
     * The servers the viewer may see, filtered and sorted ({@see self::overview()} without the truncation flag).
     *
     * @return list<ServerRow>
     */
    public function servers(ServersCriteria $criteria): array
    {
        return $this->overview($criteria)->rows;
    }

    /**
     * The servers the viewer may see, filtered and sorted, and whether the list is cut: tenant-wide decisions come first
     * (only allowed tenants are read, up to one more than {@see self::MAX_SERVERS}; the flag is only set when at least
     * one read monitor is visible); a monitor-aware checker decides on keyset pages of the scope until more than
     * `MAX_SERVERS` are visible, the scope ends or {@see self::SCAN_PAGES} pages are read (the flag is then set, so a
     * viewer never gets a silent empty list while visible monitors may lie past the scan).
     */
    public function overview(ServersCriteria $criteria): ServersResult
    {
        $token = $this->tokenStorage?->getToken();
        if (!$this->allowUnauthenticated && !$token instanceof TokenInterface) {
            return new ServersResult([]);
        }
        $user    = $token?->getUser();
        $user    = is_object($user) ? $user : new stdClass();
        $tenants = $this->tenants($token?->getUserIdentifier() ?? '');
        if ($tenants === []) {
            return new ServersResult([]);
        }

        // A tenant-wide decision (tenant-aware or dashboard-only checker) is taken before the read: denied tenants never
        // reach the query, so they neither use the read budget nor raise the truncation notice.
        $decided = [];
        $tenants = array_values(array_filter($tenants, function (string $slug) use ($user, &$decided): bool {
            return $this->canSeeTenant($slug, $user, $decided);
        }));
        if ($tenants === []) {
            return new ServersResult([]);
        }

        $checker                = $this->accessChecker;
        [$monitors, $truncated] = !$this->allowUnauthenticated && $checker instanceof MonitorAwareUptimeMonitorAccessCheckerInterface
            ? $this->readVisible($tenants, $checker, $user)
            : $this->readTenantWide($tenants, $user, $decided);
        if ($monitors === []) {
            return new ServersResult([], $truncated);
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

        return new ServersResult($rows, $truncated);
    }

    /**
     * The tenant-wide read (tenant-aware, dashboard-only checker, or `allow_unauthenticated`): one read of one more than
     * the cap, the tenants already decided; the cut is reported only when at least one read monitor is visible.
     *
     * @param list<string> $tenants The allowed tenant slugs
     * @param array<string, bool> $decided Tenant decisions already asked in this call
     *
     * @return array{list<Monitor>, bool}
     */
    private function readTenantWide(array $tenants, object $user, array &$decided): array
    {
        $read     = $this->monitors->findPushByTenantSlugs($tenants, self::MAX_SERVERS + 1);
        $monitors = array_slice(array_values(array_filter(
            $read,
            function (Monitor $monitor) use ($tenants, $user, &$decided): bool {
                return in_array($monitor->getTenant()->getSlug(), $tenants, true) && $this->canSee($monitor, $user, $decided);
            },
        )), 0, self::MAX_SERVERS);

        // Nothing read is visible: no notice (it would only tell that hidden monitors exist).
        return [$monitors, $monitors !== [] && count($read) > self::MAX_SERVERS];
    }

    /**
     * The monitor-aware read (ZHL-L1, since 1.42): keyset pages of the scope by id (`id > last id read`, one query each),
     * each monitor re-checked byte for byte against the tenants and decided by the checker, until more than
     * {@see self::MAX_SERVERS} are visible (cut), a short page (the scope ends, no cut) or {@see self::SCAN_PAGES} full
     * pages (the scan cap, cut: visible monitors may lie past it). Hidden monitors therefore never hide visible ones at
     * higher ids within the cap. Every variable is local to the call (worker mode).
     *
     * @param list<string> $tenants The tenant slugs of the viewer
     *
     * @return array{list<Monitor>, bool}
     */
    private function readVisible(array $tenants, MonitorAwareUptimeMonitorAccessCheckerInterface $checker, object $user): array
    {
        $visible = [];
        $afterId = 0;
        for ($page = 0; $page < self::SCAN_PAGES; ++$page) {
            $read = $this->monitors->findPushPageByTenantSlugs($tenants, $afterId, self::MAX_SERVERS + 1);
            foreach ($read as $monitor) {
                $afterId = (int) $monitor->getId();
                if (!in_array($monitor->getTenant()->getSlug(), $tenants, true) || !MonitorViewDecision::canView($checker, $user, $monitor)) {
                    continue;
                }
                $visible[] = $monitor;
                if (count($visible) > self::MAX_SERVERS) {
                    return [array_slice($visible, 0, self::MAX_SERVERS), true];
                }
            }
            if (count($read) <= self::MAX_SERVERS) {
                return [$visible, false];
            }
        }

        return [$visible, true];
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
     * The tenant-wide part of the decision, taken before the read: true for a monitor-aware checker (it decides per
     * monitor, {@see self::canSee()}) and with `allow_unauthenticated`.
     *
     * @param array<string, bool> $decided Tenant decisions already asked in this call
     */
    private function canSeeTenant(string $slug, object $user, array &$decided): bool
    {
        if ($this->allowUnauthenticated || $this->accessChecker instanceof MonitorAwareUptimeMonitorAccessCheckerInterface) {
            return true;
        }
        if (!$this->accessChecker instanceof TenantAwareUptimeMonitorAccessCheckerInterface) {
            return $decided[''] ??= $this->accessChecker->canAccessDashboard($user);
        }

        return $decided[$slug] ??= $this->accessChecker->canAccessTenant($user, $slug);
    }

    /**
     * The monitor list's tenant-wide decision for one monitor, asked once per tenant (a monitor-aware checker decides in
     * {@see self::readVisible()}).
     *
     * @param array<string, bool> $decided Tenant decisions already asked in this call
     */
    private function canSee(Monitor $monitor, object $user, array &$decided): bool
    {
        if ($this->allowUnauthenticated) {
            return true;
        }
        $checker = $this->accessChecker;
        $slug    = $monitor->getTenant()->getSlug();
        if (!$checker instanceof TenantAwareUptimeMonitorAccessCheckerInterface) {
            // The dashboard permission is the viewer's, not the tenant's: asked once.
            return $decided[''] ??= $checker->canAccessDashboard($user);
        }

        return $decided[$slug] ??= $checker->canAccessTenant($user, $slug);
    }

    private function row(Monitor $monitor, ?LatestSample $latest, DateTimeImmutable $now): ServerRow
    {
        $last  = $monitor->getPushLastAt();
        $stale = !$last instanceof DateTimeImmutable || $now->getTimestamp() - $last->getTimestamp() > $monitor->getIntervalSeconds() + PushCheckRunner::graceSeconds($monitor);
        // The monitor's last accepted push: the sample the monitor page reads; the latest check's sample only without one.
        $sample = $monitor->getPushSample();
        $gauges = $stale ? null : $this->series->gaugesOf($sample === null || $sample === [] ? $latest?->metadata : $sample, PushThresholds::fromConfig($monitor->getConfig()));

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
            // A disk that reports only inodes still counts: its value is then the inode use.
            $used = $disk['used'] ?? $disk['inodes'];
            if ($used !== null && ($busiest === null || [$rank, $used] > [$busiest[0], $busiest[1]])) {
                $busiest = [$rank, $used, $disk['level'], $disk['mount']];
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
        if ($criteria->status instanceof ServerStatus && $row->status !== $criteria->status) {
            return false;
        }
        if ($criteria->breach instanceof ServersBreach && !($criteria->breach === ServersBreach::Any ? $row->isBreached() : in_array($criteria->breach->value, $row->breached, true))) {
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
