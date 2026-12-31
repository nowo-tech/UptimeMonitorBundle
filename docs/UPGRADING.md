# Upgrading Guide

This guide helps you upgrade between versions of the Uptime Monitor Bundle.

## Table of contents

- [Current compatibility baseline](#current-compatibility-baseline)
- [From 1.3.7 to 1.3.8](#from-137-to-138)
- [From 1.3.6 to 1.3.7](#from-136-to-137)
- [Unreleased](#unreleased)
- [To 1.48.1](#to-1481)
- [To 1.48.0](#to-1480)
  - [Monitor indexes (MySQL 9.7 foreign key check)](#monitor-indexes-mysql-97-foreign-key-check)
- [To 1.47.0](#to-1470)
- [To 1.46.1](#to-1461)
- [To 1.46.0](#to-1460)
- [To 1.45.0](#to-1450)
- [To 1.44.0](#to-1440)
- [To 1.43.0](#to-1430)
  - [To 1.43.0 (unreleased): runtime settings (REQ-RUNTIME-004)](#to-1430-unreleased-runtime-settings-req-runtime-004)
- [To 1.42.0](#to-1420)
  - [To 1.42.0 (unreleased)](#to-1420-unreleased)
- [To 1.41.0](#to-1410)
- [To 1.40.2](#to-1402)
- [To 1.40.1](#to-1401)
- [To 1.40.0](#to-1400)
- [To 1.39.0](#to-1390)
- [To 1.38.0](#to-1380)
- [To 1.37.0](#to-1370)
- [To 1.36.1](#to-1361)
- [To 1.36.0](#to-1360)
  - [To 1.36.0](#to-1360-1)
- [To 1.35.0](#to-1350)
- [To 1.34.0](#to-1340)
- [To 1.33.0](#to-1330)
- [To 1.32.0](#to-1320)
- [To 1.31.0](#to-1310)
- [To 1.30.0](#to-1300)
- [To 1.29.0](#to-1290)
- [To 1.28.3](#to-1283)
- [To 1.28.2](#to-1282)
- [To 1.28.1](#to-1281)
- [To 1.28.0](#to-1280)
- [To 1.27.0](#to-1270)
  - [To 1.27.0](#to-1270-1)
- [To 1.26.0](#to-1260)
- [To 1.25.2](#to-1252)
- [To 1.25.2](#to-1252-1)
- [To 1.25.1](#to-1251)
- [To 1.25.1](#to-1251-1)
- [To 1.25.0](#to-1250)
- [To 1.25.0](#to-1250-1)
- [To 1.24.1](#to-1241)
- [To 1.24.0](#to-1240)
- [To 1.23.0](#to-1230)
- [To 1.22.0](#to-1220)
- [To 1.21.0](#to-1210)
- [To 1.20.1](#to-1201)
- [To 1.20.0](#to-1200)
- [To 1.19.1](#to-1191)
- [To 1.19.0](#to-1190)
- [To 1.18.0](#to-1180)
- [To 1.17.2](#to-1172)
- [To 1.17.1](#to-1171)
- [To 1.17.0](#to-1170)
- [To 1.16.2](#to-1162)
- [To 1.16.1](#to-1161)
- [To 1.16.0](#to-1160)
- [To 1.15.1](#to-1151)
- [To 1.15.0](#to-1150)
- [To 1.14.3](#to-1143)
- [To 1.14.2](#to-1142)
- [To 1.14.1](#to-1141)
- [To 1.14.0](#to-1140)
- [To 1.13.0](#to-1130)
- [To 1.12.1](#to-1121)
- [To 1.12.0](#to-1120)
  - [Template contract](#template-contract)
- [To 1.11.0](#to-1110)
  - [Security hardening (SEC-004 2026-10-27)](#security-hardening-sec-004-2026-10-27)
  - [Clock and check seams (REQ-DI-001)](#clock-and-check-seams-req-di-001)
  - [Template contract (REQ-UI-003)](#template-contract-req-ui-003)
  - [Configuration (REQ-UI-003 vocabulary)](#configuration-req-ui-003-vocabulary)
  - [FormKit profile](#formkit-profile)
  - [Demo (contributors)](#demo-contributors)
- [To 1.10.0](#to-1100)
- [To 1.9.4](#to-194)
- [To 1.9.3](#to-193)
- [To 1.9.2](#to-192)
- [To 1.9.1](#to-191)
- [To 1.9.0](#to-190)
- [To 1.8.0](#to-180)
  - [Forms rendered through Form Types (REQ-TWIG-005)](#forms-rendered-through-form-types-req-twig-005)
- [To 1.7.4](#to-174)
- [To 1.7.3](#to-173)
- [To 1.7.2](#to-172)
- [To 1.7.1](#to-171)
- [To 1.7.0](#to-170)
- [To 1.6.1](#to-161)
- [To 1.6.0](#to-160)
- [To 1.5.0](#to-150)
- [To 1.4.0](#to-140)
- [To 1.3.11](#to-1311)
- [To 1.3.10](#to-1310-1)
- [To 1.3.9](#to-139)
- [To 1.3.6](#to-136)
- [To 1.3.5](#to-135)
- [To 1.3.4](#to-134)
- [To 1.3.3](#to-133)
- [To 1.3.2](#to-132)
- [To 1.3.1](#to-131)
- [To 1.3.0](#to-130)
  - [Twig Extra Bundle (REQ-TWIG-004)](#twig-extra-bundle-req-twig-004)
  - [Twig-CS-Fixer (maintainers)](#twig-cs-fixer-maintainers)
- [Upgrading to 1.2.0 (2026-08-03)](#upgrading-to-120-2026-08-03)
  - [Install / update](#install--update)
  - [Behaviour change (admin access)](#behaviour-change-admin-access)
  - [Breaking changes](#breaking-changes)
- [Upgrading to 1.1.1 (2026-07-30)](#upgrading-to-111-2026-07-30)
  - [Behaviour change (backup import CSRF)](#behaviour-change-backup-import-csrf)
- [Upgrading to 1.1.0 (2026-07-30)](#upgrading-to-110-2026-07-30)
  - [REQ-UI-001 aliases and host layout stacking (optional)](#req-ui-001-aliases-and-host-layout-stacking-optional)
- [Upgrading to 1.0.11 (2026-07-29)](#upgrading-to-1011-2026-07-29)
  - [Security defaults (UI-002)](#security-defaults-ui-002)
  - [Ping SSRF](#ping-ssrf)
- [Upgrading to 1.0.10 (2026-07-22)](#upgrading-to-1010-2026-07-22)
- [Upgrading to 1.0.9 (2026-07-22)](#upgrading-to-109-2026-07-22)
- [Upgrading to 1.0.8 (2026-07-16)](#upgrading-to-108-2026-07-16)
- [Upgrading to 1.0.7 (2026-07-13)](#upgrading-to-107-2026-07-13)
- [Upgrading to 1.0.6 (2026-07-13)](#upgrading-to-106-2026-07-13)
- [Upgrading to 1.0.5 (2026-07-08)](#upgrading-to-105-2026-07-08)
- [Upgrading to 1.0.4 (2026-07-08)](#upgrading-to-104-2026-07-08)
- [Upgrading to 1.0.3 (2026-07-06)](#upgrading-to-103-2026-07-06)
- [Upgrading to 1.0.2 (2026-07-06)](#upgrading-to-102-2026-07-06)
- [Upgrading to 1.0.1 (2026-07-06)](#upgrading-to-101-2026-07-06)
- [Upgrading to 1.0.0 (2026-07-06)](#upgrading-to-100-2026-07-06)
  - [What's included](#whats-included)
  - [Fresh install](#fresh-install)
  - [Optional configuration](#optional-configuration)
  - [Notes](#notes)
  - [Breaking changes](#breaking-changes-1)
  - [FormKitBundle (admin forms)](#formkitbundle-admin-forms)

## Current compatibility baseline

- PHP: `>=8.2 <8.6`
- Symfony components: `^7.4 || ^8.0`

## From 1.3.7 to 1.3.8

No breaking changes. **No application upgrade steps.** Schema sync is more tolerant of already-existing MySQL foreign keys.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## From 1.3.6 to 1.3.7

No breaking changes. **No application upgrade steps.**

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## Unreleased

## To 1.48.1

From **1.48.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

From **1.48.0**. No database schema change. Nothing to do when the options below are unset, literals or a `%parameter%` that
holds a literal.

**`security.allow_unauthenticated` as an environment variable** (`%env(bool:NAME)%`), directly or through a parameter: the
build now stops with `"nowo_uptime_monitor.security.allow_unauthenticated" must be a literal true or false`. The option counted as
`true` whatever the variable said: the pages did not ask your roles. A `security.access_checker` of your own was used as
configured.
Remove the option, or write the value in the environment that needs it:

```yaml
when@dev:
    nowo_uptime_monitor:
        security:
            allow_unauthenticated: true # local demos only
```

**Users without the right role get 403 from the monitor pages from now on. Check the monitors for changes you do not know.** Clear and warm up the cache of each environment before you deploy.

**`checks.block_private_urls` as an environment variable**: only `0`, `false`, `no` and `off` (any case) turn it off. Empty text and
text that is not a boolean now keep it on, and so does `%env(bool:default::NAME)%` when the variable is not defined. If your
monitors of a private network start to fail with a blocked address, write `false` in the variable.

## To 1.48.0

From **1.47.0**: `composer update nowo-tech/uptime-monitor-bundle`. No configuration change, no BC break. Two indexes
of `uptime_monitor` change (below); run the statements once per database.

### Monitor indexes (MySQL 9.7 foreign key check)

MySQL 9.7 checks foreign keys in the SQL layer (`innodb_native_foreign_keys=OFF` by default) and skips the child-side
check when the first index led by the foreign key column is composite and the written row has NULL in a later column
of it. MySQL puts UNIQUE indexes before plain ones, so up to 1.47 the first index led by `uptime_monitor.tenant_id` was
`uniq_uptime_monitor_origin_key (tenant_id, origin_key)`, and a monitor without an origin key (every monitor created in
the UI) could be written for a tenant that does not exist. The plain `idx_uptime_monitor_tenant_next (tenant_id,
next_check_at)` had the same shape. MySQL 8.x, MariaDB, PostgreSQL and SQLite always enforced the key.

1.48 reverses the unique index to `uniq_uptime_monitor_origin_key (origin_key, tenant_id)` (the same uniqueness) and
replaces the plain one with `idx_uptime_monitor_next_tenant (next_check_at, tenant_id)` (the due-check scan reads
`next_check_at` across tenants). The first index led by `tenant_id` is then its single-column foreign key index
`IDX_CBC426E79033212A`. Every other foreign key of the bundle was checked (the test suite writes an orphan row for each
on a fresh schema, on MySQL 8.4 and 9.7, MariaDB, PostgreSQL and SQLite).

The statements use the default table names. With `doctrine.table_prefix` (e.g. `app_`), prefix the table and the two
named indexes (`app_uptime_monitor`, `app_uniq_uptime_monitor_origin_key`, ...) and take the name of the single-column
`tenant_id` index from `doctrine:schema:update --dump-sql` (Doctrine derives it from the table name).

**`nowo:uptime:sync-schema` does not do this change**: it only adds what is missing (it would add
`idx_uptime_monitor_next_tenant` and keep the old indexes, which leaves the foreign key unchecked). If it already ran on
1.48, leave `ADD INDEX idx_uptime_monitor_next_tenant ...` (or its `CREATE INDEX`) out of the statements below.
`doctrine:migrations:diff` generates the change; on MySQL / MariaDB it works only when the table has the single-column
`tenant_id` index, as Doctrine creates it.

**1. Look for orphan monitors** (rows such a server accepted). Run this before and after the change; it must return no
row:

```sql
SELECT m.id, m.tenant_id FROM uptime_monitor m LEFT JOIN uptime_tenant t ON t.id = m.tenant_id WHERE t.id IS NULL;
```

A monitor of no tenant is shown nowhere and never runs; delete it (its check results, aggregates, incidents and
shares go with it through their `ON DELETE CASCADE`; child monitors keep running with `parent_id` set to NULL):
`DELETE FROM uptime_monitor WHERE tenant_id NOT IN (SELECT id FROM uptime_tenant);`.

**2. Change the indexes.**

MySQL / MariaDB (in one statement, so the foreign key always has an index):

```sql
ALTER TABLE uptime_monitor DROP INDEX uniq_uptime_monitor_origin_key, ADD UNIQUE INDEX uniq_uptime_monitor_origin_key (origin_key, tenant_id), DROP INDEX idx_uptime_monitor_tenant_next, ADD INDEX idx_uptime_monitor_next_tenant (next_check_at, tenant_id);
```

If `SHOW INDEX FROM uptime_monitor WHERE Seq_in_index = 1 AND Column_name = 'tenant_id';` lists no
`IDX_CBC426E79033212A` (MySQL then refuses the statement above with error 1553), use instead:

```sql
ALTER TABLE uptime_monitor ADD INDEX IDX_CBC426E79033212A (tenant_id), DROP INDEX uniq_uptime_monitor_origin_key, ADD UNIQUE INDEX uniq_uptime_monitor_origin_key (origin_key, tenant_id), DROP INDEX idx_uptime_monitor_tenant_next, ADD INDEX idx_uptime_monitor_next_tenant (next_check_at, tenant_id);
```

Do not only add a single-column `tenant_id` index (`CREATE INDEX ... (tenant_id)`): MySQL still puts the UNIQUE index
first, and keeps the order of creation among plain indexes.

PostgreSQL / SQLite:

```sql
DROP INDEX uniq_uptime_monitor_origin_key;
CREATE UNIQUE INDEX uniq_uptime_monitor_origin_key ON uptime_monitor (origin_key, tenant_id);
DROP INDEX idx_uptime_monitor_tenant_next;
CREATE INDEX idx_uptime_monitor_next_tenant ON uptime_monitor (next_check_at, tenant_id);
CREATE INDEX IF NOT EXISTS IDX_CBC426E79033212A ON uptime_monitor (tenant_id);
```

The test `tests/Integration/Service/ForeignKeyIndexOrderDdlDbTest.php` rebuilds the 1.47 indexes, runs these statements
and checks that the schema diff is empty afterwards and the tenant key is enforced (MySQL 8.4 and 9.7, MariaDB 11.4,
PostgreSQL 16, SQLite).

Rollback (1.47): the same statements with the old column order, `uniq_uptime_monitor_origin_key (tenant_id, origin_key)`
and `idx_uptime_monitor_tenant_next (tenant_id, next_check_at)` instead of `idx_uptime_monitor_next_tenant`.

## To 1.47.0

From **1.46.1**: `composer update nowo-tech/uptime-monitor-bundle`. **One schema change for every host** (below), even
if you never turn the new options on: Doctrine reads the new column on every monitor query, so apply the DDL **before**
deploying the code. Nothing changes on screen by default.

- **Schema (every host):** `uptime_monitor` gains `status_changed_at` (`DATETIME_IMMUTABLE`, nullable, no index, no
  default): the time of the check that set the current status. Hosts on Doctrine migrations can run
  `doctrine:migrations:diff` (it produces only this column); others run `nowo:uptime:sync-schema`. Hosts that write
  their migrations by hand use exactly the statements below; the test
  `tests/Integration/Service/StatusChangedAtDdlDbTest.php` checks on MySQL 8, MariaDB 11.4, PostgreSQL 15 and SQLite,
  with DBAL 4 and DBAL 3, that they are the bundle's schema diff and leave no diff behind. The table name takes your
  `doctrine.table_prefix` (e.g. `app_uptime_monitor`).

  DBAL 4 (the version this release is locked and tested with):

  ```sql
  -- MySQL 8 / MariaDB
  ALTER TABLE uptime_monitor ADD status_changed_at DATETIME DEFAULT NULL;

  -- PostgreSQL
  ALTER TABLE uptime_monitor ADD status_changed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL;

  -- SQLite
  ALTER TABLE uptime_monitor ADD COLUMN status_changed_at DATETIME DEFAULT NULL;
  ```

  DBAL 3 (`doctrine/dbal ^3.8.2`, still supported): the same column with the `DC2Type` comment DBAL 3 compares.
  Without it, DBAL 3's diff keeps asking for the column again.

  ```sql
  -- MySQL 8 / MariaDB
  ALTER TABLE uptime_monitor ADD status_changed_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)';

  -- PostgreSQL (two statements)
  ALTER TABLE uptime_monitor ADD status_changed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL;
  COMMENT ON COLUMN uptime_monitor.status_changed_at IS '(DC2Type:datetime_immutable)';

  -- SQLite
  ALTER TABLE uptime_monitor ADD COLUMN status_changed_at DATETIME DEFAULT NULL;
  ```

  SQLite with DBAL 3 keeps column comments inside `CREATE TABLE`. So after this `ADD COLUMN`, DBAL 3's comparator asks
  once for a rebuild of `uptime_monitor` (temporary copy, `CREATE TABLE` with `--(DC2Type:datetime_immutable)`, copy
  back) and then nothing more. Let `nowo:uptime:sync-schema` (or `doctrine:schema:update`) run that rebuild rather than
  hand-writing it. DBAL 4 has no column comments, so there is no rebuild.

  Rollback (any DBAL; deploy 1.46 code first):

  ```sql
  -- MySQL 8 / MariaDB / PostgreSQL
  ALTER TABLE uptime_monitor DROP status_changed_at;

  -- SQLite (3.35 or later)
  ALTER TABLE uptime_monitor DROP COLUMN status_changed_at;
  ```

- **Backfill (optional, once):** existing monitors have no change time, so they show no "since" until their next status
  change. `php bin/console nowo:uptime:backfill-status-since [--tenant=<slug>]` fills it from the kept check results:
  the first check after the latest one with another status. A monitor whose kept results all share its status (the
  change is older than `retention.detail_days`, or it never changed) stays null; "at least since the oldest kept check"
  would not be a change time. Each monitor is one unit of work that locks the monitor row, reads it again and fills only a
  still-null time, so it is safe while checks run. It is idempotent, so running it again writes nothing new.
- **New options** (`web_ui.monitor_show.header`, all off by default, so the 1.46 page is unchanged): `meta` (the header intro
  reads "<target> · <type> · every N s · last check X ago"), `status_since` (the status badge reads "<status> since
  10:42"), `since_time_format` (`H:i`) and `since_date_format` (`Y-m-d H:i`). See
  [CONFIGURATION](CONFIGURATION.md#monitor-page-header-meta-and-status-since-147) and the template variables
  `monitor_header_meta` / `monitor_status_since` in [TEMPLATES](TEMPLATES.md).
- **Time zone caveat:** the "since" is judged ("today" or not) and printed in the Twig date time zone (`twig.date.timezone`,
  else PHP's default), like every other time on the page. After a status change seen live, the page script writes it
  in the same zone (the badge carries the zone name and the page's render date) with the default `H:i` / `Y-m-d H:i`
  shapes: a custom `since_time_format` / `since_date_format` applies to the server text only. A browser that does not
  know the zone name (an offset zone in an old browser) prints the wall clock of the API's ATOM time (PHP's default
  zone) instead. The badge title is `Y-m-d H:i:s` in that zone on both sides, without a zone suffix. The tenant setting
  `display_timezone` is not applied (see [SETTINGS](SETTINGS.md)).
- **History API:** `GET /api/uptime/{tenant}/monitors/{id}/history` gains `status_since`. It is always present, whatever
  the `status_since` option: an ATOM time, or `null` when no change is stored for the latest status (a 1.46 monitor
  before the backfill, a cleared time, or a latest result whose status is not the known one). An additive field.
- **Status writers:** `nowo:uptime:clear-data` resets the time with the status. The demo seed stores the seeded time
  when it creates a server or changes its status, and keeps the stored time otherwise. A check that started before the
  stored change but commits after it and still changes the status clears the time: no "since" is shown until the next
  change, rather than a wrong one ([CONCURRENCY](CONCURRENCY.md)). `Monitor::getStatusChangedAt()` /
  `setStatusChangedAt()` are new; nothing else in the entity API changes.
- **Host templates:** an override of the details card or of `nowo_ui_page_header` keeps working and shows no "since"
  unless it prints `monitor_status_since.text`. The live script keeps the plain label when the badge carries no
  `data-status-since-template`. With the option on, the badge carries the live attributes (`monitor_status_since_live`)
  also without a stored change, so a change seen live shows a "since".
- **Backfill:** an unknown `--tenant` slug exits with `Tenant "<slug>" not found.` (exit code 1).

## To 1.46.1

From **1.46.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.46.0

From **1.45.0**: `composer update nowo-tech/uptime-monitor-bundle`. No schema change, no behaviour change by default.

- **`checks.http_client`** (new, default `null`): a host that redefined `HttpCheckRunner` (or bound its
  `$httpClient` argument) only to give HTTP checks its own client can drop that definition and set
  `nowo_uptime_monitor.checks.http_client: <service id>`. Read the rules in
  [CONFIGURATION](CONFIGURATION.md#http-client-of-the-checks-146) first (no secrets in its logs, no `retry_failed`).
- **`CheckConnectionEvent`** (new, `UptimeEvents::CHECK_CONNECTION`): TCP and SSL checks dispatch it after each
  connection attempt; a listener that throws is logged as a warning and never changes the check result.
  `TcpCheckRunner` and `SslCheckRunner` have two new last optional constructor arguments (`?EventDispatcherInterface
  $eventDispatcher`, `?LoggerInterface $logger`, autowired); hosts that build them by hand need no change.
- With `checks.http_client`, the client's default headers, credentials and proxy apply to every monitored URL: see
  CONFIGURATION before reusing a client configured for another service.
- HTTP checks set `verify_peer` / `verify_host: true` on every request unless the monitor has `ignore_tls`.

## To 1.45.0

From **1.44.0**: `composer update nowo-tech/uptime-monitor-bundle`. No schema change, no behaviour change by default.

- **`scheduler.lock`** (new, default `null`): on several pods set `nowo_uptime_monitor.scheduler.lock: true` (uses
  `lock.factory`) or a `LockFactory` service id, with a shared store (Redis) behind it. Install `symfony/lock` in the host.
  Then the schedule is locked (one scheduler dispatches each tick) and a due-check scan that overlaps another is skipped
  with a log line. Takeover after a hard crash of the scheduler takes about the tick interval plus the schedule lock's
  lifetime (see CONFIGURATION). `DueChecksRunner` and `UptimeMonitorScheduleProvider` have new last optional constructor
  arguments (`?LockFactory $lockFactory`, then the scan and timeout limits, autowired). `DueChecksRunner` has a new last optional constructor argument `?LockFactory $lockFactory`.

## To 1.44.0

From **1.43.0**: `composer update nowo-tech/uptime-monitor-bundle nowo-tech/ui-kit-bundle`, then `assets:install`. No schema change.
Requires `nowo-tech/ui-kit-bundle` `^2.86` (the floor was `^2.68`).

- **Card actions** (UiKit 2.86 CARD-PRIMARY): the table dashboard's monitors card carries *New monitor* and the tenant
  summary's services card carries *Go to monitors*, each the page header's own action drawn again (same instance: one
  gate, same opener, same disabled reason). Test ids: the copies are `uptime-monitor-new-card` and
  `uptime-summary-monitors-card`; the header ones are unchanged (`uptime-monitor-new`) or new (`uptime-summary-monitors`,
  the summary page header now has *Go to monitors*).
- **Empty states**: the empty monitors list and the empty summary sit inside their card. A host or e2e that clicked the
  empty state's button (`uptime-monitor-new` inside `uptime-monitors-empty`) now uses `uptime-monitor-new-card`; the
  summary empty state's *Go to monitors* is `uptime-summary-monitors-card`. When the card has no copy (`web_ui.dashboard.new_monitor:
  hidden`, or `new_monitor` left out of `web_ui.dashboard.actions`) the monitors empty state keeps its own *New monitor*.
- A host that overrides `dashboard/_table_view.html.twig` or `summary/index.html.twig` passes
  `primary_actions: nowo_ui_card_primary_actions(page, 'monitors')` (`'services'` on the summary) to its `card` partial; the
  `page` object is a `DashboardPage` with `primaryCard` and `cardPrimaryAction: true`.

## To 1.43.0

From **1.42.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

### To 1.43.0 (unreleased): runtime settings (REQ-RUNTIME-004)

From **1.42.0**: no breaking change, **no schema change**. Nothing to do when you keep the settings in YAML / `.env`:
the default `runtime_settings.source: config` reads them as before.

To serve the runtime settings from the database with Instance Settings:

```bash
composer require nowo-tech/instance-settings-bundle:^1.25
```

```yaml
# config/packages/nowo_uptime_monitor.yaml
nowo_uptime_monitor:
    runtime_settings:
        source: instance_settings
```

The `uptime_monitor` section then appears on the Instance Settings screen; every field left empty keeps the value of
your configuration. Or alias the port to your own provider:

```yaml
# config/services.yaml
services:
    Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface: '@App\Settings\UptimeSettingsProvider'
```

- Your provider returns `new UptimeMonitorConfig([...])` (keys of `UptimeMonitorSettings::runtimeKeys()`); the bundle
  validates and clamps every value and keeps the env-only guards: delivery timeout capped, shortest interval and
  cooldown floored, configured monitor quota never lifted, audit history never shorter than configured.
- Webhook / Slack URLs, email sender and recipients, the SSRF switch, the probe caps, push limits, roles and wiring stay
  in your configuration (env-only): they are not on the port. See the table in
  [CONFIGURATION](CONFIGURATION.md#runtime-settings-143-req-runtime-004).
- A detail retention configured as `null` behaves as in 1.42: no global purge, and the per-tenant retention overrides
  still apply. Only an invalid value turns the purge off (fail closed).
- **New ceilings now clamp your YAML / env values** (they were unbounded in 1.42): `notifications.http_timeout` ≤ 300 s,
  `retention.purge_batch_size` ≤ 100000 rows, `notifications.cooldown_seconds` ≤ 30 days (2592000 s),
  `status_page.title` ≤ 200 characters on one line (a longer or multi-line title falls back to the tenant name),
  `limits.min_interval_seconds` ≤ 7 days (604800 s). The names of the clamped keys are logged once, as a warning, when
  the settings provider is built (never their values); check your logs after the upgrade.
- Services that took the settings as constructor arrays still accept them; the new `$settings` argument is optional.

## To 1.42.0

From **1.41.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

### To 1.42.0 (unreleased)

From **1.41.0**: no breaking change, no configuration, **no schema change**.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- With a monitor-aware access checker (`canViewMonitor()` / `canViewMonitorId()`), the servers overview now reads the
  push monitors of the scope in keyset pages of 501 (`id > :last ORDER BY id`) until 500 are visible, the scope ends or
  `ServersOverview::SCAN_PAGES` (5) pages are read: servers hidden at low ids no longer hide visible ones at higher ids,
  and a cut by the scan cap shows the `servers.truncated` notice. Such a page can run up to five monitor queries instead
  of one when the checker hides many monitors. Tenant-aware and dashboard-only checkers are unchanged.
- New public `MonitorRepository::findPushPageByTenantSlugs(array $tenantSlugs, int $afterId, int $limit)`: the raw keyset
  page (look-alike slugs are not dropped; re-check them byte for byte). A host that decorates or mocks `MonitorRepository`
  for the overview with a monitor-aware checker needs the new method. No new index: the cursor is the primary key.

## To 1.41.0

From **1.40.2**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

**Schema (one index, no data change).** The latest-check query of the servers overview reads the new index
`idx_uptime_check_monitor_id` on `uptime_check_result (monitor_id, id)`. `bin/console nowo:uptime:sync-schema` creates
it, or add it to a migration (the table name carries your `doctrine.table_prefix`, if any):

```sql
-- MySQL / MariaDB / PostgreSQL / SQLite
CREATE INDEX idx_uptime_check_monitor_id ON uptime_check_result (monitor_id, id);
-- down
DROP INDEX idx_uptime_check_monitor_id ON uptime_check_result;   -- MySQL / MariaDB
DROP INDEX idx_uptime_check_monitor_id;                           -- PostgreSQL / SQLite
```

Without it the overview still works (it reads the `(monitor_id, checked_at)` index and the primary key, slower on a big
`uptime_check_result`). `doctrine:schema:validate` reports the index as missing until it exists.

**New page, nothing to do to keep what you have.** `nowo_uptime_servers` is added at `<path_prefix>/tenants/servers` (the
`/tenants/…` segment is the only one the tenant dashboard route `/{tenantSlug}` can never be, so no tenant slug is shadowed).
It is under `web_ui.enabled`, answers 403 / 404 as the other admin pages do (`canAccessDashboard`, then the access checker per
monitor), and lists nothing for a viewer whose tenant resolver gives no tenant. To keep it out:

```yaml
nowo_uptime_monitor:
    web_ui:
        servers:
            enabled: false      # the route does not exist
```

To serve it under your own URL and tenants (for example `/dashboard/uptime/servers`, the tenants of the active context):

```yaml
nowo_uptime_monitor:
    web_ui:
        servers:
            path: /dashboard/uptime/servers      # a full path (no {tenantSlug}); needed when path_prefix holds {tenantSlug}
            route_name: app_uptime_servers       # an alias of nowo_uptime_servers, for your menu and breadcrumbs
            tenant_resolver: app.uptime.tenants  # a service implementing Search\MonitorSearchTenantsResolverInterface
            per_page: 25
```

`bin/console nowo:uptime:seed-demo` now refuses `kernel.environment: prod` (the literal name only; add `--force-prod` for a deliberate seed); demos run in `dev` and are unaffected. `SeedDemoCommand` has a new optional last constructor argument (the environment, default `dev`: a command built by hand without it has no guard).

Template contract: the new template id `servers` (`servers/index.html.twig`, a UiKit `page/list`); nothing existing changes.
`UptimePageEvent` is also dispatched for the page `servers` (empty tenant slug): listeners that assume a tenant slug on
every page should check `getPage()`.

## To 1.40.2

From **1.40.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No action. `MonitorBackupService` takes the contracts `EventDispatcherInterface` (a supertype of the component one), so a host on Symfony 8.2 no longer logs the autowiring-alias deprecation and a hand-built service keeps working.

## To 1.40.1

From **1.40.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.40.0

From **1.39.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.39.0

From **1.38.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

```bash
composer update nowo-tech/uptime-monitor-bundle nowo-tech/ui-kit-bundle
```

- **Lazy dialogs: one confirm dialog per table.** `nowo-tech/ui-kit-bundle` must be `^2.68`. The table dashboard
  prints ONE shared confirm dialog (`uptime-monitor-confirm`) and Settings → Tags one more (`uptime-tag-confirm`)
  instead of one `<dialog>` per row. Check host tests and overrides that rely on the per-row markup:
  - a row Delete toggle's `data-nowo-confirm-target` is the shared id, not the action's confirm id
    (`uptime-monitor-delete-<id>`); the row's POST form (target + CSRF) sits hidden in the row menu
    (`data-nowo-confirm-form` names it) instead of inside a per-row dialog;
  - the row kebab of the table dashboard renders the UiKit `menu` partial directly instead of `page_actions`: a host
    override of `page_actions` for `NowoUptimeMonitorBundle` no longer applies to the rows (the page header is
    unchanged), and a host override of `menu` or `action` must handle and forward `confirm_shared` (UiKit 2.68);
  - an override of `dashboard/_table_view.html.twig` or `settings/tags.html.twig` should pass
    `confirm_shared: {id: …, row: loop.index}` to the row action / menu and include `nowo_ui_partial('confirm_shared')`
    once.

## To 1.38.0

From **1.37.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.37.0

From **1.36.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- **Doctrine mapping alias removed (shares).** The prepended `UptimeMonitorBundleShares` mapping no longer sets `alias: UptimeMonitorShare` (deprecated by DoctrineBundle 3.4). A host that used the short syntax `UptimeMonitorShare:Entity` in DQL or `getRepository()` must use the FQCN (`Nowo\UptimeMonitorBundle\Share\Entity\…`).

## To 1.36.1

From **1.36.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.36.0

From **1.35.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

### To 1.36.0

From **1.35.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Everything is additive: no configuration change, **no schema change**, defaults unchanged.

- **Report read ports (new, autowirable):** `Query\CheckAggregateQueryInterface` (rollup totals per monitor, pages,
  counts) and `Query\IncidentQueryInterface` (incident pages, counts, downtime per monitor), both scoped by a
  `Query\MonitorScope`. A host that runs DQL or SQL over `CheckAggregate` / `Incident` (an uptime report) can move to
  them; see [USAGE](USAGE.md#report-reads-136). The downtime sums need MySQL, MariaDB, PostgreSQL or SQLite (other
  platforms throw a `LogicException` before any query). The ports do not decide access: narrow `monitorIds` per monitor.
  `list()` pages can be shorter than the limit (look-alike tenant rows are dropped): page until an empty page.
- **UI hook events carry ids:** `StatusPageMonitorsEvent` (`getTenantSlug()`, `getMonitorIds()`, `keepMonitorIds()`),
  `MonitorShowLiveUpdatesEvent` and `UptimePageEvent` (`getMonitorId()`, `getTenantSlug()`), all three with
  `getOccurredAt()`. The entity accessors (`tenant`, `getMonitors()`, `setMonitors()`, `monitor`) keep working and
  trigger no deprecation; they are marked `@deprecated` and removed in 2.0. Move listeners to the id forms now:

  ```php
  // Before: $event->setMonitors(array_filter($event->getMonitors(), fn (Monitor $m) => $allowed[$m->getId()] ?? false));
  $event->keepMonitorIds(array_values(array_filter($event->getMonitorIds(), fn (int $id) => $allowed[$id] ?? false)));
  ```

- **`setEnabledMany()` replays lock waits:** outside a transaction, a lock wait or deadlock is retried (with a short
  backoff) before the `TransientStorageFailure` (`CONFLICT_001`) reaches you; inside your own transaction it still
  reaches you at once. If your transaction rolls back after the call, reload the tenants you hold (the bundle's
  manager keeps the new value until the next worker boundary).

## To 1.35.0

From **1.34.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Target the next minor, from **1.34.x**: `composer update nowo-tech/uptime-monitor-bundle`. Everything is additive; no
configuration change is needed and **no schema change unless you enable shares**.

- **New ports (host application spec 225), all autowirable:** `Query\MonitorQueryInterface` (cross-tenant lists and counts as
  read models), `Service\BulkTenantProvisionerInterface` (`setEnabledMany()`), `Repository\MonitorRepositoryInterface`
  (`findInTenant()`), `Security\MonitorIdAwareUptimeMonitorAccessCheckerInterface` (`canViewMonitorId()`). Each is a new
  interface, so a host class implementing `TenantProvisionerInterface` or a checker interface keeps compiling.
- **A monitor-aware checker that adds `canViewMonitorId()`** is asked that method instead of `canViewMonitor()` for the
  reads of one monitor. Keep both answers identical while you implement both.
- **`MonitorQuotaCheckEvent::$monitor` is deprecated** (removed in 2.0) and reading it triggers a deprecation. Read
  `$monitorId` and `$paused` instead. For a type change, `paused` says whether the monitor is paused before the write, so
  a listener that skipped paused monitors with `$event->monitor?->isPaused()` uses `$event->paused`. For a new monitor
  it says whether the monitor is created paused (it was not available before).
- **`MonitorBackupService::export()`** takes a slug too: `export('acme')`.
- **Monitor form:** whole-step threshold fields render "85" instead of "85.00". A host type extension that did the same
  can be removed.
- **Monitor shares (opt-in).** `shares.enabled: true` maps `Nowo\UptimeMonitorBundle\Share\Entity\MonitorShare` and
  registers `Share\MonitorSharesInterface`. Name your `Share\MonitorSharePolicyInterface` service in `shares.policy`:
  without one every share is refused. `shares.enabled` must be a literal boolean (it decides the Doctrine mapping). A
  host with `doctrine.register_mapping: false` maps the namespace `Nowo\UptimeMonitorBundle\Share\Entity` itself
  (attributes in `src/Share/Entity`, or XML in `src/Resources/config/doctrine-share`). Create the table before you turn
  it on: hosts on Doctrine migrations run `doctrine:migrations:diff` (it should produce only the DDL below); others run
  `nowo:uptime:sync-schema`. Table and index names take `doctrine.table_prefix`.

  MySQL 8.0.17 or later (MariaDB: `utf8mb4_nopad_bin`; older MySQL: `utf8mb4_bin`):

  ```sql
  CREATE TABLE uptime_monitor_share (id INT AUTO_INCREMENT NOT NULL, user_identifier VARCHAR(128) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_0900_bin`, created_at DATETIME NOT NULL, monitor_id INT NOT NULL, INDEX idx_uptime_monitor_share_user (user_identifier), UNIQUE INDEX uniq_uptime_monitor_share_pair (monitor_id, user_identifier), INDEX IDX_442B80A84CE1C902 (monitor_id), PRIMARY KEY (id));
  ALTER TABLE uptime_monitor_share ADD CONSTRAINT FK_442B80A84CE1C902 FOREIGN KEY (monitor_id) REFERENCES uptime_monitor (id) ON DELETE CASCADE;
  ```

  PostgreSQL:

  ```sql
  CREATE TABLE uptime_monitor_share (id INT GENERATED BY DEFAULT AS IDENTITY NOT NULL, user_identifier VARCHAR(128) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, monitor_id INT NOT NULL, PRIMARY KEY (id));
  CREATE INDEX idx_uptime_monitor_share_user ON uptime_monitor_share (user_identifier);
  CREATE UNIQUE INDEX uniq_uptime_monitor_share_pair ON uptime_monitor_share (monitor_id, user_identifier);
  CREATE INDEX IDX_442B80A84CE1C902 ON uptime_monitor_share (monitor_id);
  ALTER TABLE uptime_monitor_share ADD CONSTRAINT FK_442B80A84CE1C902 FOREIGN KEY (monitor_id) REFERENCES uptime_monitor (id) ON DELETE CASCADE NOT DEFERRABLE;
  ```

  **Turning shares off later** makes `doctrine:schema:update` / `doctrine:migrations:diff` drop `uptime_monitor_share`
  (the entity is no longer mapped): keep it on, or exclude the table with `schema_filter`, if the rows matter. A column
  created without the binary collation answers look-alike identifiers with `identifier_collision`; fix it with
  `ALTER TABLE uptime_monitor_share MODIFY user_identifier VARCHAR(128) CHARACTER SET utf8mb4 NOT NULL COLLATE utf8mb4_0900_bin`
  (MariaDB: `utf8mb4_nopad_bin`).

  This is the DDL of doctrine/orm 3.8 and doctrine/dbal 4.6 without a table prefix; the identity column and the generated
  index and foreign-key names can differ with other versions, so let `doctrine:migrations:diff` write them. Moving shares you keep in your own table: insert `(monitor_id,
  user_identifier, created_at)` rows once the table exists; duplicates are refused by the unique key.

## To 1.34.0

Target **1.34.0** (minor), from **1.33.0**: `composer update nowo-tech/uptime-monitor-bundle`. Only hosts with
`nowo-tech/search-kit-bundle` installed are concerned; no schema change.

- **Monitor search has its own permission (behaviour change).** Up to 1.33 the group `uptime_monitors` was gated on
  `canAccessDashboard()`. Since 1.34 it asks `canSearch($user, $tenantSlug)` of a checker implementing
  `SearchAwareUptimeMonitorAccessCheckerInterface`, then `MonitorSearchAccessEvent` (`grant()` / `deny()`). The bundle's
  own checkers implement it (`security.access_checker` unset: the dashboard roles, nothing changes). **A custom access
  checker that implements neither now gets no monitor search results**: add `canSearch()` to it (returning
  `canAccessDashboard($user)` keeps the 1.32 behaviour) or grant in a `MonitorSearchAccessEvent` listener.
- **Several tenants:** `search_kit.tenant_resolver` may now implement `MonitorSearchTenantsResolverInterface`
  (`resolveTenants(): list<string>`); the search covers their union. A 1.32 single-tenant resolver keeps working.
  `MonitorSearchScopeEvent` narrows the list and can accept a host scope chip (`acceptScope()`); the bundle's own scope is
  `tenant:<slug>`.
- **API additions:** optional `$eventDispatcher` of `MonitorSearchVisibility`, optional `$scope` of
  `MonitorSearchDefinition` (its `$tenants` accepts either resolver); `MonitorSearchVisibility::canSearch()` is deprecated
  (no longer called). With several tenants the SearchKit tenant passed to `SearchItemVisibilityEvent` is
  `tenants:<sha256 of the sorted slugs>` (`MonitorSearchDefinition::tenantLabel()`); with one it is still that slug.
- **Tenant keys are compared exactly.** A 1.32 resolver that returned a key that is not a valid slug (for instance
  `ACME`, which matched the slug `acme` on MySQL's case-insensitive collations) now finds nothing: return the slug as
  stored (lowercase letters, digits, dashes).

## To 1.33.0

From **1.32.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Target **1.33.0** (minor), from **1.32.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Additive: the audit trail of monitor changes ships **off** (`audit.enabled: false`, `audit.history.enabled: false`);
nothing changes until you turn it on. See [USAGE](USAGE.md#monitor-change-audit-133) and
[SECURITY](SECURITY.md#monitor-change-audit-133).

- **Schema (new table, every host):** `uptime_monitor_change` is a new bundle entity, so `nowo:uptime:sync-schema` and
  `doctrine:migrations:diff` create it even while the audit is off (it stays empty). Create it **before** turning on
  `audit.history.enabled`: with the history on, a monitor write whose history insert fails is refused. Hosts on
  Doctrine migrations run `doctrine:migrations:diff` (it should produce only the DDL below); others run
  `nowo:uptime:sync-schema`. Table and index names take `doctrine.table_prefix`; the foreign-key and tenant index names
  are generated by Doctrine (yours may differ with a prefix).

  ```sql
  -- MySQL 8 / MariaDB
  CREATE TABLE uptime_monitor_change (id INT AUTO_INCREMENT NOT NULL, monitor_id INT NOT NULL, action VARCHAR(8) NOT NULL, source VARCHAR(16) NOT NULL, actor VARCHAR(255) DEFAULT NULL, changes JSON NOT NULL, occurred_at DATETIME NOT NULL, tenant_id INT NOT NULL, INDEX idx_uptime_monitor_change_monitor (monitor_id, occurred_at), INDEX idx_uptime_monitor_change_occurred (occurred_at), INDEX IDX_134F400D9033212A (tenant_id), PRIMARY KEY (id));
  ALTER TABLE uptime_monitor_change ADD CONSTRAINT FK_134F400D9033212A FOREIGN KEY (tenant_id) REFERENCES uptime_tenant (id) ON DELETE CASCADE;

  -- PostgreSQL
  CREATE TABLE uptime_monitor_change (id INT GENERATED BY DEFAULT AS IDENTITY NOT NULL, monitor_id INT NOT NULL, action VARCHAR(8) NOT NULL, source VARCHAR(16) NOT NULL, actor VARCHAR(255) DEFAULT NULL, changes JSON NOT NULL, occurred_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, tenant_id INT NOT NULL, PRIMARY KEY (id));
  CREATE INDEX idx_uptime_monitor_change_monitor ON uptime_monitor_change (monitor_id, occurred_at);
  CREATE INDEX idx_uptime_monitor_change_occurred ON uptime_monitor_change (occurred_at);
  CREATE INDEX IDX_134F400D9033212A ON uptime_monitor_change (tenant_id);
  ALTER TABLE uptime_monitor_change ADD CONSTRAINT FK_134F400D9033212A FOREIGN KEY (tenant_id) REFERENCES uptime_tenant (id) ON DELETE CASCADE NOT DEFERRABLE;
  ```

  With DBAL 3 the generated DDL differs slightly: column comments `(DC2Type:json)` / `(DC2Type:datetime_immutable)`
  (MySQL / MariaDB `COMMENT`, PostgreSQL `COMMENT ON COLUMN`) and, on PostgreSQL, a `SERIAL` id or a sequence
  `uptime_monitor_change_id_seq` depending on the ORM id strategy; let `doctrine:migrations:diff` write it.
  Hosts that map the bundle entities themselves (`doctrine.register_mapping: false`) must add the mapping of
  `Nowo\UptimeMonitorBundle\Entity\MonitorChange` (attributes, or `src/Resources/config/doctrine/MonitorChange.orm.xml`).

  `monitor_id` is deliberately not a foreign key (the history of a deleted monitor stays until the retention purge);
  deleting a tenant deletes its history. Rollback: `DROP TABLE uptime_monitor_change`.
- **Turning it on:**

  ```yaml
  nowo_uptime_monitor:
      audit:
          enabled: true
          actor_resolver: app.uptime_audit_actor   # optional: a pseudonymous user id instead of the login identifier
          history:
              enabled: true
              retention_days: 365
  ```

  and schedule `nowo:uptime:purge-monitor-changes` (daily). The history starts empty: changes made before 1.33 were
  never recorded.
- **Dependency:** nowo-tech/transaction-doctrine **^1.8.1** (was ^1.5; 1.8.1 carries two security fixes):
  `composer update nowo-tech/uptime-monitor-bundle -w`.
- **Delivery inside host transactions:** without `audit.history.enabled`, a host that rolls its transaction back,
  catches the failure and commits something else in the same unit may still receive the event of the rolled-back change;
  with the history on the commit is confirmed by the history rows. Without the commit ledger (NowoTransactionDoctrineBundle not registered, or its `commit_detection` off) and with the history off, a host transaction rolled back and caught is enough on its own to release a phantom event. Turn the history on, or commit detection on. See [USAGE](USAGE.md#monitor-change-audit-133).
- **New command** `nowo:uptime:purge-monitor-changes` (`--anonymise-actor=<id>` for GDPR erasure). Registered
  automatically; it does nothing until you run it.
- **New event** `MonitorChangedEvent` (`UptimeEvents::MONITOR_CHANGED`), only with `audit.enabled`. The 1.25
  lifecycle events (`MonitorCreatedEvent`, `MonitorUpdatedEvent`, `MonitorDeletedEvent`, `MonitorPausedEvent`) are
  unchanged and still dispatched.
- **API additions, no BC break:** `UptimeTransactionRunner` gains the optional constructor arguments `$audit` /
  `$auditSource`, `forBundle(..., $audit)` and `withAuditSource()`; `TenantQuota::withTenantLock()` gains an optional
  `$runner`; `MonitorController` an optional `$changeHistory`. Hosts that build these classes by hand need no change.
- **Translations:** 17 new keys `monitor.changes.*` in the 7 locales (override them in your
  `NowoUptimeMonitorBundle.<locale>.yaml` if you customise the monitor page).
- **Templates:** the monitor page gains the section `@NowoUptimeMonitorBundle/monitor/_change_history.html.twig`
  (rendered through `page_sections.after`, only with `audit.history.enabled`); a host that overrides `monitor/show.html.twig`
  keeps it as long as it renders `page_sections.after`.

## To 1.32.0

From **1.31.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Additive, with three fixes. (0) Since 1.25.1 (password, headers) and 1.25.2 (body), changing an HTTP monitor to another type
(TCP, SSL, ping…) and back could carry the stored password and body to the host typed in between; the secrets now never leave
the HTTP family, and a monitor of another type holds none. (1) Since 1.25.1 the edit form kept the stored headers, basic-auth password, body and URL secrets
whenever the URL's host was unchanged, even when the proxy was added or changed or TLS verification was switched off, so
those secrets could be sent through another proxy. They are now kept only while the URL, the proxy (or its removal) and the
TLS setting allow it; otherwise the form asks for them again. (2) `SecretRedactor::maskUrl()` (since 1.11.0) and `maskEditableUrl()` (since 1.25.1) printed a URL password
written with a raw `/`, `?` or `#` as stored. An ambiguous URL (an `@` after the first `/`, `?` or `#` with a `:` before it
or an `@` in the authority, e.g. `https://admin:4242/rest@host/` or `https://host:8443/n?to=ops@example.com`) now shows
`scheme://***` on the pages, the edit form and the search, with no host. On the edit form that value is one opaque secret:
saving it unchanged keeps the stored URL, anything else must be retyped, and a changed URL no longer keeps the stored
header, password or body (`SecretRedactor::keepsDestination()`). Nothing else changes unless `nowo-tech/search-kit-bundle` ^1.9 is installed: the bundle then registers the
`uptime_monitors` search group (turn it off with `nowo_uptime_monitor.search_kit.enabled: false`). Without SearchKit
nothing is wired and SearchKit stays optional (`suggest`). Hosts that want the search to follow their own tenant (the
palette request carries no `{tenantSlug}`) set `search_kit.tenant_resolver`; see [USAGE](USAGE.md#searchkit-monitors-132).

## To 1.31.0

From **1.30.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

From **1.30.0** (minor): `composer update nowo-tech/uptime-monitor-bundle` (pulls nowo-tech/transaction-doctrine ^1.5).
See [CONCURRENCY.md](CONCURRENCY.md).

- **Lock conflicts answer 409, not 503.** A deadlock, lock wait timeout or serialization failure on a bundle route
  now answers `409 Conflict` (still with `Retry-After` when nothing was committed). Clients and monitors that retried
  on 503 should retry on 409 with `code: CONFLICT_001`, and reload on `CONFLICT_002`. To keep 503:

  ```yaml
  nowo_uptime_monitor:
      conflict_response:
          status: 503
  ```

  With no `conflict_response` option and NowoTransactionDoctrineBundle registered, the bundle follows
  `nowo_transaction_doctrine.conflict_response` (409 by default there too).
- **JSON bodies gain `code`**: `{"error": "unavailable", "code": "CONFLICT_001"}`. Tests that compare the whole body
  need the new key. The `error` values are unchanged; `{"error": "conflict"}` now means `CONFLICT_002` (part may be
  committed), no longer a unique violation.
- **Unique violations are not conflicts.** A taken tenant slug or tag name is a form error (422); any other unique
  violation reaching a bundle route is a 500 (it was a 409). A lost connection is a 500 (it was a 503).
- **HTML conflict pages** come from an `HttpException` with the status and `X-Conflict-Code` (was
  `ServiceUnavailableHttpException` / `ConflictHttpException`): an `error503.html.twig` override needs an
  `error409.html.twig` twin.

## To 1.30.0

From **1.29.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Minor, no BC break. Nothing changes unless you set the new options.

- **Monitor page without a template copy.** If you override `web_ui.templates.monitor_show` (or copy
  `monitor/show.html.twig`) only to reorder the regions, change the check log, gate the live polling or restyle the
  header, try the configuration instead and delete the copy: `web_ui.monitor_show.order`, `slots.history`,
  `slots.log`, `log.*`, `header.*` and a `MonitorShowLiveUpdatesEvent` listener. See
  [USAGE.md](USAGE.md#monitor-page-by-configuration-130) and [CONFIGURATION.md](CONFIGURATION.md).
- **`api_history_url` may be null** in the monitor page context when a `MonitorShowLiveUpdatesEvent` listener turned
  the polling off. Slot templates that print it should handle null. Without such a listener it is the URL, as before.
- **Template overrides** that extend `monitor/show.html.twig` keep working; the new blocks (`monitor_history`,
  `monitor_log`, `monitor_children`, `monitor_push`) wrap the same markup.

## To 1.29.0

From **1.28.3**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Target 1.29.0 (minor, no BC break). High load readiness (host application spec 239), see [HIGH-LOAD.md](HIGH-LOAD.md).

- **New requires:** `nowo-tech/transaction-contract` ^1.0 and `nowo-tech/transaction-doctrine` ^1.1 (DBAL `^3.8.2 || ^4`).
- **DBAL 3:** set `doctrine.dbal.use_savepoints: true`. Without it a bundle failure inside a transaction your code opened
  marks that whole transaction rollback-only.
- **503 / 409 instead of 500** on the bundle's routes: a deadlock or lock wait answers `503` with `Retry-After: 1`, a
  unique-key conflict `409` (push endpoint and API: `{"error": "unavailable" | "conflict"}`). Push agents should retry
  after `Retry-After`. Keep your server's lock wait timeout below the request timeout.
- **Scheduler:** a due monitor is claimed before its check, only while it is still due (its `next_check_at` moves to
  now + the interval, at least twice the request timeout + 30 s). Running several scheduler consumers is now safe; keep
  their clocks synchronised (NTP). A monitor whose check fails keeps that next time.
- **Alerts follow the commit.** A notification is sent after the check is stored, and `last_alert_at` is stored in a
  unit of its own after a channel delivered it. `StatusTransitionService::handleAfterCheck()` and
  `handleAfterCheckDeferred()` keep sending right away.
- **Writes you call yourself:** `TenantQuota::withTenantLock()`, `TenantProvisioner`, `MonitorApplier`,
  `MonitorBackupService::import()` and the data clear now run on the bundle's runner. Inside a transaction of yours they
  nest as a savepoint; a transient failure reaches you as `Nowo\TransactionContract\TransientStorageFailure` and is
  not replayed (retry your transaction). The write callback of `withTenantLock()` must not flush (the runner does; a
  flush there still works).
- **Your entity manager:** `TenantQuota::withTenantLock()` called with **your** manager now runs on a runner of that
  manager: it flushes and commits it, and after a failure clears or detaches what the unit loaded (1.28 closed it). The
  `doctrine.flush_listener_changes` (deprecated) is unchanged.
- **Monitors edited while failing (≤ 1.28.3):** a running check could revert an edit, credentials included; re-check
  the edits saved while a monitor was failing (see CHANGELOG).
- **Constructors:** the writing services and controllers take an optional last argument
  `?UptimeTransactionRunner $transactionRunner = null` (autowired). Code that builds them with `new` keeps working.
- **`nowo:uptime:rollup`** works one monitor at a time under the monitor row lock; its output counts are unchanged.
- **Tests on real servers:** `tests/Database` (suite `database`) runs with `UPTIME_TEST_DATABASE_URL`.

## To 1.28.3

From **1.28.2**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.28.2

From **1.28.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- The bundle's private entity manager has its own repository factory. A `repository_factory` you configured on the
  Doctrine entity manager is used by it only for service repositories (repositories implementing
  `ServiceEntityRepositoryInterface`); every other repository of the private manager is built by the bundle, from the
  mapped `repositoryClass` or your `default_repository_class`.

## To 1.28.1

From **1.28.0**: `composer update nowo-tech/uptime-monitor-bundle`. No configuration, schema or data change.

- When a bundle bulk statement fails inside your transaction and the rollback to its savepoint fails too, you now get
  the statement's own exception (as when the rollback succeeds), not the rollback error.
- Known limitation, documented in `docs/FRANKENPHP-WORKER-AUDIT.md` (W-05): if you roll back a transaction that
  contained bundle writes, the bundle's private entity manager can keep the rolled-back state of those entities until
  the end of the current outermost request, message or command. Do not reuse bundle entities after such a rollback in
  the same unit; load them again in the next one.

## To 1.28.0

From **1.27.0**: `composer update nowo-tech/uptime-monitor-bundle`. No configuration, schema or data change.

- The bundle's private entity manager is now dropped only at the **outermost** request, Messenger message or console
  command (REQ-RUNTIME-002). A command you run in-process from another command, a message handler or a controller (or
  a request you handle in-process from a command) no longer detaches the bundle entities of the unit that runs it.
  Top-level requests, messages and commands behave as in 1.27.0.
- A boundary that drops bundle changes never written through the bundle services now logs a warning
  (`Uptime monitor: N pending change(s) of the bundle's private entity manager were dropped …`, entity classes and
  counts only). Write bundle rows through the bundle services; the application's `flush()` does not write them.
- Inside a transaction you opened, the bundle's bulk deletes / reschedule statements run in a savepoint: a failing
  bundle statement is rethrown as before but leaves your transaction usable (PostgreSQL).
- Internal classes: `Doctrine\UnitOfWorkBoundaries`, `Doctrine\UptimeSavepoint` (both `@internal`).
  `WorkerBoundaryResetListener` gains an optional second constructor argument and the `METHODS` map; its constructor
  is not a public API.

## To 1.27.0

From **1.26.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

### To 1.27.0

From **1.26.0**: `composer update nowo-tech/uptime-monitor-bundle`. No configuration change is needed and **no schema
or data change**: the `uptime_*` tables stay where they are (the connection of the entity manager that maps the bundle
entities, the default one of a standard application), nothing is moved, renamed or dropped. Do not run a migration for
this release.

- **Own entity manager (rule 6).** The bundle reads and writes through a private entity manager on that connection.
  A port call (`TenantProvisionerInterface::ensure()` / `setEnabled()`, `MonitorApplierInterface::apply()`), a backup
  import, a check or an admin page flushes only the bundle rows: changes your code left pending in your entity
  managers stay pending (before 1.27 they were flushed with the bundle's). A transaction you open around a bundle call
  still includes the bundle rows (same connection). The bundle never resets one of your managers.
- **What you may notice.**
  - Entities loaded by bundle services (event entities such as `MonitorWentDownEvent::$monitor`, `UptimePageEvent`)
    belong to the bundle's manager. Read them; do not persist them in yours. The repository services you inject and
    `TenantProvisionerInterface::ensure()` still hand you entities of your manager.
  - **Incident listeners must flush their own changes.** In 1.25 and 1.26, whatever a `MonitorWentDownEvent` /
    `MonitorRecoveredEvent` listener persisted or changed in your manager was always flushed by the bundle right after
    the dispatch (it was the bundle's manager too). In 1.27 the bundle flushes your manager after the listeners only
    when `doctrine.flush_listener_changes` is `true` (the 1.x default) **and** nothing was pending there before the
    listeners ran (the bundle must never commit a change your code left pending). In every other case (the option is
    `false`, or your manager was already dirty, e.g. a host code path calling `CheckExecutorService::execute()` with
    unflushed work) the listener's changes stay pending: the bundle logs a warning naming the event class and triggers a
    deprecation. Flush in the listener (and then set the option to `false`, the only behaviour in 2.0). A listener that
    changes an entity and returns without flushing, such as a recovery listener that only resolves an issue, would
    otherwise lose that write.
  - `CheckExecutorService::execute()` and `MonitorBackupService::import()` given an entity of your manager work on the
    bundle manager's copy of the same row: the object you passed is not updated (reload it, or read the returned
    `CheckResult` / import result).
  - SQL filters enabled on your manager are not applied to the bundle's manager (it never copied them: the bundle
    tables are tenant-scoped by slug, not by your filters).
  - A host listener of `onFlush` / `postPersist` on bundle entities still runs (the event manager is shared), but
    `$args->getObjectManager()` is the bundle's manager.
- **Deprecated.** The root `connection` key: use `doctrine.connection`. Until 2.0 a value other than `default` still
  selects the manager of `nowo:uptime:sync-schema` as before; `default` now means the bundle's own connection.
- **New options** (all optional): `doctrine.connection` (rule 8; moving it moves where the bundle reads and writes:
  create the tables there with `nowo:uptime:sync-schema` and copy the rows yourself before switching. The repository
  services and `ensure()` still read through your manager that maps the bundle entities, so map them on a manager that
  uses the **same** connection, e.g. the DDD-host setup, or those reads see another database),
  `doctrine.register_mapping` (false for a DDD host that maps the bundle itself), `doctrine.mapping_type` (`xml` uses the
  shipped `src/Resources/config/doctrine/*.orm.xml`, same tables, columns, indexes and constraints as the attributes;
  switching produces no schema difference), `doctrine.flush_listener_changes`.
- **`doctrine.entity_manager`** (1.26.0) now names the manager whose mapping configuration and event manager the
  private manager shares. It never moves the tables: the connection stays the one of the manager that maps the bundle
  entities unless `doctrine.connection` is set.
- **Removal in 2.0:** the root `connection` key, the application-manager flush after incident listeners
  (`flush_listener_changes`).

## To 1.26.0

From **1.25.2**: `composer update nowo-tech/uptime-monitor-bundle`. No configuration change is needed.

- A closed host entity manager is no longer reset by the bundle (before bundle routes, or after a failed backup
  import). Only the bundle's managers are reset.
- Optional: `nowo_uptime_monitor.doctrine.entity_manager: <name>` names an additional manager that maps the bundle
  entities (the host maps them there), which the bundle resets too; the manager of the entities
  (`getManagerForClass()`) is always included. The build fails when the named manager does not exist or does not map
  `Nowo\UptimeMonitorBundle\Entity`. The bundle mapping and writes stay on the default manager in 1.26; a dedicated
  manager is not supported yet.

## To 1.25.2

From **1.25.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.25.2

Target **1.25.2** (security patch), from **1.25.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- **A mask with nothing stored behind it is refused, not saved.** A `***` the form cannot replace with a stored value
  (a header renamed to `X-Other: ***`, a new parameter `tokenx=***`, more `token=***` than stored, a masked userinfo in
  a new monitor, a request body `***` with no stored body) is refused on its field with "type the value or remove
  it", and nothing is saved. In 1.25.1 it was stored and sent as the literal `***`. Type the real value or delete it.
- **Correction to the 1.25.1 notes on hidden fields.** They said that a secret of a field hidden with
  `form.hidden_fields` was "dropped" when the URL moved to another scheme, host or port. That was true of the
  basic-auth password only: hidden headers were stored as `Name: ***`. Since 1.25.2 they are dropped (the header line
  is removed), as is a hidden request body. A hidden field is never refused (it cannot be typed).
- **`MonitorFactory::applyFormData()` never stores a mask.** Where a mask is left with nothing behind it (another
  origin, or nothing stored), the userinfo, the query parameter or the header is removed. Code that calls
  `applyFormData()` itself should still call `secretsNeedingRetype()` and `unresolvedMasks()` first if it wants to ask
  the user instead. A backup import does the same: a monitor created from a redacted export gets its URL without the
  masked userinfo and parameters (in 1.25.1 they were imported as `***`), and an overwrite keeps the stored values of
  the same origin as before. Re-enter those secrets after the import.
- **Security: the request body is write-only.** The edit form shows a stored body as `***`. Leave it (or blank) to keep
  it, type a new one to replace it, or tick "Remove the stored body" (`httpBodyClear`). **Behaviour change:** in 1.25.1
  emptying the field removed the body; now it keeps it, use the box. When the URL's scheme, host or port changes, the
  form asks for the body again, like the other secrets. A host template that renders the form fields one by one should
  add `httpBodyClear`; with `form.hidden_fields: [httpBody]` both fields are left out. `MonitorFactory::toFormData()`
  now returns `***` as `httpBody` when a body is stored. `MonitorUpdatedEvent` reports `httpBody` by name when the
  stored body changed.
- **More masked query names:** the values of parameters whose name contains `jwt`, `bearer` or `hash` are masked like
  `token` or `key` (dashboard, monitor page, alerts, webhooks, backups, edit form); an unchanged mask keeps the stored
  value as before. Masking is by name only: put secrets in headers, basic auth or a credential-named parameter, not in
  the URL path.
- A literal value of exactly `***` (a whole userinfo, query value, header value or body) can no longer be saved.
- No configuration, schema or route change.

## To 1.25.1

From **1.25.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.25.1

Target **1.25.1** (security patch), from **1.25.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- **Security: URL / proxy credentials and header values are write-only in the monitor form.** The edit form shows the
  stored secrets masked, as the monitor page and backups do: URL and proxy userinfo as `***@`, the values of
  credential-like query parameters as `***`, every header value as `Name: ***`. Leave a mask as it is to keep the
  stored value, type a new value to replace it, or delete the userinfo, the parameter or the header line to remove
  it. A header keeps its value when its line still reads `Name: ***` (the name is matched case-insensitively). To
  read a stored value, look in the database: the UI no longer shows it.
- **A stored secret never follows a new destination.** When the scheme, host or port of the URL changes (`https://a`
  to `https://b`, `:443` to `:8443`, `https` to `http`), the form refuses the masked URL credentials, the masked
  header values and a blank basic-auth password with "type this secret again or remove it", and saves nothing;
  likewise the masked proxy credentials when the proxy's scheme, host or port changes. Type the values again (or
  remove them, or tick "Remove the stored password") and save. In 1.25.0 a blank password was kept when the host
  changed. If the host hides a field with `form.hidden_fields` (e.g. `authPassword`), that secret is dropped on such a
  change instead. Code that calls `MonitorFactory::applyFormData()` itself should call `secretsNeedingRetype()` first:
  `applyFormData()` leaves those masks as typed and drops the password.
- **Backup import (overwrite)**: a row whose masked URL points at another host than the monitor it overwrites is
  refused (counted in `invalid`).
- `MonitorFactory::toFormData()` now returns the masked `url`, `proxy` and `httpHeaders`, and `applyFormData()` puts
  the stored values back where the submitted ones still hold the mask. Code that read the real secrets from
  `toFormData()` should read `Monitor::getConfig()` instead. A literal `***` (as a whole userinfo, credential-like
  query value or header value) is only kept as typed when nothing is stored behind it.
- **Backup import in overwrite mode**: an exported URL holds the mask (`https://***@host`). Overwriting an existing
  monitor with the same scheme, host and port now keeps that monitor's stored userinfo and token values instead of
  saving the literal mask.
- `MonitorUpdatedEvent` reports `url`, `proxy` and `httpHeaders` when the stored value changed (names only), not when
  only the masked text did.
- No configuration, schema or route change.

## To 1.25.0

From **1.24.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.25.0

Target **1.25.0**, from **1.24.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- **Timing change: incident events follow the commit.** `MonitorWentDownEvent` and `MonitorRecoveredEvent` are now
  dispatched after the check is flushed (before 1.25 they were dispatched before that flush). Listeners now get the
  persisted incident (`$event->incident->getId()` / `$event->getIncidentId()` is set), and a failed flush dispatches
  nothing. A listener that persisted entities without flushing still works: the bundle flushes once more after the
  dispatch, but those rows are no longer written in the same flush as the check result. A listener that flushes or
  opens its own transaction (as the host application's does) needs no change. An exception thrown by a listener is now caught
  and logged (its class only) after the check is stored, and the dashboard sync and the parent group refresh still
  run. In 1.24 it escaped before the check's flush: that check was not stored by its own flush, and what was pending in
  the unit of work could be written by a later flush of the same scan.
- **Security: the basic-auth password is write-only in the monitor form.** The edit form no longer renders the stored
  password (it was sent back to the browser). Leave it blank to keep it, type a new one to replace it, or tick
  "Remove the stored password" (`authPasswordClear`) to delete it. A host template that renders the form fields one by
  one should add `authPasswordClear`; with `form.hidden_fields: [authPassword]` both fields are left out.
  `MonitorFactory::toFormData()` now returns an empty `authPassword`.
- **Optional, recommended**: type-hint `Nowo\UptimeMonitorBundle\Service\TenantProvisionerInterface` and
  `Nowo\UptimeMonitorBundle\Apply\MonitorApplierInterface` instead of the final classes; read the incident events
  through `snapshot()` / `getTenantSlug()` / `getMonitorId()` / `getIncidentId()`.
- **New events** for the admin UI: `MonitorCreatedEvent`, `MonitorUpdatedEvent`, `MonitorDeletedEvent`,
  `MonitorPausedEvent` (after the commit). Nothing to do unless you want to listen to them.
- A host that builds `MonitorController` by hand needs no change (the new `$tokenStorage` / `$clock` arguments are
  last and optional).

## To 1.24.1

From **1.24.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No configuration or API change. The shipped assets were rebuilt with the updated front-end dependencies; clear the asset cache (`assets:install`) after updating.

## To 1.24.0

From **1.23.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Target **1.24.0**, from **1.23.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Nothing to do for hosts that use the bundle templates: the phone layout is CSS in `uptime-dashboard.css` (already
loaded by `_stylesheets.html.twig`) and the new attributes in the table dashboard and the monitor page. Desktop renders
as before.

**What changes on phones.** Under 40rem of the card's width (a container query on the card wrapper, not the
viewport) the monitors table, the recent checks and the check log become stacked rows: status badge first, the row
actions on its line, the name, then the meta on one wrapping line. Under 30rem of viewport width the three monitor
figures are two columns. A responsive table the user switched to *scroll* keeps the table and scrolls inside the card.

**Hosts that override these templates** (for instance a `web_ui.templates.monitor_show` page or a copied table view)
get the same layout by adding the hooks to their markup:

```twig
<div class="uptime-phone-list">                          {# the wrapper (card) of the list: a size container #}
    <table class="… uptime-phone-table">
        <tbody>
            <tr>
                <td data-uptime-phone="title">name</td>      {# a line of its own #}
                <td data-uptime-phone="status">badge</td>    {# first in the row #}
                <td data-uptime-phone="meta" data-label="Uptime 24 h">99.9 %</td> {# small, on one wrapping line #}
                <td data-uptime-phone="detail">message</td>  {# a muted line of its own #}
                <td data-uptime-phone="hidden">…</td>        {# not shown on phones #}
                <td data-uptime-phone="actions">…</td>       {# at the end of the first line #}
            </tr>
        </tbody>
    </table>
</div>
```

The figures need only the `uptime-metrics-cards` / `uptime-metric-card` / `uptime-metric-label` /
`uptime-metric-value` classes the bundle page already uses. The markup also carries UiKit's `data-label` and
`data-nowo-ui-priority` (code, last check, interval), so a UiKit list card layout reads the same columns.

**Browsers:** container queries (Chrome 105, Safari 16, Firefox 110). Older browsers keep the table.

**Demo (contributors):** `UPTIME_DASHBOARD_VIEW=table` serves the table dashboard; `make test-e2e-phone` runs the phone
checks at 390 x 844 in Chromium and WebKit (it recreates the demo `php` service with the table view and back).

## To 1.23.0

From **1.22.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Nothing to do: `security.denied_tenant_status` defaults to `403`, today's answer. A host whose tenant-aware checker
keeps users out of some tenants (personal tenants, monitors shared with outsiders) and that turned the bundle's 403
into a 404 with its own `kernel.controller` listener can set:

```yaml
nowo_uptime_monitor:
    security:
        denied_tenant_status: 404
```

The 404 covers every `{tenantSlug}` route (HTML pages and JSON APIs) whenever `canAccessTenant()` is false, with the
answer of a missing tenant (`{"error":"Tenant not found"}` on the APIs). Shared monitor reads keep going through
`canViewMonitor()`. A tenant member refused one action still gets 403. It applies to every tenant the checker refuses,
not only personal ones ([CONFIGURATION](CONFIGURATION.md#security-req-ui-002)).

**The setting changes the status code, not who gets in.** Delete your listener only when both hold:

1. your checker implements `MonitorAwareUptimeMonitorAccessCheckerInterface`, and its `canViewMonitor()` grants the
   monitors shared with a user;
2. its `canAccessTenant()` returns **false** for users who may only read shared monitors, and for slugs with no tenant
   (otherwise a missing tenant passes the check and answers differently from a refused one).

If the listener also narrowed access (only the shared monitor's routes, a monitor id check) and `canAccessTenant()` is
true for shared-only users, deleting it opens the whole tenant to them. Anonymous users: a refusal that used to send
them to the firewall's login (403 → entry point) is now a 404, unless `access_control` requires login on these paths
first.

## To 1.22.0

Nothing to do: `web_ui.dashboard.new_monitor` defaults to `header` (today's button). A host that hid the header's New
monitor with CSS and clicked it from its own menu can set `new_monitor: hidden`, give its menu item
`data-uptime-open="new-monitor"` and read `uptime_new_monitor` for the disabled reason
([CONFIGURATION](CONFIGURATION.md#new-monitor-outside-the-header-122)). The monitor form chunk under
`public/assets/` has a new hash: run `assets:install` as usual.

## To 1.21.0

To **1.21.0** from **1.20.1**: `composer update nowo-tech/uptime-monitor-bundle`. No configuration change is required;
every new option is off by default and the pages render as before.

- **Custom access checkers:** unchanged. Implement `MonitorAwareUptimeMonitorAccessCheckerInterface` only to let users
  read single monitors without tenant access (then return `canAccessTenant()` false for them).
- **Hosts with `web_ui.settings.sections: []`:** the dashboard *Settings* action and the area *Settings* tab disappear
  (they led to a 404).
- **`monitor/show.html.twig` overrides:** the details cards, the key figures and the charts now sit in the blocks
  `monitor_details`, `monitor_figures`, `monitor_charts`. An override that replaces `nowo_ui_show_sections` /
  `nowo_ui_show_after` keeps working; consider `web_ui.monitor_show` (`charts`, `slots`) instead of the override.
- **`MonitorBackupService::import()`:** the result has two more keys, `quota_denied` (int) and `quota_denied_reason`
  (string or null). Both stay `0` / `null` without a `MONITOR_QUOTA_CHECK` listener.
- **Slot templates:** print `monitor_safe.target` / `monitor_safe.config`, not `monitor.target` / `monitor.config`
  (raw values).
- **Replacing host listeners** (optional): a kernel.controller listener refusing new / resumed monitors →
  `UptimeEvents::MONITOR_QUOTA_CHECK`, which also covers edits and backup import (call `deny()`, do not throw: a throw
  closes the EntityManager; read `type` to charge a per-type limit; see
  [Host quota check](CONFIGURATION.md#host-quota-check)); one creating tenants on the first visit → `multi_tenant.provisioner`; one
  narrowing a tenant to shared monitors → `MonitorAwareUptimeMonitorAccessCheckerInterface`; one hiding settings
  screens per tenant or refusing a slug under the wrong path → `web_ui.settings.sections_resolver` and
  `web_ui.strict_tenant_paths: true`. See [CONFIGURATION](CONFIGURATION.md#host-hooks-121). Before deleting a listener
  that also 404s the status page or the API for some slugs, note that `strict_tenant_paths` covers admin routes only.
  A provisioner runs on GET only and for every reader: a POST as the first request to a new tenant now answers 404.

## To 1.20.1

From **1.20.0**: `composer update nowo-tech/uptime-monitor-bundle` then `php bin/console assets:install` (the dialog
script changed). No configuration change; the constraint stays `nowo-tech/ui-kit-bundle ^2.29`.

- **Visual change, no configuration needed.** The monitor dialog shows Cancel in the footer while the form loads or
  when it cannot be shown. Its height is UiKit's: update to UiKit **2.31** for the content height (dialog rule v2).
- **Template override of `monitor/_monitor_edit_modal.html.twig`:** keep (or add) the
  `<template data-monitor-form-footer-idle>` with the Cancel button inside the `nowo_ui_dialog_body` block; without it
  the footer stays hidden on those steps as in 1.20.0.

## To 1.20.0

From **1.19.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No schema change (the pins live in the monitor `config` JSON) and no configuration change.

- SSL monitors accept `expected_spki_pins` (list of 1–20 `sha256/<base64>`). Monitors without it behave as before.
  Pins match the issuer path linked to the leaf by signature (an appended, unrelated certificate never counts); a
  stored value that is not a list of valid pins makes the check down.
  Get the pin of a live certificate with
  `openssl s_client -connect host:443 -servername host </dev/null | openssl x509 -pubkey -noout | openssl pkey -pubin -outform der | openssl dgst -sha256 -binary | base64`
  and prefix it with `sha256/`. Pin a backup key or an intermediate too, so a key rotation does not take the monitor down.
- `SocketConnection` has a new optional `peerCertificateChain` argument (default `[]`); a host
  `SocketConnectorInterface` implementation that does not fill it makes pinned checks compare the leaf only.
- Hosts overriding `monitor/_monitor_form_fields.html.twig` should render `form.expectedSpkiPins` in the SSL section
  (otherwise Symfony renders it at the end of the form); it can be left out with `form.hidden_fields: [expectedSpkiPins]`.

## To 1.19.1

From **1.19.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No schema, configuration or template change.

- `nowo:uptime:apply-monitors` exits **6** (`concurrent_conflict`) instead of 1 (`apply_failed`) when a concurrent
  write takes a unique value between the plan and the flush. Nothing is written; run it again. Scripts that treat 1
  as "retry" should treat 6 the same way.
- Error pointers print `?` instead of an invalid tenant key or an unknown key that does not look like a field name.
- A monitors file may now use `null` for `project`, `description`, `retries`, `resend_notification_after_down`,
  `paused` and `thresholds` in schema validation too (the command already accepted it). A `$schema` value longer
  than 512 characters is refused by the command (`/$schema` `too_long`), as the schema already did.
- `PushTokenFileReader::read()` with a `null` spec returns an empty `ExternalPushTokens` (it only reports errors).
- Host overrides of `_monitor_form_body` may keep any form id: the dialog rebinds the footer buttons to the form.
- `DemoSeedService::freshSeed()` keeps file-managed monitors.

## To 1.19.0

From **1.18.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle nowo-tech/ui-kit-bundle
php bin/console assets:install
```

- **Requirement:** `nowo-tech/ui-kit-bundle` ^2.29 (dialog sizes, `footer_target`).
- **Visual change — form sections are cards by default (owner decision).** The monitor form sections (General, Check,
  HTTP, Advanced, TCP, DNS, SSL, Push, Push thresholds) are drawn as UiKit cards: the fieldset / `<details>` carries the
  `card` slot class (`nowo-ui-card`, or your theme's mapping, e.g. Bootstrap `card`) and the legend / summary the
  `card_title` slot. 1.17 and 1.18 drew them flat. To keep the flat look, add `uptime-form-sections--flat` to an
  ancestor of the form or to the `.uptime-app` wrapper of an overriding template. `uptime-form-sections--cards` is no
  longer needed (harmless if left in place).
- **Monitor dialog:** the `wide` size and the actions (Cancel, Save) in the dialog footer instead of the bottom of the
  scrolling body. Overrides of `monitor/_monitor_form_body.html.twig` that keep their own actions must keep
  `data-nowo-ui-dialog-actions` on the actions row and `form="uptime-monitor-form"` on its buttons (and the form's
  `id="uptime-monitor-form"`), or the buttons stay in the body. Host CSS that targeted the old sticky actions row or the
  `.modal` rules of the bundle's host theme can be removed.
- No schema, configuration or route change.

## To 1.18.0

From **1.17.2**:

```bash
composer update nowo-tech/uptime-monitor-bundle
php bin/console assets:install
```

- **Schema (every host, even without the new command):** `uptime_monitor` gains `origin` VARCHAR(8) NOT NULL DEFAULT
  `'ui'` and `origin_key` VARCHAR(64) NULL, with the unique index `uniq_uptime_monitor_origin_key (tenant_id,
  origin_key)`. Existing rows become `ui` through the default; there is no backfill. Hosts on Doctrine migrations run
  `doctrine:migrations:diff` (it should produce only the DDL below); others run `nowo:uptime:sync-schema`.

  ```sql
  -- MySQL / MariaDB (PostgreSQL and SQLite: the same columns, one ALTER each)
  ALTER TABLE uptime_monitor ADD origin VARCHAR(8) DEFAULT 'ui' NOT NULL, ADD origin_key VARCHAR(64) DEFAULT NULL;
  CREATE UNIQUE INDEX uniq_uptime_monitor_origin_key ON uptime_monitor (tenant_id, origin_key);
  ```

  Table names take `doctrine.table_prefix` as usual. Rollback: drop the index, then the two columns.
- **New command** `nowo:uptime:apply-monitors` (see [PUSH-MONITORS — Monitors as code](PUSH-MONITORS.md#monitors-as-code)).
  It is registered automatically; nothing runs until you call it.
- **Behaviour changes in the monitor form:**
  - an HTTP monitor needs a URL, TCP / ping / SSL a host, TCP / SSL a port from 1 to 65535, DNS a hostname: a form
    (or a backup import row validated by the form constraints) without one is refused. Existing monitors are only
    affected when they are edited;
  - the timeout of TCP, SSL and ping monitors is now saved and used. A new TCP / SSL / ping monitor gets the form's
    48 s preset unless you change it (before, the check silently used 10 s / 5 s); editing an older one shows 10 s / 5 s;
  - *Paused* is in General; the advanced HTTP fields are folded in *Advanced*; units moved from the labels to an
    input suffix. The four labels `form.monitor.interval`, `retry_interval`, `timeout` and `push_grace` lost their
    "(seconds)" text: a host that overrides them in its translations should drop the unit too. The suffix itself is
    the new key `form.monitor.unit.seconds` (`s`); override it to localise the unit.
- **Template overrides:** `monitor/_monitor_form_fields.html.twig` changed structure (intros, the `<details>` block,
  the `check-retry` / `check-timeout` / `tcp-port` rows, *Paused* in General). An override of 1.17 keeps working:
  the dialog script still understands `http-options` and `tcp`. New CSS hooks: `.uptime-form-section__intro`,
  `.uptime-form-advanced`, `.uptime-form-advanced__body`, `.uptime-input-group`, `.uptime-input-group__suffix`,
  `.uptime-switch`, `.uptime-label-required`, `.uptime-file-badge`. `monitor/_push_health.html.twig`,
  `dashboard/_sidebar_row.html.twig` and `dashboard/_table_view.html.twig` show the file-managed state.
- **File-managed monitors** answer 409 to edit, delete and the push token routes; a host that links to those routes
  for every monitor should hide the links when `monitor.fileManaged` is true (the bundle's own actions already do).
  The edit route answers a dialog request (`X-Uptime-Modal: 1`) with a plain-text 409 that the bundle's dialog shows.
- **Monitor page overrides:** `monitor/show.html.twig` renders a new block `monitor_origin_badge` in the first card
  header ("Managed from file (key)", empty for UI monitors). A host that overrides the page (the host application:
  `uptime/monitor_show.html.twig`) can render the same block, or use the view fields `monitor.fileManaged` and
  `monitor.originKey`.
- **Form markup:** the sections and rows of the types other than the selected one now carry `hidden` in the server
  HTML (the dialog script still toggles them); a host stylesheet that forced them visible should rely on `[hidden]`.
- **New translation keys** (7 locales): `monitor.origin.*`, `flash.monitor.file_managed`, `form.monitor.*_help`,
  `form.monitor.*_placeholder`, `form.monitor.*_required`, `monitor.form.section.*_intro`.

## To 1.17.2

From **1.17.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.17.1

From **1.17.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.17.0

```bash
composer update nowo-tech/uptime-monitor-bundle
php bin/console assets:install
```

No configuration or schema change. Stored monitors keep working: a decimal request timeout saved by an older version
(`12.0`, `2.5`) shows as whole seconds (rounded up) and is saved as an integer the next time the monitor is edited.

Only hosts that override the monitor templates or restyle the bundle CSS need to look:

- **`monitor/show.html.twig` overrides.** The status badge is rendered in `nowo_ui_show_sections` (header of the first
  details card) and no longer in `nowo_ui_show_after` (`.uptime-detail-header` is gone). If you override
  `nowo_ui_show_sections`, render your own element with `data-detail-status`; give it `data-status-badges`
  (`{"up": {"label": "…", "class": "…"}, …}`) to get translated labels from the live update — without it the script
  keeps the 1.x behaviour (`uptime-detail-status uptime-status-<status>` and the status name). The script finds the
  badge inside `#uptime-monitor-detail-root` first, then anywhere in the page. The check log uses
  `<div class="uptime-table-scroll">` instead of the `table_wrap` slot.
- **`monitor/_push_health.html.twig` overrides.** The chart boxes no longer carry the `card` slot and the disk table no
  longer the `table_wrap` slot.
- **CSS.** `.uptime-form-section` is flat in the embedded pages (heading + divider): add `uptime-form-sections--cards`
  on an ancestor to keep the 1.16 tinted cards, or drop your host rules that flattened it. `.uptime-detail` has no
  border, padding or shadow. Chart colours: set the `--uptime-chart-*` custom properties
  ([TEMPLATES](TEMPLATES.md#form-sections-flat-panels-and-chart-colours-117-119)) instead of replacing the charts.
- **Form extensions.** `requestTimeoutSeconds` is an `IntegerType` field (was `NumberType`, `scale: 1`) and
  `MonitorFormData::$requestTimeoutSeconds` an `int`: a form type extension that rewrote `48.0` to `48` is no longer
  needed.

## To 1.16.2

No configuration change. If the bundle pages answered on your site without importing the bundle routes (Symfony
>= 7.3 with the default `controllers: { resource: routing.controllers }` in `config/routes.yaml`), import them as
documented — `resource: '@UptimeMonitorBundle/Resources/config/routes.yaml'`, or `type: nowo_uptime_monitor` — the
unprefixed copies (`/tenants`, `/{tenantSlug}`, `/{key}`…) are gone.

## To 1.16.1

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No configuration change. **Upgrade before you run `nowo:uptime:sync-schema` again**: with Doctrine ORM 3, earlier
versions sent `DROP TABLE` for every table that is not an `uptime_*` table (and `DROP SEQUENCE` on PostgreSQL) unless a
Doctrine `schema_filter` hid the host's tables. From 1.16.1 the command only creates or alters the bundle tables.

If you ran `nowo:uptime:sync-schema` on a database shared with your application and no `schema_filter` was set:

1. Check that your own tables are still there, e.g. `php bin/console doctrine:schema:validate` (the database must be
   "in sync" with your mapping) or `php bin/console dbal:run-sql "SHOW TABLES"` (MySQL) /
   `"SELECT tablename FROM pg_tables WHERE schemaname = 'public'"` (PostgreSQL), and compare with your migrations
   (`php bin/console doctrine:migrations:status`).
2. If tables or sequences are missing, restore them from your latest backup (the data of a dropped table cannot be
   rebuilt by a migration).
3. To preview what the command would run, call `SchemaSyncService::getSyncSchemaSql()` (autowire the service in a test
   or a one-off command); with 1.16.1 every statement only names bundle (`uptime_*`) objects.

## To 1.16.0

From **1.15.1**: no configuration change. Run `assets:install` (or your asset build) so the rebuilt `uptime-theme.css` /
`uptime-dashboard.css` are served. Templates that override the bundle's styles may need a look:

- The tenant summary rows (`.uptime-summary .uptime-status-item`) are flat now (no background, border box or radius;
  a `--nowo-ui-border` divider between rows). A host rule that painted the boxed rows can go.
- The monitor form sections (`.uptime-monitor-form-fields .uptime-form-section`) are CSS grids with two columns from
  36rem of form width; a host override of `_monitor_form_fields.html.twig` keeps working (the grid reads the field
  names). In that partial, Monitor group (`parentId`) now renders right after Monitor type.
- The monitor dialog (`[data-uptime-monitor-form-modal]`) is a flex column whose body scrolls between a fixed header and
  sticky form actions (`.uptime-form-actions`).
- The 1.x dark input colours of the monitor form apply only outside `.uptime-app--embedded`.

## To 1.15.1

From **1.15.0**: no change needed (development dependencies updated).

## To 1.15.0

From **1.14.3**: no change needed. The tabs carry icons that show with NowoUiKitBundle **2.17** or later (older 2.x versions ignore
them), and only when the host sets `data-tab-style="icon-text"` or `"icon"`.

## To 1.14.3

```bash
composer update nowo-tech/uptime-monitor-bundle
php bin/console assets:install
```

Settings → Status page layout and wording; Spanish "Up" status reads "Operativo". No configuration change.

## To 1.14.2

```bash
composer update nowo-tech/uptime-monitor-bundle
php bin/console assets:install
```

Layout fixes in host pages (no dark settings screens, full-width summary and monitors table) and the push monitor
JavaScript. New optional `web_ui.back_links: false` for hosts with their own navigation.

## To 1.14.1

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No change on the host side: the page actions (pause, delete, push token) work again. A host that redefined
`UptimeActions` or `UptimePages` should pass the CSRF token manager, the token storage and Twig itself.

## To 1.14.0

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Server health push monitors ([PUSH-MONITORS](PUSH-MONITORS.md)).

- **Schema:** `uptime_monitor` gains `push_key` (unique, nullable), `push_token_hash`, `push_last_at` and `push_sample`
  (nullable). Hosts on Doctrine migrations generate one (`doctrine:migrations:diff`); others run the bundle schema sync.
- **Routes:** `routes.yaml` (and the `nowo_uptime_monitor` route type) imports the push ingest route
  `POST /uptime-push/{key}`. It must be reachable anonymously (`PUBLIC_ACCESS`), and stateless if your firewall allows.
  Set `push.enabled: false` to turn it off.
- **Constructor additions** (optional, appended): `MonitorController` (`PushCredentials`, `PushMetricsSeries`).
- **Assets:** run `assets:install` so that the agent (`/bundles/uptimemonitor/agent/uptime-push-agent.sh`) is served.

## To 1.13.0

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- **Settings → Status page** is a new screen: the *Public status page* visibility moved there from *General*
  (`SettingsGeneralData::$statusPageVisibility` and the General form field are gone; the stored value is unchanged).
  It also chooses the monitors the public page shows (tenant setting `status_page_monitors`; empty = all).
- **`web_ui.settings.sections`** (default: every screen, now with `status_page`): a host that owns some settings lists
  the screens to keep; the others answer 404 and leave the tabs.
- **Tags** are edited at `/settings/tags/{id}`; a blank or duplicate (case-insensitive) name is refused on the form
  (HTTP 422) instead of being ignored or failing on the unique key.
- **Status summary**: `/{tenantSlug}/summary` (route `nowo_uptime_summary`, page id `summary` for
  `web_ui.templates`), checked like the dashboard (`canAccessTenant`).
- **Constructor additions** (optional, appended): `SettingsController` (`SettingsSections`, `MonitorRepository`,
  `status_page` config), `UptimeAreaNav` (`SettingsSections`).

## To 1.12.1

From **1.12.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- **Empty role lists no longer mean "everyone"** (SEC-004 P1). With the built-in checker an area whose list and
  `security.access_roles` are both empty is denied to everyone, and a configuration where `access_roles` and every
  `security.roles.<action>` (or deprecated `*_roles`) list are empty fails the container compile while the web UI is
  on. If you relied on `access_roles: []` + empty area lists to open the UI, list the roles (e.g.
  `access_roles: [ROLE_USER]`), use `security.access_checker`, or (dev only) `security.allow_unauthenticated: true`.
- **Backup import and tenant limits** (Q1): with `limits.max_monitors` / a `limits.provider`, rows beyond the quota are
  not imported (`over_quota` in the result of `MonitorBackupService::import()`, which now has that extra key) and check
  intervals are raised to `limits.min_interval_seconds`. Code that compares the whole result array must add the key.
- **Monitor URL validation** (I2): HTTP / HTTPS monitors with a URL that is not a full `http://` / `https://` URL
  are refused by the form and skipped (`invalid`) by the backup import; existing monitors are unchanged until edited.

- **UiKit 2.15.4** is required (`composer update nowo-tech/ui-kit-bundle`). A host layout that copied the demo's
  `data-theme` → `data-bs-theme` script can drop it: UiKit's theme boot and toggle set both attributes
  (`<html data-nowo-ui-bs-theme="off">` leaves `data-bs-theme` to the host).
- **URL fields on Symfony 7.4**: the monitor URL and Settings → General → Primary base URL no longer get `http://`
  prepended when typed without a scheme (`default_protocol: null`, the Symfony 8 default). The browser asks for a
  full URL (`type="url"`); stored values are unchanged.

## To 1.12.0

```bash
composer update nowo-tech/uptime-monitor-bundle
```

Nothing is required; every new option keeps the 1.11 behaviour by default.

- **Actions by access**: the dashboard's Settings and New monitor and a monitor's Edit now appear only for users the
  access checker allows (`canManageTenantSettings` / `canManageTenantMonitors`, or `canManageSettings` /
  `canManageMonitors`). A checker that refused those actions already answered 403; now the buttons are gone too.
- **New options**: `web_ui.dashboard.view` (`tree` | `table`), `web_ui.dashboard.header` (`tenant` | `monitors`),
  `web_ui.dashboard.actions` (`settings`, `status_page`, `new_monitor`), `web_ui.per_page` (20), `limits.provider`,
  `limits.max_monitors` (0 = no limit), `limits.min_interval_seconds` (30, the former HTML minimum, now validated).
- **Host limits**: implement `Nowo\UptimeMonitorBundle\Limits\TenantLimitsInterface` (`maxMonitors()`,
  `minIntervalSeconds()` per tenant slug) and set its service id as `limits.provider`; a host form extension that
  enforced its own limits can go.
- **Host pages**: listen to `Nowo\UptimeMonitorBundle\Event\UptimePageEvent` to add header actions and sections
  (`addSection('template', [vars], 'before'|'after')`) instead of overriding `dashboard` / `monitor_show`, and to
  `StatusPageMonitorsEvent` to choose the monitors of a public status page instead of overriding `status`.
- **Constructor additions** (optional, appended): `MonitorController` (`UptimeActions`, `TenantQuota`, event
  dispatcher, `web_ui`, `form.hidden_fields`), `DashboardController` (`UptimeActions`, event dispatcher, `web_ui`),
  `StatusPageController` (event dispatcher); `MonitorController::show()` takes the request (optional). New repository
  method `MonitorRepository::countChecksByTenantSlug()`.

### Template contract

- `dashboard/index.html.twig`: new variables `dashboard_view`, `dashboard_header`, `page_sections`; with the table
  view the data block renders `dashboard/_table_view.html.twig` (variables in [TEMPLATES.md](TEMPLATES.md)).
- `monitor/show.html.twig`: new variables `page_sections`, `log_events`, `log_pagination`; the check log section
  carries `data-testid="uptime-monitor-log"`, the history / figures / charts / log sit in `[data-detail-pending]`
  (hidden until the first check) after a `[data-detail-unchecked]` notice.
- `monitor/_monitor_form_fields.html.twig`: renders `form_errors(form)` first and each field only when the form has it.

## To 1.11.0

From **1.10.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

### Security hardening (SEC-004 2026-10-27)

- **CSRF is mandatory for the admin UI**: the container no longer compiles when `web_ui.enabled` is `true` and
  `framework.form.csrf_protection` (or `framework.csrf_protection` / `symfony/security-csrf`) is off. Enable CSRF, or
  set `nowo_uptime_monitor.web_ui.enabled: false` — the admin pages (dashboard, monitors, settings, tenants) then are
  not registered and answer 404; the status page and the JSON APIs stay.
- **New caps** (`checks.max_timeout_seconds: 60`, `max_body_bytes: 1048576`, `max_redirects: 20`,
  `max_scan_seconds: 300`): a monitor configured with a longer timeout or more redirects now runs with the cap; a scan
  that takes longer than 5 minutes leaves the remaining monitors for the next tick (`max_scan_seconds: 0` restores the
  unbounded scan); raise the
  cap if you really need longer checks (keep it below your worker limits). Keyword checks only see the first
  `max_body_bytes` of the body.
- **Status pages**: unchanged by default (`status_page.default_public: true`). Set it to `false` to make status pages
  opt-in, then mark tenants public in *Settings → General → Public status page*. Disabled tenants now answer 404 and
  their monitors are no longer checked (as `TenantProvisioner::setEnabled()` always promised).
- **Stored check data**: check messages are capped at 2000 characters and metadata strings at 1000 (≤ 50 entries per
  list, ≤ 4 levels); invalid UTF-8 bytes become `?`.
- **Backups**: exported files no longer contain URL / proxy credentials, credential-like query parameter values, request
  bodies, basic-auth passwords or header values
  (re-enter them after an import); imports above 2 MB or 1000 monitors are refused, rows that fail the monitor
  constraints are skipped and counted as *invalid*. `MonitorBackupService::import()` returns an extra `invalid` key.
- **Removed settings**: *Steam API key* and *Chromium executable* (stored but never used). They disappear from the
  General settings form and are dropped from the tenant settings on the next save.
- **Tenant slugs**: `TenantProvisioner::ensure()` throws `InvalidArgumentException` for a slug that is not lowercase
  letters, digits and hyphens (same rule as the tenant form).
- **Constructor additions** (all optional, appended): `HttpCheckRunner` takes `CheckLimits` instead of the former
  `SocketConnectorInterface` (5th argument — the certificate probe now uses the HTTP connection), `TcpCheckRunner` /
  `SslCheckRunner` / `MonitorFormType` / `DueChecksRunner` / `TenantController` / `SettingsController` /
  `MonitorBackupService` / `UptimeDataClearService` / `DetailRetentionService` gain trailing optional arguments
  (limits, logger, validator, access checker); `DueChecksRunner` also takes an optional `ManagerRegistry`,
  `UptimeMonitorAccessSubscriber` a `$webUiEnabled` flag and `UptimeMonitorRouteLoader` the `web_ui` array.

### Clock and check seams (REQ-DI-001)

- `symfony/clock` is now required (already installed with `symfony/scheduler`). Freezing time in tests: replace the
  `clock` service (or pass a `Symfony\Component\Clock\MockClock` to the bundle services you construct yourself).
- Code that calls `DueChecksRunner::runDueChecks()` without argument keeps working; passing `null` now means "now".
- Custom subclasses are not affected (the bundle services are final); hosts constructing `TcpCheckRunner`,
  `SslCheckRunner`, `HttpCheckRunner`, `PingCheckRunner` or `MonitorUrlSsrfGuard` by hand can keep their arguments:
  the new ones are optional and appended at the end.

### Template contract (REQ-UI-003)

The admin pages are UiKit page scaffolds (UiKit ^2.15.1); see [TEMPLATES.md](TEMPLATES.md) for every page →
scaffold, view model and data block.

1. **Layout.** Pages render in `nowo_ui_kit.layouts.admin` (public status page: `.guest`). Set it once for every
   Nowo bundle, or set `nowo_uptime_monitor.web_ui.layout_template` for this bundle only. The layout renders the
   UiKit canonical blocks (`nowo_ui_document_title`, `nowo_ui_head`, `nowo_ui_styles`, `nowo_ui_navigation`,
   `nowo_ui_page_header`, `nowo_ui_flashes`, `nowo_ui_content`, `nowo_ui_modals`, `nowo_ui_scripts`):

   ```twig
   {# templates/layouts/admin.html.twig #}
   {% extends 'base.html.twig' %}
   {% block title %}{% block nowo_ui_document_title %}{% endblock %}{% endblock %}
   {% block stylesheets %}{{ parent() }}<link rel="stylesheet" href="{{ asset('css/nowo-ui.css', 'nowo_ui_kit') }}">{% block nowo_ui_head %}{% endblock %}{% block nowo_ui_styles %}{% endblock %}{% endblock %}
   {% block body %}
       {% block nowo_ui_navigation %}{% endblock %}
       {% block nowo_ui_page_header %}{% endblock %}
       {% block nowo_ui_flashes %}{{ include(nowo_ui_partial('flashes')) }}{% endblock %}
       {% block nowo_ui_content %}{% endblock %}
       {% block nowo_ui_modals %}{% endblock %}
   {% endblock %}
   {% block javascripts %}{{ parent() }}{% block nowo_ui_scripts %}{{ include(nowo_ui_partial('scripts')) }}{% endblock %}{% endblock %}
   ```

   A 1.x layout set in the deprecated `templates.layout` (or an application override of
   `@NowoUptimeMonitorBundle/layout.html.twig`) that renders `{% block uptime_content %}` keeps working through the
   deprecated bridge `@NowoUptimeMonitorBundle/_legacy_layout.html.twig` (deprecation notice; removed in 2.0).
2. **CSS framework and theme.** The bundle no longer loads Tabler / Bootstrap / Tailwind from CDNs and no longer
   switches markup per `ui.framework`: set `nowo_ui_kit.css_framework` and `nowo_ui_kit.theme` (classes, tokens) once.
   `ui.framework` still seeds `nowo_ui_kit.css_framework` when the host leaves it unset (deprecated). The tenant
   "UI framework" setting no longer changes the markup; the tenant theme (light / dark / auto) still applies.
3. **Removed templates / blocks.** `layout.html.twig`, `_form_theme.html.twig`, `_monitor_actions.html.twig`,
   `settings/_layout.html.twig`, `settings/_nav.html.twig`; page blocks `uptime_content`, `settings_body`, `title`,
   `stylesheets`, `javascripts`. Overrides in `templates/bundles/NowoUptimeMonitorBundle/` of a page must be redone on
   the new data blocks — prefer `web_ui.templates.<page>` with a thin
   `{% extends '@NowoUptimeMonitorBundle/<page>' %}` overriding `nowo_ui_dashboard_cards`, `nowo_ui_show_after`,
   `nowo_ui_form_body`, `nowo_ui_settings_section`, `nowo_ui_list_row`, … Page CSS / JS stack in `nowo_ui_styles` /
   `nowo_ui_scripts` with `{{ parent() }}`.
4. **Monitor dialog.** `monitor/_monitor_edit_modal.html.twig` is a native `<dialog>` (UiKit `dialog` partial,
   `data-uptime-monitor-form-modal`, `data-monitor-form-body`); Bootstrap JS is no longer needed. Rebuilt
   `uptime-dashboard.js` / `uptime-monitor-detail.js` ship with the bundle (`assets:install`).
5. **Confirmations.** Clear all statistics and tag delete open the UiKit confirm dialog; load the UiKit scripts in
   your layout (`nowo_ui_partial('scripts')`, included by the UiKit layouts).

### Configuration (REQ-UI-003 vocabulary)

| Deprecated (1.x) | Use |
| --- | --- |
| `templates.layout` / `templates.layout_template` | `web_ui.layout_template` (null = `nowo_ui_kit.layouts.admin`) |
| `dashboard.enabled` | `web_ui.enabled` |
| `dashboard.path` | `web_ui.path_prefix` |
| `dashboard.tenant_paths` (1.10.0) | `web_ui.tenant_paths` (same entries; `TenantPathUrlGenerator` unchanged) |
| `security.dashboard_roles` / `manage_roles` / `settings_roles` | `security.roles.dashboard` / `manage` / `settings` |
| `ui.framework` / `ui.css_framework` | `nowo_ui_kit.css_framework` |
| `ui.tabler.skip_cdn`, `ui.bootstrap.*`, `ui.tailwind.*` | nothing (no CDN; the host layout loads its CSS) |

New: `web_ui.templates.<page>` (per-page template override, ids in TEMPLATES.md) and `web_ui.form_themes` (default
the UiKit form theme `@NowoUiKitBundle/form/nowo_ui_layout.html.twig`; `[]` = only your `twig.form_themes`).

### FormKit profile

When the host defines no `nowo_form_kit.profiles.uptime_monitor`, the seeded profile no longer adds Bootstrap
classes (`form-control`, `form-select`, `mb-2`, …) and sets `convention_requires_translation: true`. Hosts that
relied on those classes set them in their own profile or in `nowo_ui_kit.theme.classes` (`input`, `form_row`, …).

### Demo (contributors)

## To 1.10.0

- **Monitor name required**: saving a monitor with a blank name now fails validation (`form.monitor.name_required`).
  Existing monitors are untouched; give a name to any that has none before editing it.
- **New options, off by default**: `form.hidden_fields` (fields left out of the monitor form) and
  `dashboard.tenant_paths` (more URL prefixes per tenant slug prefix; needs `{tenantSlug}` in `dashboard.path`). The
  bundle now decorates the `router` service (`TenantPathUrlGenerator`); with no tenant path it only passes through.
- **Table prefix (REQ-ORM-002)**: new `nowo_uptime_monitor.doctrine.table_prefix` (default `''`). The default keeps
  the historical `uptime_*` table and index names, so **nothing changes unless you set it**. Setting it (e.g. `app_`)
  renames every bundle table, index and unique constraint (`app_uptime_monitor`, `app_idx_uptime_monitor_tenant_next`,
  …) in the Doctrine metadata only: rename the existing tables first (or generate a migration with
  `doctrine:migrations:diff` and review it), then run `nowo:uptime:sync-schema`. The deprecated root `table_prefix`
  key stays ignored; its unused `nowo_uptime_monitor.table_prefix` container parameter was removed (read
  `nowo_uptime_monitor.doctrine.table_prefix` instead).
- **Constraint messages (REQ-I18N-003)**: the `validators.<locale>.yaml` catalogues were removed. The tenant slug
  message `form.tenant.slug_regex` is now read from the `NowoUptimeMonitorBundle` domain (it was already there). If you
  overrode it in your app's `translations/validators.<locale>.yaml`, move the override to
  `translations/NowoUptimeMonitorBundle.<locale>.yaml`.
- **Webhook / Slack delivery**: new `notifications.http_timeout` (default `10` seconds, as before) now caps the whole
  delivery (`max_duration`) and not only the idle time. A non-2xx answer is now reported as a delivery failure (logged
  at `error`, the endpoint origin only) instead of being ignored.
- **Logging**: notification failures are logged with a redacted message or the exception class (never the raw
  exception message, which may contain the webhook URL); successes are logged at `info`. See
  [SECURITY.md → Logging policy](SECURITY.md#logging-policy).
- **Demo** (contributors only): the demo uses the Mercure hub built into FrankenPHP (no `mercure` container, no host
  port `3080`); `MERCURE_URL` is `http://php/.well-known/mercure`. Re-copy `demo/symfony8/.env.example` to `.env` (or
  drop `MERCURE_PORT` and update `MERCURE_URL`) and run `make -C demo up-symfony8`.

## To 1.9.4

From **1.9.3**: no change needed (CSS fix). A host that relied on the bundle stylesheet's side margins on its own form
fields keeps its own styles now.

## To 1.9.3

From **1.9.2**: no change needed (bug fix).

## To 1.9.2

From **1.9.1**: no change needed (bug fixes). A host template that read the monitor type select's option values gets
the type names (`https`) instead of indexes (`2`).

## To 1.9.1

From **1.9.0**: no change needed. Optional, to put the tenant inside your own URLs:

```yaml
# config/routes/nowo_uptime_monitor.yaml (instead of importing Resources/config/routes.yaml)
nowo_uptime_monitor:
    resource: .
    type: nowo_uptime_monitor
```

```yaml
# config/packages/nowo_uptime_monitor.yaml
nowo_uptime_monitor:
    dashboard:
        path: '/projects/{tenantSlug}/uptime'
    tenants:
        list_enabled: false
```

## To 1.9.0

From **1.8.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No change needed. New, opt-in, for hosts that own their tenants:

- **Per-tenant access**: implement `Nowo\UptimeMonitorBundle\Security\TenantAwareUptimeMonitorAccessCheckerInterface`
  on the service you set as `security.access_checker` (it extends the global interface: keep the three global
  methods for the tenant index and tenant creation).
- **Events**: listen to `Nowo\UptimeMonitorBundle\Event\MonitorWentDownEvent` / `MonitorRecoveredEvent`
  (`#[AsEventListener]`). They are dispatched only when Symfony's event dispatcher is available (always in a full-stack
  app).
- **Tenants**: create them with `Nowo\UptimeMonitorBundle\Service\TenantProvisioner::ensure($slug, $name)` and turn
  the tenant UI off (`tenants.list_enabled: false`).

## To 1.8.0

From **1.7.4**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

### Forms rendered through Form Types (REQ-TWIG-005)

The controllers now pass Symfony forms for every action that used hand-rolled markup. They are always passed, so the shipped templates need no fallback; **if you override one of these templates**, replace the raw `<form>` / `<input>` markup with `form_start` / the child loop / `form_end` on these variables:

| Template | New variable | Form Type |
| -------- | ------------ | --------- |
| `settings/history.html.twig` | `purge_form`, `clear_form` | `CsrfActionFormType` (token ids `purge-history`, `clear-stats`) |
| `settings/tags.html.twig` | `tag_delete_forms` (map tag id → `FormView`) | `CsrfActionFormType` (token id `delete-tag-<id>`) |
| `settings/backup.html.twig` | `form` | `BackupImportFormType` (`action`, `import_mode`, `backup`, `_token`; token id `backup-import`) |
| `dashboard/index.html.twig` | `monitor_search_form` | `MonitorSearchFormType` (`q`, `data-monitor-search`) |

The posted payload is unchanged (flat `_token` and the same field names), so an old override keeps working until you migrate it, but `make check-no-raw-html-form` and REQ-TWIG-005 expect the Form helpers.

## To 1.7.4

From **1.7.3**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.7.3

From **1.7.2**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.7.2

From **1.7.1**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.7.1

From **1.7.0**:

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.7.0

From **1.6.1** — retention purge and clear-data delete in keyset batches.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- No action needed. The detail purge and `nowo:uptime:clear-data` now delete in batches of `retention.purge_batch_size` rows (default `1000`) instead of one statement; the deleted rows and reported counts are the same.
- Optional: tune the batch size (smaller = shorter locks, more round-trips):

  ```yaml
  nowo_uptime_monitor:
      retention:
          purge_batch_size: 1000
  ```

- Purging is no longer one atomic statement: if it is interrupted, the batches already run stay deleted (run it again to finish).

## To 1.6.1

From **1.6.0** — DNS checks honour block_private_urls (no internal records exposed)

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- With `checks.block_private_urls: true` (default), DNS monitors whose hostname is a private IP literal or `localhost`, or whose answer contains a private/local address, now report **Down** (`… (blocked)`) and no longer store the resolved records. Set `block_private_urls: false` to monitor internal DNS names.

## To 1.6.0

From **1.5.0** — unresolvable ping hosts reported Down; host translator settings no longer forced.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- The bundle no longer forces `framework.translator.fallbacks: [en]` nor enables the translator. If you relied on that implicit `en` fallback (or on the translator being switched on by the bundle), set `framework.translator` (e.g. `fallbacks: ['en']`) in your application. Bundle translations still load automatically.
- Ping monitors whose host does not resolve now record **Down** (`Could not resolve host …`) instead of running `ping` against the name. No action needed.

## To 1.5.0

From **1.4.0** — host locales no longer forced, enabled switch honoured, never-read keys deprecated, vitest 4.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- **Locales:** the bundle no longer prepends `framework.default_locale: en` and `framework.enabled_locales: [en, es, de, fr, it, nl, pt]`. Those values merged into the host config (Symfony merges `enabled_locales` lists and the bundle could win on `default_locale`). Set both in your own `config/packages/translation.yaml` / `framework.yaml`; include the locales you want the UI in (bundle translations: en, es, de, fr, it, nl, pt).
- **`enabled: false`** now pauses monitoring (no scheduled checks; `nowo:uptime:run-due-checks` and `RunDueChecksMessage` run nothing). It was ignored before — if you had `enabled: false` set and still expect checks, remove it.
- **Deprecated keys** (never read; setting them now triggers a deprecation): `environments`, `table_prefix`, `aggregates.keep_forever`, `multi_tenant.enabled`, `multi_tenant.header`, `dashboard.prefix`, `dashboard.roles`. Remove them; replacements are listed in [CONFIGURATION.md](CONFIGURATION.md#monitoring-switch-and-deprecated-keys) (`dashboard.roles` → `security.dashboard_roles`).
- Dev dependencies: `symfony/browser-kit`, `dom-crawler` and `mailer` now `^7.4 || ^8.0`; CI no longer runs a Symfony 7.0 cell (composer already required 7.4+).

## To 1.4.0

From **1.3.11** — security: tenant creation gated, SSRF guard hardened, ping host validation.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- Users with only dashboard roles can no longer create tenants or send unmapped write requests; they need `settings_roles`.
- With `block_private_urls: true` (default), TCP/SSL monitors and HTTP redirects or proxies pointing at private/reserved addresses now report Down. Set `block_private_urls: false` for internal monitoring.
- Ping hosts starting with `-` are rejected.

## To 1.3.11

From **1.3.10** — dependency refresh and repository maintenance.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

- No breaking changes. No application upgrade steps.

## To 1.3.10

From **1.3.9** — asset fix and dependency refresh.

```bash
composer update nowo-tech/uptime-monitor-bundle
php bin/console assets:install public
```

- No breaking changes. Re-run `assets:install` (or your asset-copy step) so the previously missing `assets/monitor-form-modal-CDzwPBdm.js` chunk is published; older hashed chunks in the installed bundle `assets/` directory can be deleted.

## To 1.3.9

From **1.3.8** — REQ-CS-008 Igor FrankenPHP worker audit (igor-php require-dev, igor.json, make igor).

```bash
composer update nowo-tech/uptime-monitor-bundle
php bin/console cache:clear
```

No configuration changes. If your own templates read the Twig globals `uptime_theme` or `uptime_ui_framework` to get the **tenant** theme / UI framework override, switch to the functions `uptime_theme()` and `uptime_ui_framework()`. The globals are now request-independent (configured `ui.framework` and `auto`) so they stay correct in FrankenPHP worker mode without a kernel reset. The bundle layout (`layout.html.twig`, `_stylesheets.html.twig`) still sets a local `uptime_ui_framework` variable from the function, so blocks rendered inside it keep working.
- No application upgrade steps for require-dev Igor tooling (REQ-CS-008). Consumers do not pull `igor-php/igor-php` transitively.

## To 1.3.6

From **1.3.5** — No application upgrade steps (SSRF regression tests only).

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.3.5

Review Flex recipe `security_nowo_uptime_monitor.yaml` after update.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.3.4

From **1.3.3** — Review Flex recipe `security_nowo_uptime_monitor.yaml` access rules after install/update.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.3.3

From **1.3.2** — No application upgrade steps.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.3.2

From **1.3.1** — Review production config for SSRF hardening. Flex recipe `when@prod` sets:

```yaml
nowo_uptime_monitor:
    checks:
        block_private_urls: true
```

Replace placeholder `url_allowlist` entries before enabling checks against internal targets.

```bash
composer update nowo-tech/uptime-monitor-bundle
php bin/console cache:clear
```

## To 1.3.1

From **1.3.0** — No application upgrade steps. **Demos only:** Hot Reload Bundle `^1.4` (FrankenPHP Mercure/`hot_reload`, `dev`/`test`). Shipped demos are Symfony 8 only (Symfony 6/7 demo apps removed).

```bash
composer update nowo-tech/uptime-monitor-bundle
```

## To 1.3.0

From **1.2.0** — Adds FormKit and/or UiKit where applicable, Twig Extra (REQ-TWIG-004), and Twig-CS-Fixer. Register TwigExtraBundle, NowoFormKitBundle, and NowoUiKitBundle if Flex did not. See CHANGELOG.

```bash
composer update nowo-tech/uptime-monitor-bundle
php bin/console cache:clear
```

### Twig Extra Bundle (REQ-TWIG-004)

Hosts that render this bundle's Twig templates must install:

```bash
composer require twig/extra-bundle twig/string-extra
```

and enable `Twig\Extra\TwigExtraBundle\TwigExtraBundle`. Flex recipes usually register it automatically.

### Twig-CS-Fixer (maintainers)

Package maintainers: `composer twig:lint` / `composer twig:fix` use `.twig-cs-fixer.php` over `src/` (and `templates/` when present).

## Upgrading to 1.2.0 (2026-08-03)

Minor release: REQ-UI-002 completion — `security.access_roles` / `access_checker` / `allow_unauthenticated`, SecurityBundle compile-time guard, and `UptimeMonitorAccessSubscriber` enforcement on admin controllers.

### Install / update

```bash
composer require nowo-tech/uptime-monitor-bundle:^1.2
php bin/console cache:clear
```

### Behaviour change (admin access)

| Topic | Before | 1.2.0 |
| --- | --- | --- |
| General gate | Area `*_roles` only | `access_roles` (default `[ROLE_ADMIN]`) **plus** area roles |
| Enforcement | Twig / host firewall | Bundle `UptimeMonitorAccessSubscriber` on admin controllers |
| Apps without SecurityBundle | Could boot | Boot fails with `LogicException` unless `allow_unauthenticated: true` |

**Demos / trusted local kernels:**

```yaml
nowo_uptime_monitor:
    security:
        access_roles: []
        allow_unauthenticated: true   # never in production
        dashboard_roles: []
        manage_roles: []
        settings_roles: []
```

**Production:** keep `allow_unauthenticated: false`, install SecurityBundle, grant `access_roles` (and area roles), and protect `/uptime` with host `access_control`.

### Breaking changes

Apps that used the dashboard without SecurityBundle (or without matching `ROLE_ADMIN`) must install/configure SecurityBundle roles or set `allow_unauthenticated: true` for non-production use. The public status page (`/status`) is unchanged.

## Upgrading to 1.1.1 (2026-07-30)

### Behaviour change (backup import CSRF)

Settings backup **import** POST now requires a CSRF token (REQ-SEC-005), same pattern as history purge / clear-stats.

| Before | After |
|--------|--------|
| Import accepted without `_token` | Import ignored unless `_token` is valid for id `backup-import` |

If you POST to `nowo_uptime_settings_backup` with a custom form (not the bundle Twig), add:

```html
<input type="hidden" name="_token" value="{{ csrf_token('backup-import') }}">
```

The bundled `settings/backup.html.twig` already includes this field.

```bash
composer update nowo-tech/uptime-monitor-bundle
php bin/console cache:clear
```

## Upgrading to 1.1.0 (2026-07-30)

### REQ-UI-001 aliases and host layout stacking (optional)

**Non-breaking.** Existing `templates.layout` / `ui.framework` config keeps working. New optional aliases:

| Prefer (canonical) | Also accepted |
|--------------------|---------------|
| `templates.layout` | `templates.layout_template` |
| `ui.framework` | `ui.css_framework` |

Twig: `nowo_uptime_layout_template` mirrors `uptime_layout`. Prefer pointing `templates.layout` at your project layout instead of freezing every admin page (see [USAGE](USAGE.md#overriding-templates)).

```bash
composer require nowo-tech/uptime-monitor-bundle:^1.1.0
php bin/console cache:clear
```

## Upgrading to 1.0.11 (2026-07-29)

### Security defaults (UI-002)

Default `nowo_uptime_monitor.security.*_roles`, `security.access_roles`, and `dashboard.roles` are **`ROLE_ADMIN`**. `security.allow_unauthenticated` defaults to **`false`**. Admin UI access is enforced by `UptimeMonitorAccessSubscriber`.

To keep previous “allow all” demo behaviour:

```yaml
nowo_uptime_monitor:
    security:
        access_roles: []
        allow_unauthenticated: true   # demo/dev only
        dashboard_roles: []
        manage_roles: []
        settings_roles: []
```

Protect `/uptime` in the host app with Symfony `access_control` (see [CONFIGURATION.md](CONFIGURATION.md) / [SECURITY.md](SECURITY.md)).

### Ping SSRF

ICMP ping targets are blocked when they resolve to private/local networks if `checks.block_private_urls` is `true` (default), same guard as HTTP monitors.

```bash
composer update nowo-tech/uptime-monitor-bundle
php bin/console cache:clear
```

## Upgrading to 1.0.10 (2026-07-22)

Code style / demo lock follow-up to 1.0.9 (`import_symbols`). The bundle public API, configuration keys, and runtime behaviour are unchanged.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No application code or schema changes are required.

## Upgrading to 1.0.9 (2026-07-22)

Demo FrankenPHP mode switch (`FRANKENPHP_MODE`), demo lock sync, and frontend/dev tooling. The bundle public API, configuration keys, and runtime behaviour are unchanged for application consumers.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No application code or schema changes are required. If you run the demos, set `FRANKENPHP_MODE=classic|worker` in `.env` and recreate containers (`docker compose up -d`) after changing it.

## Upgrading to 1.0.8 (2026-07-16)

Maintainer/CI tooling, documentation, catalogue key sync, and PHPUnit coverage exclusions. The bundle public API, configuration keys, and runtime behaviour are unchanged for application consumers.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No application code or schema changes are required. Optional: if you fork or contribute, run `make setup-hooks` once per clone (REQ-GIT-001).

## Upgrading to 1.0.7 (2026-07-13)

Demo `config/reference.php` maintenance only (align with Symfony generator). The bundle API, configuration, and runtime behaviour are unchanged.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No application code or schema changes are required.

## Upgrading to 1.0.6 (2026-07-13)

Maintenance only (`.gitignore`, dev `composer.lock`, demo lock sync). The bundle API, configuration, and runtime behaviour are unchanged.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No application code or schema changes are required.

## Upgrading to 1.0.5 (2026-07-08)

Demo `composer.lock` and generated `config/reference.php` maintenance only. The bundle API, configuration, and runtime behaviour are unchanged.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No application code or schema changes are required.

## Upgrading to 1.0.4 (2026-07-08)

Documentation and maintainer tooling only (GitHub Spec Kit baseline). The bundle API, configuration keys, and runtime behaviour are unchanged.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No application code or schema changes are required.

## Upgrading to 1.0.3 (2026-07-06)

Demo `composer.lock` maintenance only. The bundle API, configuration, and runtime behaviour are unchanged.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No application code or schema changes are required.

## Upgrading to 1.0.2 (2026-07-06)

Makefile and dev-tooling only. The bundle API, configuration keys, and runtime behaviour are unchanged.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No application code or schema changes are required.

## Upgrading to 1.0.1 (2026-07-06)

Repository, CI, and test tooling only. The bundle API, configuration keys, and runtime behaviour are unchanged.

```bash
composer update nowo-tech/uptime-monitor-bundle
```

No application code or schema changes are required.

## Upgrading to 1.0.0 (2026-07-06)

Initial public release. There is no earlier tagged version to migrate from.

### What's included

- Public status page (`status_page` config, route `/status/{tenantSlug}` by default).
- Ping (ICMP) check runner and monitor form type.
- API summary supports `?since=` filtering for polling deltas.
- Demo seed: one project group plus local HTTP probe monitors (`demo_uptime_ok`, `demo_uptime_flaky`).
- Uptime Kuma–style **tenant settings** UI (`/uptime/{tenant}/settings`) and extended HTTP monitor options.
- `uptime_tenant.settings` JSON column and `uptime_tag` table.
- Mercure real-time dashboard sync (optional).

### Fresh install

```bash
composer require nowo-tech/uptime-monitor-bundle
php bin/console nowo:uptime:sync-schema
php bin/console assets:install public
```

Optional demo data:

```bash
php bin/console nowo:uptime:seed-demo
php bin/console nowo:uptime:run-due-checks
```

### Optional configuration

Status page:

```yaml
nowo_uptime_monitor:
    status_page:
        enabled: true
        path: /status
```

Mercure sync (requires `symfony/mercure-bundle`):

```yaml
nowo_uptime_monitor:
    dashboard:
        sync: mercure
```

### Notes

- **Ping monitors**: the PHP container/host must have the `ping` binary and (in Docker) often `CAP_NET_RAW`. See [CHECK-TYPES.md](CHECK-TYPES.md).
- **Settings & monitors**: see [SETTINGS.md](SETTINGS.md) and [MONITOR-CONFIGURATION.md](MONITOR-CONFIGURATION.md).
- **HTTP monitors**: private/local targets are blocked by default (SSRF guard). See [SECURITY.md](SECURITY.md).

### Breaking changes

None. This is the first stable release.
### FormKitBundle (admin forms)

If you use admin/dashboard Symfony forms, ensure `nowo-tech/form-kit-bundle` ^2.0 is installed (pulled transitively) and `Nowo\FormKitBundle\NowoFormKitBundle` is registered. Form types use profile `uptime_monitor` via `#[FormKitConfig]`; the bundle prepends that profile when the host has not defined it.
