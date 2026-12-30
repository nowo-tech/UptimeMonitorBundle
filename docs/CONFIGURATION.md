# Configuration

```yaml
nowo_uptime_monitor:
    enabled: true          # false = pause monitoring (no checks run); UI and data stay available
    # connection: default    # deprecated (1.27.0): use doctrine.connection
    # table_prefix: uptime_   # deprecated (1.5), no effect: use doctrine.table_prefix
    doctrine:
        table_prefix: ''      # prepended to every bundle table/index name; 'app_' => app_uptime_monitor
        entity_manager: null  # 1.26.0+: manager whose mapping config + event manager the bundle's private manager shares (null = the one that maps the entities)
        connection: null      # 1.27.0+: DBAL connection of the bundle tables (null = the connection of the manager that maps the entities)
        register_mapping: true          # 1.27.0+: false = the host maps the bundle entities itself (DDD host)
        mapping_type: attribute         # 1.27.0+: attribute | xml (src/Resources/config/doctrine, same schema)
        flush_listener_changes: true    # 1.27.0+: BC flush of what incident listeners left in the host manager (deprecated; false in 2.0)
    shares:                   # since 1.35: bundle-owned monitor shares (table uptime_monitor_share), off by default
        enabled: false        # literal boolean: maps the share entity and registers MonitorSharesInterface
        policy: null          # service id of your MonitorSharePolicyInterface; null = every share refused
    conflict_response:        # since 1.31 (REQ-RUNTIME-003): answer to a lock conflict, see CONCURRENCY.md
        status: null          # 409 | 503; null = nowo_transaction_doctrine.conflict_response when registered, else 409
        retry_after: null     # Retry-After seconds of CONFLICT_001 when the failure has no hint; null = shared policy, else 1
    checks:
        min_latency_ms: 0   # floor for stored latency (ms); use e.g. 1 for localhost
        block_private_urls: true   # SSRF guard for HTTP/TCP/SSL/ping/DNS monitors; false to monitor private networks.
                                   # As %env(bool:NAME)%: off only for 0, false, no or off; empty or unknown text keeps it on
                                   # (a variable needs nowo_ui_kit.css_framework set, see "Environment variables")
        max_timeout_seconds: 60    # cap of every per-monitor timeout (HTTP/TCP/SSL; ping ≤ 30 s)
        max_body_bytes: 1048576    # HTTP body read only for a keyword, at most this many bytes
        max_redirects: 20          # cap of the per-monitor redirect limit
        max_scan_seconds: 300      # time budget of one due-check scan; 0 = none (left-over monitors run next tick)
        http_client: null          # since 1.46: service id of the HttpClient of HTTP checks; null = the autowired one (see "HTTP client of the checks")
    scheduler:
        enabled: true
        mode: scheduler   # scheduler | cron | messenger
        tick: '1 minute'
        lock: null        # since 1.45: null = off | true = lock.factory | lock factory service id (see "Scheduler lock")
    retention:
        detail_days: 30
        purge_enabled: true
        purge_batch_size: 1000   # rows per DELETE batch (purge-detail, clear-data, purge-monitor-changes); min 1
    audit:                    # since 1.33: audit trail of monitor changes (off by default), see "Monitor change audit"
        enabled: false        # record every monitor create / change / delete and dispatch MonitorChangedEvent after the commit
        actor_resolver: null  # service id of a MonitorChangeActorResolverInterface; null = the security token's user identifier
        history:
            enabled: false    # also store the changes in uptime_monitor_change and show them on the monitor page
            retention_days: 365   # rows older than this are deleted by nowo:uptime:purge-monitor-changes; 0 = keep forever
            display_limit: 50     # latest changes shown on the monitor page (1-500)
    aggregates:
        # keep_forever: true   # deprecated (1.5), no effect: aggregates are always kept
        periods: [hour, day, month, year]
    multi_tenant:
        # enabled: true                # deprecated (1.5), no effect
        # header: X-Uptime-Tenant      # deprecated (1.5), no effect: tenant comes from the URL
        default_tenant: main
        provisioner: null      # since 1.21: service id of a Tenant\MissingTenantProvisionerInterface (creates a missing tenant)
    tenants:
        list_enabled: true
        redirect_when_single: false
    web_ui:                    # UiKit page contract (REQ-UI-003)
        enabled: null          # null = dashboard.enabled (true)
        path_prefix: null      # URL prefix of the admin routes, may hold {tenantSlug}; null = dashboard.path (/uptime)
        # More URL prefixes for the tenant pages, by tenant slug prefix (path_prefix must hold {tenantSlug}).
        # Each copies the tenant routes as <name_prefix><route>; links to a matching slug use the copy.
        tenant_paths: []
        #   - { slug_prefix: 'user-', path: '/uptime/{tenantSlug}', name_prefix: 'personal_', slug_requirement: null }
        strict_tenant_paths: false   # since 1.21: true = a tenant answers only under the path its slug selects (else 404)
        layout_template: null  # null = nowo_ui_kit.layouts.admin; else a layout rendering the UiKit canonical blocks
        templates: {}          # per-page override, e.g. { dashboard: 'uptime/dashboard.html.twig' } (ids: docs/TEMPLATES.md)
        form_themes: ['@NowoUiKitBundle/form/nowo_ui_layout.html.twig']   # [] = only twig.form_themes
        dashboard:             # since 1.12
            view: tree         # tree (live monitor tree) | table (monitors table + paginated latest checks)
            header: tenant     # tenant (name, slug as intro) | monitors ("Monitors": the host shows the tenant)
            actions: [settings, status_page, new_monitor]   # header actions, in this order, each one by access
            new_monitor: header   # since 1.22: header | hidden (never in the header; the host places its own opener)
        settings:              # since 1.13
            sections: [general, appearance, notifications, reverse_proxy, tags, history, backup, about]   # the others: 404
            sections_resolver: null   # since 1.21: service id of a Ui\SettingsSectionsResolverInterface (narrows per tenant)
        monitor_show:          # since 1.21
            charts: bundle     # bundle | host (slots.charts instead of the bundle charts) | none
            slots: { figures: null, charts: null, details: null, history: null, log: null }   # templates in place of a region (history, log: 1.30)
            order: []          # since 1.30: e.g. [figures, history, details, charts, log]; [] = the bundle layout
            log:               # since 1.30: check log options (defaults = the 1.29 log)
                sortable: false            # status / time / latency / code headers sort (query log_sort, log_dir)
                align_numbers: false       # latency and code right-aligned, tabular figures
                time_format: 'Y-m-d H:i:s' # e.g. 'H:i'
                time_title_format: null    # e.g. 'Y-m-d H:i:s' in the time's title
                per_page: null             # null = web_ui.per_page
            header:            # since 1.30
                actions_layout: toolbar    # toolbar | split (UiKit icon buttons, primary, "more" menu)
                status: false              # live status badge next to the title (UiKit page_status)
                icons: {}                  # { edit|pause|resume|delete|push_token|push_revoke: icon name }
                meta: false                # since 1.47: intro "<target> · <type> · every N s · last check X ago"
                status_since: false        # since 1.47: status badge "<status> since 10:42" (stored change time)
                since_time_format: 'H:i'   # since 1.47: the "since" time when the change was today (Twig time zone)
                since_date_format: 'Y-m-d H:i'  # since 1.47: the "since" time when the change was before today
        servers:               # since 1.41: the servers overview of the push (server health) monitors
            enabled: true      # false: the route nowo_uptime_servers does not exist
            path: null         # full URL path (no {tenantSlug}); null = <path_prefix>/tenants/servers (not served when path_prefix holds {tenantSlug})
            route_name: nowo_uptime_servers   # another name is an alias of it
            tenant_resolver: null   # service id of a Search\MonitorSearchTenantsResolverInterface; null = search_kit.tenant_resolver, else the request tenant / multi_tenant.default_tenant
            per_page: null     # null = web_ui.per_page
        per_page: 20           # check log (monitor page) and latest checks (table dashboard) rows per page
        back_links: true       # since 1.14.2: false drops the "← Dashboard" link (the host's own tabs lead back)
    limits:                    # since 1.12: New monitor disabled with the reason, the form refuses beyond them
        provider: null         # service id of a Limits\TenantLimitsInterface (per-tenant limits); null = the values below
        max_monitors: 0        # per tenant, groups not counted; 0 = no limit
        min_interval_seconds: 30
    dashboard:
        # enabled: true        # deprecated (1.11): web_ui.enabled
        # path: /uptime        # deprecated (1.11): web_ui.path_prefix
        sync: polling          # polling | mercure (requires symfony/mercure-bundle)
        poll_interval_ms: 30000
        # tenant_paths: []     # deprecated (1.11): web_ui.tenant_paths
        mercure:
            topic_template: '/uptime/{tenant}'
            private: true
    form:
        hidden_fields: []      # MonitorFormType fields left out (e.g. project, resendNotificationAfterDown)
    status_page:
        enabled: true
        default_public: true   # tenants without a choice in Settings → General; false = status pages are opt-in
        path: /status
        title: null
        show_latency: true
    push:                      # since 1.14: push monitors (server health), see PUSH-MONITORS.md
        enabled: true          # false = the ingest route answers 404
        path: /uptime-push     # POST <path>/{key}: one public route for every tenant; keep it outside the dashboard path
        max_body_bytes: 8192   # 512 – 65536 (413 above)
        signature_window_seconds: 300   # 30 – 3600, accepted clock skew of a signed push
        min_push_seconds: 10   # floor of the per-monitor rate limit (429 + Retry-After)
    notifications:
        enabled: false
        cooldown_seconds: 300
        http_timeout: 10      # webhook/Slack delivery deadline (s): HttpClient timeout + max_duration
    security:
        access_roles: [ROLE_ADMIN]   # general gate (REQ-UI-002)
        # access_checker: App\Security\MyUptimeMonitorAccessChecker
        allow_unauthenticated: false # DEV/DEMO only when true
        denied_tenant_status: 403    # 404 hides tenants the checker refuses (1.23, UM-7)
        roles:                       # null = the deprecated *_roles key (default [ROLE_ADMIN])
            dashboard: [ROLE_ADMIN]   # was security.dashboard_roles (deprecated 1.10)
            manage: [ROLE_ADMIN]      # was security.manage_roles
            settings: [ROLE_ADMIN]    # was security.settings_roles
```

Deprecated since **1.11** (REQ-UI-003 vocabulary, removed in 2.0): `templates.layout` / `templates.layout_template`,
`ui.*`, `dashboard.enabled`, `dashboard.path`, `security.dashboard_roles` / `manage_roles` / `settings_roles` — see
[UPGRADING](UPGRADING.md#configuration-req-ui-003-vocabulary).

### Environment variables

The environment variables named in `UptimeMonitorSettings` (for example `UPTIME_BLOCK_PRIVATE_URLS` for
`checks.block_private_urls`) work as `%env(bool:UPTIME_BLOCK_PRIVATE_URLS)%`, but the application must set
`nowo_ui_kit.css_framework`. Without it, this bundle reads its own configuration early to choose the CSS framework, and Symfony stops
the build with `A dynamic value is not compatible with ...`. `security.allow_unauthenticated` and `shares.enabled` always take a
literal.

### Runtime settings (1.43, REQ-RUNTIME-004)

The env-style settings of the bundle are served by one port, `Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface`
(`current(): UptimeMonitorConfig`). The bundle asks it on every use (each purge, alert, page, form, check), so a value
changed in the database applies to the next use without a cache clear or a worker restart (FrankenPHP worker mode
with `kernel_reset: false` included). The same list is in code: `Nowo\UptimeMonitorBundle\Settings\UptimeMonitorSettings::settings()`
(`runtimeKeys()`, `envOnlyKeys()`), for a host settings screen or a seed.

```yaml
nowo_uptime_monitor:
    runtime_settings:
        source: config   # config (default, the 1.42 behaviour) | instance_settings
```

- `config`: the values below come from this configuration (and the env variables it names). Nothing changes for a
  host that does not opt in.
- `instance_settings`: the `uptime_monitor` section of `nowo-tech/instance-settings-bundle` (^1.25, installed and
  enabled) is layered over this configuration; an empty field uses the configuration. Without the bundle the container
  build fails with a clear message.
- A host can serve the settings from its own store by aliasing `UptimeMonitorConfigProviderInterface` to its service.

Precedence: host alias, else `instance_settings`, else `config`. Per-tenant values stored by the Settings pages (detail
retention of a tenant, status page visibility, ...) still apply over the global value.

Whatever serves the port, the bundle validates every value (rule 9): numbers are clamped to the range in the table,
an invalid value keeps the configured one, and the two data-deleting settings (`retention_detail_days`,
`audit_history_retention_days`) and the purge switch **fail closed**: an invalid value deletes nothing. A retention
configured as null (`retention.detail_days: ~`) is not invalid: it means no global purge, as in 1.42, and the
per-tenant overrides still apply. The configured values are clamped to the same ranges (see
[UPGRADING](UPGRADING.md#to-1430-unreleased-runtime-settings-req-runtime-004)); the keys clamped are logged once, when
the provider is built.

The env-only configuration bounds every provider (host aliases included):

- `notifications_http_timeout` never exceeds the configured `notifications.http_timeout`;
- `limits_min_interval_seconds` and `notifications_cooldown_seconds` never drop below the configured ones;
- `limits_max_monitors` never exceeds a configured quota above 0 (a stored 0, "no limit", cannot lift it);
- `audit_history_retention_days` is never shorter than the configured one (a stored 0, keep forever, is allowed; a
  configured 0 keeps forever whatever is stored).

A store can make outbound requests shorter and less frequent, quotas tighter and the history longer, never the
reverse. Rejected keys are logged (once per distinct set of keys per process), never their values.

**Env-only** settings are never read from a database (rule 6): security controls (the SSRF switch, the probe caps
`checks.max_*`, the push ingest limits, roles, `security.*`, `status_page.default_public`, the browser asset URLs of
`ui.*`), outbound targets and recipients (`notifications.webhook.url`, `notifications.slack.webhook_url`,
`notifications.email.from` / `to`, rule 8), wiring (routes, mappings, services, scheduler, Mercure) and the database
connection. See [SECURITY](SECURITY.md#runtime-settings-and-env-only-controls-143). Layout and template keys
(`web_ui.*`, `templates.*`, `form.*`, `tenants.*` routes) are structural configuration, not env-style settings.

Key = Instance Settings field name (section `uptime_monitor`) for runtime settings, configuration path for env-only
ones.

| Key | Type | Default | Secret | Env-only | Configuration path |
|-----|------|---------|--------|----------|--------------------|
| `retention_detail_days` | int (0..36500) | `30` | no | no | `retention.detail_days` |
| `retention_purge_enabled` | bool | `true` | no | no | `retention.purge_enabled` |
| `retention_purge_batch_size` | int (1..100000) | `1000` | no | no | `retention.purge_batch_size` |
| `audit_history_retention_days` | int (0..36500) | `365` | no | no | `audit.history.retention_days` |
| `audit_history_display_limit` | int (1..500) | `50` | no | no | `audit.history.display_limit` |
| `limits_max_monitors` | int (0..1000000) | `0` | no | no | `limits.max_monitors` |
| `limits_min_interval_seconds` | int (1..604800) | `30` | no | no | `limits.min_interval_seconds` |
| `dashboard_poll_interval_ms` | int (1000..3600000) | `30000` | no | no | `dashboard.poll_interval_ms` |
| `notifications_enabled` | bool | `false` | no | no | `notifications.enabled` |
| `notifications_cooldown_seconds` | int (0..2592000) | `300` | no | no | `notifications.cooldown_seconds` |
| `notifications_http_timeout` | float (1..300) | `10.0` | no | no | `notifications.http_timeout` |
| `notifications_email_enabled` | bool | `false` | no | no | `notifications.email.enabled` |
| `notifications_webhook_enabled` | bool | `false` | no | no | `notifications.webhook.enabled` |
| `notifications_slack_enabled` | bool | `false` | no | no | `notifications.slack.enabled` |
| `status_page_title` | string (max 200 chars) | `null` | no | no | `status_page.title` |
| `status_page_show_latency` | bool | `true` | no | no | `status_page.show_latency` |
| `checks_min_latency_ms` | int (0..60000) | `0` | no | no | `checks.min_latency_ms` |
| `runtime_settings.source` | string | `config` | no | yes | `runtime_settings.source` |
| `enabled` | bool | `true` | no | yes | `enabled` |
| `environments` | list | `[]` | no | yes | `environments` |
| `connection` | string | `null` | no | yes | `connection` |
| `doctrine.entity_manager` | string | `null` | no | yes | `doctrine.entity_manager` |
| `doctrine.connection` | string | `null` | no | yes | `doctrine.connection` |
| `doctrine.register_mapping` | bool | `true` | no | yes | `doctrine.register_mapping` |
| `doctrine.mapping_type` | string | `attribute` | no | yes | `doctrine.mapping_type` |
| `doctrine.flush_listener_changes` | bool | `false` | no | yes | `doctrine.flush_listener_changes` |
| `doctrine.table_prefix` | string | `''` | no | yes | `doctrine.table_prefix` |
| `conflict_response.status` | int | `503` | no | yes | `conflict_response.status` |
| `conflict_response.retry_after` | int | `1` | no | yes | `conflict_response.retry_after` |
| `scheduler.enabled` | bool | `true` | no | yes | `scheduler.enabled` |
| `scheduler.mode` | string | `messenger` | no | yes | `scheduler.mode` |
| `scheduler.tick` | string | `30 seconds` | no | yes | `scheduler.tick` |
| `aggregates.periods` | list | `["hour","day","month","year"]` | no | yes | `aggregates.periods` |
| `audit.enabled` | bool | `false` | no | yes | `audit.enabled` |
| `audit.actor_resolver` | string | `null` | no | yes | `audit.actor_resolver` |
| `audit.history.enabled` | bool | `false` | no | yes | `audit.history.enabled` |
| `multi_tenant.enabled` | bool | `false` | no | yes | `multi_tenant.enabled` |
| `multi_tenant.header` | string | `X-Uptime-Tenant` | no | yes | `multi_tenant.header` |
| `multi_tenant.default_tenant` | string | `main` | no | yes | `multi_tenant.default_tenant` |
| `multi_tenant.provisioner` | string | `null` | no | yes | `multi_tenant.provisioner` |
| `shares.enabled` | bool | `false` | no | yes | `shares.enabled` |
| `shares.policy` | string | `null` | no | yes | `shares.policy` |
| `search_kit.enabled` | bool | `true` | no | yes | `search_kit.enabled` |
| `search_kit.tenant_resolver` | string | `null` | no | yes | `search_kit.tenant_resolver` |
| `limits.provider` | string | `null` | no | yes | `limits.provider` |
| `push.enabled` | bool | `true` | no | yes | `push.enabled` |
| `push.path` | string | `/uptime-push` | no | yes | `push.path` |
| `dashboard.enabled` | bool | `true` | no | yes | `dashboard.enabled` |
| `dashboard.path` | string | `/uptime` | no | yes | `dashboard.path` |
| `dashboard.sync` | string | `polling` | no | yes | `dashboard.sync` |
| `dashboard.mercure.topic_template` | string | `/uptime/{tenant}` | no | yes | `dashboard.mercure.topic_template` |
| `status_page.enabled` | bool | `true` | no | yes | `status_page.enabled` |
| `status_page.path` | string | `/status` | no | yes | `status_page.path` |
| `ui.framework` | string | `tabler` | no | yes | `ui.framework` |
| `checks.block_private_urls` | bool | `true` | no | yes | `checks.block_private_urls` |
| `checks.max_timeout_seconds` | float | `60.0` | no | yes | `checks.max_timeout_seconds` |
| `checks.max_body_bytes` | int | `1048576` | no | yes | `checks.max_body_bytes` |
| `checks.max_redirects` | int | `20` | no | yes | `checks.max_redirects` |
| `checks.max_scan_seconds` | int | `300` | no | yes | `checks.max_scan_seconds` |
| `push.max_body_bytes` | int | `8192` | no | yes | `push.max_body_bytes` |
| `push.signature_window_seconds` | int | `300` | no | yes | `push.signature_window_seconds` |
| `push.min_push_seconds` | int | `10` | no | yes | `push.min_push_seconds` |
| `search_kit.max_candidates` | int | `100` | no | yes | `search_kit.max_candidates` |
| `security.allow_unauthenticated` | bool | `false` | no | yes | `security.allow_unauthenticated` |
| `security.access_checker` | string | `null` | no | yes | `security.access_checker` |
| `security.denied_tenant_status` | int | `404` | no | yes | `security.denied_tenant_status` |
| `security.access_roles` | list | `[]` | no | yes | `security.access_roles` |
| `security.roles` | map | `[]` | no | yes | `security.roles` |
| `dashboard.roles` | list | `[]` | no | yes | `dashboard.roles` |
| `dashboard.mercure.private` | bool | `true` | no | yes | `dashboard.mercure.private` |
| `status_page.default_public` | bool | `true` | no | yes | `status_page.default_public` |
| `tenants.list_enabled` | bool | `true` | no | yes | `tenants.list_enabled` |
| `ui.tabler.skip_cdn` | bool | `false` | no | yes | `ui.tabler.skip_cdn` |
| `ui.bootstrap.css_url` | url | `null` | no | yes | `ui.bootstrap.css_url` |
| `ui.bootstrap.js_url` | url | `null` | no | yes | `ui.bootstrap.js_url` |
| `ui.tailwind.cdn_script` | url | `null` | no | yes | `ui.tailwind.cdn_script` |
| `ui.tailwind.css_url` | url | `null` | no | yes | `ui.tailwind.css_url` |
| `notifications.webhook.url` | url | `''` | no | yes | `notifications.webhook.url` |
| `notifications.slack.webhook_url` | url | `''` | yes | yes | `notifications.slack.webhook_url` |
| `notifications.email.from` | string | `''` | no | yes | `notifications.email.from` |
| `notifications.email.to` | list | `[]` | no | yes | `notifications.email.to` |

### SearchKit (1.32)

| Key | Default | Meaning |
|-----|---------|---------|
| `search_kit.enabled` | `true` | `false`: the group `uptime_monitors` is not registered. It needs `nowo-tech/search-kit-bundle` ^1.9 and `web_ui.enabled`. |
| `search_kit.tenant_resolver` | `null` | Service id of a `Nowo\UptimeMonitorBundle\Search\MonitorSearchTenantsResolverInterface` (1.34: the viewer's tenant slugs, searched together; an empty list: no results) or of a 1.32 `MonitorSearchTenantResolverInterface` (one slug, or `null`). `null` = request `tenantSlug`, else `multi_tenant.default_tenant`. |
| `search_kit.max_candidates` | `100` | Monitors read and access-checked per search (1-1000). |

SearchKit needs PHP 8.3 or later. Multi-tenant hosts must set `search_kit.tenant_resolver`; results are ordered by name. Since 1.34 the search permission is its own check (`SearchAwareUptimeMonitorAccessCheckerInterface::canSearch()` or a `MonitorSearchAccessEvent` listener; denied without either), no longer `canAccessDashboard()`. See [USAGE](USAGE.md#searchkit-monitors-132).

### Monitor change audit (1.33)

| Key | Default | Meaning |
|-----|---------|---------|
| `audit.enabled` | `false` | Records every monitor create, change and delete, whatever the write path, and dispatches `MonitorChangedEvent` after the commit. |
| `audit.actor_resolver` | `null` | Service id of a `Nowo\UptimeMonitorBundle\Audit\MonitorChangeActorResolverInterface`: the identifier recorded as the actor. `null` = the user identifier of the security token (null in console commands). |
| `audit.history.enabled` | `false` | Also writes each change to the table `uptime_monitor_change` (same transaction) and shows the latest ones on the monitor page. Needs `audit.enabled` and the table (see [UPGRADING](UPGRADING.md#to-1330)). |
| `audit.history.retention_days` | `365` | `nowo:uptime:purge-monitor-changes` deletes older rows; `0` keeps them forever. |
| `audit.history.display_limit` | `50` | Latest changes listed on the monitor page (1-500). |

What is and is not recorded: [SECURITY](SECURITY.md#monitor-change-audit-133). How to use it: [USAGE](USAGE.md#monitor-change-audit-133).

### Monitor shares (1.35)

| Key | Default | Meaning |
|-----|---------|---------|
| `shares.enabled` | `false` | Maps `Nowo\UptimeMonitorBundle\Share\Entity\MonitorShare` (table `uptime_monitor_share`) and registers `MonitorSharesInterface`. Off: no mapping, no table, no service. A literal boolean (no env placeholder). Create the table first (see [UPGRADING](UPGRADING.md#to-1350)). |
| `shares.policy` | `null` | Service id of a `Nowo\UptimeMonitorBundle\Share\MonitorSharePolicyInterface`: who a monitor may be shared with. `null` = `DenyAllMonitorSharePolicy`, every share is refused. |

**Turning shares off again** unmaps the entity: `doctrine:schema:update` and `doctrine:migrations:diff` then see
`uptime_monitor_share` as a table nobody maps and **drop it with every share in it**. Keep `shares.enabled: true` while
the data matters; otherwise export it first, or exclude the table from the diff (Doctrine `schema_filter`) and drop it
yourself later. `nowo:uptime:sync-schema` never drops tables.

A database whose `user_identifier` column lacks the binary NO PAD collation (created by hand, or by a tool that skipped
the bundle's listener) compares identifiers that differ only in case, accents or trailing spaces as equal. The unique
key then refuses the second one, and `create()` throws `MonitorShareRefusedException` with the reason
`identifier_collision` instead of a conflict that no retry can clear. Fix the column with the `ALTER` of UPGRADING.

How to use it: [USAGE](USAGE.md#cross-tenant-reads-and-ports-135).

### Check limits (SEC-004)

Monitor managers choose each monitor's timeout, redirects and target; the `checks.max_*` caps keep one monitor from
stalling (tarpit) or exhausting memory in the scan every tenant shares:

| Key | Default | Effect |
|-----|---------|--------|
| `checks.max_timeout_seconds` | `60` | Every HTTP / TCP / SSL timeout is clamped to `[1, max]`; the monitor form refuses larger values. Ping stays capped at 30 s. |
| `checks.max_body_bytes` | `1048576` | HTTP checks never buffer a body they do not need: it is read only for a keyword check and only up to this size (the transfer is cancelled after). |
| `checks.max_redirects` | `20` | Upper bound of the per-monitor redirect limit. |
| `checks.max_scan_seconds` | `300` | Time budget of one scan; when spent, the remaining monitors stay due and run first on the next tick. `0` disables it. |

A check whose runner throws is stored as `unknown` (`Check failed (<exception class>)`) and rescheduled; a monitor whose
execution fails (e.g. the database write) is logged and skipped, the scan goes on. Check messages (≤ 2000 characters)
and metadata (strings ≤ 1000 characters, ≤ 50 entries per list, ≤ 4 levels) are scrubbed to valid UTF-8 before they are
stored. If a flush still closes the entity manager, the scan resets it through the Doctrine registry, reschedules the
failing monitor (`next_check_at` = now + interval) and continues with the remaining monitors.

### HTTP client of the checks (1.46)

By default the HTTP / HTTPS checks use the autowired `HttpClientInterface`: the framework `http_client` when the host
has one, else a plain client. `checks.http_client` takes a service id (with or without `@`) instead, for example a
scoped client or one decorated to count outbound calls, so a host does not have to redefine the runner service:

```yaml
framework:
    http_client:
        scoped_clients:
            uptime.http_client:
                scope: '.*'            # every monitored URL; no base_uri, no default headers, no proxy

nowo_uptime_monitor:
    checks:
        http_client: uptime.http_client
```

The host client cannot loosen the checks:

- with `checks.block_private_urls: true` the SSRF guard still wraps it: every target, redirect hop and connected IP
  is validated (DNS rebinding), and a blocked target never reaches the client;
- every request sets its own `timeout` and `max_duration` (capped by `checks.max_timeout_seconds`), `max_redirects`
  (capped by `checks.max_redirects`) and `verify_peer` / `verify_host` (`true` unless the monitor itself has
  `ignore_tls`); the body is read only for a keyword, at most `checks.max_body_bytes`.

Everything else the client sets by default **does apply to the tenants' monitored URLs**, which are chosen by
monitor managers: default `headers`, `auth_bearer` / `auth_basic` (sent to every monitored host), `proxy` /
`no_proxy` (a monitor's own proxy still wins), `bindto`, `base_uri` (a relative monitor URL would resolve against
it). Give the client none of these unless every monitored host may receive them.

Whichever client runs the checks, the default framework `http_client` included:

- **No secrets in logs or traces.** Checks send the monitor's headers and basic-auth credentials (`Authorization`),
  URLs may hold tokens in their query and the body is the monitor's own. A decorator or logger on that client must
  never record request headers, URL queries or request / response bodies; record the host, method, status and
  duration only.
- **No `retry_failed`.** A check may use `POST`, `PUT` or `DELETE` with a body: a retried request repeats it on the
  monitored service. The bundle already retries a failed check on its own schedule (`retry` settings).
- **Mind the profiler and the HttpClient logger.** The framework client (the default, or a scoped client of it) is
  traced by the profiler (debug), which shows the headers of a check, including the basic-auth header. Its
  HttpClient logger writes each request URL, query included, as `Request: "GET <url>"` at `info` level, in production
  too: a token in a monitor URL can reach the production logs. Keep tokens out of monitor URLs, or set a dedicated
  `checks.http_client` without the logger. Never enable the profiler in production.

The value is read when the container is built (env-only). TCP and SSL checks open their own sockets, not HTTP
requests: count them with `Event\CheckConnectionEvent` (`UptimeEvents::CHECK_CONNECTION`, see
[USAGE](USAGE.md#host-integration-tenants-access-events)).

### Monitor page header meta and status since (1.47)

Both off by default (the 1.46 page). They fill the bundle's own monitor page header and status badge, so a host turns
them on in configuration and overrides no template:

```yaml
nowo_uptime_monitor:
    web_ui:
        monitor_show:
            header:
                status: true          # the badge next to the title (1.30); without it the badge stays in the details card
                meta: true
                status_since: true
```

- **`meta`**: the header intro (the subtitle under the name) becomes the translated line `<target> · <type> · every N s
  · last check X ago` (masked target, the type label of the form, "not checked yet" before the first check). The
  "X ago" is computed when the page loads and does not tick; the check history card keeps the live last check time.
- **`status_since`**: the status badge reads `<status> since <time>`. It uses `since_time_format` (`H:i`) when the
  change happened today, else `since_date_format` (`Y-m-d H:i`). "Today" is judged in the Twig date time zone
  (`twig.date.timezone`, else PHP's default), the zone of every other time on the page, and the full change time is in
  the badge `title`. The time is `uptime_monitor.status_changed_at`, stored by the check that changed the status
  (no event scan per page). It is shown only while the stored status is the status of the latest check, so monitors
  without a stored change (1.46 data before `nowo:uptime:backfill-status-since`, or cleared data) show the plain badge.
- The live script keeps the "since" while the change time stays the same. After a change seen live it writes the
  translated "since %time%" (`H:i`) or, on another day than the page's render date, "since %date%" (`Y-m-d H:i`), in
  the page's zone, and a null `status_since` clears it. The badge carries the templates, the render date and the zone
  whenever the option is on, also without a stored change (see the time zone caveat in
  [UPGRADING](UPGRADING.md#to-1470)).

Concurrency: see [CONCURRENCY](CONCURRENCY.md#write-paths) (status transition and backfill rows).

### Embedding the pages in a host (1.12)

A host that shows the bundle pages inside its own navigation (tabs, its own settings and status pages):

- `web_ui.dashboard.view: table`, `header: monitors` and `actions: [new_monitor]` — a monitors table under the host's
  title, without the bundle's Settings / Status page buttons;
- a tenant-aware access checker (`TenantAwareUptimeMonitorAccessCheckerInterface`): users without
  `canManageTenantMonitors()` see the pages without New monitor, Edit, Pause or Delete;
- `limits.provider`: a `Nowo\UptimeMonitorBundle\Limits\TenantLimitsInterface` service with the host's plans or
  instance settings;
- listeners of `Event\UptimePageEvent` (header actions, sections before / after the dashboard or a monitor page) and
  `Event\StatusPageMonitorsEvent` (the monitors of a public status page) instead of template overrides.

### New monitor outside the header (1.22)

`web_ui.dashboard.new_monitor: hidden` keeps New monitor out of the dashboard header, also when it is disabled at the
monitor limit (default `header`: today's button). The empty-state button stays. The host places its own opener:

- any element with `data-uptime-open="new-monitor"` (a page actions menu item, a button) opens the monitor form
  dialog on the dashboard (`uptime-dashboard.js`): the dialog carries the New monitor URL and title
  (`data-uptime-new-monitor-url` / `-title`) only while the user may add a monitor; otherwise the opener does nothing
  (a link is followed). A disabled opener (`disabled` / `aria-disabled="true"`) is ignored;
- the dashboard template variable `uptime_new_monitor` (`Nowo\UptimeMonitorBundle\Ui\NewMonitorState`, also visible
  to the host layout's blocks; `null` when the user may not manage the tenant's monitors): `url`, `label`,
  `disabled()` and `reason` — UiKit labels, so `{{ uptime_new_monitor.reason|nowo_ui_trans }}` prints "You can add up
  to N monitors" for a disabled item or notice.

```twig
{% set _new = uptime_new_monitor ?? null %}
{% if _new %}
    <button type="button" data-uptime-open="new-monitor"{% if _new.disabled() %} aria-disabled="true" title="{{ _new.reason|nowo_ui_trans }}"{% endif %}>{{ _new.label|nowo_ui_trans }}</button>
{% endif %}
```

### Host hooks (1.21)

Everything below is off by default; each replaces a host listener or template override.

| Need | Option / hook | Contract |
| --- | --- | --- |
| Monitor page regions | `web_ui.monitor_show.charts: bundle\|host\|none`, `web_ui.monitor_show.slots.{figures,charts,details}` | A slot is a template rendered with the page variables (`monitor`, `latest`, `detail`, `chart_series_json`, `api_history_url`, …) in place of the bundle region. `charts: host` draws no bundle chart and renders `slots.charts`; `none` renders no chart. The regions are also the blocks `monitor_details`, `monitor_figures`, `monitor_charts`. Slot templates are configuration (trusted); they must escape what they print. `monitor` is the raw entity, with the unmasked `target` and `config`, the push key and the parent group, and on the push-token response `push_secret` is in the context too: print `monitor_safe.target` and `monitor_safe.config` (masked with `SecretRedactor`; `monitor_safe.config` still holds `auth_username`, so leave that key out for such users), and never print the rest to a user who may only read shared monitors. |
| Monitor page layout (1.30) | `web_ui.monitor_show.order`, `slots.{history,log}`, `log.{sortable,align_numbers,time_format,time_title_format,per_page}`, `header.{actions_layout,status,icons}` (1.47: `header.{meta,status_since,since_time_format,since_date_format}`, see [Monitor page header meta and status since](#monitor-page-header-meta-and-status-since-147)); event `MonitorShowLiveUpdatesEvent` | Everything off by default: the page is then byte for byte the 1.29 one. `order` lists the regions (`details`, `children`, `push`, `history`, `figures`, `charts`, `log`, each once) rendered in that order inside the live-updates root; the regions left out follow in the bundle order, and `details` moves into the root only when listed. `log.sortable` sorts the recent check log (last 100 checks) server-side (query `log_sort` = status\|time\|latency\|code, `log_dir` = asc\|desc; the pager keeps them). `header.icons` turns the bundle actions it names into UiKit icon buttons (icon names: letters, digits, `:_./-`). `MonitorShowLiveUpdatesEvent` (one per request): `setApiHistoryUrl(null)` renders no `data-api-history` (no polling); `setRootAttribute()` accepts `data-*`, `aria-*`, `role`, `title`, `lang`, `dir`, `class` (appended), never `on*`, `style` or the bundle's own root attributes; values are escaped. See [USAGE.md](USAGE.md#monitor-page-by-configuration-130). |
| Host quota on create / resume | listener of `Event\UptimeEvents::MONITOR_QUOTA_CHECK` (`Event\MonitorQuotaCheckEvent`) | See [Host quota check](#host-quota-check). `limits.provider` still applies. |
| Create tenants on demand | `multi_tenant.provisioner` → `Tenant\MissingTenantProvisionerInterface::provision(string $tenantSlug): ?Tenant` | Called on kernel.controller (priority -8, after the access check) for the admin pages and the tenant APIs when the slug has no tenant; return the flushed tenant of that slug, or null → 404. A slug outside `TenantFormType::SLUG_PATTERN` answers 404 first. Only safe requests provision: a POST never does (its CSRF token is checked later, by the controller) and meets the missing tenant's 404, so the first visit must be a GET. It runs for **every user the checker lets read**, read-only users included: with a checker that ignores the slug, decide in the provisioner who may create what and return null otherwise. Never for the status page or the push endpoint. With `security.allow_unauthenticated: true` there is no access check before it: the provisioner decides alone. |
| Monitor-level read access | access checker implementing `Security\MonitorAwareUptimeMonitorAccessCheckerInterface::canViewMonitor(object $user, Monitor $monitor): bool` | Decides the monitor page and its history / aggregates APIs (404 when false, unknown or of another tenant). Tenant-wide reads (dashboard rows included, summary, status API) and every mutation keep `canAccessTenant()` / `canManageTenantMonitors()`: the dashboard is **not** filtered per monitor, so return `canAccessTenant()` false for users who may only read shared monitors, or they see the whole tenant. Those users then get 403 on the tenant-wide routes (404 with `security.denied_tenant_status: 404`, 1.23), and on the monitor page only the group children `canViewMonitor()` allows, with no parent group name and no push ingest URL. A group's own roll-up still counts all its children (`1/2 child monitor(s) up`). |
| Settings per tenant | `web_ui.settings.sections_resolver` → `Ui\SettingsSectionsResolverInterface::sections(string $tenantSlug): list<string>` | Narrows `web_ui.settings.sections` for that tenant (404 for the rest; with none, no Settings action or tab). |
| One path per tenant kind | `web_ui.strict_tenant_paths: true` | A slug that starts with a `tenant_paths` `slug_prefix` answers only under that copy, any other slug only under `path_prefix`; anything else is 404 (e.g. `/projects/user-…/uptime`). **Admin routes only:** the public status page (`/status/{slug}`) and the tenant APIs (`/api/uptime/{slug}/…`) have one path and are not covered; they keep their own checks (`status_page`, the access checker). |

#### Host quota check

`MONITOR_QUOTA_CHECK` fires inside the tenant row lock, before anything is written, on every write of the admin UI or a backup import that may count against a host quota:

| Write | `action` | `type` | `monitor` | `previousType` |
| --- | --- | --- | --- | --- |
| New monitor (form) or new backup row | `create` | its type | null | null |
| Edit or backup overwrite that changes the type (group into check, `https` into `push`, any other change) | `create` | the new type | the monitor, not changed yet | the old type |
| Edit or backup overwrite that unchecks `paused` | `resume` | the type it will have | the monitor, not changed yet | null |
| Pause action on a paused monitor | `resume` | its type | the monitor | null |

One edit that does both dispatches `create`, then `resume`; the first denial stops. Groups fire too: the listener decides what it counts, and a listener that counts two types alike should ignore a `create` whose `type` and `previousType` count the same. To charge a per-type limit, read `type`. Pausing, and an edit that changes neither, fire nothing. `nowo:uptime:apply-monitors` does not fire it (an operator command with its own `limits` check).

`deny($reason)` refuses the write: the monitor form shows the reason (dialog: 422), the pause action flashes it as `error`, an import skips the row and counts it as `quota_denied` (first reason in `quota_denied_reason`, shown in a `warning` flash) and goes on with the other rows. Each written row is flushed before the next check, so a listener that counts monitors sees it.

**Call `deny()`; do not throw.** A listener that throws also refuses the write, but the exception crosses the transaction and closes the EntityManager for the rest of the request (and for the next one in worker mode, unless the host resets it). An import turns it into a generic failure with nothing written.

The lock is per tenant: a host limit spanning several tenants is not serialised by it.

### Public status page

`/status/{tenant}` is public for a tenant when its *Settings → General → Public status page* is **public**, or **default**
and `status_page.default_public` is `true` (the 1.x behaviour, default). **private** — or a disabled or unknown tenant —
answers the same 404. Set `default_public: false` to make status pages opt-in per tenant.

### Push monitors

`POST <push.path>/{key}` (route `nowo_uptime_push`, default `/uptime-push/{key}`) is the ingest of push monitors
(since 1.14). It is **public**: no session or CSRF, the per-monitor bearer token (optionally plus an HMAC signature) is
the credential, and every refusal before authentication is the same 401. It exists only where the host imports the
bundle `routes.yaml`; `push.enabled: false` makes it answer 404. A host with a firewall on every URL lets it through
anonymously and rate-limits it at the reverse proxy:

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/uptime-push/, roles: PUBLIC_ACCESS }
```

Token, signature, payload, thresholds and the agent: [PUSH-MONITORS.md](PUSH-MONITORS.md). Threat model:
[SECURITY.md](SECURITY.md#threat-model-and-mitigations).

### Form Kit profile

The admin forms (monitor, tenant, tag, settings, backup import, search, CSRF-only actions) are FormKit Types:
`AbstractUptimeFormType` carries `#[FormKitConfig('uptime_monitor')]` + `FormOptionsTrait` (REQ-TWIG-005 rule 11).
When NowoFormKitBundle is registered, the extension prepends `nowo_form_kit.profiles.uptime_monitor` **unless the host
defines that profile**, and `nowo_form_kit.css_framework: bootstrap` unless the host sets `css_framework`:

```yaml
# seeded by the bundle (do not copy it unless you change it)
nowo_form_kit:
    profiles:
        uptime_monitor:
            alias: uptime_monitor
            translation_domain: NowoUptimeMonitorBundle
            convention_requires_translation: true   # convention label / placeholder / help keys only when translated
            defaults:
                attr: []       # no framework classes: the UiKit form theme (web_ui.form_themes) styles the fields
                row_attr: []
```

To theme the forms, define the profile in the host (`config/packages/nowo_form_kit.yaml`); the host profile replaces
the seeded one as a whole (the bundle then prepends nothing for it), so keep `translation_domain: NowoUptimeMonitorBundle`:

```yaml
nowo_form_kit:
    profiles:
        uptime_monitor:
            alias: uptime_monitor
            translation_domain: NowoUptimeMonitorBundle
            defaults:
                attr: { class: 'form-control' }
                row_attr: { class: 'mb-3' }
```

Prefer `nowo_ui_kit.theme.classes` (`input`, `form_row`, …) for classes shared by every Nowo bundle. Without
NowoFormKitBundle in the kernel nothing is prepended. Before 1.11 the seeded profile added Bootstrap classes: see
[UPGRADING](UPGRADING.md#formkit-profile).

### Scheduler lock (1.45)

`scheduler.lock` (default `null` = off, nothing changes) makes several pods or processes safe to run side by side:

| Value | Effect |
|---|---|
| `null` / `false` | No lock (1.44 behaviour). |
| `true` | Uses the `lock.factory` service of FrameworkBundle (`framework.lock`). |
| `'app.lock.factory'` | Uses that `Symfony\Component\Lock\LockFactory` service. |

When set:

- the `uptime_monitor` Scheduler schedule calls `->lock(...)` with a lock keyed `nowo_uptime_monitor.schedule`: two
  scheduler processes never dispatch the same tick twice (the process that holds the lock dispatches; the others wait);
- every due-check scan (`nowo:uptime:run-due-checks` and `RunDueChecksMessage`) takes a non-blocking lock keyed
  `nowo_uptime_monitor.run_due_checks`; a scan that finds it held is skipped with an `info` log line.

Lock lifetimes: the scan lock lives `checks.max_scan_seconds + checks.max_timeout_seconds + 30` s (900 s when the budget
is 0) and is refreshed before each monitor once less than half of it is left; a failing release is logged and never hides
the scan's own error. The schedule lock lives `max(300, max_scan_seconds + max_timeout_seconds + 60)` s. After a hard crash
of the scheduler process another one takes over after about the tick interval plus the schedule lock's lifetime.

Requires `symfony/lock`. Across pods, back the factory with a shared store (Redis, PostgreSQL); a local `flock` or
in-memory store only serialises one machine. The code keeps no state between calls (FrankenPHP worker mode safe).

```yaml
framework:
    lock: '%env(REDIS_URL)%'

nowo_uptime_monitor:
    scheduler:
        lock: true
```

### Monitoring switch and deprecated keys

`enabled: false` pauses monitoring: the Scheduler provides no recurring message, and `nowo:uptime:run-due-checks` / `RunDueChecksMessage` execute nothing (cron and Messenger modes included). Dashboards, the status page and stored data keep working. Use it per environment, e.g. `when@test: { nowo_uptime_monitor: { enabled: false } }`.

These keys were never read by the bundle. Since **1.5** setting them triggers a deprecation; they will be removed in the next major:

| Key | Replacement |
|-----|-------------|
| `environments` | `enabled` per environment, or register the bundle only where needed in `config/bundles.php` |
| `connection` (since 1.27.0) | `doctrine.connection`. The old key only chose the manager of `nowo:uptime:sync-schema` when it was not `default`; it still does until 2.0 |
| `table_prefix` | `doctrine.table_prefix` — prepended to the `uptime_*` names (see [Doctrine table prefix](#doctrine-table-prefix)) |
| `aggregates.keep_forever` | none — aggregates are always kept; remove them with `nowo:uptime:clear-data` |
| `multi_tenant.enabled` | none — tenants are resolved from the URL slug; for single-tenant apps use `tenants.list_enabled` / `tenants.redirect_when_single` |
| `multi_tenant.header` | none — tenants are resolved from the URL slug, not a header |
| `dashboard.prefix` | `dashboard.path` (URL prefix of every admin route) |
| `dashboard.roles` | `security.dashboard_roles` |

### Doctrine table prefix

`doctrine.table_prefix` (REQ-ORM-002) namespaces every bundle-owned table so several applications or bundles can share
one database. It is prepended by a Doctrine `loadClassMetadata` listener (`Nowo\UptimeMonitorBundle\Doctrine\TablePrefixListener`)
that only touches the bundle entities (`Nowo\UptimeMonitorBundle\Entity\*`). Index and unique-constraint names get
the same prefix (PostgreSQL index names are schema-wide). Allowed characters: letters, digits and `_`.

| `doctrine.table_prefix` | Tables | Example index |
|-------------------------|--------|---------------|
| `''` (default) | `uptime_tenant`, `uptime_monitor`, `uptime_check_result`, `uptime_check_aggregate`, `uptime_incident`, `uptime_tag` | `idx_uptime_monitor_next_tenant` |
| `'app_'` | `app_uptime_tenant`, `app_uptime_monitor`, `app_uptime_check_result`, `app_uptime_check_aggregate`, `app_uptime_incident`, `app_uptime_tag` | `app_idx_uptime_monitor_next_tenant` |

```yaml
nowo_uptime_monitor:
    doctrine:
        table_prefix: 'app_'
```

`nowo:uptime:sync-schema` and `doctrine:schema:update` / Doctrine Migrations read the same metadata, so they create the
prefixed names. Changing the prefix on an existing database does **not** rename tables: rename them yourself (or
migrate the data) before deploying the new prefix — see [UPGRADING.md](UPGRADING.md). The effective value is exposed as
the `nowo_uptime_monitor.doctrine.table_prefix` container parameter. The legacy root `table_prefix` key stays
deprecated and ignored.

### Timeouts (FrankenPHP-safe, REQ-RUNTIME-001)

Monitor checks are the only blocking outbound I/O of the bundle, and they never run inside a web request: they run in
the CLI / worker processes (`nowo:uptime:run-due-checks`, `messenger:consume scheduler_uptime_monitor`). Dashboards,
JSON APIs and the status page only read the database. Every outbound call has an explicit deadline:

| Blocking call | Deadline | Configured by |
|---------------|----------|---------------|
| HTTP/HTTPS check (Symfony HttpClient) | `timeout` (idle) = monitor timeout; `max_duration` (total) = monitor timeout + 2 s | Monitor form **Timeout** (`config.request_timeout_seconds` / `config.timeout`, min 1 s; 48 s preset in the form, 10 s when unset), clamped to `checks.max_timeout_seconds` |
| HTTPS certificate-expiry probe (`check_cert_expiry`) | none of its own: reads the certificate chain of the HTTP check connection | — |
| TCP check (`stream_socket_client`) | connect timeout | monitor `config.timeout` (default 10 s), clamped to `checks.max_timeout_seconds` |
| SSL check (`ssl://` connect + handshake) | connect/handshake timeout | monitor `config.timeout` (default 10 s), clamped to `checks.max_timeout_seconds` |
| Ping check (`ping` binary) | Linux `-W` reply wait **and** `-w` hard deadline; macOS `-t`; BSD `-W` (ms) | monitor `config.timeout` (default 5 s), clamped to 1–30 s |
| DNS check / SSRF guard lookups (`dns_get_record`) | system resolver deadline (`/etc/resolv.conf` `options timeout:N attempts:N`; glibc default 5 s × 2 per nameserver) | host OS — PHP offers no per-call timeout |
| Webhook / Slack notification (HttpClient) | `timeout` = `max_duration` = `notifications.http_timeout` | `notifications.http_timeout` (default 10 s, min 1 s) |
| E-mail notification (Symfony Mailer) | transport socket timeout (`default_socket_timeout`, PHP default 60 s) | host Mailer config — prefer an async (Messenger) mailer transport |
| Mercure publish (`dashboard.sync: mercure`) | host `http_client` defaults | `framework.http_client.default_options.timeout` / `max_duration` |

Hierarchy (innermost fires first; raise the outer layers in the same change when you raise an inner one):

| Layer | Default | Rule |
|-------|---------|------|
| Operation (table above) | 5–50 s per check, 10 s per webhook | Fires first; the check is stored as `down` with the transport error |
| Scan budget | sum of the due checks of one tick | Keep `scheduler.tick` and the number of slow monitors so a scan ends before the next tick |
| PHP `max_execution_time` | `0` in CLI | Workers are bounded by the operation deadlines; recycle them with `messenger:consume --time-limit=3600 --memory-limit=256M` |
| Web requests (FrankenPHP / FPM) | host | Bundle pages do no outbound I/O; if you trigger `run-due-checks` from HTTP, keep PHP `max_execution_time` strictly above the slowest scan and the proxy write timeout above PHP |
| FrankenPHP `max_wait_time` | demo: 30 s | Caps the wait for a free PHP thread (504 instead of an endless queue) |

Messenger transport, retry and failure-transport policy for `RunDueChecksMessage`:
[SCHEDULING.md → Messenger transport, retries and failures](SCHEDULING.md#messenger-transport-retries-and-failures).

The FrankenPHP demo values (PHP 60 s < Caddy `servers.timeouts.write` 75 s, `max_wait_time` 30 s) are documented in
[DEMO-FRANKENPHP.md](DEMO-FRANKENPHP.md#timeouts).

### Security (REQ-UI-002)

| Key | Default | Purpose |
|-----|---------|---------|
| `security.access_roles` | `[ROLE_ADMIN]` | General gate: user needs **at least one** role. Empty = the area list alone decides. |
| `security.access_checker` | `null` | Optional service id implementing `UptimeMonitorAccessCheckerInterface`. |
| `security.allow_unauthenticated` | `false` | DEV/DEMO only: skip bundle access checks (and allow missing SecurityBundle). **Never** in production. Literal `true` or `false`, or a `%parameter%` that holds one: it is read while the container is built, so `%env(bool:NAME)%` is refused. Use `when@dev` or `config/packages/dev/` to set it per environment. |
| `security.denied_tenant_status` | `403` | `403` or `404` (1.23). With `404` and a tenant-aware checker, a refusal on a `{tenantSlug}` route answers 404 when `canAccessTenant()` is false, with the answer of a missing tenant: `{"error":"Tenant not found"}` (`application/json`) on the APIs, `Tenant "<slug>" not found.` on the pages. Members refused one action keep 403; requests without a tenant keep 403. **Checker contract:** `canAccessTenant()` must return false for unknown slugs too, or a missing tenant passes the check and answers differently from a refused one (existence leaks). Anonymous users get 404 instead of the login redirect unless `access_control` requires login on these paths first. |
| `security.dashboard_roles` | `[ROLE_ADMIN]` | Dashboard / read / polling API. Empty = no area check beyond `access_roles`. |
| `security.manage_roles` | `[ROLE_ADMIN]` | Monitor CRUD mutations (`new` / `edit` / `delete` / pause). |
| `security.settings_roles` | `[ROLE_ADMIN]` | Tenant settings UI, tenant creation (`/tenants/new`) and any unmapped unsafe-method (POST/PUT/PATCH/DELETE) admin action (fail closed). |

**Empty lists never mean "everyone"** (1.12.x): an area is allowed when the user holds a role of each non-empty list
among `access_roles` and that area's list (`security.roles.<action>` / `*_roles`); when both are empty the area is
denied to everyone. With the web UI on and the built-in checker, `access_roles` and every area list empty fails the
container compile.

Enforcement is via `UptimeMonitorAccessSubscriber` on `kernel.controller` (not Twig alone). The public status page (`status_page.path`, default `/status`) is **not** gated.

Host firewall example for the admin prefix (`dashboard.path`, default `/uptime`):

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/uptime, roles: ROLE_ADMIN }
```

When `dashboard.enabled` is `true` and `allow_unauthenticated` is `false`, the bundle requires `symfony/security-bundle` to be registered (compile-time `LogicException` otherwise).

### Host layout and theme (UiKit page contract, REQ-UI-003)

The admin pages are UiKit page scaffolds ([TEMPLATES.md](TEMPLATES.md)). They render inside
`nowo_ui_kit.layouts.admin` (public status page: `nowo_ui_kit.layouts.guest`); set your project layout (or a one-file
bridge that renders the UiKit canonical blocks) there once for every Nowo bundle, or only for this bundle:

```yaml
nowo_ui_kit:
    css_framework: bootstrap5      # bootstrap5 | bootstrap4 | tailwind | foundation | tabler | custom | none
    layouts:
        admin: 'layouts/admin.html.twig'
    theme:
        tokens: { primary: '#0b5fff' }

nowo_uptime_monitor:
    web_ui:
        layout_template: null      # or 'layouts/uptime.html.twig' for this bundle only
        templates:
            dashboard: 'uptime/dashboard.html.twig'   # extends @NowoUptimeMonitorBundle/dashboard/index.html.twig
```

The bundle loads no CSS framework and no CDN: its stylesheet (`uptime-dashboard.css`, `uptime-theme.css`, asset
package `nowo_uptime_monitor`) is stacked by the pages in `nowo_ui_styles` after `{{ parent() }}`, its scripts in
`nowo_ui_scripts`. Bootstrap, Tailwind, Foundation or `custom` markup comes from `nowo_ui_kit.css_framework` and
`nowo_ui_kit.theme.classes` (theme slots); per-bundle exceptions go in
`nowo_ui_kit.theme.bundles.NowoUptimeMonitorBundle`.

A 1.x layout that renders `{% block uptime_content %}` (deprecated `templates.layout`, or an override of the former
`@NowoUptimeMonitorBundle/layout.html.twig`) is wrapped by the deprecated bridge
`@NowoUptimeMonitorBundle/_legacy_layout.html.twig`.

### Embedded host theme

The bundle widgets (monitor tree, history bars, charts, status badges) are wrapped in `.uptime-app.uptime-app--embedded`
and take their colours from the UiKit `--nowo-ui-*` tokens (then the Tabler `--tblr-*` tokens, then the bundle
defaults). They follow `data-theme` / `data-bs-theme` on an ancestor; a tenant that forces `light` or `dark` in
Settings → Appearance sets `data-theme` on the widgets.

### Tenant list UI

For single-tenant host apps (nowo-devkit), disable the `/tenants` index and redirect straight to the default tenant dashboard:

```yaml
nowo_uptime_monitor:
    multi_tenant:
        default_tenant: main
    tenants:
        list_enabled: false
```

Alternatively, keep the list enabled but redirect when only one tenant exists:

```yaml
    tenants:
        redirect_when_single: true
```

### Minimum latency

`checks.min_latency_ms` sets a **floor** for latency stored on each check (dashboard, status page, aggregates). Useful when timers report `0 ms` on fast or local targets. Default `0` disables the floor.

Per-monitor override (monitor `config` JSON / advanced setup):

```yaml
# example monitor config key
min_latency_ms: 5
```

### UI framework (deprecated `ui.*`)

Since **1.11** the markup follows `nowo_ui_kit.css_framework` (no per-framework templates, no CDN). `ui.framework`
(alias `ui.css_framework`: `tabler`, `custom`, `bootstrap`, `tailwind`) only seeds `nowo_ui_kit.css_framework` when
the host does not set it (`bootstrap` → `bootstrap5`); `ui.tabler.*`, `ui.bootstrap.*` and `ui.tailwind.*` have no
effect. The tenant setting **Settings → Appearance → UI framework** is kept in the tenant JSON but no longer changes
the markup.

### Retention: infinite detail history

Set `retention.detail_days` to `0` to disable automatic purge (Uptime Kuma: “0 = infinite retention”). Per-tenant overrides are available in **Settings → Monitor history**; see [SETTINGS.md](SETTINGS.md).

### Retention: purge batch size

The detail purge (`nowo:uptime:purge-detail`, **Settings → Monitor history → Purge**) and `nowo:uptime:clear-data` delete in keyset batches instead of one unbounded `DELETE`: each batch selects up to `retention.purge_batch_size` ids (`id > last id`, ordered by id, platform `LIMIT`) and deletes them by id list in a short autocommit statement, until a short batch. This avoids long table locks and huge binlog/undo entries on large `uptime_check_result` tables. Default `1000`; lower it for busier tables, raise it to reduce round-trips.

See also [SCHEDULING.md](SCHEDULING.md), [MERCURE.md](MERCURE.md), [SETTINGS.md](SETTINGS.md), and [MONITOR-CONFIGURATION.md](MONITOR-CONFIGURATION.md).

## Database and entity manager

Since 1.27.0 the bundle reads and writes through its own private entity manager and never flushes, clears or resets an
application manager (REQ-ARCH-001 rule 6). See [USAGE: Database and entity manager](USAGE.md#database-and-entity-manager)
for the standard-host (zero configuration) and DDD-host setups and for `doctrine.connection`,
`doctrine.register_mapping`, `doctrine.mapping_type` and `doctrine.flush_listener_changes`.
