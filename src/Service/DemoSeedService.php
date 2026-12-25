<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Nowo\UptimeMonitorBundle\Audit\MonitorChangeSource;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Repository\TenantRepository;
use Nowo\UptimeMonitorBundle\Transaction\UptimeTransactionRunner;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;

use function array_filter;
use function array_values;
use function count;
use function round;
use function sin;
use function sprintf;

/**
 * Seeds demo tenants with one project group and local HTTP probe monitors.
 */
final readonly class DemoSeedService
{
    /** Base URL for demo probe routes when checks run inside the demo Docker network. */
    private const DEMO_PROBE_BASE_URL = 'http://php';

    private const DEMO_GROUP_KEY = 'demo';

    /** Minutes of synthetic history of a demo server, one check a minute (since 1.41). */
    private const SERVER_HISTORY_MINUTES = 60;

    /**
     * Creates the demo seeder.
     *
     * @param ClockInterface $clock Clock for the first check time of the seeded monitors
     * @param UptimeTransactionRunner|null $transactionRunner The bundle's runner (since 1.29; null = one on $entityManager)
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantRepository $tenantRepository,
        private MonitorRepository $monitorRepository,
        private ClockInterface $clock = new NativeClock(),
        private ?UptimeTransactionRunner $transactionRunner = null,
    ) {
    }

    /**
     * Removes the tenant's monitors and seeds a minimal demo tree. Since 1.19.1 monitors owned by a monitors file
     * (`origin = 'file'`, `nowo:uptime:apply-monitors`) are kept: the file, not the demo reset, owns them (audit FI-I8).
     *
     * @return array{tenant: Tenant, monitors_created: int, monitors_removed: int}
     */
    public function freshSeed(string $tenantSlug = 'main', string $tenantName = 'Main'): array
    {
        $removed = $this->removeAllMonitors($tenantSlug);

        $result                     = $this->seed($tenantSlug, $tenantName);
        $result['monitors_removed'] = $removed;

        return $result;
    }

    /**
     * @return array{tenant: Tenant, monitors_created: int}
     */
    public function seed(string $tenantSlug = 'main', string $tenantName = 'Main'): array
    {
        $tenant = $this->tenantRepository->findOneBySlug($tenantSlug);
        if (!$tenant instanceof Tenant) {
            $tenant = new Tenant($tenantSlug, $tenantName);
            $this->entityManager->persist($tenant);
            $this->runner()->run(static fn (): mixed => null);
        }

        $groupLabels = [
            self::DEMO_GROUP_KEY => '[demo]',
        ];

        /** @var array<string, Monitor> $groups */
        $groups  = [];
        $created = 0;

        foreach ($groupLabels as $key => $label) {
            $existing = $this->monitorRepository->findOneBy([
                'tenant' => $tenant,
                'name'   => $label,
                'type'   => MonitorType::Group,
            ]);

            if ($existing === null) {
                $existing = new Monitor($tenant, $label, MonitorType::Group, $label);
                $existing->setIntervalSeconds(30)->setNextCheckAt($this->clock->now());
                $this->entityManager->persist($existing);
                ++$created;
            } else {
                $existing->setIntervalSeconds(30)->setNextCheckAt($this->clock->now());
            }

            $groups[$key] = $existing;
        }

        foreach ($this->monitorDefinitions() as $definition) {
            $existing = $this->monitorRepository->findOneBy([
                'tenant' => $tenant,
                'name'   => $definition['name'],
            ]);

            $group = $groups[$definition['group']] ?? null;

            if ($existing !== null) {
                $this->applyDefinition($existing, $definition, $group);
                continue;
            }

            $monitor = new Monitor(
                $tenant,
                $definition['name'],
                $definition['type'],
                $definition['target'],
            );
            $this->applyDefinition($monitor, $definition, $group);
            $monitor->setNextCheckAt($this->clock->now());

            $this->entityManager->persist($monitor);
            ++$created;
        }

        $this->runner()->run(static fn (): mixed => null);

        return ['tenant' => $tenant, 'monitors_created' => $created];
    }

    /**
     * Seeds two server health (push) monitors with a synthetic history of an hour, for the servers overview in demos and
     * e2e (since 1.41): `demo_server_web` (healthy) and `demo_server_db` (memory and disk at warning). Idempotent: an
     * existing demo server only gets a fresh push, its history is not doubled.
     *
     * @return array{tenant: Tenant, monitors_created: int}
     */
    public function seedServers(string $tenantSlug = 'main', string $tenantName = 'Main'): array
    {
        $tenant = $this->tenantRepository->findOneBySlug($tenantSlug);
        if (!$tenant instanceof Tenant) {
            $tenant = new Tenant($tenantSlug, $tenantName);
            $this->entityManager->persist($tenant);
        }

        $now     = $this->clock->now();
        $created = 0;
        foreach ([
            ['demo_server_web', 20.0, 40.0, 1.0, 35.0, CheckStatus::Up],
            ['demo_server_db', 55.0, 92.0, 2.4, 88.0, CheckStatus::Degraded],
        ] as [$name, $cpu, $memory, $load, $disk, $status]) {
            $monitor = $this->monitorRepository->findOneBy(['tenant' => $tenant, 'name' => $name, 'type' => MonitorType::Push]);
            $isNew   = !$monitor instanceof Monitor;
            if (!$monitor instanceof Monitor) {
                $monitor = new Monitor($tenant, $name, MonitorType::Push, '');
                $monitor->setIntervalSeconds(60)->setNextCheckAt($now);
                $this->entityManager->persist($monitor);
                ++$created;
            }
            // 1.47: a new monitor's seeded status holds since its oldest sample; a re-seed that changes the status
            // stores the seeded time (now); one that keeps it keeps the stored time.
            $since = match (true) {
                $isNew                                     => $now->modify(sprintf('-%d minutes', self::SERVER_HISTORY_MINUTES)),
                $monitor->getLastKnownStatus() !== $status => $now,
                default                                    => $monitor->getStatusChangedAt() ?? $now,
            };
            $monitor->recordPush($now, $this->serverSample($cpu, $memory, $load, $disk, 0))->setLastKnownStatus($status)->setStatusChangedAt($since);
            for ($minute = $isNew ? self::SERVER_HISTORY_MINUTES : 0; $minute > 0; --$minute) {
                $this->entityManager->persist(new CheckResult($monitor, $status, 0, null, sprintf('Demo sample %d min ago', $minute), $this->serverSample($cpu, $memory, $load, $disk, $minute), $now->modify(sprintf('-%d minutes', $minute))));
            }
        }

        $this->runner()->run(static fn (): mixed => null);

        return ['tenant' => $tenant, 'monitors_created' => $created];
    }

    /**
     * A deterministic sample: the base values with a slow wave on CPU and load (no randomness: stable screenshots).
     *
     * @return array<string, mixed>
     */
    private function serverSample(float $cpu, float $memory, float $load, float $disk, int $minutesAgo): array
    {
        $wave = sin($minutesAgo / 6);

        return [
            'cpu_pct'   => round($cpu + 10 * $wave, 1),
            'mem_pct'   => $memory,
            'swap_pct'  => 2.0,
            'load5'     => round($load + 0.4 * $wave, 2),
            'cpu_count' => 2,
            'uptime_s'  => 864000,
            'disks'     => [['mount' => '/', 'used_pct' => $disk, 'inodes_pct' => 12.0]],
        ];
    }

    private function removeAllMonitors(string $tenantSlug): int
    {
        $monitors = array_values(array_filter(
            $this->monitorRepository->findByTenantSlug($tenantSlug),
            static fn (Monitor $monitor): bool => !$monitor->isFileManaged(),
        ));
        if ($monitors === []) {
            return 0;
        }

        usort(
            $monitors,
            static fn (Monitor $a, Monitor $b): int => ($a->getParent() instanceof Monitor ? 0 : 1) <=> ($b->getParent() instanceof Monitor ? 0 : 1),
        );

        foreach ($monitors as $monitor) {
            $this->entityManager->remove($monitor);
        }

        $this->runner()->run(static fn (): mixed => null);

        return count($monitors);
    }

    /**
     * Local HTTP probes ({@see UptimeDemoProbeController} in the demo app).
     *
     * @return list<array<string, mixed>>
     */
    private function monitorDefinitions(): array
    {
        return [
            [
                'name'   => 'demo_uptime_ok',
                'group'  => self::DEMO_GROUP_KEY,
                'type'   => MonitorType::Http,
                'target' => self::DEMO_PROBE_BASE_URL . '/demo/uptime/ok',
                'config' => [
                    'url'                   => self::DEMO_PROBE_BASE_URL . '/demo/uptime/ok',
                    'expected_status_codes' => [200],
                ],
                'interval' => 20,
            ],
            [
                'name'   => 'demo_uptime_flaky',
                'group'  => self::DEMO_GROUP_KEY,
                'type'   => MonitorType::Http,
                'target' => self::DEMO_PROBE_BASE_URL . '/demo/uptime/flaky/3',
                'config' => [
                    'url'                   => self::DEMO_PROBE_BASE_URL . '/demo/uptime/flaky/3',
                    'expected_status_codes' => [200],
                ],
                'interval' => 20,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $definition
     */
    private function applyDefinition(Monitor $monitor, array $definition, ?Monitor $group): void
    {
        $monitor
            ->setType($definition['type'])
            ->setTarget($definition['target'])
            ->setConfig($definition['config'])
            ->setIntervalSeconds($definition['interval'])
            ->setLastKnownStatus(null)
            ->setStatusChangedAt(null)
            ->setLastAlertAt(null);

        if ($group instanceof Monitor) {
            $monitor->setParent($group)->setProject(null);
        }
    }

    /**
     * The bundle's runner of every write (since 1.29, Beacon spec 239): the pending changes are written in one unit of
     * work of its own, and a transient failure surfaces as TransientStorageFailure.
     */
    private function runner(): UptimeTransactionRunner
    {
        // Since 1.33 the demo monitors are recorded as `demo` (audit.enabled).
        return ($this->transactionRunner ?? new UptimeTransactionRunner($this->entityManager))->withAuditSource(MonitorChangeSource::DEMO);
    }
}
