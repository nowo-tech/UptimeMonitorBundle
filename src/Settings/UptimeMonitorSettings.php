<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Settings;

use function array_filter;
use function array_keys;

/**
 * Declared env-style settings of the bundle (REQ-RUNTIME-004 rule 5), the same list as the "Runtime settings" table of
 * docs/CONFIGURATION.md (a test keeps both in sync).
 *
 * Runtime settings (`env_only` false) are served by {@see UptimeMonitorConfigProviderInterface} and may come from the
 * database; `min` / `max` are the bounds {@see UptimeMonitorConfig} clamps them to. Env-only settings (`env_only` true)
 * are never read from a database (rule 6): security controls (SSRF switch, probe caps, push ingest limits, roles,
 * status page visibility default, browser asset URLs), outbound targets and recipients (rule 8), compile-time wiring
 * (routes, mappings, services) and the database connection.
 *
 * `key` is the Instance Settings field name (section {@see self::SECTION}) for runtime settings and the configuration
 * path for env-only ones; `config` is the `nowo_uptime_monitor` configuration path; `env` is the environment variable
 * the documentation uses (null when the host chooses it in its YAML).
 */
final class UptimeMonitorSettings
{
    /** Instance Settings section name (key prefix `uptime_monitor.`). */
    public const SECTION = 'uptime_monitor';

    public const RETENTION_DETAIL_DAYS          = 'retention_detail_days';
    public const RETENTION_PURGE_ENABLED        = 'retention_purge_enabled';
    public const RETENTION_PURGE_BATCH_SIZE     = 'retention_purge_batch_size';
    public const AUDIT_HISTORY_RETENTION_DAYS   = 'audit_history_retention_days';
    public const AUDIT_HISTORY_DISPLAY_LIMIT    = 'audit_history_display_limit';
    public const LIMITS_MAX_MONITORS            = 'limits_max_monitors';
    public const LIMITS_MIN_INTERVAL_SECONDS    = 'limits_min_interval_seconds';
    public const DASHBOARD_POLL_INTERVAL_MS     = 'dashboard_poll_interval_ms';
    public const NOTIFICATIONS_ENABLED          = 'notifications_enabled';
    public const NOTIFICATIONS_COOLDOWN_SECONDS = 'notifications_cooldown_seconds';
    public const NOTIFICATIONS_HTTP_TIMEOUT     = 'notifications_http_timeout';
    public const NOTIFICATIONS_EMAIL_ENABLED    = 'notifications_email_enabled';
    public const NOTIFICATIONS_WEBHOOK_ENABLED  = 'notifications_webhook_enabled';
    public const NOTIFICATIONS_SLACK_ENABLED    = 'notifications_slack_enabled';
    public const STATUS_PAGE_TITLE              = 'status_page_title';
    public const STATUS_PAGE_SHOW_LATENCY       = 'status_page_show_latency';
    public const CHECKS_MIN_LATENCY_MS          = 'checks_min_latency_ms';

    /**
     * Every env-style setting: type, default, secret, env_only, configuration path, environment variable and, for the
     * runtime ones, the bounds and whether an invalid value fails closed (`fail_closed`: a data-deleting setting that
     * deletes nothing when its value cannot be read).
     *
     * @var array<string, array{type: string, default: array<string, null>|bool|float|int|list<string>|string|null, secret: bool, env_only: bool, config: string, env: string|null, min?: float|int, max?: float|int, fail_closed?: bool}>
     */
    public const SETTINGS = [
        self::RETENTION_DETAIL_DAYS          => ['type' => 'int', 'default' => 30, 'secret' => false, 'env_only' => false, 'config' => 'retention.detail_days', 'env' => null, 'min' => 0, 'max' => 36_500, 'fail_closed' => true],
        self::RETENTION_PURGE_ENABLED        => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => false, 'config' => 'retention.purge_enabled', 'env' => null, 'fail_closed' => true],
        self::RETENTION_PURGE_BATCH_SIZE     => ['type' => 'int', 'default' => 1000, 'secret' => false, 'env_only' => false, 'config' => 'retention.purge_batch_size', 'env' => null, 'min' => 1, 'max' => 100_000],
        self::AUDIT_HISTORY_RETENTION_DAYS   => ['type' => 'int', 'default' => 365, 'secret' => false, 'env_only' => false, 'config' => 'audit.history.retention_days', 'env' => null, 'min' => 0, 'max' => 36_500, 'fail_closed' => true],
        self::AUDIT_HISTORY_DISPLAY_LIMIT    => ['type' => 'int', 'default' => 50, 'secret' => false, 'env_only' => false, 'config' => 'audit.history.display_limit', 'env' => null, 'min' => 1, 'max' => 500],
        self::LIMITS_MAX_MONITORS            => ['type' => 'int', 'default' => 0, 'secret' => false, 'env_only' => false, 'config' => 'limits.max_monitors', 'env' => null, 'min' => 0, 'max' => 1_000_000],
        self::LIMITS_MIN_INTERVAL_SECONDS    => ['type' => 'int', 'default' => 30, 'secret' => false, 'env_only' => false, 'config' => 'limits.min_interval_seconds', 'env' => null, 'min' => 1, 'max' => 604_800],
        self::DASHBOARD_POLL_INTERVAL_MS     => ['type' => 'int', 'default' => 30_000, 'secret' => false, 'env_only' => false, 'config' => 'dashboard.poll_interval_ms', 'env' => null, 'min' => 1000, 'max' => 3_600_000],
        self::NOTIFICATIONS_ENABLED          => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => false, 'config' => 'notifications.enabled', 'env' => null],
        self::NOTIFICATIONS_COOLDOWN_SECONDS => ['type' => 'int', 'default' => 300, 'secret' => false, 'env_only' => false, 'config' => 'notifications.cooldown_seconds', 'env' => null, 'min' => 0, 'max' => 2_592_000],
        self::NOTIFICATIONS_HTTP_TIMEOUT     => ['type' => 'float', 'default' => 10.0, 'secret' => false, 'env_only' => false, 'config' => 'notifications.http_timeout', 'env' => null, 'min' => 1.0, 'max' => 300.0],
        self::NOTIFICATIONS_EMAIL_ENABLED    => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => false, 'config' => 'notifications.email.enabled', 'env' => null],
        self::NOTIFICATIONS_WEBHOOK_ENABLED  => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => false, 'config' => 'notifications.webhook.enabled', 'env' => null],
        self::NOTIFICATIONS_SLACK_ENABLED    => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => false, 'config' => 'notifications.slack.enabled', 'env' => null],
        self::STATUS_PAGE_TITLE              => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => false, 'config' => 'status_page.title', 'env' => null, 'max' => 200],
        self::STATUS_PAGE_SHOW_LATENCY       => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => false, 'config' => 'status_page.show_latency', 'env' => null],
        self::CHECKS_MIN_LATENCY_MS          => ['type' => 'int', 'default' => 0, 'secret' => false, 'env_only' => false, 'config' => 'checks.min_latency_ms', 'env' => null, 'min' => 0, 'max' => 60_000],

        // Env-only: selection of the source itself.
        'runtime_settings.source' => ['type' => 'string', 'default' => 'config', 'secret' => false, 'env_only' => true, 'config' => 'runtime_settings.source', 'env' => null],

        // Env-only: wiring, database and bootstrap (rule 6: compile-time switches, DSNs, needed before the database).
        'enabled'                          => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'enabled', 'env' => null],
        'environments'                     => ['type' => 'list', 'default' => ['prod', 'dev', 'test'], 'secret' => false, 'env_only' => true, 'config' => 'environments', 'env' => null],
        'connection'                       => ['type' => 'string', 'default' => 'default', 'secret' => false, 'env_only' => true, 'config' => 'connection', 'env' => null],
        'doctrine.entity_manager'          => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'doctrine.entity_manager', 'env' => null],
        'doctrine.connection'              => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'doctrine.connection', 'env' => null],
        'doctrine.register_mapping'        => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'doctrine.register_mapping', 'env' => null],
        'doctrine.mapping_type'            => ['type' => 'string', 'default' => 'attribute', 'secret' => false, 'env_only' => true, 'config' => 'doctrine.mapping_type', 'env' => null],
        'doctrine.flush_listener_changes'  => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'doctrine.flush_listener_changes', 'env' => null],
        'doctrine.table_prefix'            => ['type' => 'string', 'default' => '', 'secret' => false, 'env_only' => true, 'config' => 'doctrine.table_prefix', 'env' => null],
        'conflict_response.status'         => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'conflict_response.status', 'env' => null],
        'conflict_response.retry_after'    => ['type' => 'int', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'conflict_response.retry_after', 'env' => null],
        'scheduler.enabled'                => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'scheduler.enabled', 'env' => null],
        'scheduler.mode'                   => ['type' => 'string', 'default' => 'scheduler', 'secret' => false, 'env_only' => true, 'config' => 'scheduler.mode', 'env' => null],
        'scheduler.tick'                   => ['type' => 'string', 'default' => '1 minute', 'secret' => false, 'env_only' => true, 'config' => 'scheduler.tick', 'env' => null],
        'aggregates.periods'               => ['type' => 'list', 'default' => ['hour', 'day', 'month', 'year'], 'secret' => false, 'env_only' => true, 'config' => 'aggregates.periods', 'env' => null],
        'audit.enabled'                    => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'audit.enabled', 'env' => null],
        'audit.actor_resolver'             => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'audit.actor_resolver', 'env' => null],
        'audit.history.enabled'            => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'audit.history.enabled', 'env' => null],
        'multi_tenant.enabled'             => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'multi_tenant.enabled', 'env' => null],
        'multi_tenant.header'              => ['type' => 'string', 'default' => 'X-Uptime-Tenant', 'secret' => false, 'env_only' => true, 'config' => 'multi_tenant.header', 'env' => null],
        'multi_tenant.default_tenant'      => ['type' => 'string', 'default' => 'main', 'secret' => false, 'env_only' => true, 'config' => 'multi_tenant.default_tenant', 'env' => null],
        'multi_tenant.provisioner'         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'multi_tenant.provisioner', 'env' => null],
        'shares.enabled'                   => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'shares.enabled', 'env' => null],
        'shares.policy'                    => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'shares.policy', 'env' => null],
        'search_kit.enabled'               => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'search_kit.enabled', 'env' => null],
        'search_kit.tenant_resolver'       => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'search_kit.tenant_resolver', 'env' => null],
        'limits.provider'                  => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'limits.provider', 'env' => null],
        'push.enabled'                     => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'push.enabled', 'env' => null],
        'push.path'                        => ['type' => 'string', 'default' => '/uptime-push', 'secret' => false, 'env_only' => true, 'config' => 'push.path', 'env' => null],
        'dashboard.enabled'                => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'dashboard.enabled', 'env' => null],
        'dashboard.path'                   => ['type' => 'string', 'default' => '/uptime', 'secret' => false, 'env_only' => true, 'config' => 'dashboard.path', 'env' => null],
        'dashboard.sync'                   => ['type' => 'string', 'default' => 'polling', 'secret' => false, 'env_only' => true, 'config' => 'dashboard.sync', 'env' => null],
        'dashboard.mercure.topic_template' => ['type' => 'string', 'default' => '/uptime/{tenant}', 'secret' => false, 'env_only' => true, 'config' => 'dashboard.mercure.topic_template', 'env' => null],
        'status_page.enabled'              => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'status_page.enabled', 'env' => null],
        'status_page.path'                 => ['type' => 'string', 'default' => '/status', 'secret' => false, 'env_only' => true, 'config' => 'status_page.path', 'env' => null],
        'ui.framework'                     => ['type' => 'string', 'default' => 'tabler', 'secret' => false, 'env_only' => true, 'config' => 'ui.framework', 'env' => null],

        // Env-only: security controls (rule 6) and the probe guards of every outbound check (rule 8).
        'checks.block_private_urls'       => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'checks.block_private_urls', 'env' => 'UPTIME_BLOCK_PRIVATE_URLS'],
        'checks.max_timeout_seconds'      => ['type' => 'float', 'default' => 60.0, 'secret' => false, 'env_only' => true, 'config' => 'checks.max_timeout_seconds', 'env' => null],
        'checks.max_body_bytes'           => ['type' => 'int', 'default' => 1_048_576, 'secret' => false, 'env_only' => true, 'config' => 'checks.max_body_bytes', 'env' => null],
        'checks.max_redirects'            => ['type' => 'int', 'default' => 20, 'secret' => false, 'env_only' => true, 'config' => 'checks.max_redirects', 'env' => null],
        'checks.max_scan_seconds'         => ['type' => 'int', 'default' => 300, 'secret' => false, 'env_only' => true, 'config' => 'checks.max_scan_seconds', 'env' => null],
        'push.max_body_bytes'             => ['type' => 'int', 'default' => 8192, 'secret' => false, 'env_only' => true, 'config' => 'push.max_body_bytes', 'env' => null],
        'push.signature_window_seconds'   => ['type' => 'int', 'default' => 300, 'secret' => false, 'env_only' => true, 'config' => 'push.signature_window_seconds', 'env' => null],
        'push.min_push_seconds'           => ['type' => 'int', 'default' => 10, 'secret' => false, 'env_only' => true, 'config' => 'push.min_push_seconds', 'env' => null],
        'search_kit.max_candidates'       => ['type' => 'int', 'default' => 100, 'secret' => false, 'env_only' => true, 'config' => 'search_kit.max_candidates', 'env' => null],
        'security.allow_unauthenticated'  => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'security.allow_unauthenticated', 'env' => null],
        'security.access_checker'         => ['type' => 'string', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'security.access_checker', 'env' => null],
        'security.denied_tenant_status'   => ['type' => 'int', 'default' => 403, 'secret' => false, 'env_only' => true, 'config' => 'security.denied_tenant_status', 'env' => null],
        'security.access_roles'           => ['type' => 'list', 'default' => ['ROLE_ADMIN'], 'secret' => false, 'env_only' => true, 'config' => 'security.access_roles', 'env' => null],
        'security.roles'                  => ['type' => 'map', 'default' => ['dashboard' => null, 'manage' => null, 'settings' => null], 'secret' => false, 'env_only' => true, 'config' => 'security.roles', 'env' => null],
        'dashboard.roles'                 => ['type' => 'list', 'default' => ['ROLE_ADMIN'], 'secret' => false, 'env_only' => true, 'config' => 'dashboard.roles', 'env' => null],
        'dashboard.mercure.private'       => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'dashboard.mercure.private', 'env' => null],
        'status_page.default_public'      => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'status_page.default_public', 'env' => null],
        'tenants.list_enabled'            => ['type' => 'bool', 'default' => true, 'secret' => false, 'env_only' => true, 'config' => 'tenants.list_enabled', 'env' => null],
        'ui.tabler.skip_cdn'              => ['type' => 'bool', 'default' => false, 'secret' => false, 'env_only' => true, 'config' => 'ui.tabler.skip_cdn', 'env' => null],
        'ui.bootstrap.css_url'            => ['type' => 'url', 'default' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', 'secret' => false, 'env_only' => true, 'config' => 'ui.bootstrap.css_url', 'env' => null],
        'ui.bootstrap.js_url'             => ['type' => 'url', 'default' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', 'secret' => false, 'env_only' => true, 'config' => 'ui.bootstrap.js_url', 'env' => null],
        'ui.tailwind.cdn_script'          => ['type' => 'url', 'default' => 'https://cdn.tailwindcss.com', 'secret' => false, 'env_only' => true, 'config' => 'ui.tailwind.cdn_script', 'env' => null],
        'ui.tailwind.css_url'             => ['type' => 'url', 'default' => null, 'secret' => false, 'env_only' => true, 'config' => 'ui.tailwind.css_url', 'env' => null],
        'notifications.webhook.url'       => ['type' => 'url', 'default' => '', 'secret' => false, 'env_only' => true, 'config' => 'notifications.webhook.url', 'env' => null],
        'notifications.slack.webhook_url' => ['type' => 'url', 'default' => '', 'secret' => true, 'env_only' => true, 'config' => 'notifications.slack.webhook_url', 'env' => null],
        'notifications.email.from'        => ['type' => 'string', 'default' => '', 'secret' => false, 'env_only' => true, 'config' => 'notifications.email.from', 'env' => null],
        'notifications.email.to'          => ['type' => 'list', 'default' => [], 'secret' => false, 'env_only' => true, 'config' => 'notifications.email.to', 'env' => null],
    ];

    /**
     * The declared settings (same as {@see self::SETTINGS}), for a host settings screen or a generic seed.
     *
     * @return array<string, array{type: string, default: array<string, null>|bool|float|int|list<string>|string|null, secret: bool, env_only: bool, config: string, env: string|null, min?: float|int, max?: float|int, fail_closed?: bool}>
     */
    public static function settings(): array
    {
        return self::SETTINGS;
    }

    /**
     * Keys served by {@see UptimeMonitorConfigProviderInterface} (the settings that may come from the database).
     *
     * @return list<string>
     */
    public static function runtimeKeys(): array
    {
        return array_keys(array_filter(self::SETTINGS, static fn (array $s): bool => !$s['env_only']));
    }

    /**
     * Keys that are never read from a database.
     *
     * @return list<string>
     */
    public static function envOnlyKeys(): array
    {
        return array_keys(array_filter(self::SETTINGS, static fn (array $s): bool => $s['env_only']));
    }
}
