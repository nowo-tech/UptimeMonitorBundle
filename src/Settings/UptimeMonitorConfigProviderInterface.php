<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Settings;

/**
 * Source of the runtime settings of the bundle (1.43, REQ-RUNTIME-004): retention, audit history, tenant limits,
 * dashboard polling, notification switches and delivery timeout, status page title and latency floor. The full list,
 * env-only settings included, is {@see UptimeMonitorSettings::SETTINGS}.
 *
 * The bundle asks the port on every use (each purge, each notification, each page, each form), never once when the
 * container is built, so a changed value applies to the next use without a cache clear or a worker restart. The
 * returned {@see UptimeMonitorConfig} validates and clamps every value itself: an implementation is never trusted
 * (rule 9), and an invalid retention deletes nothing.
 *
 * Default implementations: {@see ConfiguredUptimeMonitorConfigProvider} (bundle configuration and env, the 1.42
 * behaviour) and, when the host sets `runtime_settings.source: instance_settings`,
 * {@see InstanceSettingsUptimeMonitorConfigProvider} (the `uptime_monitor` Instance Settings section over the bundle
 * configuration). A host serves the settings from its own store by aliasing this interface to its service. Whatever
 * serves the port, {@see BoundedUptimeMonitorConfigProvider} keeps the env-only guards: the notification delivery
 * timeout never exceeds the configured one and the shortest check interval never drops below the configured one.
 *
 * Outbound targets (webhook and Slack URLs), email recipients, SSRF switches, probe caps, push ingest limits, routes,
 * roles and wiring are env-only: they are not on this port and never come from a database. An implementation must be
 * worker-safe: do not memoize across requests, or reset the memo with `kernel.reset`.
 */
interface UptimeMonitorConfigProviderInterface
{
    /**
     * Effective settings for a use happening now.
     */
    public function current(): UptimeMonitorConfig;
}
