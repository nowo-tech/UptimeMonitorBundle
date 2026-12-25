<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\DependencyInjection;

use InvalidArgumentException;
use Nowo\TransactionDoctrine\Symfony\Conflict\ConflictResponsePolicy;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

use function array_diff;
use function array_is_list;
use function array_keys;
use function array_unique;
use function count;
use function implode;
use function in_array;
use function is_array;
use function is_bool;
use function is_string;
use function ltrim;
use function preg_match;
use function sprintf;
use function str_contains;
use function strlen;
use function trim;

/**
 * Configuration tree for {@see UptimeMonitorExtension}.
 */
final class Configuration implements ConfigurationInterface
{
    public const ALIAS = 'nowo_uptime_monitor';

    /** 1.x default of the deprecated templates.layout (the bundle no longer ships it). */
    public const LEGACY_LAYOUT = '@NowoUptimeMonitorBundle/layout.html.twig';

    /** Default form theme of the bundle forms (UiKit form theme: nowo-ui input / row slots). */
    public const DEFAULT_FORM_THEME = '@NowoUiKitBundle/form/nowo_ui_layout.html.twig';

    /** Settings screens (`web_ui.settings.sections`), bundle order. */
    public const SETTINGS_SECTIONS = ['general', 'appearance', 'notifications', 'reverse_proxy', 'status_page', 'tags', 'history', 'backup', 'about'];

    /** Chart modes of the monitor page (`web_ui.monitor_show.charts`). */
    public const MONITOR_SHOW_CHARTS = ['bundle', 'host', 'none'];

    /** Regions of the monitor page that `web_ui.monitor_show.order` places (since 1.30), bundle order without `details`. */
    public const MONITOR_SHOW_REGIONS = ['children', 'push', 'history', 'figures', 'charts', 'log'];

    /** Bundle header actions of the monitor page that `web_ui.monitor_show.header.icons` turns into icon buttons (since 1.30). */
    public const MONITOR_SHOW_ICON_ACTIONS = ['edit', 'pause', 'resume', 'delete', 'push_token', 'push_revoke'];

    /** Header actions layouts of the monitor page (`web_ui.monitor_show.header.actions_layout`, since 1.30). */
    public const MONITOR_SHOW_ACTIONS_LAYOUTS = ['toolbar', 'split'];

    /** Dashboard layouts (`web_ui.dashboard.view`). */
    public const DASHBOARD_VIEWS = ['tree', 'table'];

    /** Dashboard header actions (`web_ui.dashboard.actions`), default order. */
    public const DASHBOARD_ACTIONS = ['settings', 'status_page', 'new_monitor'];

    /** Page ids accepted by web_ui.templates (REQ-UI-003 per-page override). */
    public const PAGES = [
        'dashboard',
        'monitor_show',
        'monitor_form',
        'settings_general',
        'settings_appearance',
        'settings_notifications',
        'settings_reverse_proxy',
        'settings_status_page',
        'settings_tags',
        'settings_history',
        'settings_backup',
        'settings_about',
        'tenant_index',
        'tenant_form',
        'servers',
        'status',
        'summary',
    ];

    private const PAGES_LIST = 'dashboard, monitor_show, monitor_form, settings_general, settings_appearance, settings_notifications, settings_reverse_proxy, settings_status_page, settings_tags, settings_history, settings_backup, settings_about, tenant_index, tenant_form, status, summary';

    /**
     * Builds the `nowo_uptime_monitor` configuration tree (with the deprecated 1.x keys and their replacements).
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ALIAS);
        $root        = $treeBuilder->getRootNode();

        // One method per section, each a short fluent chain. A single chain for the whole tree made the PHP compiler
        // recurse once per call (zend_compile_expr), which overflows the 512 KiB thread stack of FrankenPHP on Alpine.
        // Keep every chain short: ConfigurationStackTest compiles this class under that stack.
        $this->addGeneralSection($root);
        $this->addDoctrineSection($root);
        $this->addConflictResponseSection($root);
        $this->addSchedulerSection($root);
        $this->addChecksSection($root);
        $this->addPushSection($root);
        $this->addRetentionSection($root);
        $this->addAuditSection($root);
        $this->addSharesSection($root);
        $this->addAggregatesSection($root);
        $this->addMultiTenantSection($root);
        $this->addSearchKitSection($root);
        $this->addTenantsSection($root);
        $this->addSecuritySection($root);
        $this->addWebUiSection($root);
        $this->addLimitsSection($root);
        $this->addFormSection($root);
        $this->addTemplatesSection($root);
        $this->addUiSection($root);
        $this->addDashboardSection($root);
        $this->addStatusPageSection($root);
        $this->addNotificationsSection($root);
        $this->addRuntimeSettingsSection($root);

        return $treeBuilder;
    }

    /**
     * Adds the `runtime_settings` section (1.43, REQ-RUNTIME-004).
     */
    private function addRuntimeSettingsSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('runtime_settings')
                    ->info('1.43 (REQ-RUNTIME-004): where the runtime settings (retention, audit history, limits, dashboard polling, notification switches and timeout, status page title and latency, latency floor) come from. Env-only: compile-time wiring. Webhook / Slack URLs, email recipients, SSRF and probe guards, push limits, roles, routes and wiring are always env-only.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->enumNode('source')
                            ->info('config = bundle configuration and env, the 1.42 behaviour; instance_settings = the "uptime_monitor" section of nowo-tech/instance-settings-bundle over the bundle configuration. A host can also alias Nowo\\UptimeMonitorBundle\\Settings\\UptimeMonitorConfigProviderInterface to its own provider.')
                            ->values(['config', 'instance_settings'])
                            ->defaultValue('config')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the master switch `enabled` and the deprecated 1.x keys `environments`, `connection` and `table_prefix`.
     */
    private function addGeneralSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->booleanNode('enabled')
                    ->info('Master switch for monitoring: false = no checks run (scheduler, nowo:uptime:run-due-checks and RunDueChecksMessage are no-ops). UI and data stay available.')
                    ->defaultTrue()
                ->end()
                ->arrayNode('environments')
                    ->info('Deprecated: never read. Use enabled (e.g. %env(bool:UPTIME_ENABLED)%) or register the bundle only for some environments in config/bundles.php.')
                    ->prototype('scalar')->end()
                    ->defaultValue(['prod', 'dev', 'test'])
                    ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.5', 'The "%path%.%node%" option is deprecated and has no effect: set "enabled" per environment or register the bundle only where needed in config/bundles.php.')
                ->end()
                ->scalarNode('connection')
                    ->info('Deprecated since 1.27.0: the entity manager nowo:uptime:sync-schema writes to when it is not "default" (it never chose where the bundle reads and writes). Use doctrine.connection, which moves the bundle tables and the sync-schema target together.')
                    ->defaultValue('default')
                    ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.27.0', 'The "%path%.%node%" option is deprecated: use "nowo_uptime_monitor.doctrine.connection" (the connection of the bundle tables, also used by nowo:uptime:sync-schema).')
                ->end()
                ->scalarNode('table_prefix')
                    ->info('Deprecated: never read. Use doctrine.table_prefix to prefix the uptime_* tables.')
                    ->defaultValue('uptime_')
                    ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.5', 'The "%path%.%node%" option is deprecated and has no effect: use "nowo_uptime_monitor.doctrine.table_prefix" (prepended to the uptime_* table names) instead.')
                ->end()
            ->end();
    }

    /**
     * Adds the `doctrine` section.
     */
    private function addDoctrineSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('doctrine')
                    ->addDefaultsIfNotSet()
                    ->info('Doctrine storage options (REQ-ORM-002)')
                    ->children()
                        ->scalarNode('entity_manager')
                            ->info('Since 1.26.0: an application entity manager that maps the bundle entities. Since 1.27.0 the bundle reads and writes through its own private entity manager and never flushes, clears or resets an application manager; this option names the manager whose mapping configuration and event manager the private one shares (null = the manager that maps Nowo\\UptimeMonitorBundle\\Entity, ManagerRegistry::getManagerForClass()). It never moves the bundle tables: see doctrine.connection. The build fails when the manager does not exist or does not map Nowo\\UptimeMonitorBundle\\Entity.')
                            ->defaultNull()
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => $v !== null && (!is_string($v) || $v === ''))
                                ->thenInvalid('nowo_uptime_monitor.doctrine.entity_manager must be an entity manager name or null; got %s.')
                            ->end()
                        ->end()
                        ->scalarNode('connection')
                            ->info('Since 1.27.0: the DBAL connection of the bundle tables (rule 8). Null = the connection of the entity manager that maps the bundle entities (the default manager of a standard application), i.e. where the tables already are. The bundle private entity manager and nowo:uptime:sync-schema use it. The build fails when the connection does not exist.')
                            ->defaultNull()
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => $v !== null && (!is_string($v) || $v === ''))
                                ->thenInvalid('nowo_uptime_monitor.doctrine.connection must be a connection name or null; got %s.')
                            ->end()
                        ->end()
                        ->booleanNode('register_mapping')
                            ->info('Since 1.27.0: true (default) maps the bundle entities on the default entity manager of the application. False = the application maps them itself, e.g. only on a dedicated manager of a DDD host (then the bundle tables use that manager connection).')
                            ->defaultTrue()
                        ->end()
                        ->enumNode('mapping_type')
                            ->info('Since 1.27.0: the mapping the bundle registers (register_mapping: true): attribute (default) or xml (src/Resources/config/doctrine/*.orm.xml, same tables and columns). A host that maps the bundle itself points its mapping at the same XML directory.')
                            ->values(['attribute', 'xml'])
                            ->defaultValue('attribute')
                        ->end()
                        ->booleanNode('flush_listener_changes')
                            ->info('Since 1.27.0: after the MonitorWentDownEvent / MonitorRecoveredEvent listeners ran (after the check commit), also flush the application entity manager that maps the bundle entities when a listener left changes there (the 1.25 to 1.26 behaviour; a deprecation is triggered when it flushes something). False = the bundle never flushes an application manager (DDD hosts; the only behaviour in 2.0): listeners flush their own changes.')
                            ->defaultTrue()
                        ->end()
                        ->scalarNode('table_prefix')
                            ->info('Prefix prepended to every bundle table, index and unique constraint name (e.g. "app_" yields app_uptime_monitor). Empty = historical uptime_* names.')
                            ->defaultValue('')
                            ->example('app_')
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => !is_string($v) || preg_match('/^[A-Za-z0-9_]*$/', $v) !== 1)
                                ->thenInvalid('nowo_uptime_monitor.doctrine.table_prefix may only contain letters, digits and underscores, got %s.')
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `conflict_response` section.
     */
    private function addConflictResponseSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('conflict_response')
                    ->addDefaultsIfNotSet()
                    ->info('Since 1.31 (REQ-RUNTIME-003 rule 6): the answer of a bundle route to a lock conflict (deadlock, lock wait timeout, serialization failure). Nothing committed: the status + Retry-After + code CONFLICT_001; part committed: the status, no Retry-After, code CONFLICT_002. Null options follow the shared nowo_transaction_doctrine.conflict_response policy when NowoTransactionDoctrineBundle is registered, else 409 and 1 s.')
                    ->children()
                        ->integerNode('status')
                            ->info('409 (default) or 503 (the 1.29 to 1.30 answer). Null = the shared policy, else 409.')
                            ->defaultNull()
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => $v !== null && !in_array($v, ConflictResponsePolicy::STATUSES, true))
                                ->thenInvalid('nowo_uptime_monitor.conflict_response.status must be 409 or 503; got %s.')
                            ->end()
                        ->end()
                        ->integerNode('retry_after')
                            ->info('Retry-After seconds of a CONFLICT_001 answer when the failure carries no hint of its own. Null = the shared policy, else 1.')
                            ->defaultNull()
                            ->min(0)
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `scheduler` section.
     */
    private function addSchedulerSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('scheduler')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultTrue()->end()
                        ->enumNode('mode')
                            ->values(['scheduler', 'cron', 'messenger'])
                            ->defaultValue('scheduler')
                        ->end()
                        ->scalarNode('tick')
                            ->info('How often the due-check scan runs (scheduler/cron)')
                            ->defaultValue('1 minute')
                        ->end()
                        ->variableNode('lock')
                            ->info('Since 1.45 (Beacon spec 298): null/false = off (default); true = the lock.factory service; a string = the id of a Symfony Lock factory service. When set, the Scheduler schedule takes a lock (two scheduler processes never dispatch the same tick) and each due-check scan takes a non-blocking lock of the same factory (skipped with a log line while held). Needs symfony/lock; use a shared store (Redis) across pods.')
                            ->defaultNull()
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => $v !== null && !is_bool($v) && (!is_string($v) || $v === ''))
                                ->thenInvalid('"scheduler.lock" must be null, a boolean or a lock factory service id.')
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `checks` section.
     */
    private function addChecksSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('checks')
                    ->addDefaultsIfNotSet()
                    ->info('Check execution and reported latency')
                    ->children()
                        ->integerNode('min_latency_ms')
                            ->info('Floor for stored latency (ms); 0 = no floor. Per-monitor override: config.min_latency_ms')
                            ->defaultValue(0)
                            ->min(0)
                        ->end()
                        ->booleanNode('block_private_urls')
                            ->info('Block HTTP/TCP/SSL/ping/DNS monitor targets (incl. redirects, proxies and private DNS answers) on private/local networks (SSRF mitigation).')
                            ->defaultTrue()
                        ->end()
                        ->floatNode('max_timeout_seconds')
                            ->info('Upper bound of every per-monitor timeout (HTTP, TCP, SSL; ping is capped at 30 s). One monitor can never stall the shared scan longer (SEC-004).')
                            ->defaultValue(60.0)
                            ->min(1.0)
                        ->end()
                        ->integerNode('max_body_bytes')
                            ->info('HTTP checks read the response body only when a keyword is configured, and at most this many bytes.')
                            ->defaultValue(1_048_576)
                            ->min(1)
                        ->end()
                        ->integerNode('max_redirects')
                            ->info('Upper bound of the per-monitor redirect limit of HTTP checks.')
                            ->defaultValue(20)
                            ->min(0)
                        ->end()
                        ->scalarNode('http_client')
                            ->info('Since 1.46: service id of the HttpClient of HTTP checks (e.g. a scoped or decorated client). null = the autowired HttpClientInterface, as before. The SSRF guard (block_private_urls) still wraps it and every request sets its own timeout, max_duration, max_redirects and TLS verification. The client must not log Authorization headers or bodies and must not use retry_failed.')
                            ->defaultNull()
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => $v !== null && (!is_string($v) || trim(ltrim($v, '@')) === ''))
                                ->thenInvalid('checks.http_client must be null or a service id.')
                            ->end()
                        ->end()
                        ->integerNode('max_scan_seconds')
                            ->info('Time budget of one due-check scan; monitors left over stay due for the next tick (oldest first). 0 = no budget.')
                            ->defaultValue(300)
                            ->min(0)
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `push` section.
     */
    private function addPushSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('push')
                    ->addDefaultsIfNotSet()
                    ->info('Push monitors (since 1.14): servers POST their health (disk, CPU, memory, load) to path/{key} with a bearer token.')
                    ->children()
                        ->booleanNode('enabled')
                            ->info('false = the ingest route answers 404 (push monitors then go down for lack of data).')
                            ->defaultTrue()
                        ->end()
                        ->scalarNode('path')
                            ->info('Prefix of the ingest URL (one route for every tenant; the key names the monitor). Keep it outside the dashboard path.')
                            ->defaultValue('/uptime-push')
                            ->cannotBeEmpty()
                        ->end()
                        ->integerNode('max_body_bytes')
                            ->info('Largest accepted push body (413 above).')
                            ->defaultValue(8192)
                            ->min(512)
                            ->max(65536)
                        ->end()
                        ->integerNode('signature_window_seconds')
                            ->info('Accepted clock skew of a signed push (X-Uptime-Timestamp).')
                            ->defaultValue(300)
                            ->min(30)
                            ->max(3600)
                        ->end()
                        ->integerNode('min_push_seconds')
                            ->info('Shortest time between two accepted pushes of one monitor (429 + Retry-After below it).')
                            ->defaultValue(10)
                            ->min(1)
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `retention` section.
     */
    private function addRetentionSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('retention')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('detail_days')
                            ->info('Days to keep CheckResult detail rows; 0 = infinite (no purge)')
                            ->defaultValue(30)
                            ->min(0)
                        ->end()
                        ->booleanNode('purge_enabled')->defaultTrue()->end()
                        ->integerNode('purge_batch_size')
                            ->info('Rows deleted per keyset batch by the detail purge and nowo:uptime:clear-data (short autocommit statements instead of one unbounded DELETE)')
                            ->defaultValue(1000)
                            ->min(1)
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `audit` section.
     */
    private function addAuditSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('audit')
                    ->info('Since 1.33: audit trail of monitor changes (who, when, which fields; write-only fields only as replaced / cleared). Off by default.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->info('Record every monitor create, change and delete and dispatch MonitorChangedEvent after the commit')
                            ->defaultFalse()
                        ->end()
                        ->scalarNode('actor_resolver')
                            ->info('Service id of a MonitorChangeActorResolverInterface (who changed the monitor); null = the user identifier of the security token')
                            ->defaultNull()
                        ->end()
                        ->arrayNode('history')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->booleanNode('enabled')
                                    ->info('Also store the changes in the uptime_monitor_change table and show them on the monitor page (needs audit.enabled)')
                                    ->defaultFalse()
                                ->end()
                                ->integerNode('retention_days')
                                    ->info('Days nowo:uptime:purge-monitor-changes keeps history rows; 0 = keep forever')
                                    ->defaultValue(365)
                                    ->min(0)
                                ->end()
                                ->integerNode('display_limit')
                                    ->info('Latest changes shown on the monitor page')
                                    ->defaultValue(50)
                                    ->min(1)
                                    ->max(500)
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `aggregates` section.
     */
    private function addAggregatesSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('aggregates')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('keep_forever')
                            ->info('Deprecated: never read; aggregates are always kept (remove them with nowo:uptime:clear-data).')
                            ->defaultTrue()
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.5', 'The "%path%.%node%" option is deprecated and has no effect: aggregates are always kept; use nowo:uptime:clear-data to remove them.')
                        ->end()
                        ->arrayNode('periods')
                            ->prototype('scalar')->end()
                            ->defaultValue(['hour', 'day', 'month', 'year'])
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `multi_tenant` section.
     */
    private function addMultiTenantSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('multi_tenant')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->info('Deprecated: never read; tenants are always resolved from the URL.')
                            ->defaultTrue()
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.5', 'The "%path%.%node%" option is deprecated and has no effect: tenants are always resolved from the URL slug (use tenants.list_enabled / redirect_when_single for single-tenant apps).')
                        ->end()
                        ->scalarNode('header')
                            ->info('Deprecated: never read; tenants are resolved from the URL, not a request header.')
                            ->defaultValue('X-Uptime-Tenant')
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.5', 'The "%path%.%node%" option is deprecated and has no effect: tenants are resolved from the URL slug, not a request header.')
                        ->end()
                        ->scalarNode('default_tenant')->defaultValue('main')->end()
                        ->scalarNode('provisioner')
                            ->defaultNull()
                            ->info('Since 1.21: service id of a Nowo\\UptimeMonitorBundle\\Tenant\\MissingTenantProvisionerInterface, called (after the access checks) when an admin page or API names a tenant slug without a tenant; it returns the new tenant, or null for a 404. null = off.')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `shares` section (since 1.35).
     */
    private function addSharesSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('shares')
                    ->info('Since 1.35: bundle-owned monitor shares (monitor + host user identifier, table uptime_monitor_share). Off by default: the entity is mapped, and the table exists, only when enabled.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->info('Map the share entity and register MonitorSharesInterface. A literal boolean (it changes the Doctrine mapping): no env placeholder.')
                            ->defaultFalse()
                        ->end()
                        ->scalarNode('policy')
                            ->info('Service id of the host MonitorSharePolicyInterface (who a monitor may be shared with). Null = DenyAllMonitorSharePolicy: every share is refused.')
                            ->defaultNull()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `search_kit` section.
     */
    private function addSearchKitSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('search_kit')
                    ->addDefaultsIfNotSet()
                    ->info('Since 1.32: the SearchKit provider of monitors (group `uptime_monitors`). Wired only when nowo-tech/search-kit-bundle ^1.9 is installed and web_ui is enabled.')
                    ->children()
                        ->booleanNode('enabled')->defaultTrue()->info('false: no monitors in SearchKit.')->end()
                        ->scalarNode('tenant_resolver')
                            ->defaultNull()
                            ->info('Service id of a Nowo\\UptimeMonitorBundle\\Search\\MonitorSearchTenantResolverInterface returning the tenant slug of the viewer (null = none: no results). null here = the `tenantSlug` of the current request, else multi_tenant.default_tenant.')
                        ->end()
                        ->integerNode('max_candidates')->defaultValue(100)->min(1)->max(1000)->info('Rows read and access-checked per search; bounds the visible total and the deepest results page.')->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `tenants` section.
     */
    private function addTenantsSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('tenants')
                    ->addDefaultsIfNotSet()
                    ->info('Tenant list UI (/tenants). Disable in single-tenant host apps (e.g. nowo-devkit).')
                    ->children()
                        ->booleanNode('list_enabled')
                            ->defaultTrue()
                            ->info('When false, GET /tenants redirects to the default tenant dashboard.')
                        ->end()
                        ->booleanNode('redirect_when_single')
                            ->defaultFalse()
                            ->info('When true and exactly one tenant exists, /tenants redirects to its dashboard.')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `security` section.
     */
    private function addSecuritySection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('security')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('access_roles')
                            ->scalarPrototype()->end()
                            ->defaultValue(['ROLE_ADMIN'])
                            ->info('General gate: user must have at least one role. Empty = the area roles alone decide; an area whose list is empty too denies everyone. Every list empty with the web UI on fails the container compile.')
                        ->end()
                        ->scalarNode('access_checker')
                            ->defaultNull()
                            ->info('Optional service id implementing UptimeMonitorAccessCheckerInterface. null = built-in role checker.')
                        ->end()
                        ->booleanNode('allow_unauthenticated')
                            ->defaultFalse()
                            ->info('DEV/DEMO only: skip bundle access checks and allow UI without SecurityBundle. Production MUST keep false.')
                        ->end()
                        ->enumNode('denied_tenant_status')
                            ->values([403, 404])
                            ->defaultValue(403)
                            ->info('Since 1.23 (UM-7): status of a refusal on a {tenantSlug} route when a tenant-aware checker says the user may not access that tenant (canAccessTenant false). 404 answers what a missing tenant answers (HTML pages, JSON APIs) and needs canAccessTenant() false for unknown slugs too; 403 (default) keeps the previous answer. Members refused one action keep 403.')
                        ->end()
                        ->arrayNode('roles')
                            ->addDefaultsIfNotSet()
                            ->info('Extra roles per action (REQ-UI-003 security.roles.<action>; replace dashboard_roles / manage_roles / settings_roles). null = the deprecated key (default [ROLE_ADMIN]).')
                            ->children()
                                ->variableNode('dashboard')
                                    ->info('Dashboard / read / polling API. Empty = allow all who pass access_roles (deny everyone when access_roles is empty too). List of roles.')
                                    ->defaultNull()
                                    ->validate()
                                        ->ifTrue(static fn (mixed $v): bool => $v !== null && !self::isRoleList($v))
                                        ->thenInvalid('Expected a list of role names, got %s.')
                                    ->end()
                                ->end()
                                ->variableNode('manage')
                                    ->info('Monitor CRUD mutations. List of roles.')
                                    ->defaultNull()
                                    ->validate()
                                        ->ifTrue(static fn (mixed $v): bool => $v !== null && !self::isRoleList($v))
                                        ->thenInvalid('Expected a list of role names, got %s.')
                                    ->end()
                                ->end()
                                ->variableNode('settings')
                                    ->info('Tenant settings, tenant creation and unmapped unsafe-method admin actions. List of roles.')
                                    ->defaultNull()
                                    ->validate()
                                        ->ifTrue(static fn (mixed $v): bool => $v !== null && !self::isRoleList($v))
                                        ->thenInvalid('Expected a list of role names, got %s.')
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('dashboard_roles')
                            ->scalarPrototype()->end()
                            ->defaultValue(['ROLE_ADMIN'])
                            ->info('Deprecated: use security.roles.dashboard.')
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated: use "nowo_uptime_monitor.security.roles.dashboard".')
                        ->end()
                        ->arrayNode('manage_roles')
                            ->scalarPrototype()->end()
                            ->defaultValue(['ROLE_ADMIN'])
                            ->info('Deprecated: use security.roles.manage.')
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated: use "nowo_uptime_monitor.security.roles.manage".')
                        ->end()
                        ->arrayNode('settings_roles')
                            ->scalarPrototype()->end()
                            ->defaultValue(['ROLE_ADMIN'])
                            ->info('Deprecated: use security.roles.settings.')
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated: use "nowo_uptime_monitor.security.roles.settings".')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `web_ui` section; its `dashboard`, `settings` and `monitor_show` pages have their own methods.
     */
    private function addWebUiSection(ArrayNodeDefinition $rootNode): void
    {
        $webUi = $rootNode->children()->arrayNode('web_ui');
        $webUi
            ->addDefaultsIfNotSet()
            ->info('UiKit page contract (REQ-UI-003): pages extend UiKit scaffolds rendered in nowo_ui_kit.layouts.admin / .guest.')
            ->children()
                ->booleanNode('enabled')
                    ->defaultNull()
                    ->info('Admin UI switch (REQ-UI-003 canonical key; replaces dashboard.enabled). null = dashboard.enabled (default true).')
                ->end()
                ->scalarNode('path_prefix')
                    ->defaultNull()
                    ->info('URL prefix of every admin route, may hold {tenantSlug} (REQ-UI-003 canonical key; replaces dashboard.path). null = dashboard.path (default /uptime).')
                ->end()
                ->append($this->tenantPathsNode(false))
                ->scalarNode('layout_template')
                    ->defaultNull()
                    ->info('Admin layout of the bundle pages; null (default) = nowo_ui_kit.layouts.admin. The layout renders the UiKit canonical blocks (nowo_ui_content…).')
                ->end()
                ->arrayNode('templates')
                    ->info('Per-page template override: page => template (a thin extends of the bundle page + data block override). Pages: ' . self::PAGES_LIST . '.')
                    ->useAttributeAsKey('page')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                    ->validate()
                        ->ifTrue(static fn (array $v): bool => array_diff(array_keys($v), self::PAGES) !== [])
                        ->then(static function (array $v): array {
                            throw new InvalidArgumentException(sprintf('Unknown nowo_uptime_monitor.web_ui.templates page(s) "%s"; known pages: %s.', implode('", "', array_diff(array_keys($v), self::PAGES)), self::PAGES_LIST));
                        })
                    ->end()
                ->end()
                ->arrayNode('form_themes')
                    ->info('Form themes of the bundle forms (UiKit FormPage / SettingsSection formThemes). Empty = only the host twig.form_themes.')
                    ->scalarPrototype()->end()
                    ->defaultValue([self::DEFAULT_FORM_THEME])
                ->end()
            ->end();

        $this->addWebUiDashboardSection($webUi);
        $this->addWebUiSettingsSection($webUi);
        $this->addWebUiMonitorShowSection($webUi);
        $this->addWebUiServersSection($webUi);

        $webUi
            ->children()
                ->booleanNode('strict_tenant_paths')
                    ->defaultFalse()
                    ->info('Since 1.21: serve a tenant only under the path its slug selects (a tenant_paths entry whose slug_prefix it starts with, else the default path); any other path answers 404.')
                ->end()
                ->integerNode('per_page')
                    ->min(5)
                    ->max(200)
                    ->defaultValue(20)
                    ->info('Rows per page of the check log (monitor page) and of the latest checks (table dashboard).')
                ->end()
                ->booleanNode('back_links')
                    ->defaultTrue()
                    ->info('Since 1.14.2: the "← Dashboard" link of the monitor, monitor form and settings pages. false when the host\'s own navigation (tabs) already leads back.')
                ->end()
            ->end();
    }

    /**
     * Adds the `web_ui.dashboard` page section.
     */
    private function addWebUiDashboardSection(ArrayNodeDefinition $webUi): void
    {
        $webUi
            ->children()
                ->arrayNode('dashboard')
                    ->addDefaultsIfNotSet()
                    ->info('Tenant dashboard page.')
                    ->children()
                        ->enumNode('view')
                            ->values(self::DASHBOARD_VIEWS)
                            ->defaultValue('tree')
                            ->info('tree: the live monitor tree with quick stats and recent checks; table: a monitors table (status, 24 h uptime, last check, interval, row actions) and a paginated card of the latest checks — for hosts that embed the pages in their own navigation.')
                        ->end()
                        ->enumNode('header')
                            ->values(['tenant', 'monitors'])
                            ->defaultValue('tenant')
                            ->info('Page header title: tenant (its name, the slug as intro) or monitors ("Monitors" — for hosts that already show the tenant around the page; the table view then drops its card title).')
                        ->end()
                        ->arrayNode('actions')
                            ->info('Page header actions, in this order (each one only for users allowed to use it): ' . implode(', ', self::DASHBOARD_ACTIONS) . '.')
                            ->enumPrototype()->values(self::DASHBOARD_ACTIONS)->end()
                            ->defaultValue(self::DASHBOARD_ACTIONS)
                        ->end()
                        ->enumNode('new_monitor')
                            ->values(['header', 'hidden'])
                            ->defaultValue('header')
                            ->info('1.22: header (default): New monitor is a page header action (when listed in actions); hidden: never in the header (also not when disabled at the monitor limit), the host places its own opener (any element with data-uptime-open="new-monitor") and reads the uptime_new_monitor template variable (url, label, disabled, reason). The empty-state button stays.')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `web_ui.servers` page section (since 1.41).
     */
    private function addWebUiServersSection(ArrayNodeDefinition $webUi): void
    {
        $webUi
            ->children()
                ->arrayNode('servers')
                    ->addDefaultsIfNotSet()
                    ->info('Since 1.41: the servers overview, one row per server health (push) monitor of the tenants the tenant resolver gives, with status, last push and metrics against the thresholds (route nowo_uptime_servers).')
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('false: the page is not registered (the route does not exist). It also needs web_ui.enabled.')
                        ->end()
                        ->scalarNode('path')
                            ->defaultNull()
                            ->info('Full URL path of the page (no {tenantSlug}); null = <web_ui.path_prefix>/tenants/servers, which is not served when the path prefix holds {tenantSlug} (set this path then).')
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => $v !== null && (!is_string($v) || preg_match('#^/[A-Za-z0-9._~\-/]*$#', $v) !== 1))
                                ->thenInvalid('web_ui.servers.path must be a URL path starting with "/" (letters, digits, "-", "_", ".", "~" and "/"; no placeholders): %s.')
                            ->end()
                        ->end()
                        ->scalarNode('route_name')
                            ->defaultValue('nowo_uptime_servers')
                            ->cannotBeEmpty()
                            ->info('Route name of the page: the default nowo_uptime_servers always exists, another name is registered as an alias of it.')
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => !is_string($v) || preg_match('/^[A-Za-z][A-Za-z0-9_.]*$/', $v) !== 1)
                                ->thenInvalid('web_ui.servers.route_name must be a route name (letters, digits, "_" and "."): %s.')
                            ->end()
                        ->end()
                        ->scalarNode('tenant_resolver')
                            ->defaultNull()
                            ->info('Service id of the host\'s tenant resolver (MonitorSearchTenantsResolverInterface, or the single-tenant MonitorSearchTenantResolverInterface): the tenants whose servers the viewer sees. null = search_kit.tenant_resolver when set, else the tenant of the request / multi_tenant.default_tenant. No tenant: an empty list, never every monitor.')
                        ->end()
                        ->integerNode('per_page')
                            ->defaultNull()
                            ->min(5)
                            ->max(200)
                            ->info('Servers per page; null = web_ui.per_page.')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `web_ui.settings` page section.
     */
    private function addWebUiSettingsSection(ArrayNodeDefinition $webUi): void
    {
        $webUi
            ->children()
                ->arrayNode('settings')
                    ->addDefaultsIfNotSet()
                    ->info('Tenant settings screens (since 1.13).')
                    ->children()
                        ->arrayNode('sections')
                            ->info('The settings screens shown, in the bundle order (the others answer 404 and leave the tabs): ' . implode(', ', self::SETTINGS_SECTIONS) . '.')
                            ->enumPrototype()->values(self::SETTINGS_SECTIONS)->end()
                            ->defaultValue(self::SETTINGS_SECTIONS)
                        ->end()
                        ->scalarNode('sections_resolver')
                            ->defaultNull()
                            ->info('Since 1.21: service id of a Nowo\\UptimeMonitorBundle\\Ui\\SettingsSectionsResolverInterface narrowing `sections` per tenant (e.g. none for personal tenants); null = the same sections for every tenant.')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `web_ui.monitor_show` page section.
     */
    private function addWebUiMonitorShowSection(ArrayNodeDefinition $webUi): void
    {
        $webUi
            ->children()
                ->arrayNode('monitor_show')
                    ->addDefaultsIfNotSet()
                    ->info('Monitor page regions (since 1.21).')
                    ->children()
                        ->enumNode('charts')
                            ->values(self::MONITOR_SHOW_CHARTS)
                            ->defaultValue('bundle')
                            ->info('bundle: the bundle charts (response time, uptime, latency); host: no bundle chart, the slots.charts template instead (if set); none: no charts.')
                        ->end()
                        ->arrayNode('slots')
                            ->addDefaultsIfNotSet()
                            ->info('Templates rendered, with the page variables, in place of a bundle region; null keeps the bundle region. Blocks of the same names (monitor_figures, monitor_charts, monitor_details) wrap the regions for hosts that extend the page.')
                            ->children()
                                ->scalarNode('figures')->defaultNull()->info('Replaces the key figures (24 h / 30 d uptime, latency).')->end()
                                ->scalarNode('charts')->defaultNull()->info('Rendered in the charts region with charts: host.')->end()
                                ->scalarNode('details')->defaultNull()->info('Replaces the details card(s) (with the status badge of the first one).')->end()
                                ->scalarNode('history')->defaultNull()->info('Since 1.30: replaces the check history card (history bar, legend, last check).')->end()
                                ->scalarNode('log')->defaultNull()->info('Since 1.30: replaces the check log card (table and pager; variables log_events, log_pagination, log_sort, monitor_layout.log).')->end()
                            ->end()
                        ->end()
                        ->arrayNode('order')
                            ->info('Since 1.30: order of the regions inside the live-updates root, e.g. [figures, history, details, charts, log]. [] (default) keeps the bundle layout. Regions left out follow in the bundle order (' . implode(', ', self::MONITOR_SHOW_REGIONS) . '); details moves into the root only when listed.')
                            ->enumPrototype()->values(['details', ...self::MONITOR_SHOW_REGIONS])->end()
                            ->defaultValue([])
                            ->validate()
                                ->ifTrue(static fn (array $order): bool => count($order) !== count(array_unique($order)))
                                ->thenInvalid('web_ui.monitor_show.order lists a region more than once: %s.')
                            ->end()
                        ->end()
                        ->arrayNode('log')
                            ->addDefaultsIfNotSet()
                            ->info('Since 1.30: check log options (the defaults render the 1.29 log).')
                            ->children()
                                ->booleanNode('sortable')->defaultFalse()->info('Status, time, latency and code headers sort the log (query log_sort / log_dir; default newest first).')->end()
                                ->booleanNode('align_numbers')->defaultFalse()->info('Latency and code cells right-aligned with tabular figures (class uptime-cell-num).')->end()
                                ->scalarNode('time_format')
                                    ->defaultValue('Y-m-d H:i:s')
                                    ->info('PHP date format of the check time, e.g. H:i.')
                                    ->cannotBeEmpty()
                                ->end()
                                ->scalarNode('time_title_format')
                                    ->defaultNull()
                                    ->info('PHP date format of the time\'s title attribute (e.g. Y-m-d H:i:s); null = no title.')
                                ->end()
                                ->integerNode('per_page')->defaultNull()->min(5)->max(200)->info('Rows per log page; null = web_ui.per_page.')->end()
                            ->end()
                        ->end()
                        ->arrayNode('header')
                            ->addDefaultsIfNotSet()
                            ->info('Since 1.30: the page header (UiKit page_header partial).')
                            ->children()
                                ->enumNode('actions_layout')
                                    ->values(self::MONITOR_SHOW_ACTIONS_LAYOUTS)
                                    ->defaultValue('toolbar')
                                    ->info('toolbar: one button per action (1.29); split: icon buttons, one primary button and the "more" menu (UiKit header_actions).')
                                ->end()
                                ->booleanNode('status')->defaultFalse()->info('The status badge next to the title (UiKit page_status, updated live) instead of in the first details card.')->end()
                                ->booleanNode('meta')->defaultFalse()->info('Since 1.47: the header intro reads "<target> · <type> · every N s · last check X ago" (the "ago" as of the page load) instead of the target only.')->end()
                                ->booleanNode('status_since')->defaultFalse()->info('Since 1.47: the status badge (header or details card) reads "<status> since <time>", from the stored time of the last status change (no badge change while it is unknown).')->end()
                                ->scalarNode('since_time_format')
                                    ->defaultValue('H:i')
                                    ->cannotBeEmpty()
                                    ->info('Since 1.47: PHP date format of the "since" time when the change happened today (Twig time zone).')
                                ->end()
                                ->scalarNode('since_date_format')
                                    ->defaultValue('Y-m-d H:i')
                                    ->cannotBeEmpty()
                                    ->info('Since 1.47: PHP date format of the "since" time when the change happened before today (Twig time zone).')
                                ->end()
                                ->arrayNode('icons')
                                    ->info('Bundle actions shown as icon buttons, by action (' . implode(', ', self::MONITOR_SHOW_ICON_ACTIONS) . '): the icon name, e.g. { edit: "tabler:pencil" }.')
                                    ->useAttributeAsKey('action')
                                    ->scalarPrototype()
                                        ->validate()
                                            ->ifTrue(static fn (mixed $icon): bool => !is_string($icon) || (strlen($icon) > 100 || preg_match('/^[A-Za-z0-9]+(?:[:_.\/-][A-Za-z0-9]+)*$/D', $icon) !== 1))
                                            ->thenInvalid('web_ui.monitor_show.header.icons: invalid icon name %s (letters and digits, single ":", "_", ".", "/" or "-" between them; at most 100 characters).')
                                        ->end()
                                    ->end()
                                    ->validate()
                                        ->ifTrue(static fn (array $icons): bool => array_diff(array_keys($icons), self::MONITOR_SHOW_ICON_ACTIONS) !== [])
                                        ->thenInvalid('web_ui.monitor_show.header.icons: unknown action in %s (' . implode(', ', self::MONITOR_SHOW_ICON_ACTIONS) . ').')
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `limits` section.
     */
    private function addLimitsSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('limits')
                    ->addDefaultsIfNotSet()
                    ->info('Per-tenant monitor limits: the New monitor action is disabled and the form refuses a monitor beyond them.')
                    ->children()
                        ->scalarNode('provider')
                            ->defaultNull()
                            ->info('Service id of a Nowo\\UptimeMonitorBundle\\Limits\\TenantLimitsInterface deciding the limits per tenant; null = max_monitors / min_interval_seconds for every tenant.')
                        ->end()
                        ->integerNode('max_monitors')
                            ->min(0)
                            ->defaultValue(0)
                            ->info('Monitors per tenant, groups not counted (0 = no limit).')
                        ->end()
                        ->integerNode('min_interval_seconds')
                            ->min(1)
                            ->defaultValue(30)
                            ->info('Shortest check interval of a monitor, in seconds.')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `form` section.
     */
    private function addFormSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('form')
                    ->addDefaultsIfNotSet()
                    ->info('Monitor form options.')
                    ->children()
                        ->arrayNode('hidden_fields')
                            ->info('MonitorFormType fields left out of the form (e.g. project, resendNotificationAfterDown); a monitor keeps their stored values.')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `templates` section.
     */
    private function addTemplatesSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('templates')
                    ->addDefaultsIfNotSet()
                    ->info('Deprecated since 1.11: use web_ui.layout_template (null = UiKit layout). A 1.x layout (block uptime_content) set here is wrapped by a BC bridge.')
                    ->beforeNormalization()
                        ->ifArray()
                        ->then(static function (array $v): array {
                            // BC alias: layout_template → layout (REQ-UI-001 naming)
                            if (isset($v['layout_template']) && !isset($v['layout'])) {
                                $v['layout'] = $v['layout_template'];
                            }
                            unset($v['layout_template']);

                            return $v;
                        })
                    ->end()
                    ->children()
                        ->scalarNode('layout')
                            ->defaultValue(self::LEGACY_LAYOUT)
                            ->info('Deprecated: 1.x layout rendering {% block uptime_content %}, wrapped by @NowoUptimeMonitorBundle/_legacy_layout.html.twig. Alias: templates.layout_template.')
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated: set "nowo_uptime_monitor.web_ui.layout_template" to a layout that renders the UiKit canonical blocks (null = nowo_ui_kit.layouts.admin). A 1.x layout set here is wrapped by a BC bridge until 2.0.')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `ui` section.
     */
    private function addUiSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('ui')
                    ->addDefaultsIfNotSet()
                    ->info('Deprecated since 1.11: the pages follow nowo_ui_kit (css_framework, layouts, theme). ui.framework only seeds nowo_ui_kit.css_framework when the host does not set it; the CDN keys are never read.')
                    ->beforeNormalization()
                        ->ifArray()
                        ->then(static function (array $v): array {
                            // BC alias: css_framework → framework (REQ-UI-001 naming)
                            if (isset($v['css_framework']) && !isset($v['framework'])) {
                                $v['framework'] = $v['css_framework'];
                            }
                            unset($v['css_framework']);

                            return $v;
                        })
                    ->end()
                    ->children()
                        ->enumNode('framework')
                            ->values(['tabler', 'custom', 'bootstrap', 'tailwind'])
                            ->defaultValue('tabler')
                            ->info('Seeds nowo_ui_kit.css_framework (bootstrap = bootstrap5) when the host does not set it. Alias: ui.css_framework.')
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated: set "nowo_ui_kit.css_framework" (the bundle pages are UiKit scaffolds).')
                        ->end()
                        ->arrayNode('tabler')
                            ->addDefaultsIfNotSet()
                            ->info('Deprecated, never read: the bundle loads no CSS framework (the host layout owns it).')
                            ->children()
                                ->booleanNode('skip_cdn')
                                    ->defaultFalse()
                                    ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated and has no effect: the bundle no longer loads Tabler from a CDN.')
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('bootstrap')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->scalarNode('css_url')
                                    ->defaultValue('https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css')
                                    ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated and has no effect: the bundle no longer loads Bootstrap from a CDN.')
                                ->end()
                                ->scalarNode('js_url')
                                    ->defaultValue('https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js')
                                    ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated and has no effect: the bundle no longer loads Bootstrap from a CDN.')
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('tailwind')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->scalarNode('cdn_script')
                                    ->defaultValue('https://cdn.tailwindcss.com')
                                    ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated and has no effect: the bundle no longer loads Tailwind from a CDN.')
                                ->end()
                                ->scalarNode('css_url')
                                    ->defaultNull()
                                    ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated and has no effect: the host layout loads its CSS.')
                                    ->info('Optional compiled Tailwind CSS URL (overrides CDN script when set)')
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `dashboard` section.
     */
    private function addDashboardSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('dashboard')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated: use "nowo_uptime_monitor.web_ui.enabled".')
                        ->end()
                        ->scalarNode('path')
                            ->defaultValue('/uptime')
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated: use "nowo_uptime_monitor.web_ui.path_prefix".')
                        ->end()
                        ->scalarNode('prefix')
                            ->info('Deprecated: never read; dashboard.path is the URL prefix of every admin route.')
                            ->defaultValue('')
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.5', 'The "%path%.%node%" option is deprecated and has no effect: use "dashboard.path" as the admin URL prefix.')
                        ->end()
                        ->arrayNode('roles')
                            ->info('Deprecated: never read; use security.dashboard_roles.')
                            ->prototype('scalar')->end()
                            ->defaultValue(['ROLE_ADMIN'])
                            ->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.5', 'The "%path%.%node%" option is deprecated and has no effect: use "security.dashboard_roles".')
                        ->end()
                        ->enumNode('sync')
                            ->values(['polling', 'mercure'])
                            ->defaultValue('polling')
                        ->end()
                        ->integerNode('poll_interval_ms')->defaultValue(30000)->min(1000)->end()
                        ->append($this->tenantPathsNode(true))
                        ->arrayNode('mercure')
                            ->addDefaultsIfNotSet()
                            ->info('Mercure topics when dashboard.sync is mercure (requires symfony/mercure-bundle)')
                            ->children()
                                ->scalarNode('topic_template')
                                    ->defaultValue('/uptime/{tenant}')
                                    ->info('Topic per tenant; {tenant} is replaced with tenant slug')
                                ->end()
                                ->booleanNode('private')->defaultTrue()->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `status_page` section.
     */
    private function addStatusPageSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('status_page')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultTrue()->end()
                        ->booleanNode('default_public')
                            ->info('Whether a tenant status page is public when the tenant did not choose (Settings → General → Public status page). true keeps the 1.x behaviour; set false to make status pages opt-in.')
                            ->defaultTrue()
                        ->end()
                        ->scalarNode('path')->defaultValue('/status')->end()
                        ->scalarNode('title')->defaultNull()->info('Override page title; defaults to tenant name')->end()
                        ->booleanNode('show_latency')->defaultTrue()->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `notifications` section.
     */
    private function addNotificationsSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('notifications')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->end()
                        ->integerNode('cooldown_seconds')->defaultValue(300)->min(0)->end()
                        ->floatNode('http_timeout')
                            ->info('Webhook / Slack delivery deadline in seconds (HttpClient timeout + max_duration). Keep it below the PHP / worker time limits (REQ-RUNTIME-001).')
                            ->defaultValue(10.0)
                            ->min(1.0)
                        ->end()
                        ->arrayNode('email')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->booleanNode('enabled')->defaultFalse()->end()
                                ->scalarNode('from')->defaultValue('')->end()
                                ->arrayNode('to')->prototype('scalar')->end()->defaultValue([])->end()
                            ->end()
                        ->end()
                        ->arrayNode('webhook')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->booleanNode('enabled')->defaultFalse()->end()
                                ->scalarNode('url')->defaultValue('')->end()
                            ->end()
                        ->end()
                        ->arrayNode('slack')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->booleanNode('enabled')->defaultFalse()->end()
                                ->scalarNode('webhook_url')->defaultValue('')->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * `web_ui.tenant_paths` (canonical) / `dashboard.tenant_paths` (deprecated alias): more URL prefixes for the tenant
     * pages, chosen by tenant slug prefix.
     */
    private function tenantPathsNode(bool $deprecated): ArrayNodeDefinition
    {
        $node = (new TreeBuilder('tenant_paths'))->getRootNode();
        $node
            ->info('More URL prefixes for the tenant pages, chosen by tenant slug prefix (e.g. personal tenants "user-…" under /uptime/{tenantSlug}): each copies the tenant routes as <name_prefix><route>; links to a matching slug use them.' . ($deprecated ? ' Deprecated: use web_ui.tenant_paths.' : ''))
            ->arrayPrototype()
                ->children()
                    ->scalarNode('slug_prefix')->isRequired()->cannotBeEmpty()->end()
                    ->scalarNode('path')
                        ->isRequired()
                        ->cannotBeEmpty()
                        ->validate()
                            ->ifTrue(static fn (string $path): bool => !str_contains($path, '{tenantSlug}'))
                            ->thenInvalid('A tenant path needs the {tenantSlug} placeholder: %s')
                        ->end()
                    ->end()
                    ->scalarNode('name_prefix')->isRequired()->cannotBeEmpty()->end()
                    ->scalarNode('slug_requirement')->defaultNull()->info('Route requirement of {tenantSlug}; default: the slug prefix then [a-z0-9-]+.')->end()
                ->end()
            ->end()
            ->defaultValue([]);
        if ($deprecated) {
            $node->setDeprecated('nowo-tech/uptime-monitor-bundle', '1.11', 'The "%path%.%node%" option is deprecated: use "nowo_uptime_monitor.web_ui.tenant_paths".');
        }

        return $node;
    }

    /**
     * Whether a security.roles.<action> value is a list of role names.
     */
    private static function isRoleList(mixed $value): bool
    {
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }

        foreach ($value as $role) {
            if (!is_string($role) || $role === '') {
                return false;
            }
        }

        return true;
    }
}
