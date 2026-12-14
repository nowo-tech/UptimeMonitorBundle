<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Settings;

use function array_key_exists;
use function explode;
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
 * once. Immutable and stateless: worker-safe.
 */
final readonly class ConfiguredUptimeMonitorConfigProvider implements UptimeMonitorConfigProviderInterface
{
    private UptimeMonitorConfig $config;

    /**
     * @param array<string, mixed> $configuration configuration sections by name (`retention`, `audit`, `limits`,
     *                                            `dashboard`, `notifications`, `status_page`, `checks`)
     */
    public function __construct(array $configuration = [])
    {
        $values = [];
        foreach (UptimeMonitorSettings::runtimeKeys() as $key) {
            $setting         = UptimeMonitorSettings::SETTINGS[$key];
            [$found, $value] = self::lookup($configuration, $setting['config']);
            // A data-deleting setting configured as null was "no purge" before 1.43: kept (fail closed, not the default).
            $values[$key] = $found && $value === null && ($setting['fail_closed'] ?? false) ? false : $value;
        }

        $this->config = new UptimeMonitorConfig($values);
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
