# Feature Specification: UptimeMonitorBundle baseline (100% code coverage)

**Feature Branch**: `001-baseline`  
**Created**: 2026-07-07  
**Status**: Active  
**Input**: Backfill GitHub Spec Kit baseline documenting 100% of production code in `src/`.

**Related docs**: [`docs/SPEC-DRIVEN-DEVELOPMENT.md`](../../docs/SPEC-DRIVEN-DEVELOPMENT.md), [`docs/CONFIGURATION.md`](../../docs/CONFIGURATION.md), [`docs/USAGE.md`](../../docs/USAGE.md)  
**Code inventory (traceability)**: [`code-inventory.md`](code-inventory.md)

---

## Summary

**Package**: `nowo-tech/uptime-monitor-bundle`  
**Configuration root**: `uptime_monitor`


Symfony bundle for **synthetic uptime monitoring** (Uptime Kuma-style): HTTP/TCP/DNS/SSL/Ping/Group checks, multi-tenant dashboard, status pages, retention/aggregates, notifications, and optional Mercure or polling sync.

---

## User Scenarios & Testing

### US-01 — Configure and run scheduled checks (Priority: P1)

As an operator, I define monitors per tenant and the scheduler executes due checks on interval.

**Acceptance**: `RunDueChecksCommand` / `UptimeMonitorScheduleProvider` invoke `DueChecksRunner` → `CheckExecutorService` with typed runners (`HttpCheckRunner`, `TcpCheckRunner`, etc.).

### US-02 — Dashboard with live or polling sync (Priority: P1)

As an operator, I view monitor health in a dashboard that updates via polling or Mercure SSE.

**Acceptance**: `dashboard.sync: mercure` wires `mercure-subscriber.ts`; `polling` uses `poll-controller.ts`; `DashboardSyncDispatcher` publishes updates.

### US-03 — Retention and aggregates (Priority: P1)

As an operator, I retain check detail for N days while keeping rolled-up aggregates indefinitely.

**Acceptance**: `DetailRetentionService`, `AggregateService`, `RollupCommand`, `PurgeDetailCommand`.

### US-04 — Multi-tenant isolation (Priority: P1)

As a platform team, I isolate monitors, settings, and status pages per tenant slug.

**Acceptance**: `Tenant` entity, `TenantController`, `TenantSettingsMapper`, per-tenant dashboard JSON via `TenantDashboardSerializer`.

### US-05 — Alerts on status change (Priority: P2)

As an operator, I receive email/webhook notifications when monitor status transitions.

**Acceptance**: `StatusTransitionService` opens/closes `Incident` records; `NotificationService` dispatches via tagged channels.

### US-06 — Public status page (Priority: P2)

As an end user, I view a tenant-specific public status page without authentication.

**Acceptance**: `StatusPageController`, `SummaryPayloadBuilder`, `status/index.html.twig`.

### US-07 — Settings, tags, backup (Priority: P2)

As an operator, I manage appearance, history, reverse-proxy, tags, and JSON backup/restore.

**Acceptance**: Settings forms/controllers, `MonitorBackupService`, tag CRUD.

---

## Requirements

### Bundle & DI

- **FR-BUNDLE-001**: Register bundle, extension alias `uptime_monitor`, `TwigPathsPass`.
- **FR-CFG-001 / FR-CFG-002**: Configuration tree (tenants, checks, retention, dashboard sync, notifications, UI framework) and extension parameters.
- **FR-DI-001 / FR-DI-002**: Service wiring in YAML; compiler passes for Twig paths.

### Check execution

- **FR-CHECK-001**: `CheckRunnerInterface` contract for all monitor types.
- **FR-CHECK-004**: Type-specific runners (HTTP, TCP, DNS, SSL — with optional SPKI pinning, [`004-ssl-spki-pins`](../004-ssl-spki-pins/spec.md) —, Ping, Group) with SSRF guard on URLs; push monitors are judged by `PushCheckRunner` (FR-PUSH-005).
- **FR-CHECK-002 / FR-CHECK-003**: Orchestrated execution and due-check scheduling (CLI, Messenger, Schedule).
- **FR-CHECK-005**: Status transitions, incident lifecycle, retry policy via `MonitorRetryService`.
- **FR-CHECK-006**: TCP / SSL probes open sockets through `Check\Network\SocketConnectorInterface` (stream socket with a deadline).
- **FR-CHECK-007**: `CheckLimits` caps every check (`checks.max_timeout_seconds`, `max_body_bytes`, `max_redirects`); the due-check scan isolates failing monitors (resetting a closed entity manager and rescheduling the monitor), honours `checks.max_scan_seconds` (300 s) and stores only scrubbed, bounded UTF-8 check data (`CheckResultDto::sanitized()`).
- **FR-EVENT-001**: `MonitorWentDownEvent` / `MonitorRecoveredEvent` dispatched when an incident opens / resolves.
- **FR-EVENT-002**: `UptimePageEvent` (host header actions and sections of the dashboard and monitor pages) and
  `StatusPageMonitorsEvent` (the monitors a public status page shows) — since 1.12.

### Dashboard & API

- **FR-DASH-001 / FR-DASH-002**: Dashboard view model and sync event dispatch.
- **FR-DASH-003 / FR-DASH-004**: Mercure subscriber and polling controller for live UI updates.
- **FR-API-001 / FR-API-002 / FR-API-003**: JSON APIs for status, history, aggregates; frontend API client.

### Persistence & retention

- **FR-ENTITY-001 / FR-REPO-002**: Doctrine entities and repositories for monitors, results, aggregates, incidents, tags, tenants.
- **FR-AGG-001 / FR-AGG-002**: Rollup aggregates and chart payload builder.
- **FR-RET-001**: Detail retention purge aligned with tenant settings.
- **FR-RET-002**: Retention purge and clear-data delete in keyset batches of `retention.purge_batch_size` (see [`002-keyset-batch-purge`](../002-keyset-batch-purge/spec.md)).

### Notifications & security

- **FR-NOTIF-001–004**: Pluggable notification channels (email, webhook) and alert dispatch.
- **FR-SEC-001**: Configurable dashboard access checker.
- **FR-SEC-002**: Tenant-aware access checker (`TenantAwareUptimeMonitorAccessCheckerInterface`) decides every route with `{tenantSlug}`.
- **FR-SEC-004**: `MonitorUrlSsrfGuard` blocks private/reserved targets for HTTP checks.
- **FR-SEC-005**: `CsrfProtectionPass` fails container compilation when the admin UI is enabled without form CSRF protection.
- **FR-SEC-006**: `SecretRedactor` masks URL credentials in dashboards, alerts and webhook payloads and redacts secrets in backups.
- **FR-WORKER-001**: Under FrankenPHP workers without kernel reset, a closed EntityManager is replaced before a bundle route runs (`ClosedEntityManagerSubscriber`); see [`docs/FRANKENPHP-WORKER-AUDIT.md`](../../docs/FRANKENPHP-WORKER-AUDIT.md).

### UI & i18n

- **FR-FORM-001 / FR-FORM-002**: Monitor, tenant, tag, settings, backup import and monitor search form types with DTO models.
- **FR-FORM-003**: CSRF-only action form (`CsrfActionFormType`) for destructive POST actions.
- **FR-UI-003 / FR-UI-004**: UiKit page contract (`UptimePages`: layout, per-page templates, form themes) and area navigation provider (`UptimeAreaNav`).
- **FR-UI-005**: page actions by access (`UptimeActions`), the table dashboard (`web_ui.dashboard.view`, `header`,
  `actions`) and the paginated check log (`web_ui.per_page`) — since 1.12.
- **FR-UI-006**: the host chooses the settings screens (`web_ui.settings.sections`; the others answer 404); tags are
  edited (name required and unique in the tenant) — since 1.13.
- **FR-UI-007**: tenant status summary page for its users (`SummaryController`, `StatusSummary`) — since 1.13.
- **FR-LIMIT-001**: per-tenant limits (`limits.*`, `TenantLimitsInterface`, `TenantQuota`): New monitor disabled with
  the reason, the form refuses a monitor beyond the limit or checked more often than the minimum — since 1.12.
- **FR-VIEW-001–011**: Twig dashboard, monitor, settings, status, and shared partials; SCSS themes (Bootstrap/Tailwind/Kuma).
- **FR-UI-010–012**: Vite TypeScript dashboard modules; built assets under `Resources/public/`.
- **FR-I18N-003 / FR-I18N-004**: Translation helper and seven locale YAML files (`NowoUptimeMonitorBundle.<locale>.yaml`, constraint messages included — no `validators` catalogue).

### Push monitors (since 1.14)

- **FR-PUSH-001–007**, **FR-CFG-004**: unauthenticated ingest `POST <push.path>/{key}` (bearer token, optional HMAC
  signature, body / schema / rate limits), push judgement and staleness, server health view and reference agent —
  see [`003-push-monitors`](../003-push-monitors/spec.md), which also details FR-UI-007 (tenant status summary).

### Routing & tenants

- **FR-ROUTE-001**: Route import `type: nowo_uptime_monitor` with the admin prefix (`web_ui.path_prefix`, may hold `{tenantSlug}`).
- **FR-ROUTE-002**: `web_ui.tenant_paths` copies of the tenant routes per slug prefix; `TenantPathUrlGenerator` (router decorator) links a slug to its copy.
- **FR-TENANT-001**: `TenantProvisioner` creates / enables / disables host-owned tenants.

### CLI

- **FR-CLI-001**: Run due checks on demand.
- **FR-CLI-002 / FR-CLI-003**: Demo seed and schema sync.
- **FR-CLI-004**: Maintenance commands (clear data, purge detail, rollup).

---

### Requirements used by the code inventory

- **FR-MDL-001**: Domain enums for monitor types (HTTP, HTTPS, TCP, ping, DNS, SSL, group, push), check statuses (up, down, degraded, unknown) and rollup periods (hour, day, month, year).
- **FR-MDL-002**: `CheckResultDto` carries the result of one check before it is stored.
- **FR-CTRL-001**: `AbstractUptimeController` is the base controller of the bundle HTTP actions.
- **FR-MON-001**: `MonitorController` serves the monitor detail, create, edit, delete and pause actions of a tenant, as pages and dialogs.
- **FR-MON-002**: `MonitorFactory` maps the monitor form data to the `Monitor` entity and back.
- **FR-MON-003**: `MonitorRetryService` applies retries before down and upside-down mode.
- **FR-MON-004**: `MonitorBackupService` exports and imports monitors as JSON without history, with secrets redacted on export and tenant limits applied on import.
- **FR-MON-005**: Monitor helpers parse header lines, match status codes and read monitor and tenant settings.
- **FR-MON-006**: The `monitor-form-modal.ts` module drives the monitor form dialog.
- **FR-MON-007**: The `uptime-monitor-detail.ts` module drives the monitor detail page.
- **FR-METRICS-001**: `UptimeMetricsService` computes uptime percentages and history bar segments from checks and rollups.
- **FR-METRICS-002**: `CheckLatencyNormalizer` raises a reported latency to the configured minimum; a per-monitor value wins over the global one.
- **FR-SETTINGS-001**: `SettingsController` serves the settings screens of each tenant.
- **FR-STATUS-001**: `StatusPageController` serves a public, read-only status page per tenant.
- **FR-TENANT-002**: `TenantDashboardSerializer` builds the quick statistics and event rows of a tenant dashboard.
- **FR-TENANT-003**: `TenantSettingsMapper` maps the settings JSON of a tenant to the form models and back.
- **FR-TWIG-001**: `UptimeUiExtension` exposes the UI framework and theme to Twig; its globals hold only request-independent configuration.
- **FR-MSG-001**: `RunDueChecksMessage` triggers a scan of the due checks through Messenger or the Scheduler.
- **FR-MSG-002**: `RunDueChecksMessageHandler` runs the scan, and logs and rethrows failures so the host retry strategy applies.
- **FR-SCHED-001**: `UptimeMonitorScheduleProvider` registers the periodic scan when scheduler mode is enabled, under a lock when `scheduler.lock` is configured.
- **FR-SEARCH-001**: Monitor search (palette and SearchKit) returns only the monitors the viewer may see, per searched tenant.
- **FR-SEARCH-002**: A search result shows only the origin of a monitor target; user info, path, query and fragment are dropped, and ambiguous URLs show no host.
- **FR-APPLY-001**: `nowo:uptime:apply-monitors` applies push monitors defined in a file and reports entries by key and refusals as a JSON pointer plus a code, never a secret.
- **FR-APPLY-002**: The monitors file (schema v1) is validated strictly: unknown keys are refused and every error is collected before the run is refused.
- **FR-APPLY-003**: Push tokens arrive only from a 0600 file or a non-interactive stdin and are reduced to their SHA-256 at once.
- **FR-APPLY-004**: The apply engine creates, updates, keeps or prunes file monitors in one transaction under tenant locks, and never adopts or prunes monitors created in the UI.
- **FR-APPLY-005**: `MonitorsAppliedEvent` is dispatched once per tenant after the commit, with keys, ids and changed field names only.
- **FR-APPLY-006**: Refusals and write failures are reported without a previous exception, so no token or input value travels with them.
- **FR-BUILD-001**: The built JavaScript and CSS under `Resources/public/` are produced with Vite from the sources under `Resources/assets/`.
- **FR-BUILD-002**: `vite-env.d.ts` holds the TypeScript type shims of the Vite build.
- **FR-STYLE-001**: The dashboard styles are SCSS partials and themes under `Resources/assets/scss/`.

## Explicit non-goals

- Advanced status-page white-label branding beyond tenant appearance settings.
- Running checks without configured Doctrine storage.

---

## Success Criteria

- **SC-001**: 100% of production files in `src/` appear in [`code-inventory.md`](code-inventory.md) with requirement IDs (357/357 mapped, audited 2026-12-30 on v1.48.0; enforced by `make check-spec-inventory` in `make release-check`).
- **SC-002**: Configuration keys in `docs/CONFIGURATION.md` match `Configuration.php`.
- **SC-003**: `composer qa` / `make release-check` pass in CI (PHPUnit, PHPStan, Vitest where applicable).
- **SC-004**: No Packagist-visible behavior change without spec, inventory, and test updates.

---

## Validation

| Check | Command |
| --- | --- |
| Full QA | `make release-check` or `composer qa` |
| Code inventory audit | `make check-spec-inventory` (or `find src -type f ! -path '*/assets/dist/*' ! -name '*.test.ts' \| wc -l`) |
| TS tests | `pnpm test` or `make test-ts` (when assets present) |

When changing behavior, update this spec, `code-inventory.md`, integrator docs, and tests.
