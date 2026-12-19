<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Service;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\UptimeMonitorBundle\Doctrine\UptimeSavepoint;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Monitor\MonitorSettings;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Support\ExceptionClass;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;
use Throwable;

use function ceil;
use function max;
use function sprintf;

/**
 * Executes all monitors that are due at the given time.
 *
 * Each monitor is isolated (SEC-004 M1): a monitor whose execution throws is logged (monitor id + exception class)
 * and skipped, the scan goes on with the next one. When the failure closed the entity manager (a flush that Doctrine could
 * not commit), the manager is reset through the registry, the failing monitor is rescheduled out-of-band (DQL UPDATE
 * of `next_check_at`, so it cannot head every following scan) and the remaining monitors are reloaded in the fresh
 * manager (SEC-004 N1). With `checks.max_scan_seconds` the scan stops once the budget is
 * spent; the remaining monitors stay due and run first on the next tick (oldest `next_check_at` first).
 *
 * Since 1.29 (Beacon spec 239) each monitor is claimed before its check ({@see MonitorRepository::claimDue()}): its
 * next check time moves to now + interval only if no other scheduler moved it since the scan, so two consumers of the
 * scheduler transport (or two `run-due` commands) never check the same monitor twice, and only while it is still due.
 * The claim lasts the interval, at least twice the request timeout plus {@see self::LEASE_MARGIN_SECONDS}
 * ({@see self::leaseSeconds()}). A monitor another process claimed is skipped; a monitor whose check fails stays
 * claimed until that time, so it never heads every scan. Consumers need synchronised clocks (NTP).
 *
 * Since 1.45 (Beacon spec 298 FR-008), with `scheduler.lock` set, a scan also takes a non-blocking lock of that factory
 * ({@see self::LOCK_KEY}): a scan that finds it held (another pod, a cron command during a Scheduler tick) is skipped
 * with a log line, the running scan covers the due monitors.
 */
final readonly class DueChecksRunner
{
    /** Seconds added to twice the request timeout for the claim's lease (since 1.29). */
    public const LEASE_MARGIN_SECONDS = 30;

    /** Lock key of one scan (since 1.45); distinct from the schedule's key, which the Scheduler worker keeps while it lives. */
    public const LOCK_KEY = 'nowo_uptime_monitor.run_due_checks';

    /** Lifetime of the scan lock when `checks.max_scan_seconds` is 0 (no budget). */
    private const UNBOUNDED_LOCK_TTL_SECONDS = 900;

    /** Seconds added to the scan budget and the longest check in the scan lock's lifetime (since 1.45). */
    private const LOCK_MARGIN_SECONDS = 30;

    /**
     * @param MonitorRepository $monitorRepository Finds the due monitors of enabled tenants
     * @param CheckExecutorService $checkExecutor Runs and stores one check
     * @param bool $enabled `nowo_uptime_monitor.enabled` (false = no checks run)
     * @param ClockInterface $clock Reference clock of the scan and its budget
     * @param int $maxScanSeconds Time budget of one scan (`checks.max_scan_seconds`, default 300, 0 = none)
     * @param LoggerInterface $logger Receives isolated monitor failures and budget stops
     * @param ManagerRegistry|null $registry Resets a closed entity manager and reschedules the failing monitor
     * @param LockFactory|null $lockFactory Factory of `scheduler.lock` (null = scans are not serialised across processes)
     * @param float $maxTimeoutSeconds `checks.max_timeout_seconds`: the longest single check, part of the scan lock's lifetime
     */
    public function __construct(
        private MonitorRepository $monitorRepository,
        private CheckExecutorService $checkExecutor,
        #[Autowire('%nowo_uptime_monitor.enabled%')]
        private bool $enabled = true,
        private ClockInterface $clock = new NativeClock(),
        #[Autowire('%nowo_uptime_monitor.checks.max_scan_seconds%')]
        private int $maxScanSeconds = 300,
        private LoggerInterface $logger = new NullLogger(),
        private ?ManagerRegistry $registry = null,
        private ?LockFactory $lockFactory = null,
        #[Autowire('%nowo_uptime_monitor.checks.max_timeout_seconds%')]
        private float $maxTimeoutSeconds = 60.0,
    ) {
    }

    /**
     * Runs every due monitor once.
     *
     * @param DateTimeImmutable|null $now Reference time (defaults to the injected clock)
     *
     * @return int Number of executed checks (0 when nowo_uptime_monitor.enabled is false)
     */
    public function runDueChecks(?DateTimeImmutable $now = null): int
    {
        if (!$this->enabled) {
            return 0;
        }

        if (!$this->lockFactory instanceof LockFactory) {
            return $this->scan($now);
        }

        // The budget is checked before each monitor, so the last check can run up to max_timeout_seconds past it; the lock
        // is also refreshed before each monitor (see scan()).
        $ttl  = $this->maxScanSeconds > 0 ? $this->maxScanSeconds + $this->maxTimeoutSeconds + self::LOCK_MARGIN_SECONDS : self::UNBOUNDED_LOCK_TTL_SECONDS;
        $lock = $this->lockFactory->createLock(self::LOCK_KEY, $ttl);
        if (!$lock->acquire()) {
            $this->logger->info('Uptime due-check scan skipped: another process holds the scan lock', ['bundle' => 'NowoUptimeMonitorBundle']);

            return 0;
        }

        try {
            return $this->scan($now, $lock, $ttl);
        } finally {
            try {
                $lock->release();
            } catch (Throwable $e) {
                // A failing release must not hide the scan's own exception; the lock expires on its own.
                $this->logger->warning('Uptime due-check scan lock could not be released: {error}', [
                    'bundle' => 'NowoUptimeMonitorBundle',
                    'error'  => ExceptionClass::of($e),
                ]);
            }
        }
    }

    private function scan(?DateTimeImmutable $now, ?LockInterface $lock = null, float $ttl = 0.0): int
    {
        $now ??= $this->clock->now();
        $started = $this->clock->now()->getTimestamp();
        $count   = 0;
        $reset   = false;

        foreach ($this->monitorRepository->findDue($now) as $monitor) {
            if ($this->maxScanSeconds > 0 && $this->clock->now()->getTimestamp() - $started >= $this->maxScanSeconds) {
                $this->logger->warning('Uptime due-check scan stopped after {seconds}s budget; remaining monitors run next tick', [
                    'bundle'   => 'NowoUptimeMonitorBundle',
                    'seconds'  => $this->maxScanSeconds,
                    'executed' => $count,
                ]);
                break;
            }

            // Keep the lock alive through a long scan: refresh when less than half of its lifetime is left.
            if ($lock instanceof LockInterface && ($lock->getRemainingLifetime() ?? $ttl) < $ttl / 2) {
                $lock->refresh();
            }

            if ($reset) {
                // Entities of the closed manager are detached: continue with the copy of the fresh one.
                $monitor = $this->reload($monitor);
                if (!$monitor instanceof Monitor) {
                    continue;
                }
            }

            if (!$this->claim($monitor, $now)) {
                continue;
            }

            try {
                $this->checkExecutor->execute($monitor);
                ++$count;
            } catch (MonitorGoneException) {
                // Deleted while its check ran: nothing to store.
                continue;
            } catch (Throwable $e) {
                $this->logger->error('Uptime check of monitor {monitor_id} failed: {error}', [
                    'bundle'     => 'NowoUptimeMonitorBundle',
                    'monitor_id' => $monitor->getId(),
                    'error'      => ExceptionClass::of($e),
                ]);
                $reset = $this->recoverClosedManager($monitor) || $reset;
            }
        }

        return $count;
    }

    /**
     * Claims the monitor for this scan (since 1.29); false when another process claimed or changed it first, or the
     * claim itself failed (the monitor stays due for the next tick).
     */
    private function claim(Monitor $monitor, DateTimeImmutable $now): bool
    {
        $id = $monitor->getId();
        if ($id === null) {
            return true;
        }

        try {
            return $this->monitorRepository->claimDue($id, $monitor->getNextCheckAt(), $this->clock->now()->modify(sprintf('+%d seconds', self::leaseSeconds($monitor))), $now);
        } catch (Throwable $e) {
            $this->logger->warning('Uptime monitor {monitor_id} could not be claimed for its check: {error}', [
                'bundle'     => 'NowoUptimeMonitorBundle',
                'monitor_id' => $id,
                'error'      => ExceptionClass::of($e),
            ]);

            return false;
        }
    }

    /**
     * How long a claim lasts (since 1.29, audit QK-L3): the interval, but never less than twice the check's request
     * timeout plus a margin, so a slow check (a down target answering only at the timeout) is not claimed again by
     * another consumer while it still runs. The check stores the real next time when it ends.
     */
    public static function leaseSeconds(Monitor $monitor): int
    {
        return max(1, $monitor->getIntervalSeconds(), 2 * (int) ceil(MonitorSettings::from($monitor)->getRequestTimeoutSeconds()) + self::LEASE_MARGIN_SECONDS);
    }

    /**
     * Resets the bundle entity manager when the failure closed it, then reschedules the failing monitor with a DQL
     * UPDATE (its in-memory next_check_at was never flushed). Returns whether the manager was reset.
     */
    private function recoverClosedManager(Monitor $monitor): bool
    {
        $em = $this->registry?->getManagerForClass(Monitor::class);
        if (!$this->registry instanceof ManagerRegistry || !$em instanceof EntityManagerInterface || $em->isOpen()) {
            return false;
        }

        foreach ($this->registry->getManagers() as $name => $manager) {
            if ($manager === $em) {
                $this->registry->resetManager($name);
            }
        }

        $fresh = $this->registry->getManagerForClass(Monitor::class);
        if ($fresh instanceof EntityManagerInterface && $monitor->getId() !== null) {
            UptimeSavepoint::run($fresh->getConnection(), fn (): mixed => $fresh->createQueryBuilder()
                ->update(Monitor::class, 'm')
                ->set('m.nextCheckAt', ':next')
                ->where('m.id = :id')
                ->setParameter('next', $this->clock->now()->modify(sprintf('+%d seconds', max(1, $monitor->getIntervalSeconds()))))
                ->setParameter('id', $monitor->getId())
                ->getQuery()
                ->execute());
        }

        $this->logger->warning('Uptime entity manager closed by monitor {monitor_id}: reset and monitor rescheduled', [
            'bundle'     => 'NowoUptimeMonitorBundle',
            'monitor_id' => $monitor->getId(),
        ]);

        return true;
    }

    private function reload(Monitor $monitor): ?Monitor
    {
        $em = $this->registry?->getManagerForClass(Monitor::class);

        return $em instanceof EntityManagerInterface && $monitor->getId() !== null ? $em->find(Monitor::class, $monitor->getId()) : null;
    }
}
