# Feature Specification: Servers overview of the push monitors

**Feature Branch**: `feat/1.41.0-servers-overview`  
**Created**: 2026-12-02  
**Status**: Implemented (1.41.0); FR-SERVERS-010 implemented (Unreleased, 1.42.0)  
**Input**: host application request 2026-11-30 (ROADMAP *Servers overview for push monitors*, extends spec 175): one Uptime view with
every server health push monitor of the active context, a row or card per server with its status, last push and metrics
against the thresholds, sortable and filterable, *no data* first, each linking to the monitor.

**Related docs**: [`docs/USAGE.md`](../../docs/USAGE.md#servers-overview-141),
[`docs/UPGRADING.md`](../../docs/UPGRADING.md#to-1410), [`docs/CONFIGURATION.md`](../../docs/CONFIGURATION.md),
[`docs/PUSH-MONITORS.md`](../../docs/PUSH-MONITORS.md), previous
[`007-report-read-ports/spec.md`](../007-report-read-ports/spec.md)

---

## Requirements

- **FR-SERVERS-001** Page `nowo_uptime_servers` (`web_ui.servers`: `enabled`, `path`, `route_name`, `tenant_resolver`,
  `per_page`): a UiKit list page (REQ-UI-003) with overridable blocks, UiKit tokens for the levels, cards on phones, the labels
  in the seven locales. Additive: the route is new, `servers.enabled: false` removes it, `web_ui.enabled: false` removes it
  with the other admin pages, the default path `<path_prefix>/tenants/servers` cannot shadow a tenant slug.
- **FR-SERVERS-002** Row per server: name and tenant, status (`up`, `degraded`, `down`, `paused`, `no_data` = no push within
  interval + `push_grace_seconds`, or never), last push, CPU %, memory %, swap %, load per core and the most pressured disk %,
  each with its level; a link to the monitor. The levels are `PushMetricsSeries::gaugesOf()`, the code the monitor page uses.
- **FR-SERVERS-003** Scope, deny by default: the tenants are the keys of the host's tenant resolver
  (`MonitorSearchTenantsResolverInterface`; `web_ui.servers.tenant_resolver`, else `search_kit.tenant_resolver`, else the
  request tenant); invalid keys are dropped; no tenant is an empty list, never every monitor; no security token sees nothing
  (unless `security.allow_unauthenticated`); the page needs `canAccessDashboard()` and every monitor is decided by the access
  checker as the monitor list does; tenant slugs are re-checked byte for byte after the read.
- **FR-SERVERS-004** Two queries per page whatever the number of servers: the push monitors of the tenants with their tenant,
  and `CheckResultRepository::findLatestSamplesByMonitorIds()` (the highest check id of each monitor id, one statement, scalars
  only, valid on SQLite, MySQL, MariaDB and PostgreSQL) over the new index `idx_uptime_check_monitor_id`
  `(monitor_id, id)` (PHP and XML mapping, SQL in UPGRADING). A query-budget test compares 5 and 50 servers.
- **FR-SERVERS-005** Filters (`q`, `status`, `breach` = `any|cpu|memory|disk`) and sort (`name|status|last_push|cpu|memory|load|disk`,
  `dir`) are server-side and whitelisted through enums and `SortRequest`; no request value reaches an `ORDER BY` (the list is
  ordered in PHP). Default order: no data, down, breached, the rest, paused; then name, then id. Paging by the list's
  pagination.
- **FR-SERVERS-006** Worker mode (REQ-RUNTIME-003): `ServersOverview` is `final readonly`, reads the viewer from the token
  storage on each call and keeps nothing; the controller keeps no request state.
- **FR-SERVERS-007** `UptimePageEvent` is dispatched for the page `servers` (empty tenant slug): header actions and sections.
- **FR-SERVERS-008** Demo data: `nowo:uptime:seed-demo --servers` creates two server health monitors with a synthetic history; seed-demo refuses `prod` (the literal environment name) without `--force-prod`.
- **FR-SERVERS-009** Tenant-wide access decisions (tenant-aware, dashboard-only checkers) are taken before the read; at most `MAX_SERVERS` (500) monitors are read (one more is read to know; a monitor-aware checker reads keyset pages since 1.42, FR-SERVERS-010), a cut is reported (`ServersResult::$truncated`, a visible notice) only when at least one read monitor is visible (tenant-wide checkers); metrics are the monitor's last push, the latest check only as a fallback; the latest check is read by a derived-table join (bounded rows on every engine).
- **FR-SERVERS-010** (1.42.0, ZHL-L1) A monitor-aware checker decides on keyset pages of the scope:
  `MonitorRepository::findPushPageByTenantSlugs($slugs, $afterId, MAX_SERVERS + 1)` (`id > :afterId ORDER BY id`, one query
  per page, the raw database answer so the cursor is the last id read; slugs re-checked byte for byte by the overview).
  The read stops when more than `MAX_SERVERS` are visible (cut, notice), on a short page (scope ended, no notice) or after
  `ServersOverview::SCAN_PAGES` (5) full pages (bounded scan cap, cut, notice even with nothing visible: never a silent
  empty list while visible monitors may exist). Monitors hidden at low ids never hide visible ones at higher ids within the
  cap. Tenant-wide checkers and `allow_unauthenticated` keep FR-SERVERS-009 unchanged (one read, no keyset). No new index:
  the cursor is the primary key, the tenant filter uses the tenant foreign key. Stateless (cursor and results are locals).

## Acceptance

1. Tests prove no cross-tenant row appears (resolver, look-alike slug, access checker, empty scope), the statement count is the
   same for 5 and 50 servers, the filters and sorts only accept the whitelist, and every level equals the monitor page's.
2. The page passes the UiKit page contract test (fixtures `servers` and `servers (empty)`).
3. No BC break: new route, classes, config keys with defaults, one additive index.
4. (1.42.0) Tests prove: hidden monitors at low ids with visible ones at higher ids are listed without a notice; the scan
   cap stops after `SCAN_PAGES` queries and shows the notice; more than 500 visible is cut on the first page; the
   tenant-wide path never uses the keyset read; a look-alike slug in a keyset page is dropped; the repository's keyset page
   follows the cursor on SQLite, MySQL, MariaDB and PostgreSQL.
