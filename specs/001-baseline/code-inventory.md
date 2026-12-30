# Code inventory — 100% traceability

**Baseline spec**: [`spec.md`](spec.md)  
**Package**: `nowo-tech/uptime-monitor-bundle`  
**Last audited**: 2026-12-30 (1.48.0, 357/357 files; `make check-spec-inventory`)

This file proves that **every production source artifact** under `src/` is referenced by the baseline specification. Test-only files under `tests/` and `*.test.ts` under `src/` are out of Packagist scope. Built assets under `Resources/public/` are documented as Vite/build outputs.

## Bundle & DI

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `DependencyInjection/Compiler/CsrfProtectionPass.php` | Fail-closed CSRF requirement | FR-DI-002, FR-SEC-005 |
| `DependencyInjection/Compiler/EntityManagerOptionPass.php` | Validates `doctrine.entity_manager` (1.26.0) and `doctrine.connection` (1.27.0) | FR-DI-002, FR-ENTITY-001 |
| `DependencyInjection/Compiler/TwigPathsPass.php` | Compiler pass | FR-DI-002 |
| `DependencyInjection/Configuration.php` | Config tree | FR-CFG-001 |
| `DependencyInjection/UptimeMonitorExtension.php` | DI extension | FR-CFG-002 |
| `UptimeMonitorBundle.php` | Bundle entry | FR-BUNDLE-001 |

## CLI

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Command/ClearDataCommand.php` | CLI maintenance | FR-CLI-004 |
| `Command/PurgeDetailCommand.php` | CLI maintenance | FR-CLI-004 |
| `Command/RollupCommand.php` | CLI maintenance | FR-CLI-004 |
| `Command/RunDueChecksCommand.php` | CLI command | FR-CLI-001 |
| `Command/SeedDemoCommand.php` | CLI demo seed | FR-CLI-002 |
| `Command/SyncSchemaCommand.php` | CLI schema sync | FR-CLI-003 |
| `Command/BackfillStatusSinceCommand.php` | CLI backfill of the status change time (1.47) | FR-CLI-004 |
| `Service/StatusSinceBackfillService.php` | Status change time backfill: one locked unit per monitor, from kept results (1.47) | FR-CLI-004, FR-CHECK-005 |
| `Service/UptimeDataClearService.php` | Data clear CLI backing | FR-CLI-004 |

## Check runners

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Check/CheckLimits.php` | Global check caps | FR-CHECK-007 |
| `Check/CheckRunnerInterface.php` | Check runner contract | FR-CHECK-001 |
| `Check/Network/SocketConnection.php` | Open socket of a TCP / SSL probe (read, write, close) | FR-CHECK-006 |
| `Check/Network/SocketConnectorInterface.php` | Socket connector contract (TCP / SSL checks, test seam) | FR-CHECK-006 |
| `Check/Network/StreamSocketConnector.php` | `stream_socket_client` connector with deadline | FR-CHECK-006 |
| `Check/DnsCheckRunner.php` | Dns check runner | FR-CHECK-004 |
| `Check/GroupCheckRunner.php` | Group check runner | FR-CHECK-004 |
| `Check/HttpCheckRunner.php` | Http check runner | FR-CHECK-004 |
| `Check/PingCheckRunner.php` | Ping check runner | FR-CHECK-004 |
| `Check/SslCheckRunner.php` | Ssl check runner (expiry, optional SPKI pinning) | FR-CHECK-004, FR-SSL-PIN-002 |
| `Check/TcpCheckRunner.php` | Tcp check runner | FR-CHECK-004 |
| `Service/CheckExecutorService.php` | Check execution orchestrator | FR-CHECK-002 |
| `Service/DueChecksRunner.php` | Due checks runner | FR-CHECK-003 |
| `Service/MonitorGoneException.php` | A monitor deleted while its check ran (1.29.0) | FR-CHECK-003 |
| `Service/StatusTransitionService.php` | Status transition & incidents | FR-CHECK-005 |
| `Support/ExceptionClass.php` | Exception class names for logs, cut at the first NUL byte (1.46.1) | FR-CHECK-005 |

## Controllers

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Controller/AbstractUptimeController.php` | Controller base | FR-CTRL-001 |
| `Controller/DashboardController.php` | Dashboard controller | FR-DASH-001 |
| `Controller/MonitorController.php` | Monitor CRUD controller | FR-MON-001 |
| `Controller/SettingsController.php` | Settings controller | FR-SETTINGS-001 |
| `Controller/StatusPageController.php` | Status page controller | FR-STATUS-001 |
| `Controller/TenantController.php` | Tenant CRUD controller | FR-TENANT-001 |
| `Resources/assets/src/dashboard-panel.ts` | Dashboard panel controller | FR-DASH-001 |
| `Resources/assets/src/poll-controller.ts` | Polling sync controller | FR-DASH-004 |

## REST API

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Controller/Api/AggregatesApiController.php` | REST API controller | FR-API-001 |
| `Controller/Api/HistoryApiController.php` | REST API controller | FR-API-001 |
| `Controller/Api/StatusApiController.php` | REST API controller | FR-API-001 |

## Persistence

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Doctrine/KeysetBatchDelete.php` | Keyset batch delete (retention purge, clear-data) | FR-RET-001, FR-RET-002 |
| `Doctrine/TablePrefixListener.php` | `doctrine.table_prefix` metadata listener (REQ-ORM-002) | FR-ENTITY-001, FR-CFG-001 |
| `Doctrine/UnitOfWorkBoundaries.php` | Tracks the running request / message / command so the private manager is dropped only at the outermost boundary (1.28.0, REQ-RUNTIME-002) | FR-WORKER-001 |
| `Doctrine/UptimeEntityManager.php` | The bundle's private entity manager (1.27.0, REQ-ARCH-001 rules 6 and 8) | FR-ENTITY-001, FR-WORKER-001 |
| `Doctrine/UptimeSavepoint.php` | Runs bulk bundle statements in a savepoint inside an application transaction (1.28.0) | FR-ENTITY-001 |
| `Doctrine/ExcludedEntityNamespaceDriver.php` | Keeps a default mapping driver of another manager from claiming the bundle entities (1.26.0) | FR-ENTITY-001 |
| `Doctrine/PrivateManagerRepositoryFactory.php` | Repository factory owned by each private manager (no leak across replaced managers, 1.27.x) | FR-ENTITY-001, FR-WORKER-001 |
| `Doctrine/UptimeRowLock.php` | Locks a bundle row for the running unit of work and reads it again (1.29.0, host application spec 239) | FR-ENTITY-001, FR-WORKER-001 |
| `Transaction/UptimeTransactionRunner.php` | Runner of every bundle write on transaction-doctrine (1.29.0, host application spec 239) | FR-ENTITY-001, FR-WORKER-001 |
| `Doctrine/UptimeManagerRegistry.php` | The bundle's view of the Doctrine registry (bundle classes → private manager) | FR-ENTITY-001 |
| `Entity/CheckAggregate.php` | Persistence model | FR-ENTITY-001 |
| `Entity/CheckResult.php` | Persistence model | FR-ENTITY-001 |
| `Entity/Incident.php` | Persistence model | FR-ENTITY-001 |
| `Entity/Monitor.php` | Persistence model | FR-ENTITY-001 |
| `Entity/Tag.php` | Persistence model | FR-ENTITY-001 |
| `Entity/Tenant.php` | Persistence model | FR-ENTITY-001 |
| `Repository/CheckAggregateRepository.php` | Repository implementation | FR-REPO-002 |
| `Repository/CheckResultRepository.php` | Repository implementation | FR-REPO-002 |
| `Repository/IncidentRepository.php` | Repository implementation | FR-REPO-002 |
| `Repository/MonitorRepository.php` | Repository implementation | FR-REPO-002 |
| `Repository/TagRepository.php` | Repository implementation | FR-REPO-002 |
| `Repository/TenantRepository.php` | Repository implementation | FR-REPO-002 |

## Forms

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Form/AbstractUptimeFormType.php` | Symfony form type | FR-FORM-001 |
| `Form/BackupImportFormType.php` | Backup import form (multipart file + import mode) | FR-FORM-001 |
| `Form/CsrfActionFormType.php` | CSRF-only action form (purge, clear statistics, delete tag) | FR-FORM-003 |
| `Form/Model/MonitorFormData.php` | Form DTO | FR-FORM-002 |
| `Form/Model/SettingsAppearanceData.php` | Form DTO | FR-FORM-002 |
| `Form/Model/SettingsGeneralData.php` | Form DTO | FR-FORM-002 |
| `Form/Model/SettingsHistoryData.php` | Form DTO | FR-FORM-002 |
| `Form/Model/SettingsReverseProxyData.php` | Form DTO | FR-FORM-002 |
| `Form/Model/TagFormData.php` | Form DTO | FR-FORM-002 |
| `Form/MonitorFormType.php` | Symfony form type | FR-FORM-001 |
| `Form/MonitorSearchFormType.php` | Client-side monitor search field of the dashboard | FR-FORM-001 |
| `Form/SettingsAppearanceFormType.php` | Symfony form type | FR-FORM-001 |
| `Form/SettingsGeneralFormType.php` | Symfony form type | FR-FORM-001 |
| `Form/SettingsHistoryFormType.php` | Symfony form type | FR-FORM-001 |
| `Form/SettingsReverseProxyFormType.php` | Symfony form type | FR-FORM-001 |
| `Form/TagFormType.php` | Symfony form type | FR-FORM-001 |
| `Form/TenantFormType.php` | Symfony form type | FR-FORM-001 |
| `Resources/assets/src/monitor-form-modal.ts` | Monitor modal form | FR-MON-006 |

## Domain models

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Enum/AggregatePeriod.php` | Domain enum | FR-MDL-001 |
| `Enum/CheckStatus.php` | Domain enum | FR-MDL-001 |
| `Enum/MonitorType.php` | Domain enum | FR-MDL-001 |
| `Model/CheckResultDto.php` | Domain model | FR-MDL-002 |
| `Model/IncidentSnapshot.php` | Scalar view of an incident and its monitor for host ACLs (1.25) | FR-EVENT-001 |

## Application services

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/assets/src/api-client.ts` | Dashboard API client | FR-API-001 |
| `Resources/assets/src/chart-theme.ts` | Chart.js theme | FR-UI-011 |
| `Resources/assets/src/dashboard-events-url.ts` | Events URL builder | FR-API-003 |
| `Resources/assets/src/dashboard-ui.ts` | Dashboard UI helpers | FR-DASH-001 |
| `Resources/assets/src/dashboard-update.ts` | Dashboard DOM updater | FR-DASH-002 |
| `Resources/assets/src/history-bar.ts` | Uptime history bar widget | FR-VIEW-011 |
| `Resources/assets/src/uptime-monitor-detail.ts` | Monitor detail page | FR-MON-007 |
| `Service/AggregateChartService.php` | Chart data builder | FR-AGG-002 |
| `Service/AggregateService.php` | Aggregate rollup | FR-AGG-001 |
| `Service/CheckLatencyNormalizer.php` | Latency normalization | FR-METRICS-002 |
| `Service/DashboardSyncDispatcher.php` | Dashboard sync events | FR-DASH-002 |
| `Service/DashboardViewBuilder.php` | Dashboard view model | FR-DASH-001 |
| `Service/DemoSeedService.php` | Demo seed data | FR-CLI-002 |
| `Service/DetailRetentionService.php` | Detail retention purge | FR-RET-001 |
| `Service/MonitorBackupService.php` | Monitor JSON backup | FR-MON-004 |
| `Service/MonitorFactory.php` | Monitor entity factory | FR-MON-002 |
| `Service/NotificationService.php` | Alert dispatch | FR-NOTIF-004 |
| `Service/SummaryPayloadBuilder.php` | Status summary payload | FR-API-002 |
| `Service/TenantDashboardSerializer.php` | Tenant dashboard JSON | FR-TENANT-002 |
| `Service/TenantSettingsMapper.php` | Tenant settings mapping | FR-TENANT-003 |
| `Service/UptimeMetricsService.php` | Uptime percentages and history bar segments | FR-METRICS-001 |
| `Translation/UptimeTranslation.php` | Translation helper | FR-I18N-003 |

## Notifications

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Notification/Channel/EmailNotificationChannel.php` | Notification channel impl | FR-NOTIF-002 |
| `Notification/Channel/WebhookNotificationChannel.php` | Notification channel impl | FR-NOTIF-002 |
| `Notification/NotificationChannelInterface.php` | Notification channel contract | FR-NOTIF-001 |
| `Notification/NotificationDeliveryException.php` | Redacted delivery failure (REQ-OBS-001) | FR-NOTIF-002 |
| `Notification/UptimeAlert.php` | Notification payload | FR-NOTIF-003 |

## Security

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Security/AllowAllUptimeMonitorAccessChecker.php` | Permissive checker when `security.allow_unauthenticated` is true (demo/dev only) | FR-SEC-001 |
| `Security/ConfigurableUptimeMonitorAccessChecker.php` | Configurable access checker | FR-SEC-001 |
| `Security/TenantAwareUptimeMonitorAccessCheckerInterface.php` | Per-tenant access decisions for host-owned tenants | FR-SEC-002 |
| `EventSubscriber/UptimeMonitorAccessSubscriber.php` | Enforces the access checker on admin/manage controllers (public status page excluded) | FR-SEC-001 |
| `Security/MonitorAwareUptimeMonitorAccessCheckerInterface.php` | Monitor-level read access (`canViewMonitor`, 1.21) | FR-SEC-002 |
| `EventSubscriber/TenantProvisioningSubscriber.php` | `multi_tenant.provisioner`: creates a missing tenant after the access check (1.21) | FR-SEC-002 |
| `Tenant/MissingTenantProvisionerInterface.php` | Host contract of `multi_tenant.provisioner` (1.21) | FR-SEC-002 |
| `Security/MonitorReadScope.php` | Narrows the monitor page for users without tenant access (1.21) | FR-SEC-002 |
| `Security/MonitorUrlSsrfGuard.php` | URL/HTML policy | FR-SEC-004 |
| `Security/SecretRedactor.php` | Credential masking / backup redaction | FR-SEC-006 |
| `Security/UptimeMonitorAccessCheckerInterface.php` | Access checker contract | FR-SEC-001 |
| `Service/MonitorRetryService.php` | Monitor retry policy | FR-MON-003 |

## Twig PHP

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Twig/UptimeUiExtension.php` | Twig extension | FR-TWIG-001 |

## Persistence integration

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Service/SchemaSyncService.php` | Schema sync | FR-CLI-003 |
| `EventSubscriber/ClosedEntityManagerSubscriber.php` | Replaces a closed EntityManager before a bundle route runs (workers without kernel reset) | FR-ENTITY-001, FR-WORKER-001 |
| `EventSubscriber/StorageFailureSubscriber.php` | 503 + Retry-After / 409 for storage failures on the bundle routes (1.29.0, host application spec 239) | FR-ENTITY-001, FR-WORKER-001 |
| `EventSubscriber/WorkerBoundaryResetListener.php` | Drops the bundle's private entity manager at the outermost worker boundaries (REQ-RUNTIME-002; outermost since 1.28.0) | FR-ENTITY-001, FR-WORKER-001 |

## Async messaging

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Message/RunDueChecksMessage.php` | Async message | FR-MSG-001 |
| `MessageHandler/RunDueChecksMessageHandler.php` | Async message handler | FR-MSG-002 |

## Scheduler

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Schedule/UptimeMonitorScheduleProvider.php` | Scheduler provider | FR-SCHED-001 |

## Monitor helpers

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Monitor/HttpHeaderParser.php` | Monitor settings helper | FR-MON-005 |
| `Monitor/MonitorSettings.php` | Monitor settings helper | FR-MON-005 |
| `Monitor/SpkiPins.php` | SSL monitor SPKI pins (parse, validate, hash a certificate) | FR-CHECK-004, FR-SSL-PIN-001 |
| `Monitor/StatusCodeMatcher.php` | Monitor settings helper | FR-MON-005 |
| `Monitor/TenantSettings.php` | Monitor settings helper | FR-MON-005 |

## Events

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Event/MonitorQuotaCheckEvent.php` | Cancellable host quota check before a monitor is created or resumed (1.21) | FR-EVENT-002 |
| `Event/MonitorRecoveredEvent.php` | Dispatched when an incident resolves | FR-EVENT-001 |
| `Event/MonitorsAppliedEvent.php` | Dispatched per tenant after `nowo:uptime:apply-monitors` commits (keys, ids, changed fields; no secrets) | FR-APPLY-005 |
| `Event/MonitorWentDownEvent.php` | Dispatched when an incident opens | FR-EVENT-001 |
| `Event/StatusPageMonitorsEvent.php` | The monitors a public status page shows (host filter) | FR-EVENT-002 |
| `Event/UptimeEvents.php` | Event names a host listens to (`MONITOR_QUOTA_CHECK`, 1.21) | FR-EVENT-002 |
| `Event/MonitorCreatedEvent.php` | After-commit, id-only: monitor created from the admin UI (1.25) | FR-EVENT-002 |
| `Event/MonitorUpdatedEvent.php` | After-commit, id-only: admin UI edit with changed field names (1.25) | FR-EVENT-002 |
| `Event/MonitorDeletedEvent.php` | After-commit, id-only: admin UI delete (1.25) | FR-EVENT-002 |
| `Event/MonitorPausedEvent.php` | After-commit, id-only: admin UI pause / resume (1.25) | FR-EVENT-002 |
| `Event/UptimePageEvent.php` | Host header actions and sections of the dashboard and monitor pages | FR-EVENT-002 |
| `Event/MonitorShowLiveUpdatesEvent.php` | Monitor page live updates per request (1.30): history URL or none, script root attributes (validated names) | FR-EVENT-002 |
| `Event/CheckConnectionEvent.php` | TCP / SSL connection attempt of a check (1.46; listener failures logged, never change the result) | FR-EVENT-002 |

## Routing & tenants

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Routing/TenantPathUrlGenerator.php` | Router decorator: tenant links to the `web_ui.tenant_paths` copy of a slug | FR-ROUTE-002 |
| `Routing/TenantPaths.php` | Tenant path matching (slug prefix → route copy) | FR-ROUTE-002 |
| `EventSubscriber/TenantPathGuardSubscriber.php` | `web_ui.strict_tenant_paths`: 404 for a tenant under another path copy (1.21) | FR-ROUTE-002 |
| `Routing/UptimeMonitorRouteLoader.php` | Route import `type: nowo_uptime_monitor` (prefix with `{tenantSlug}`, tenant path copies) | FR-ROUTE-001 |
| `Service/TenantProvisioner.php` | Host-owned tenants: ensure / enable / disable | FR-TENANT-001 |
| `Service/TenantProvisionerInterface.php` | Port of the host-owned tenant provisioning (1.25) | FR-TENANT-001 |

## UI page contract

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Ui/UiFramework.php` | UI framework selector (deprecated: pages follow nowo_ui_kit.css_framework) | FR-UI-003 |
| `Ui/UptimePages.php` | UiKit page contract plumbing: layout, per-page templates, form themes (REQ-UI-003) | FR-UI-003 |
| `Ui/UptimeAreaNav.php` | UiKit area-nav provider (tenant + settings navigation) | FR-UI-004 |
| `Form/SettingsStatusPageFormType.php` | Settings → Status page form (visibility, monitors shown) | FR-UI-006 |
| `Form/Model/SettingsStatusPageData.php` | Settings → Status page form model | FR-UI-006 |
| `Ui/SettingsSections.php` | Settings screens the host keeps (`web_ui.settings.sections`, per tenant with `sections_resolver`) | FR-UI-006 |
| `Ui/SettingsSectionsResolverInterface.php` | Host contract of `web_ui.settings.sections_resolver` (1.21) | FR-UI-006 |
| `Controller/SummaryController.php` | Tenant status summary page (`nowo_uptime_summary`) | FR-UI-007 |
| `Service/StatusSummary.php` | Active monitors, counts per status and overall status of a tenant | FR-UI-007 |
| `Ui/UptimeActions.php` | Page actions by access (dashboard header, New monitor with the tenant limit, monitor edit / pause / delete) | FR-UI-005 |
| `Ui/MonitorShowLayout.php` | Monitor page layout of `web_ui.monitor_show` (slots, region order, log and header options; 1.30) | FR-UI-005 |
| `Ui/MonitorLogSort.php` | Sortable check log of the monitor page (`log_sort` / `log_dir`, 1.30) | FR-UI-005 |
| `Ui/MonitorHeaderActions.php` | Icon buttons of the monitor page header (`web_ui.monitor_show.header.icons`, 1.30) | FR-UI-005 |
| `Ui/MonitorHeaderMeta.php` | Monitor page header meta line and status "since" (`web_ui.monitor_show.header.meta` / `status_since`, 1.47) | FR-UI-005 |
| `Ui/NewMonitorState.php` | New monitor for a host-placed opener (1.22, UM-6): form URL, label, disabled reason at the monitor limit | FR-UI-005 |

## Tenant limits

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Limits/TenantLimitsInterface.php` | Per-tenant limits port (`limits.provider`) | FR-LIMIT-001 |
| `Limits/ConfigurableTenantLimits.php` | Default limits from `limits.max_monitors` / `min_interval_seconds` | FR-LIMIT-001 |
| `Limits/TenantQuota.php` | Monitors a tenant may still add | FR-LIMIT-001 |

## Frontend TypeScript

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/assets/src/mercure-subscriber.ts` | Mercure SSE subscriber | FR-DASH-003 |
| `Resources/assets/src/uptime-dashboard.ts` | Dashboard entrypoint | FR-UI-010 |
| `Resources/assets/src/uptime-logger.ts` | Frontend logger | FR-UI-012 |
| `Resources/assets/src/vite-env.d.ts` | Vite type shims | FR-BUILD-002 |
| `Resources/public/assets/monitor-form-modal-D3aI7m2R.js` | Built frontend asset: the hashed Vite chunk imported by `uptime-dashboard.js` and `uptime-monitor-detail.js` (rename the row when a build changes the hash) | FR-BUILD-001 |
| `Resources/public/assets/monitor-form-modal-Dv2liSJx.js` | Built frontend asset of an earlier build, still in the repository and no longer imported | FR-BUILD-001 |
| `Resources/public/auto.css` | Built frontend asset | FR-BUILD-001 |
| `Resources/public/history-bar.css` | Built frontend asset | FR-BUILD-001 |
| `Resources/public/uptime-dashboard.css` | Built frontend asset | FR-BUILD-001 |
| `Resources/public/uptime-dashboard.js` | Built frontend asset | FR-BUILD-001 |
| `Resources/public/uptime-monitor-detail.js` | Built frontend asset | FR-BUILD-001 |
| `Resources/public/uptime-theme.css` | Built frontend asset | FR-BUILD-001 |

## SCSS themes

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/assets/scss/README.md` | SCSS maintainer notes | FR-STYLE-001 |
| `Resources/assets/scss/_base.scss` | SCSS partial/theme | FR-STYLE-001 |
| `Resources/assets/scss/_forms-settings.scss` | SCSS partial/theme | FR-STYLE-001 |
| `Resources/assets/scss/_forms.scss` | SCSS partial/theme | FR-STYLE-001 |
| `Resources/assets/scss/_host-theme.scss` | SCSS partial/theme | FR-STYLE-001 |
| `Resources/assets/scss/_kuma.scss` | SCSS partial/theme | FR-STYLE-001 |
| `Resources/assets/scss/_mixins.scss` | SCSS partial/theme | FR-STYLE-001 |
| `Resources/assets/scss/_phone.scss` | SCSS partial/theme (phone layout of the lists and figures, 1.24) | FR-STYLE-001 |
| `Resources/assets/scss/_settings.scss` | SCSS partial/theme | FR-STYLE-001 |
| `Resources/assets/scss/_table-view.scss` | SCSS partial (table dashboard, since 1.12) | FR-STYLE-001, FR-UI-005 |
| `Resources/assets/scss/_variables.scss` | SCSS partial/theme | FR-STYLE-001 |
| `Resources/assets/scss/uptime-dashboard.scss` | SCSS partial/theme | FR-STYLE-001 |
| `Resources/assets/scss/_ui-contract.scss` | SCSS partial/theme (UiKit page contract tokens / layout) | FR-STYLE-001 |
| `Resources/assets/scss/uptime-theme.scss` | SCSS partial/theme | FR-STYLE-001 |

## Symfony config

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/config/doctrine/CheckAggregate.orm.xml` | XML mapping (1.27.0, `doctrine.mapping_type: xml`) | FR-ENTITY-001 |
| `Resources/config/doctrine/CheckResult.orm.xml` | XML mapping (1.27.0, `doctrine.mapping_type: xml`) | FR-ENTITY-001 |
| `Resources/config/doctrine/Incident.orm.xml` | XML mapping (1.27.0, `doctrine.mapping_type: xml`) | FR-ENTITY-001 |
| `Resources/config/doctrine/Monitor.orm.xml` | XML mapping (1.27.0, `doctrine.mapping_type: xml`) | FR-ENTITY-001 |
| `Resources/config/doctrine/Tag.orm.xml` | XML mapping (1.27.0, `doctrine.mapping_type: xml`) | FR-ENTITY-001 |
| `Resources/config/doctrine/Tenant.orm.xml` | XML mapping (1.27.0, `doctrine.mapping_type: xml`) | FR-ENTITY-001 |
| `Resources/config/routes.yaml` | Service wiring | FR-DI-001 |
| `Resources/config/services.yaml` | Service wiring | FR-DI-001 |

## Translations

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/translations/NowoUptimeMonitorBundle.de.yaml` | i18n messages | FR-I18N-004 |
| `Resources/translations/NowoUptimeMonitorBundle.en.yaml` | i18n messages | FR-I18N-004 |
| `Resources/translations/NowoUptimeMonitorBundle.es.yaml` | i18n messages | FR-I18N-004 |
| `Resources/translations/NowoUptimeMonitorBundle.fr.yaml` | i18n messages | FR-I18N-004 |
| `Resources/translations/NowoUptimeMonitorBundle.it.yaml` | i18n messages | FR-I18N-004 |
| `Resources/translations/NowoUptimeMonitorBundle.nl.yaml` | i18n messages | FR-I18N-004 |
| `Resources/translations/NowoUptimeMonitorBundle.pt.yaml` | i18n messages | FR-I18N-004 |

## Twig views

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Resources/views/_history_bar.html.twig` | Shared partial template | FR-VIEW-010 |
| `Resources/views/_legacy_layout.html.twig` | Deprecated bridge around a 1.x layout (uptime_content) | FR-VIEW-001 |
| `Resources/views/_robots.html.twig` | Shared partial template (noindex meta) | FR-VIEW-010 |
| `Resources/views/_stylesheets.html.twig` | Shared partial template | FR-VIEW-010 |
| `Resources/views/dashboard/_events_body.html.twig` | Dashboard template | FR-VIEW-003 |
| `Resources/views/dashboard/_layout_fragment.html.twig` | Layout template | FR-VIEW-001 |
| `Resources/views/dashboard/_quick_stats.html.twig` | Dashboard template | FR-VIEW-003 |
| `Resources/views/dashboard/_sidebar_group_header.html.twig` | Dashboard template | FR-VIEW-003 |
| `Resources/views/dashboard/_sidebar_row.html.twig` | Dashboard template | FR-VIEW-003 |
| `Resources/views/dashboard/_sidebar_tree.html.twig` | Dashboard template | FR-VIEW-003 |
| `Resources/views/dashboard/_table_view.html.twig` | Table dashboard (`web_ui.dashboard.view: table`, since 1.12) | FR-VIEW-003, FR-UI-005 |
| `Resources/views/dashboard/index.html.twig` | Dashboard template | FR-VIEW-003 |
| `Resources/views/monitor/_monitor_edit_modal.html.twig` | Monitor UI template | FR-VIEW-004 |
| `Resources/views/monitor/_monitor_form_body.html.twig` | Monitor UI template | FR-VIEW-004 |
| `Resources/views/monitor/_monitor_form_fields.html.twig` | Monitor UI template | FR-VIEW-004 |
| `Resources/views/monitor/_monitor_form_modal.html.twig` | Monitor UI template | FR-VIEW-004 |
| `Resources/views/monitor/_push_health.html.twig` | Server health view of a push monitor: credentials, gauges, disks, charts ([spec 003](../003-push-monitors/spec.md)) | FR-VIEW-004, FR-PUSH-006 |
| `Resources/views/monitor/_log_macros.html.twig` | Check log header cells (sortable, number alignment; 1.30) | FR-VIEW-004 |
| `Resources/views/monitor/form.html.twig` | Monitor UI template | FR-VIEW-004 |
| `Resources/views/monitor/show.html.twig` | Monitor UI template | FR-VIEW-004 |
| `Resources/views/settings/about.html.twig` | Settings UI template | FR-VIEW-002 |
| `Resources/views/settings/appearance.html.twig` | Settings UI template | FR-VIEW-002 |
| `Resources/views/settings/backup.html.twig` | Settings UI template | FR-VIEW-002 |
| `Resources/views/settings/general.html.twig` | Settings UI template | FR-VIEW-002 |
| `Resources/views/settings/history.html.twig` | Settings UI template | FR-VIEW-002 |
| `Resources/views/settings/notifications.html.twig` | Settings UI template | FR-VIEW-002 |
| `Resources/views/settings/section.html.twig` | Settings UI template | FR-VIEW-002 |
| `Resources/views/settings/status_page.html.twig` | Settings → Status page (visibility, monitors shown; since 1.13) | FR-VIEW-002, FR-UI-006 |
| `Resources/views/settings/tags.html.twig` | Settings UI template | FR-VIEW-002 |
| `Resources/views/status/index.html.twig` | Twig template | FR-VIEW-001 |
| `Resources/views/summary/index.html.twig` | Tenant status summary page (since 1.13, [spec 003](../003-push-monitors/spec.md)) | FR-VIEW-001, FR-UI-007 |
| `Resources/views/tenant/form.html.twig` | Twig template | FR-VIEW-001 |
| `Resources/views/tenant/index.html.twig` | Twig template | FR-VIEW-001 |

## Push monitors

Since 1.14 — see [`003-push-monitors`](../003-push-monitors/spec.md).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Controller/PushController.php` | Unauthenticated ingest `POST <push.path>/{key}`: bearer token, optional signature, body cap, rate limit, uniform 401 | FR-PUSH-001, FR-PUSH-002, FR-PUSH-004 |
| `Push/PushCredentials.php` | URL key (128 random bits), token issue / revoke / constant-time verify, derived HMAC signing secret | FR-PUSH-002, FR-PUSH-003 |
| `Push/PushPayload.php` | Strict JSON schema of a push (known keys, ranges, at most 32 disks; errors never echo input) | FR-PUSH-004 |
| `Push/PushThresholds.php` | Warning / critical limits per metric and the status of a sample | FR-PUSH-005 |
| `Check/PushCheckRunner.php` | Judges the last push on each interval; no push within interval + grace is down | FR-PUSH-005, FR-CHECK-001 |
| `Push/PushMetricsSeries.php` | Server health view: gauges of the last sample and chart series of the stored checks | FR-PUSH-006 |
| `Resources/assets/src/push-health.ts` | Server health charts (Chart.js, host palette) | FR-PUSH-006, FR-UI-010 |
| `Resources/public/agent/uptime-push-agent.sh` | Reference POSIX agent served with the bundle assets (reads `/proc` and `df`, config parsed never sourced) | FR-PUSH-007 |

## Monitors as code

Since 1.18 — `nowo:uptime:apply-monitors` (see [`docs/PUSH-MONITORS.md`](../../docs/PUSH-MONITORS.md#monitors-as-code)).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Command/ApplyMonitorsCommand.php` | Options, stdout JSON, exit codes; no token option | FR-APPLY-001 |
| `Apply/MonitorFileParser.php` | Monitors file schema v1: strict keys, ranges, unique keys and URL keys; errors as JSON pointer + code | FR-APPLY-002 |
| `Apply/MonitorFileSpec.php` | Validated file: entries per tenant slug, file SHA-256 | FR-APPLY-002 |
| `Apply/PushMonitorSpec.php` | One validated push entry with its defaults | FR-APPLY-002 |
| `Apply/PushTokenFileReader.php` | Token intake: 0600 regular file or non-interactive stdin, 64 KiB cap, hashed at once | FR-APPLY-003 |
| `Apply/PushTokenPolicy.php` | Token format (64–128 lowercase hex) and minimum-entropy rules | FR-APPLY-003 |
| `Apply/ExternalPushTokens.php` | Token hashes per entry key; dumps show keys only, not serializable | FR-APPLY-003 |
| `Apply/TokenSourceSystem.php` | System calls behind the token intake (test seam) | FR-APPLY-003 |
| `Apply/NativeTokenSourceSystem.php` | Native lstat / open / fstat / isatty / euid | FR-APPLY-003 |
| `Apply/MonitorApplier.php` | Plan + write under tenant locks in one transaction; create / update / unchanged / prune; UI monitors untouched | FR-APPLY-004 |
| `Apply/MonitorApplierInterface.php` | Port of the apply engine for host code (1.25) | FR-APPLY-004 |
| `Apply/ApplyResult.php` | Output lists (no field can hold a secret) | FR-APPLY-001 |
| `Apply/ApplyError.php` | One refusal: path, code, exit class | FR-APPLY-001 |
| `Apply/ApplyRefusedException.php` | Refusal carrying codes only, no previous | FR-APPLY-006 |
| `Apply/ApplyFailedException.php` | Write failure replacing the database exception (class only, no previous) | FR-APPLY-006 |
| `Resources/schema/apply-monitors.v1.json` | JSON Schema of the monitors file, shipped for CI linting | FR-APPLY-002 |

## SearchKit provider

Since 1.32 — monitors in the SearchKit palette (see [`docs/USAGE.md`](../../docs/USAGE.md#searchkit-monitors-132)).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Search/MonitorSearchHit.php` | One search result (name, origin-only target, status) | FR-SEARCH-001 |
| `Search/MonitorSearchMapper.php` | Monitor to search hit | FR-SEARCH-001 |
| `Search/MonitorSearchTenantResolverInterface.php` | Tenant of a palette request (host hook) | FR-SEARCH-001 |
| `Search/RequestMonitorSearchTenantResolver.php` | Default tenant resolver (route `tenantSlug`) | FR-SEARCH-001 |
| `Search/MonitorSearchUrl.php` | Origin-only display of a target; fails closed | FR-SEARCH-002 |
| `Search/MonitorSearchVisibility.php` | Monitors the user may see | FR-SEARCH-001 |
| `Search/SearchKit/MonitorSearchDefinition.php` | SearchKit entity definition (group `uptime_monitors`) | FR-SEARCH-001 |
| `Search/MonitorSearchTenants.php` | Tenants of one search (1.34: several tenants, scope event) | FR-SEARCH-001 |
| `Search/MonitorSearchTenantsResolverInterface.php` | Host hook: the tenants a viewer searches (1.34) | FR-SEARCH-001 |
| `Event/MonitorSearchScopeEvent.php` | Narrows the searched tenants, host scope chip (1.34) | FR-SEARCH-001 |
| `Event/MonitorSearchAccessEvent.php` | Grants or denies the monitor search per tenant (1.34) | FR-SEARCH-001 |
| `Security/SearchAwareUptimeMonitorAccessCheckerInterface.php` | `canSearch()`: search permission per tenant (1.34) | FR-SEARCH-001 |

## Monitor change audit

Since 1.33 — audit trail of monitor changes (see [`005-monitor-change-audit/spec.md`](../005-monitor-change-audit/spec.md)).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Audit/MonitorAuditState.php` | Audited state of a monitor and the field diff (origin-only URLs, write-only markers) | FR-AUDIT-002, FR-AUDIT-003 |
| `Audit/MonitorFieldChange.php` | One field change: before / after or `replaced` / `cleared` | FR-AUDIT-003 |
| `Audit/MonitorChangeCapture.php` | Per-run onFlush / postFlush capture of the private manager | FR-AUDIT-001 |
| `Audit/MonitorChangeScope.php` | Outermost / nested run of the runner as the audit sees it | FR-AUDIT-001, FR-AUDIT-004 |
| `Audit/MonitorChangeRecorder.php` | Actor, history insert, after-commit dispatch | FR-AUDIT-001, FR-AUDIT-005 |
| `Audit/MonitorChangeOutbox.php` | Events of a run inside an application transaction | FR-AUDIT-004 |
| `Audit/MonitorChangeOutboxListener.php` | Releases the outbox at the end of each unit of work | FR-AUDIT-004 |
| `Audit/MonitorChangeSource.php` | Write path names | FR-AUDIT-001 |
| `Audit/MonitorChangeActorResolverInterface.php` | Who changes monitors (host hook) | FR-AUDIT-006 |
| `Audit/TokenStorageActorResolver.php` | Default actor: the security token's user identifier | FR-AUDIT-006 |
| `Audit/MonitorChangeHistory.php` | History read, retention purge, actor anonymisation | FR-AUDIT-005, FR-AUDIT-006 |
| `Command/PurgeMonitorChangesCommand.php` | `nowo:uptime:purge-monitor-changes` | FR-AUDIT-006 |
| `Entity/MonitorChange.php` | `uptime_monitor_change` row | FR-AUDIT-005 |
| `Event/MonitorChangedEvent.php` | After-commit event with the structured diff | FR-AUDIT-004 |
| `Resources/config/doctrine/MonitorChange.orm.xml` | XML mapping of the history entity | FR-AUDIT-005 |
| `Resources/views/monitor/_change_history.html.twig` | Read-only history section of the monitor page | FR-AUDIT-005 |

## Cross-tenant ports and shares

Since 1.35 — host application spec 225 T005a (see [`006-cross-tenant-ports-and-shares/spec.md`](../006-cross-tenant-ports-and-shares/spec.md)).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Query/MonitorQueryInterface.php` | Cross-tenant read port | FR-PORT-001 |
| `Query/DoctrineMonitorQuery.php` | Default read port on the bundle manager (scalar results) | FR-PORT-001 |
| `Query/MonitorListCriteria.php` | Scope (slugs, granted monitors) and filters | FR-PORT-001 |
| `Query/MonitorListSort.php` | Sort keys | FR-PORT-001 |
| `Query/MonitorListStatus.php` | Status filter | FR-PORT-001 |
| `Query/MonitorRef.php` | One monitor bound to its tenant | FR-PORT-001 |
| `Query/MonitorView.php` | Monitor read model | FR-PORT-001 |
| `Query/LatestCheckView.php` | Latest check read model | FR-PORT-001 |
| `Query/MonitorCounts.php` | Plan usage counts | FR-PORT-001 |
| `Query/CheckAggregateQueryInterface.php` | Rollup read port (1.36) | FR-REPORT-001 |
| `Query/DoctrineCheckAggregateQuery.php` | Default rollup read port (scalar DQL) | FR-REPORT-001 |
| `Query/CheckAggregateTotals.php` | Per-monitor rollup totals read model | FR-REPORT-001 |
| `Query/CheckAggregateView.php` | Rollup bucket read model | FR-REPORT-001 |
| `Query/IncidentQueryInterface.php` | Incident read port (1.36) | FR-REPORT-002 |
| `Query/DoctrineIncidentQuery.php` | Default incident read port (scalar DQL, native downtime sums) | FR-REPORT-002 |
| `Query/IncidentView.php` | Incident read model | FR-REPORT-002 |
| `Query/IncidentDowntime.php` | Per-monitor downtime read model | FR-REPORT-002 |
| `Query/IncidentDowntimeSql.php` | Per-platform downtime SQL (internal) | FR-REPORT-002 |
| `Query/MonitorScope.php` | Scope of the report reads | FR-REPORT-003 |
| `Query/MonitorScopeFilter.php` | Scope condition on a query builder (internal) | FR-REPORT-003 |
| `Query/ReadRow.php` | Scalar row conversions (internal) | FR-REPORT-001 |
| `Service/BulkTenantProvisionerInterface.php` | `setEnabledMany()` port | FR-PORT-002 |
| `Security/MonitorIdAwareUptimeMonitorAccessCheckerInterface.php` | `canViewMonitorId()` | FR-PORT-003 |
| `Security/MonitorViewDecision.php` | Id form first, entity form otherwise | FR-PORT-003 |
| `Repository/MonitorRepositoryInterface.php` | `findInTenant()` | FR-PORT-004 |
| `Share/MonitorSharesInterface.php` | Share port | FR-SHARE-001 |
| `Share/MonitorShares.php` | Shares on the bundle manager (idempotent create) | FR-SHARE-001, FR-SHARE-003 |
| `Share/MonitorSharePolicyInterface.php` | Host policy (who a monitor may be shared with) | FR-SHARE-002 |
| `Share/DenyAllMonitorSharePolicy.php` | Default policy: deny | FR-SHARE-002 |
| `Share/MonitorShareView.php` | Share read model | FR-SHARE-001 |
| `Share/MonitorShareRefusedException.php` | Refused share | FR-SHARE-001 |
| `Share/Entity/MonitorShare.php` | `uptime_monitor_share` row (opt-in mapping) | FR-SHARE-004 |
| `Resources/config/doctrine-share/MonitorShare.orm.xml` | XML mapping of the share entity | FR-SHARE-004 |
| `Doctrine/ExactUserIdentifierCollationListener.php` | Binary NO PAD user identifier column | FR-SHARE-004 |
| `Chart/ChartSeriesFormatter.php` | Chart-ready history series | FR-PORT-005 |
| `Twig/ChartSeriesExtension.php` | `nowo_uptime_chart_series()` | FR-PORT-005 |

## Servers overview

Since 1.41 — host application request 2026-11-30 (see [`008-servers-overview/spec.md`](../008-servers-overview/spec.md)).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Controller/ServersController.php` | Servers overview page (`nowo_uptime_servers`) | FR-SERVERS-001, FR-SERVERS-005, FR-SERVERS-007 |
| `Servers/ServersOverview.php` | Scope, access, status, levels, filters and order (two queries; keyset pages for a monitor-aware checker) | FR-SERVERS-002, FR-SERVERS-003, FR-SERVERS-004, FR-SERVERS-006, FR-SERVERS-010 |
| `Servers/ServersCriteria.php` | Whitelisted filters and sort | FR-SERVERS-005 |
| `Servers/ServersResult.php` | Rows and the truncation flag | FR-SERVERS-009 |
| `Servers/ServerRow.php` | One server read model | FR-SERVERS-002 |
| `Servers/ServerStatus.php` | Status enum (no data first) | FR-SERVERS-002 |
| `Servers/ServersBreach.php` | Threshold filter enum | FR-SERVERS-005 |
| `Servers/ServersSort.php` | Sort key whitelist | FR-SERVERS-005 |
| `Query/LatestSample.php` | Latest check with its sample | FR-SERVERS-004 |
| `Form/ServersFilterFormType.php` | GET filter form (name, status, breach) | FR-SERVERS-005 |
| `Resources/views/servers/index.html.twig` | UiKit list page | FR-SERVERS-001 |
| `Resources/assets/scss/_servers.scss` | Level marks and layout of the servers page | FR-SERVERS-001 |

## Runtime settings

Since 1.43 — REQ-RUNTIME-004 (see [`009-runtime-settings/spec.md`](../009-runtime-settings/spec.md)).

| Source file | Spec section | Requirement IDs |
| --- | --- | --- |
| `Settings/UptimeMonitorConfigProviderInterface.php` | The settings port (`current()`) | FR-RTS-001, FR-RTS-004 |
| `Settings/UptimeMonitorConfig.php` | Validated, clamped settings; fail closed; env-only guards | FR-RTS-003, FR-RTS-006, FR-RTS-007 |
| `Settings/UptimeMonitorSettings.php` | Declared settings (type, default, secret, env-only) | FR-RTS-005, FR-RTS-006 |
| `Settings/ConfiguredUptimeMonitorConfigProvider.php` | Default provider: configuration and env | FR-RTS-002 |
| `Settings/InstanceSettingsUptimeMonitorConfigProvider.php` | Opt-in provider: `uptime_monitor` Instance Settings section | FR-RTS-002, FR-RTS-008 |
| `Settings/BoundedUptimeMonitorConfigProvider.php` | Env-only guards over every provider | FR-RTS-007 |
| `Settings/UptimeMonitorSettingsSection.php` | Instance Settings section (runtime keys only) | FR-RTS-002, FR-RTS-006 |

## Coverage summary

| Category | Files | Mapped |
| --- | ---: | ---: |
| Bundle & DI | 6 | 6 |
| CLI | 9 | 9 |
| Check runners | 16 | 16 |
| Controllers | 8 | 8 |
| REST API | 3 | 3 |
| Persistence | 22 | 22 |
| Forms | 18 | 18 |
| Domain models | 5 | 5 |
| Application services | 22 | 22 |
| Notifications | 5 | 5 |
| Security | 12 | 12 |
| Twig PHP | 1 | 1 |
| Persistence integration | 4 | 4 |
| Async messaging | 2 | 2 |
| Scheduler | 1 | 1 |
| Monitor helpers | 5 | 5 |
| Events | 13 | 13 |
| Routing & tenants | 6 | 6 |
| UI page contract | 15 | 15 |
| Tenant limits | 3 | 3 |
| Frontend TypeScript | 12 | 12 |
| SCSS themes | 14 | 14 |
| Symfony config | 8 | 8 |
| Translations | 7 | 7 |
| Twig views | 33 | 33 |
| Push monitors | 8 | 8 |
| Monitors as code | 16 | 16 |
| SearchKit provider | 12 | 12 |
| Monitor change audit | 16 | 16 |
| Cross-tenant ports and shares | 36 | 36 |
| Servers overview | 12 | 12 |
| Runtime settings | 7 | 7 |
| **Total production sources** | **357** | **357** |

Audit: `find src -type f ! -path '*/assets/dist/*' ! -name '*.test.ts' | wc -l` → **357** (2026-12-30, 1.48.0; co-located `*.test.ts` excluded). `make check-spec-inventory` (run by `make release-check`) checks every row, stale rows and this total.
