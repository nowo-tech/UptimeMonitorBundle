<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Settings;

use Psr\Log\LoggerInterface;

use function array_key_exists;
use function explode;
use function implode;
use function is_array;

/**
 * {@see UptimeMonitorConfigProviderInterface} that reads only the bundle configuration (and the env variables it
 * names): the 1.42 behaviour, and the default unless the host opts in to `runtime_settings.source: instance_settings`
 * or aliases the port to its own provider.
 *
 * The argument is the processed `nowo_uptime_monitor` configuration (or the sections of it a service knows, e.g.
 * `['retention' => …]`); each runtime setting is read at its `config` path of {@see UptimeMonitorSettings::SETTINGS}.
 * An `%env()%` placeholder in it is resolved when the service is built, at runtime, never at compile time
 * (REQ-RUNTIME-004 rule 3). The values are fixed for the process (env and YAML), so the provider builds its settings
 * once, and logs once, when it is built, the names of the configured values the bundle rejected or clamped to its
 * bounds (never the values). Immutable and stateless: worker-safe.
 *
 * A retention configured as null (`retention.detail_days: ~`) means "no global purge", as in 1.42: it reads as 0, so
 * the per-tenant overrides still apply. Only an invalid value blocks the purge (fail closed).
 */
final readonly class ConfiguredUptimeMonitorConfigProvider implements UptimeMonitorConfigProviderInterface
{
    private UptimeMonitorConfig $config;

    /**
     * @param array<string, mixed> $configuration configuration sections by name (`retention`, `audit`, `limits`,
     *                                            `dashboard`, `notifications`, `status_page`, `checks`)
     * @param LoggerInterface|null $logger Receives, once, the names of the rejected or clamped settings, never a value
     */
    public function __construct(array $configuration = [], ?LoggerInterface $logger = null)
    {
        $values = [];
        foreach (UptimeMonitorSettings::runtimeKeys() as $key) {
            $setting         = UptimeMonitorSettings::SETTINGS[$key];
            [$found, $value] = self::lookup($configuration, $setting['config']);
            // A data-deleting setting configured as null was "no purge" before 1.43, not the default: a retention
            // reads as 0 (no global purge; per-tenant overrides still apply, as in 1.42), a purge switch as off.
            if ($found && $value === null && ($setting['fail_closed'] ?? false)) {
                $value = $setting['type'] === 'bool' ? false : 0;
            }
            $values[$key] = $value;
        }

        $this->config = new UptimeMonitorConfig($values);
        if ($this->config->invalidSettings() !== []) {
            $logger?->warning('UptimeMonitor: configured settings rejected or clamped to their bounds: {keys}.', ['keys' => implode(', ', $this->config->invalidSettings())]);
        }
    }

    /**
     * The configured settings.
     */
    public function current(): UptimeMonitorConfig
    {
        return $this->config;
    }

    /**
     * @param array<string, mixed> $configuration
     *
     * @return array{0: bool, 1: mixed} whether the path exists, and its value
     */
    private static function lookup(array $configuration, string $path): array
    {
        $node = $configuration;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($node) || !array_key_exists($segment, $node)) {
                return [false, null];
            }
            $node = $node[$segment];
        }

        return [true, $node];
    }
}
