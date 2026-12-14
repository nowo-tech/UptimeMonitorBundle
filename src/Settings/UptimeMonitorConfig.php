<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Settings;

use JsonSerializable;

use function array_unique;
use function array_values;
use function filter_var;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_numeric;
use function is_string;
use function max;
use function mb_strlen;
use function min;
use function preg_match;
use function trim;

use const FILTER_NULL_ON_FAILURE;
use const FILTER_VALIDATE_BOOL;

/**
 * Effective runtime settings returned by {@see UptimeMonitorConfigProviderInterface} (1.43, REQ-RUNTIME-004).
 *
 * The bundle validates and clamps here every value it receives from a provider (rule 9, a provider is never trusted),
 * driven by {@see UptimeMonitorSettings::SETTINGS}:
 *
 * - an integer may be an int or a string of digits (a resolved `%env()%` value), a float also a numeric string, a
 *   boolean also `true` / `false` / `1` / `0` / `yes` / `no` / `on` / `off`; anything else is invalid;
 * - numbers are clamped to the declared `min` / `max` (reported);
 * - an invalid value keeps the default (constructor) or the value underneath ({@see self::with()}), except for the
 *   data-deleting settings (`fail_closed`: detail retention, purge switch, audit history retention): an invalid one
 *   turns that purge off, so the bundle never deletes by a rule it could not read;
 * - the status page title is a single line of at most 200 characters (no control characters).
 *
 * {@see self::boundedBy()} applies the env-only guards to whatever a store or a host provider returned: the
 * notification delivery timeout never exceeds the configured one; the shortest check interval and the notification
 * cooldown never drop below the configured ones; a configured monitor quota is never lifted; the audit history is
 * never kept shorter than configured. {@see self::invalidSettings()} names the settings that were rejected or clamped (never their
 * values). No secret is held here. Immutable and stateless: worker-safe.
 */
final readonly class UptimeMonitorConfig implements JsonSerializable
{
    private const INT_PATTERN = '/^-?\d{1,18}$/D';

    /** Control characters (C0, DEL, C1) and line / paragraph separators refused in a title. */
    private const CONTROL_PATTERN = '/[\x00-\x1F\x7F\x{80}-\x{9F}\x{2028}\x{2029}]/u';

    /** @var array<string, bool|float|int|string|null> runtime key => normalized value; null = blocked retention (fail closed) or unset title */
    private array $values;

    /** @var list<string> */
    private array $invalidSettings;

    /**
     * Raw values by runtime key ({@see UptimeMonitorSettings::runtimeKeys()}); a missing or null value takes the
     * documented default. Keys that are not runtime settings (env-only ones included) are ignored.
     *
     * @param array<string, mixed> $values
     * @param list<string> $invalidSettings settings a layering provider already rejected ({@see self::with()})
     */
    public function __construct(array $values = [], array $invalidSettings = [])
    {
        $invalid    = $invalidSettings;
        $normalized = [];
        foreach (UptimeMonitorSettings::runtimeKeys() as $key) {
            $setting          = UptimeMonitorSettings::SETTINGS[$key];
            $raw              = $values[$key] ?? null;
            $default          = is_array($setting['default']) ? null : $setting['default'];
            $normalized[$key] = $this->blank($raw)
                ? $default
                : $this->normalize($key, $raw, $default, $invalid);
        }

        $this->values          = $normalized;
        $this->invalidSettings = array_values(array_unique($invalid));
    }

    /**
     * A copy where every non-blank value of $overlay replaces the current one; a missing, null or empty value keeps
     * the current one. An invalid value keeps the current one too (reported), except for a `fail_closed` setting,
     * which then turns its purge off. Used by a provider that layers a store over the bundle configuration.
     *
     * @param array<string, mixed> $overlay values by runtime key
     */
    public function with(array $overlay): self
    {
        $invalid = $this->invalidSettings;
        $values  = $this->values;
        foreach (UptimeMonitorSettings::runtimeKeys() as $key) {
            $raw = $overlay[$key] ?? null;
            if ($this->blank($raw)) {
                continue;
            }
            $values[$key] = $this->normalize($key, $raw, $this->values[$key], $invalid);
        }

        return self::rebuild($values, $invalid);
    }

    /**
     * This value with the env-only guards of $configured (the bundle configuration) applied. Applied by
     * {@see BoundedUptimeMonitorConfigProvider} to every provider, host aliases included:
     *
     * - the notification delivery timeout is capped at the configured one;
     * - the shortest check interval and the notification cooldown are raised to the configured ones;
     * - a configured monitor quota (above 0) caps the value, and a "no limit" (0) cannot lift it;
     * - the audit history retention is never shorter than the configured one (0, keep forever, stays 0); a configured
     *   retention that could not be read blocks the history purge (fail closed).
     *
     * Every key a guard changed is reported by {@see self::invalidSettings()}.
     */
    public function boundedBy(self $configured): self
    {
        $values  = $this->values;
        $invalid = $this->invalidSettings;

        $timeout    = $values[UptimeMonitorSettings::NOTIFICATIONS_HTTP_TIMEOUT];
        $maxTimeout = $configured->notificationHttpTimeout();
        if ($timeout > $maxTimeout) {
            $values[UptimeMonitorSettings::NOTIFICATIONS_HTTP_TIMEOUT] = $maxTimeout;
        }

        foreach ([
            UptimeMonitorSettings::LIMITS_MIN_INTERVAL_SECONDS    => $configured->minIntervalSeconds(),
            UptimeMonitorSettings::NOTIFICATIONS_COOLDOWN_SECONDS => $configured->notificationCooldownSeconds(),
        ] as $key => $floor) {
            if ($values[$key] < $floor) {
                $values[$key] = $floor;
            }
        }

        $quota = $configured->maxMonitors();
        if ($quota > 0 && ($values[UptimeMonitorSettings::LIMITS_MAX_MONITORS] === 0 || $values[UptimeMonitorSettings::LIMITS_MAX_MONITORS] > $quota)) {
            $values[UptimeMonitorSettings::LIMITS_MAX_MONITORS] = $quota;
        }

        $values[UptimeMonitorSettings::AUDIT_HISTORY_RETENTION_DAYS] = self::retentionFloor(
            $values[UptimeMonitorSettings::AUDIT_HISTORY_RETENTION_DAYS],
            $configured->auditHistoryRetentionDays(),
        );

        foreach ($values as $key => $value) {
            if ($value !== $this->values[$key]) {
                $invalid[] = $key;
            }
        }

        return $values === $this->values ? $this : self::rebuild($values, $invalid);
    }

    /**
     * Days of check detail kept (`retention.detail_days`, 0 = keep forever); null = the value was invalid, so the
     * detail purge is off (fail closed).
     */
    public function detailRetentionDays(): ?int
    {
        return $this->intOrNull(UptimeMonitorSettings::RETENTION_DETAIL_DAYS);
    }

    /**
     * Whether the detail purge runs: `retention.purge_enabled` is true and readable and the retention is readable.
     */
    public function detailPurgeEnabled(): bool
    {
        return $this->values[UptimeMonitorSettings::RETENTION_PURGE_ENABLED] === true && $this->detailRetentionDays() !== null;
    }

    /**
     * Rows deleted per keyset batch (`retention.purge_batch_size`), clamped to [1, 100000].
     */
    public function purgeBatchSize(): int
    {
        return $this->int(UptimeMonitorSettings::RETENTION_PURGE_BATCH_SIZE);
    }

    /**
     * Days of audit history kept (`audit.history.retention_days`, 0 = keep forever); null = invalid, so the history
     * purge deletes nothing (fail closed).
     */
    public function auditHistoryRetentionDays(): ?int
    {
        return $this->intOrNull(UptimeMonitorSettings::AUDIT_HISTORY_RETENTION_DAYS);
    }

    /**
     * Latest changes shown on the monitor page (`audit.history.display_limit`), clamped to [1, 500].
     */
    public function auditHistoryDisplayLimit(): int
    {
        return $this->int(UptimeMonitorSettings::AUDIT_HISTORY_DISPLAY_LIMIT);
    }

    /**
     * Monitors per tenant, groups not counted (`limits.max_monitors`, 0 = no limit).
     */
    public function maxMonitors(): int
    {
        return $this->int(UptimeMonitorSettings::LIMITS_MAX_MONITORS);
    }

    /**
     * Shortest check interval, in seconds (`limits.min_interval_seconds`).
     */
    public function minIntervalSeconds(): int
    {
        return $this->int(UptimeMonitorSettings::LIMITS_MIN_INTERVAL_SECONDS);
    }

    /**
     * Dashboard polling interval, in milliseconds (`dashboard.poll_interval_ms`).
     */
    public function dashboardPollIntervalMs(): int
    {
        return $this->int(UptimeMonitorSettings::DASHBOARD_POLL_INTERVAL_MS);
    }

    /**
     * Master switch of the notifications (`notifications.enabled`).
     */
    public function notificationsEnabled(): bool
    {
        return $this->values[UptimeMonitorSettings::NOTIFICATIONS_ENABLED] === true;
    }

    /**
     * Seconds between two notifications of one monitor (`notifications.cooldown_seconds`).
     */
    public function notificationCooldownSeconds(): int
    {
        return $this->int(UptimeMonitorSettings::NOTIFICATIONS_COOLDOWN_SECONDS);
    }

    /**
     * Webhook / Slack delivery deadline, in seconds (`notifications.http_timeout`).
     */
    public function notificationHttpTimeout(): float
    {
        $value = $this->values[UptimeMonitorSettings::NOTIFICATIONS_HTTP_TIMEOUT];

        return is_float($value) ? $value : 10.0;
    }

    /**
     * Whether a notification channel (`email`, `webhook` or `slack`) is switched on; an unknown channel is off.
     */
    public function channelEnabled(string $channel): bool
    {
        $key = match ($channel) {
            'email'   => UptimeMonitorSettings::NOTIFICATIONS_EMAIL_ENABLED,
            'webhook' => UptimeMonitorSettings::NOTIFICATIONS_WEBHOOK_ENABLED,
            'slack'   => UptimeMonitorSettings::NOTIFICATIONS_SLACK_ENABLED,
            default   => null,
        };

        return $key !== null && $this->values[$key] === true;
    }

    /**
     * Status page title (`status_page.title`); null = the tenant name.
     */
    public function statusPageTitle(): ?string
    {
        $value = $this->values[UptimeMonitorSettings::STATUS_PAGE_TITLE];

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Whether the status page shows latencies (`status_page.show_latency`).
     */
    public function statusPageShowLatency(): bool
    {
        return $this->values[UptimeMonitorSettings::STATUS_PAGE_SHOW_LATENCY] === true;
    }

    /**
     * Floor of the stored latency, in milliseconds (`checks.min_latency_ms`, 0 = no floor).
     */
    public function minLatencyMs(): int
    {
        return $this->int(UptimeMonitorSettings::CHECKS_MIN_LATENCY_MS);
    }

    /**
     * Keys of {@see UptimeMonitorSettings::SETTINGS} whose value was rejected or clamped (never the values).
     *
     * @return list<string>
     */
    public function invalidSettings(): array
    {
        return $this->invalidSettings;
    }

    /**
     * Log / dump view: the effective values (no secret is held here) and the rejected keys.
     *
     * @return array<string, bool|float|int|list<string>|string|null>
     */
    public function jsonSerialize(): array
    {
        return $this->values + ['invalid' => $this->invalidSettings];
    }

    /**
     * A new value from normalized values: they are valid input of the constructor and normalize to themselves, except
     * a blocked (null) fail-closed retention, passed as `false` so it stays blocked.
     *
     * @param array<string, bool|float|int|string|null> $values
     * @param list<string> $invalid
     */
    private static function rebuild(array $values, array $invalid): self
    {
        foreach ($values as $key => $value) {
            if ($value === null && (UptimeMonitorSettings::SETTINGS[$key]['fail_closed'] ?? false)) {
                $values[$key] = false;
            }
        }

        return new self($values, $invalid);
    }

    /**
     * A retention never shorter than the configured one: 0 (keep forever) is the longest; a configured 0 keeps forever
     * whatever was stored; an unreadable configured retention (null) blocks the purge (fail closed). A blocked (null)
     * value stays blocked.
     */
    private static function retentionFloor(bool|float|int|string|null $value, ?int $configured): ?int
    {
        if (!is_int($value) || $configured === null) {
            return null;
        }
        if ($configured === 0) {
            return 0;
        }

        return $value === 0 ? 0 : max($value, $configured);
    }

    private function blank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    /**
     * @param list<string> $invalid
     */
    private function normalize(string $key, mixed $raw, bool|float|int|string|null $fallback, array &$invalid): bool|float|int|string|null
    {
        $setting    = UptimeMonitorSettings::SETTINGS[$key];
        $failClosed = $setting['fail_closed'] ?? false;

        $value = match ($setting['type']) {
            'int'   => $this->parseInt($raw),
            'float' => $this->parseFloat($raw),
            'bool'  => $this->parseBool($raw),
            default => $this->parseString($raw, (int) ($setting['max'] ?? 200)),
        };

        if ($value === null || ($failClosed && (is_int($value) && $value < (int) ($setting['min'] ?? 0)))) {
            $invalid[] = $key;

            if ($failClosed) {
                // Fail closed: a purge switch reads as off, a retention as "unknown" (nothing deleted).
                return $setting['type'] === 'bool' ? false : null;
            }

            return $fallback;
        }

        if (is_int($value) || is_float($value)) {
            $min     = $setting['min'] ?? $value;
            $max     = $setting['max'] ?? $value;
            $clamped = min($max, max($min, $value));
            if ((float) $clamped !== (float) $value) {
                $invalid[] = $key;
            }
            $value = $setting['type'] === 'float' ? (float) $clamped : (int) $clamped;
        }

        return $value;
    }

    private function parseInt(mixed $raw): ?int
    {
        if (is_int($raw)) {
            return $raw;
        }

        return is_string($raw) && preg_match(self::INT_PATTERN, trim($raw)) === 1 ? (int) trim($raw) : null;
    }

    private function parseFloat(mixed $raw): ?float
    {
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        return is_string($raw) && is_numeric(trim($raw)) ? (float) trim($raw) : null;
    }

    private function parseBool(mixed $raw): ?bool
    {
        if (is_bool($raw)) {
            return $raw;
        }

        return is_string($raw) || is_int($raw) ? filter_var($raw, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) : null;
    }

    private function parseString(mixed $raw, int $maxLength): ?string
    {
        if (!is_string($raw)) {
            return null;
        }
        $value = trim($raw);
        if (preg_match('//u', $value) !== 1 || preg_match(self::CONTROL_PATTERN, $value) === 1 || mb_strlen($value) > $maxLength) {
            return null;
        }

        return $value;
    }

    private function int(string $key): int
    {
        $value = $this->values[$key];

        return is_int($value) ? $value : (int) UptimeMonitorSettings::SETTINGS[$key]['default'];
    }

    private function intOrNull(string $key): ?int
    {
        $value = $this->values[$key];

        return is_int($value) ? $value : null;
    }
}
