<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Event;

/**
 * Names of the bundle events a host listens to by name (since 1.21). Each name is the event's class, so
 * `#[AsEventListener]` on a method typed with the event class works as well.
 */
final class UptimeEvents
{
    /** {@see MonitorQuotaCheckEvent}: before a monitor is created or resumed from the admin UI; cancellable. */
    public const MONITOR_QUOTA_CHECK = MonitorQuotaCheckEvent::class;

    /** {@see MonitorCreatedEvent}: after a monitor created from the admin UI is committed (since 1.25). */
    public const MONITOR_CREATED = MonitorCreatedEvent::class;

    /** {@see MonitorUpdatedEvent}: after an admin UI edit is committed (since 1.25). */
    public const MONITOR_UPDATED = MonitorUpdatedEvent::class;

    /** {@see MonitorDeletedEvent}: after an admin UI delete is committed (since 1.25). */
    public const MONITOR_DELETED = MonitorDeletedEvent::class;

    /** {@see MonitorPausedEvent}: after the admin UI pause / resume action is committed (since 1.25). */
    public const MONITOR_PAUSED = MonitorPausedEvent::class;

    /** {@see MonitorChangedEvent}: after any monitor create, change or delete is committed, with the field diff (since 1.33, `audit.enabled`). */
    public const MONITOR_CHANGED = MonitorChangedEvent::class;

    /** {@see MonitorSearchAccessEvent}: whether a viewer may search the monitors of a tenant (since 1.34). */
    public const MONITOR_SEARCH_ACCESS = MonitorSearchAccessEvent::class;

    /** {@see MonitorSearchScopeEvent}: narrows the tenants a monitor search covers (since 1.34). */
    public const MONITOR_SEARCH_SCOPE = MonitorSearchScopeEvent::class;

    /** {@see CheckConnectionEvent}: after each connection attempt of a TCP or SSL check (since 1.46). */
    public const CHECK_CONNECTION = CheckConnectionEvent::class;
}
