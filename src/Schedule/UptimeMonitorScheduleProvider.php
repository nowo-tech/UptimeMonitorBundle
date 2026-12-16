<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Schedule;

use Nowo\UptimeMonitorBundle\Message\RunDueChecksMessage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

/**
 * Registers the periodic due-check scan when scheduler mode is enabled.
 *
 * Since 1.45 (Beacon spec 298 FR-008) the schedule takes a lock of `scheduler.lock` when one is configured, so two
 * scheduler processes (two pods) never dispatch the same tick twice. Without it the schedule is unlocked, as before.
 */
#[AsSchedule('uptime_monitor')]
final readonly class UptimeMonitorScheduleProvider implements ScheduleProviderInterface
{
    /** Lock key of the schedule (the factory, usually Redis-backed, decides where it lives). */
    public const LOCK_KEY = 'nowo_uptime_monitor.schedule';

    /**
     * @param array<string, mixed> $schedulerConfig
     * @param LockFactory|null $lockFactory Factory of `scheduler.lock` (null = the schedule is not locked)
     * @param int $maxScanSeconds `checks.max_scan_seconds`: part of the schedule lock's lifetime
     * @param float $maxTimeoutSeconds `checks.max_timeout_seconds`: part of the schedule lock's lifetime
     */
    public function __construct(
        #[Autowire('%nowo_uptime_monitor.scheduler%')]
        private array $schedulerConfig,
        private ?LockFactory $lockFactory = null,
        #[Autowire('%nowo_uptime_monitor.checks.max_scan_seconds%')]
        private int $maxScanSeconds = 300,
        #[Autowire('%nowo_uptime_monitor.checks.max_timeout_seconds%')]
        private float $maxTimeoutSeconds = 60.0,
    ) {
    }

    /**
     * Returns the `uptime_monitor` schedule: a RunDueChecksMessage every `scheduler.tick` (empty when the scheduler is disabled or not in `scheduler` mode).
     */
    public function getSchedule(): Schedule
    {
        $schedule = new Schedule();

        if (!($this->schedulerConfig['enabled'] ?? true)) {
            return $schedule;
        }

        if (($this->schedulerConfig['mode'] ?? 'scheduler') !== 'scheduler') {
            return $schedule;
        }

        $tick = (string) ($this->schedulerConfig['tick'] ?? '1 minute');

        $schedule->add(RecurringMessage::every($tick, new RunDueChecksMessage()));

        if ($this->lockFactory instanceof LockFactory) {
            $schedule->lock($this->lockFactory->createLock(self::LOCK_KEY, max(300.0, $this->maxScanSeconds + $this->maxTimeoutSeconds + 60)));
        }

        return $schedule;
    }
}
