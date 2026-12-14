<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Limits;

use Nowo\UptimeMonitorBundle\Settings\ConfiguredUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface;

/**
 * Default {@see TenantLimitsInterface}: the same `limits.max_monitors` / `limits.min_interval_seconds` for every tenant.
 *
 * Since 1.43 both are asked from the settings port on every call (REQ-RUNTIME-004), so a value saved in the database
 * applies to the next form without a container rebuild; the shortest interval never drops below the configured one.
 */
final readonly class ConfigurableTenantLimits implements TenantLimitsInterface
{
    private UptimeMonitorConfigProviderInterface $settings;

    /**
     * Creates the limits from the bundle configuration.
     *
     * @param int $maxMonitors Monitors per tenant (0 = no limit)
     * @param int $minIntervalSeconds Shortest check interval, in seconds
     * @param UptimeMonitorConfigProviderInterface|null $settings 1.43: the runtime settings port; null = the two
     *                                                            values above (the 1.42 behaviour)
     */
    public function __construct(
        int $maxMonitors = 0,
        int $minIntervalSeconds = 30,
        ?UptimeMonitorConfigProviderInterface $settings = null,
    ) {
        $this->settings = $settings ?? new ConfiguredUptimeMonitorConfigProvider([
            'limits' => ['max_monitors' => $maxMonitors, 'min_interval_seconds' => $minIntervalSeconds],
        ]);
    }

    /**
     * Monitors (groups not counted) every tenant may hold; 0 = no limit.
     */
    public function maxMonitors(string $tenantSlug): int
    {
        return $this->settings->current()->maxMonitors();
    }

    /**
     * Shortest check interval of every tenant, in seconds.
     */
    public function minIntervalSeconds(string $tenantSlug): int
    {
        return $this->settings->current()->minIntervalSeconds();
    }
}
