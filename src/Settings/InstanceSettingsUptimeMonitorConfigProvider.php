<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Settings;

use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Nowo\UptimeMonitorBundle\Support\ExceptionClass;
use Psr\Log\LoggerInterface;
use Throwable;

use function count;
use function implode;
use function in_array;

/**
 * {@see UptimeMonitorConfigProviderInterface} over the `uptime_monitor` Instance Settings section
 * ({@see UptimeMonitorSettingsSection}); every field left empty falls back to the bundle configuration
 * ({@see ConfiguredUptimeMonitorConfigProvider}). Selected with `runtime_settings.source: instance_settings`.
 *
 * - Only the runtime settings of {@see UptimeMonitorSettings::runtimeKeys()} are read. A value stored under an
 *   env-only key (a webhook URL, a recipient, the SSRF switch, a probe cap, a role) is never read: those settings are
 *   not on the port.
 * - Every value is validated again by {@see UptimeMonitorConfig::with()}: an invalid value keeps the configured one,
 *   an invalid retention turns that purge off (nothing deleted). The rejected keys are logged, never their values,
 *   once per distinct set of keys per process: the provider remembers at most {@see self::MAX_LOGGED_KEY_SETS} sets
 *   of key names (never a value, nothing about a request or a user), so a worker does not log the same warning on
 *   every read and its memory stays bounded.
 *
 * Reads the store on every call and keeps no value (Instance Settings memoizes per request and clears its memo when a
 * section is saved), so a saved value applies to the next use, in FPM and in worker mode. A store that cannot be read
 * (no database yet, a migration running) never breaks a check, a purge or a page: the bundle configuration applies and
 * a warning with the exception class only is logged.
 */
final class InstanceSettingsUptimeMonitorConfigProvider implements UptimeMonitorConfigProviderInterface
{
    /** Distinct sets of rejected keys remembered per process; beyond it, no further set is logged. */
    public const MAX_LOGGED_KEY_SETS = 32;

    /** @var list<string> sets of rejected key names already logged (names only, process-wide by design) */
    private array $loggedKeySets = [];

    /**
     * @param InstanceSettingsInterface $settings The Instance Settings store (section `uptime_monitor`)
     * @param UptimeMonitorConfigProviderInterface $fallback The bundle configuration, used for every empty field
     * @param LoggerInterface|null $logger Receives rejected keys and the class of a store failure, never a value
     */
    public function __construct(
        private readonly InstanceSettingsInterface $settings,
        private readonly UptimeMonitorConfigProviderInterface $fallback,
        private readonly ?LoggerInterface $logger = null,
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
            $this->logger?->warning('UptimeMonitor settings could not be read from the instance settings ({exception_class}); using the bundle configuration.', ['exception_class' => ExceptionClass::of($e)]);

            return $fallback;
        }

        $config = $fallback->with($stored);
        if ($config->invalidSettings() !== $fallback->invalidSettings()) {
            $this->warnOnce(implode(', ', $config->invalidSettings()));
        }

        return $config;
    }

    /**
     * Logs a set of rejected key names the first time this process sees it; at most {@see self::MAX_LOGGED_KEY_SETS}
     * sets are remembered.
     */
    private function warnOnce(string $keys): void
    {
        if (in_array($keys, $this->loggedKeySets, true) || count($this->loggedKeySets) >= self::MAX_LOGGED_KEY_SETS) {
            return;
        }
        // @igor-ignore - Bounded log dedupe (at most MAX_LOGGED_KEY_SETS setting names, no value, no request data): kept per process on purpose.
        $this->loggedKeySets[] = $keys;
        $this->logger?->warning('UptimeMonitor: invalid uptime_monitor instance settings ignored or clamped: {keys}.', ['keys' => $keys]);
    }
}
