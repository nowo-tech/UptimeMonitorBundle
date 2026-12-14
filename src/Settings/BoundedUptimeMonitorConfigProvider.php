<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Settings;

/**
 * Decorator of {@see UptimeMonitorConfigProviderInterface} (1.43): applies the env-only guards of the bundle
 * configuration to whatever provider serves the port (the configured one, Instance Settings or a host alias)
 * ({@see UptimeMonitorConfig::boundedBy()}): the notification delivery timeout is capped at the configured one, the
 * shortest check interval and the notification cooldown are raised to the configured ones, a configured monitor quota
 * is never lifted and the audit history is never kept shorter than configured. A settings admin can make outbound
 * requests shorter and less frequent, quotas tighter and the history longer, never the reverse (rule 8).
 * Stateless: worker-safe.
 */
final readonly class BoundedUptimeMonitorConfigProvider implements UptimeMonitorConfigProviderInterface
{
    /**
     * @param UptimeMonitorConfigProviderInterface $inner Whatever serves the port (configuration, store or host alias)
     * @param UptimeMonitorConfigProviderInterface $configured The bundle configuration, source of the env-only guards
     */
    public function __construct(
        private UptimeMonitorConfigProviderInterface $inner,
        private UptimeMonitorConfigProviderInterface $configured,
    ) {
    }

    /**
     * The inner provider's settings within the configured guards.
     */
    public function current(): UptimeMonitorConfig
    {
        return $this->inner->current()->boundedBy($this->configured->current());
    }
}
