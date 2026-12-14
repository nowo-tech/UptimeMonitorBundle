<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Settings;

use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Psr\Log\LoggerInterface;
use Throwable;

use function implode;

/**
 * {@see UptimeMonitorConfigProviderInterface} over the `uptime_monitor` Instance Settings section
 * ({@see UptimeMonitorSettingsSection}); every field left empty falls back to the bundle configuration
 * ({@see ConfiguredUptimeMonitorConfigProvider}). Selected with `runtime_settings.source: instance_settings`.
 *
 * - Only the runtime settings of {@see UptimeMonitorSettings::runtimeKeys()} are read. A value stored under an
 *   env-only key (a webhook URL, a recipient, the SSRF switch, a probe cap, a role) is never read: those settings are
 *   not on the port.
 * - Every value is validated again by {@see UptimeMonitorConfig::with()}: an invalid value keeps the configured one,
 *   an invalid retention turns that purge off (nothing deleted). The rejected keys are logged, never their values.
 *
 * Reads the store on every call and keeps nothing (Instance Settings memoizes per request and clears its memo when a
 * section is saved), so a saved value applies to the next use, in FPM and in worker mode. A store that cannot be read
 * (no database yet, a migration running) never breaks a check, a purge or a page: the bundle configuration applies and
 * a warning with the exception class only is logged.
 */
final readonly class InstanceSettingsUptimeMonitorConfigProvider implements UptimeMonitorConfigProviderInterface
{
    /**
     * @param InstanceSettingsInterface $settings The Instance Settings store (section `uptime_monitor`)
     * @param UptimeMonitorConfigProviderInterface $fallback The bundle configuration, used for every empty field
     * @param LoggerInterface|null $logger Receives rejected keys and the class of a store failure, never a value
     */
    public function __construct(
        private InstanceSettingsInterface $settings,
        private UptimeMonitorConfigProviderInterface $fallback,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Stored values over the bundle configuration.
     */
    public function current(): UptimeMonitorConfig
    {
        $fallback = $this->fallback->current();

        try {
            $stored = [];
            foreach (UptimeMonitorSettings::runtimeKeys() as $key) {
                $stored[$key] = $this->settings->get(UptimeMonitorSettings::SECTION . '.' . $key);
            }
        } catch (Throwable $e) {
            // The exception class only: a store error message is not needed and could quote a value or a DSN.
            $this->logger?->warning('UptimeMonitor settings could not be read from the instance settings ({exception_class}); using the bundle configuration.', ['exception_class' => $e::class]);

            return $fallback;
        }

        $config = $fallback->with($stored);
        if ($config->invalidSettings() !== $fallback->invalidSettings()) {
            $this->logger?->warning('UptimeMonitor: invalid uptime_monitor instance settings ignored or clamped: {keys}.', ['keys' => implode(', ', $config->invalidSettings())]);
        }

        return $config;
    }
}
