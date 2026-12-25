<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Service;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\UptimeMonitorBundle\Apply\MonitorApplier;
use Nowo\UptimeMonitorBundle\Doctrine\UptimeEntityManager;
use Nowo\UptimeMonitorBundle\Doctrine\UptimeRowLock;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Incident;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Event\MonitorRecoveredEvent;
use Nowo\UptimeMonitorBundle\Event\MonitorWentDownEvent;
use Nowo\UptimeMonitorBundle\Monitor\MonitorSettings;
use Nowo\UptimeMonitorBundle\Notification\UptimeAlert;
use Nowo\UptimeMonitorBundle\Repository\IncidentRepository;
use Nowo\UptimeMonitorBundle\Settings\ConfiguredUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface;
use Nowo\UptimeMonitorBundle\Support\ExceptionClass;
use Nowo\UptimeMonitorBundle\Transaction\UptimeTransactionRunner;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventDispatcherInterface as SymfonyEventDispatcherInterface;
use Throwable;

use function in_array;
use function sprintf;
use function trigger_error;

use const E_USER_DEPRECATED;

/**
 * Handles status changes, incidents, and notification cooldown.
 *
 * Since 1.43 `notifications.enabled` and `notifications.cooldown_seconds` are asked from the settings port on every
 * transition (REQ-RUNTIME-004).
 */
final readonly class StatusTransitionService
{
    private UptimeMonitorConfigProviderInterface $settings;

    /**
     * @param array<string, mixed> $notificationsConfig
     * @param LoggerInterface $logger Receives the class of a listener failure after the commit (since 1.25)
     * @param bool $flushListenerChanges `doctrine.flush_listener_changes` (since 1.27.0): also flush what the incident
     *                                   listeners left in the application manager that maps the bundle entities
     * @param UptimeTransactionRunner|null $transactionRunner The bundle's runner (since 1.29; null = one on $entityManager)
     * @param UptimeMonitorConfigProviderInterface|null $settings 1.43: the runtime settings port; null = $notificationsConfig
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private IncidentRepository $incidentRepository,
        private NotificationService $notificationService,
        #[Autowire('%nowo_uptime_monitor.notifications%')]
        array $notificationsConfig,
        private ?EventDispatcherInterface $eventDispatcher = null,
        private ClockInterface $clock = new NativeClock(),
        private LoggerInterface $logger = new NullLogger(),
        #[Autowire('%nowo_uptime_monitor.doctrine.flush_listener_changes%')]
        private bool $flushListenerChanges = true,
        private ?UptimeTransactionRunner $transactionRunner = null,
        ?UptimeMonitorConfigProviderInterface $settings = null,
    ) {
        $this->settings = $settings ?? new ConfiguredUptimeMonitorConfigProvider(['notifications' => $notificationsConfig]);
    }

    /**
     * Updates the known status, opens or resolves incidents and sends transition or resend notifications. The incident
     * events are dispatched right away (before any flush); {@see CheckExecutorService} uses
     * {@see self::handleAfterCheckDeferred()} instead, since 1.25.
     */
    public function handleAfterCheck(Monitor $monitor, CheckResult $result): void
    {
        $this->transition($monitor, $result, function (object $event): void {
            $this->eventDispatcher?->dispatch($event);
        }, $this->deliverNow(...));
    }

    /**
     * Same as {@see self::handleAfterCheck()}, but returns the incident events instead of dispatching them (since
     * 1.25): the caller flushes, then hands them to {@see self::dispatchCommitted()}, so a listener sees the persisted
     * incident (with its id) and a failed flush dispatches nothing.
     *
     * @return list<MonitorRecoveredEvent|MonitorWentDownEvent>
     */
    public function handleAfterCheckDeferred(Monitor $monitor, CheckResult $result): array
    {
        $events = [];
        $this->transition($monitor, $result, static function (MonitorWentDownEvent|MonitorRecoveredEvent $event) use (&$events): void {
            $events[] = $event;
        }, $this->deliverNow(...));

        return $events;
    }

    /**
     * Same as {@see self::handleAfterCheckDeferred()}, but the notifications wait too (since 1.29, Beacon spec 239):
     * the incident events AND the alerts are returned, so the check's unit of work holds no side effect and can be
     * replayed after a deadlock. The caller commits, then hands the events to {@see self::dispatchCommitted()} and the
     * alerts to {@see self::sendCommitted()}. The cooldown is judged on the state the unit locked.
     *
     * @return array{0: list<MonitorRecoveredEvent|MonitorWentDownEvent>, 1: list<UptimeAlert>} Events and alerts, in order
     */
    public function handleAfterCheckInUnit(Monitor $monitor, CheckResult $result): array
    {
        $events = [];
        $alerts = [];
        $this->transition($monitor, $result, static function (MonitorWentDownEvent|MonitorRecoveredEvent $event) use (&$events): void {
            $events[] = $event;
        }, static function (UptimeAlert $alert) use (&$alerts): void {
            $alerts[] = $alert;
        });

        return [$events, $alerts];
    }

    /**
     * Sends the alerts of {@see self::handleAfterCheckInUnit()} once the check is committed (since 1.29), then stores
     * the time of the last delivered one on the monitor in a unit of work of its own. A notification already went out
     * when that write fails: the failure is logged (its class only) and the next alert may come before the cooldown.
     *
     * @param list<UptimeAlert> $alerts
     */
    public function sendCommitted(array $alerts): void
    {
        foreach ($alerts as $alert) {
            if ($this->notificationService->notify($alert) === 0) {
                continue;
            }
            $monitor = $alert->getMonitor();
            $at      = $this->clock->now();
            $id      = $monitor->getId();
            try {
                $this->runner()->runRetrying(function () use ($monitor, $id, $at): void {
                    // The row locked and read again by id (a replay runs on a fresh manager, audit QK-L2), and never
                    // moved back: a later alert of another unit keeps its time.
                    $locked = $id === null ? $monitor : UptimeRowLock::lock($this->entityManager, Monitor::class, $id);
                    $stored = $locked?->getLastAlertAt();
                    if ($locked instanceof Monitor && (!$stored instanceof DateTimeImmutable || $stored < $at)) {
                        // @igor-ignore - Doctrine entity locked for this unit of work; not a shared service.
                        $locked->setLastAlertAt($at);
                    }
                });
            } catch (Throwable $failure) {
                $this->logger->warning('Uptime alert of monitor {monitor_id} was sent, but its time could not be stored: {error}', [
                    'bundle'     => 'NowoUptimeMonitorBundle',
                    'monitor_id' => $monitor->getId(),
                    'error'      => ExceptionClass::of($failure),
                ]);
            }
        }
    }

    /**
     * Dispatches the incident events of {@see self::handleAfterCheckDeferred()} once the check is committed (since
     * 1.25), then flushes what the listeners persisted (before 1.25 they shared the check's flush): the bundle manager,
     * and since 1.27.0 the application manager that maps the bundle entities only with `doctrine.flush_listener_changes`
     * and only when nothing was pending there before the listeners ran; changes they leave unflushed otherwise are
     * reported with a warning and a deprecation (see {@see self::afterListeners()}). Nothing to do
     * without events. The check is already stored: a listener that throws is logged (its class only) and the other
     * events, the flush and the caller's dashboard sync / group refresh still run, like {@see MonitorApplier}.
     *
     * @param list<MonitorRecoveredEvent|MonitorWentDownEvent> $events
     */
    public function dispatchCommitted(array $events): void
    {
        if ($events === []) {
            return;
        }

        // 1.27.0: the application manager is flushed after the listeners only when nothing was pending there before
        // them (rule 6: a change the application left pending is never flushed by the bundle); what they leave unflushed
        // otherwise is reported (MQ-U-M1).
        $watch = $this->watchApplicationManager($events);

        foreach ($events as $event) {
            try {
                $this->eventDispatcher?->dispatch($event);
            } catch (Throwable $failure) {
                $this->logger->error('Uptime incident event listener failed after the commit: {error}', [
                    'bundle'     => 'NowoUptimeMonitorBundle',
                    'event'      => $event::class,
                    'monitor_id' => $event->getMonitorId(),
                    'error'      => ExceptionClass::of($failure),
                ]);
            }
        }

        if ($this->eventDispatcher instanceof EventDispatcherInterface) {
            // Since 1.29: what the listeners left in the bundle's manager is written in a unit of work of the runner. The
            // check is committed already: a failure here is logged (its class only), never thrown, so the alerts that
            // follow are still sent (audit QK-L1).
            try {
                $this->runner()->run(static fn (): mixed => null);
            } catch (Throwable $failure) {
                $this->logger->error('Uptime incident listener changes could not be written after the commit: {error}', [
                    'bundle'     => 'NowoUptimeMonitorBundle',
                    'event'      => $events[0]::class,
                    'monitor_id' => $events[0]->getMonitorId(),
                    'error'      => ExceptionClass::of($failure),
                ]);
            }
            if ($watch !== null) {
                $this->afterListeners($watch[0], $watch[1], $events);
            }
        }
    }

    /**
     * The application manager that maps the bundle entities and whether it already had pending changes before the
     * incident listeners ran. Null (nothing to watch) without a dispatcher, without the bundle's private manager, when
     * no listener is registered for these events, or when that manager is closed.
     *
     * @param list<MonitorRecoveredEvent|MonitorWentDownEvent> $events
     *
     * @return array{0: EntityManagerInterface, 1: bool}|null
     */
    private function watchApplicationManager(array $events): ?array
    {
        if (!$this->eventDispatcher instanceof EventDispatcherInterface || !$this->entityManager instanceof UptimeEntityManager || !$this->hasListeners($events)) {
            return null;
        }

        $manager = $this->entityManager->mappingManager();

        return $manager->isOpen() ? [$manager, $this->hasPendingChanges($manager)] : null;
    }

    /**
     * After the incident listeners: what they left in the application manager is flushed only with
     * `doctrine.flush_listener_changes` and only when nothing was pending there before them (1.25 to 1.26 behaviour,
     * kept for BC with a deprecation). Any other change left there is not flushed by the bundle (a change the
     * application left pending must never be committed by it, rule 6) and is reported with a warning and a
     * deprecation: listeners must flush their own changes (MQ-U-M1).
     *
     * @param list<MonitorRecoveredEvent|MonitorWentDownEvent> $events
     */
    private function afterListeners(EntityManagerInterface $manager, bool $pendingBefore, array $events): void
    {
        if (!$manager->isOpen() || !$this->hasPendingChanges($manager)) {
            return;
        }

        if (!$this->flushListenerChanges || $pendingBefore) {
            $this->logger->warning('Uptime incident listeners left changes in an application entity manager that the bundle does not flush: {event}', [
                'bundle'         => 'NowoUptimeMonitorBundle',
                'event'          => $events[0]::class,
                'monitor_id'     => $events[0]->getMonitorId(),
                'pending_before' => $pendingBefore,
            ]);
            @trigger_error(sprintf('Since nowo-tech/uptime-monitor-bundle 1.27.0: a listener of %s left changes in an application entity manager that the bundle does not flush (%s). Before 1.27 the bundle flushed them; flush them in the listener.', $events[0]::class, $pendingBefore ? 'the manager already had pending changes of the application' : 'doctrine.flush_listener_changes is false'), E_USER_DEPRECATED);

            return;
        }

        @trigger_error(sprintf('Since nowo-tech/uptime-monitor-bundle 1.27.0: a listener of %s left changes in an application entity manager; the bundle flushes them for backward compatibility. Flush them in the listener and set nowo_uptime_monitor.doctrine.flush_listener_changes to false: 2.0 never flushes an application entity manager.', $events[0]::class), E_USER_DEPRECATED);

        try {
            $manager->flush();
        } catch (Throwable $failure) {
            $this->logger->error('Uptime incident listener changes could not be flushed: {error}', [
                'bundle'     => 'NowoUptimeMonitorBundle',
                'monitor_id' => $events[0]->getMonitorId(),
                'error'      => ExceptionClass::of($failure),
            ]);
        }
    }

    /**
     * Whether a listener is registered for one of the events (any PSR-14 dispatcher other than Symfony's: assumed yes).
     *
     * @param list<MonitorRecoveredEvent|MonitorWentDownEvent> $events
     */
    private function hasListeners(array $events): bool
    {
        if (!$this->eventDispatcher instanceof SymfonyEventDispatcherInterface) {
            return true;
        }

        foreach ($events as $event) {
            if ($this->eventDispatcher->hasListeners($event::class)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the application manager has pending changes. Computing them reads every managed entity; a failure (an
     * entity the application left half-built) counts as pending, so it is never flushed by the bundle (MQ-U-L1).
     */
    private function hasPendingChanges(EntityManagerInterface $manager): bool
    {
        try {
            $unitOfWork = $manager->getUnitOfWork();
            $unitOfWork->computeChangeSets();
        } catch (Throwable) {
            return true;
        }

        return $unitOfWork->getScheduledEntityInsertions() !== []
            || $unitOfWork->getScheduledEntityUpdates() !== []
            || $unitOfWork->getScheduledEntityDeletions() !== []
            || $unitOfWork->getScheduledCollectionUpdates() !== []
            || $unitOfWork->getScheduledCollectionDeletions() !== [];
    }

    /**
     * The bundle's runner of every write (since 1.29).
     */
    private function runner(): UptimeTransactionRunner
    {
        return $this->transactionRunner ?? new UptimeTransactionRunner($this->entityManager);
    }

    /**
     * Sends an alert right away and stores its time on the monitor when a channel delivered it (before 1.29, and
     * still {@see self::handleAfterCheck()} / {@see self::handleAfterCheckDeferred()}).
     */
    private function deliverNow(UptimeAlert $alert): void
    {
        if ($this->notificationService->notify($alert) > 0) {
            $alert->getMonitor()->setLastAlertAt($this->clock->now());
        }
    }

    /**
     * @param callable(MonitorRecoveredEvent|MonitorWentDownEvent): void $emit Receives the incident events in order
     * @param callable(UptimeAlert): void $alert Receives the notifications to send
     */
    private function transition(Monitor $monitor, CheckResult $result, callable $emit, callable $alert): void
    {
        $current  = $result->getStatus();
        $previous = $monitor->getLastKnownStatus();

        if (!$previous instanceof CheckStatus) {
            $monitor->setLastKnownStatus($current);
            $this->markStatusChanged($monitor, $result);
            $this->updateIncidentState($monitor, $current, $result->getMessage(), $emit);

            return;
        }

        if ($previous === $current) {
            $this->maybeResendDownNotification($monitor, $current, $result, $alert);

            return;
        }

        $monitor->setLastKnownStatus($current);
        $this->markStatusChanged($monitor, $result);
        $this->updateIncidentState($monitor, $current, $result->getMessage(), $emit);
        $this->resetDownNotifyStreak($monitor, $current);
        $this->sendTransitionNotification($monitor, $current, $previous, $result->getMessage(), $alert);
    }

    /**
     * Since 1.47: stores when the known status changed, the time of the check that changed it. Runs in the check's
     * unit of work, on the monitor row it locked and read again ({@see CheckExecutorService}), so concurrent checks
     * queue on the row. A replayed unit writes the same value (the check time is taken before the unit).
     *
     * A check whose network step started before the stored change but committed after it still sets the status (the
     * 1.46 status semantics are unchanged); its time is older than the stored one, which belongs to the other status.
     * The time is then cleared (no "since" shown until the next change) rather than kept wrong or moved back.
     */
    private function markStatusChanged(Monitor $monitor, CheckResult $result): void
    {
        $at     = $result->getCheckedAt();
        $stored = $monitor->getStatusChangedAt();
        // @igor-ignore - Doctrine entity locked for this unit of work; not a shared service.
        $monitor->setStatusChangedAt($stored instanceof DateTimeImmutable && $at < $stored ? null : $at);
    }

    /**
     * @param callable(UptimeAlert): void $send
     */
    private function maybeResendDownNotification(Monitor $monitor, CheckStatus $current, CheckResult $result, callable $send): void
    {
        if (!in_array($current, [CheckStatus::Down, CheckStatus::Degraded], true)) {
            return;
        }

        $threshold = MonitorSettings::from($monitor)->getResendNotificationAfterDownCount();
        if ($threshold === 0) {
            return;
        }

        $config                       = $monitor->getConfig();
        $streak                       = (int) ($config['down_notify_streak'] ?? 0) + 1;
        $config['down_notify_streak'] = $streak;
        $monitor->setConfig($config);

        if ($streak % $threshold !== 0 || !$this->shouldNotify($monitor)) {
            return;
        }

        $send(new UptimeAlert(
            $monitor,
            UptimeAlert::TRANSITION_DOWN,
            $current,
            $current,
            $result->getMessage() ?? sprintf('Still down (%d consecutive checks)', $streak),
        ));
    }

    /**
     * @param callable(UptimeAlert): void $send
     */
    private function sendTransitionNotification(
        Monitor $monitor,
        CheckStatus $current,
        CheckStatus $previous,
        ?string $message,
        callable $send,
    ): void {
        if (!$this->shouldNotify($monitor)) {
            return;
        }

        $transition = $current === CheckStatus::Up
            ? UptimeAlert::TRANSITION_UP
            : UptimeAlert::TRANSITION_DOWN;

        $send(new UptimeAlert($monitor, $transition, $current, $previous, $message));
    }

    private function resetDownNotifyStreak(Monitor $monitor, CheckStatus $current): void
    {
        if ($current === CheckStatus::Up) {
            $config = $monitor->getConfig();
            unset($config['down_notify_streak']);
            $monitor->setConfig($config);
        }
    }

    /**
     * @param callable(MonitorRecoveredEvent|MonitorWentDownEvent): void $emit
     */
    private function updateIncidentState(Monitor $monitor, CheckStatus $status, ?string $message, callable $emit): void
    {
        $open = $this->incidentRepository->findOpenForMonitor($monitor);

        if ($status === CheckStatus::Up) {
            if ($open instanceof Incident) {
                $open->resolve($this->clock->now());
                $emit(new MonitorRecoveredEvent($monitor, $open));
            }

            return;
        }

        if (in_array($status, [CheckStatus::Down, CheckStatus::Degraded], true) && !$open instanceof Incident) {
            $incident = new Incident($monitor, $status, $message, $this->clock->now());
            $this->entityManager->persist($incident);
            $emit(new MonitorWentDownEvent($monitor, $incident, $message));
        }
    }

    private function shouldNotify(Monitor $monitor): bool
    {
        $settings = $this->settings->current();
        if (!$settings->notificationsEnabled()) {
            return false;
        }

        $cooldown = $settings->notificationCooldownSeconds();
        $last     = $monitor->getLastAlertAt();

        if (!$last instanceof DateTimeImmutable) {
            return true;
        }

        return $last->modify(sprintf('+%d seconds', $cooldown)) <= $this->clock->now();
    }
}
