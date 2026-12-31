# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

## Table of contents

- [[Unreleased]](#unreleased)
- [[1.48.1] - 2026-12-31](#1481---2026-12-31)
  - [Fixed](#fixed)
- [[1.48.0] - 2026-12-29](#1480---2026-12-29)
  - [Fixed (1.48.0, Unreleased)](#fixed-1480-unreleased)
- [[1.47.0] - 2026-12-25](#1470---2026-12-25)
  - [Added](#added)
  - [Changed](#changed)
  - [Tests](#tests)
- [[1.46.1] - 2026-12-19](#1461---2026-12-19)
  - [Fixed](#fixed-1)
  - [Changed](#changed-1)
  - [Tests](#tests-1)
- [[1.46.0] - 2026-12-19](#1460---2026-12-19)
  - [Added](#added-1)
- [[1.45.0] - 2026-12-16](#1450---2026-12-16)
  - [Added](#added-2)
- [[1.44.0] - 2026-12-15](#1440---2026-12-15)
  - [Changed](#changed-2)
- [[1.43.0] - 2026-12-14](#1430---2026-12-14)
  - [Added (1.43.0, unreleased)](#added-1430-unreleased)
  - [Changed](#changed-3)
- [[1.42.0] - 2026-12-02](#1420---2026-12-02)
  - [Fixed (1.42.0, unreleased)](#fixed-1420-unreleased)
- [[1.41.0] - 2026-12-02](#1410---2026-12-02)
  - [Added](#added-3)
  - [Changed](#changed-4)
- [[1.40.2] - 2026-11-29](#1402---2026-11-29)
  - [Fixed](#fixed-2)
  - [Changed](#changed-5)
- [[1.40.1] - 2026-11-26](#1401---2026-11-26)
  - [Fixed](#fixed-3)
  - [Removed](#removed)
- [[1.40.0] - 2026-11-23](#1400---2026-11-23)
  - [Changed](#changed-6)
  - [Added](#added-4)
- [[1.39.0] - 2026-11-23](#1390---2026-11-23)
  - [Changed](#changed-7)
- [[1.38.0] - 2026-11-22](#1380---2026-11-22)
  - [Changed](#changed-8)
  - [Fixed](#fixed-4)
- [[1.37.0] - 2026-11-22](#1370---2026-11-22)
  - [Added](#added-5)
  - [Changed](#changed-9)
  - [Fixed](#fixed-5)
- [[1.36.1] - 2026-11-21](#1361---2026-11-21)
  - [Fixed](#fixed-6)
- [[1.36.0] - 2026-11-21](#1360---2026-11-21)
  - [Added](#added-6)
  - [Fixed](#fixed-7)
  - [Changed](#changed-10)
  - [Documentation](#documentation)
- [[1.35.0] - 2026-11-21](#1350---2026-11-21)
  - [Added](#added-7)
  - [Fixed](#fixed-8)
  - [Deprecated](#deprecated)
  - [Changed](#changed-11)
- [[1.34.1] - 2026-11-20](#1341---2026-11-20)
  - [Fixed](#fixed-9)
- [[1.34.0] - 2026-11-20](#1340---2026-11-20)
  - [Added](#added-8)
  - [Changed](#changed-12)
- [[1.33.0] - 2026-11-20](#1330---2026-11-20)
  - [Added](#added-9)
  - [Changed](#changed-13)
- [[1.32.0] - 2026-11-19](#1320---2026-11-19)
  - [Added](#added-10)
  - [Changed](#changed-14)
  - [Fixed](#fixed-10)
- [[1.31.0] - 2026-11-18](#1310---2026-11-18)
  - [Added](#added-11)
  - [Changed](#changed-15)
  - [Fixed](#fixed-11)
- [[1.30.0] - 2026-11-18](#1300---2026-11-18)
  - [Added](#added-12)
  - [Changed](#changed-16)
- [[1.29.0] - 2026-11-15](#1290---2026-11-15)
  - [Added](#added-13)
  - [Fixed](#fixed-12)
  - [Notes](#notes)
  - [Known issues (fixed in 1.29.x)](#known-issues-fixed-in-129x)
  - [Tests](#tests-2)
  - [Documentation](#documentation-1)
- [[1.28.3] - 2026-11-13](#1283---2026-11-13)
  - [Fixed](#fixed-13)
- [[1.28.2] - 2026-11-12](#1282---2026-11-12)
  - [Fixed](#fixed-14)
- [[1.28.1] - 2026-11-12](#1281---2026-11-12)
  - [Fixed](#fixed-15)
  - [Documentation](#documentation-2)
- [[1.28.0] - 2026-11-12](#1280---2026-11-12)
  - [Fixed](#fixed-16)
  - [Changed](#changed-17)
  - [Tests](#tests-3)
- [[1.27.0] - 2026-11-11](#1270---2026-11-11)
  - [Changed](#changed-18)
  - [Added](#added-14)
  - [Deprecated](#deprecated-1)
  - [Fixed](#fixed-17)
- [[1.26.0] - 2026-11-11](#1260---2026-11-11)
  - [Fixed](#fixed-18)
  - [Added](#added-15)
- [[1.25.2] - 2026-11-10](#1252---2026-11-10)
  - [Security](#security)
  - [Added](#added-16)
- [[1.25.1] - 2026-11-10](#1251---2026-11-10)
  - [Security](#security-1)
  - [Added](#added-17)
- [[1.25.0] - 2026-11-10](#1250---2026-11-10)
  - [Added](#added-18)
  - [Security](#security-2)
  - [Changed](#changed-19)
  - [Documentation](#documentation-3)
- [[1.24.1] - 2026-11-09](#1241---2026-11-09)
  - [Changed](#changed-20)
- [[1.24.0] - 2026-11-09](#1240---2026-11-09)
  - [Added](#added-19)
  - [Changed](#changed-21)
- [[1.23.0] - 2026-11-08](#1230---2026-11-08)
  - [Added](#added-20)
- [[1.22.0] - 2026-11-08](#1220---2026-11-08)
  - [Added](#added-21)
- [[1.21.0] - 2026-11-06](#1210---2026-11-06)
  - [Added](#added-22)
  - [Changed](#changed-22)
  - [Security](#security-3)
- [[1.20.1] - 2026-11-06](#1201---2026-11-06)
  - [Changed](#changed-23)
- [[1.20.0] - 2026-11-05](#1200---2026-11-05)
  - [Added](#added-23)
- [[1.19.1] - 2026-11-05](#1191---2026-11-05)
  - [Fixed](#fixed-19)
  - [Changed](#changed-24)
  - [Documentation](#documentation-4)
- [[1.19.0] - 2026-11-05](#1190---2026-11-05)
  - [Changed](#changed-25)
  - [Removed](#removed-1)
- [[1.18.0] - 2026-11-05](#1180---2026-11-05)
  - [Added](#added-24)
  - [Changed](#changed-26)
  - [Fixed](#fixed-20)
- [[1.17.2] - 2026-11-04](#1172---2026-11-04)
  - [Fixed](#fixed-21)
- [[1.17.1] - 2026-11-02](#1171---2026-11-02)
  - [Security](#security-4)
  - [Changed](#changed-27)
- [[1.17.0] - 2026-10-31](#1170---2026-10-31)
  - [Changed](#changed-28)
  - [Fixed](#fixed-22)
- [[1.16.2] - 2026-10-30](#1162---2026-10-30)
  - [Security](#security-5)
- [[1.16.1] - 2026-10-29](#1161---2026-10-29)
  - [Security](#security-6)
  - [Fixed](#fixed-23)
- [[1.16.0] - 2026-10-28](#1160---2026-10-28)
  - [Fixed](#fixed-24)
  - [Changed](#changed-29)
- [[1.15.1] - 2026-10-28](#1151---2026-10-28)
  - [Changed](#changed-30)
- [[1.15.0] - 2026-10-28](#1150---2026-10-28)
  - [Added](#added-25)
- [[1.14.3] - 2026-10-28](#1143---2026-10-28)
  - [Fixed](#fixed-25)
- [[1.14.2] - 2026-10-28](#1142---2026-10-28)
  - [Fixed](#fixed-26)
  - [Added](#added-26)
- [[1.14.1] - 2026-10-28](#1141---2026-10-28)
  - [Fixed](#fixed-27)
- [[1.14.0] - 2026-10-28](#1140---2026-10-28)
  - [Added](#added-27)
- [[1.13.0] - 2026-10-27](#1130---2026-10-27)
  - [Added](#added-28)
- [[1.12.1] - 2026-10-27](#1121---2026-10-27)
  - [Security](#security-7)
  - [Changed](#changed-31)
  - [Fixed](#fixed-28)
- [[1.12.0] - 2026-10-27](#1120---2026-10-27)
  - [Added](#added-29)
  - [Fixed](#fixed-29)
- [[1.11.0] - 2026-10-27](#1110---2026-10-27)
  - [Security](#security-8)
  - [Added](#added-30)
  - [Changed](#changed-32)
  - [Deprecated](#deprecated-2)
  - [Removed](#removed-2)
  - [Fixed](#fixed-30)
- [[1.10.0] - 2026-10-27](#1100---2026-10-27)
  - [Added](#added-31)
  - [Changed](#changed-33)
  - [Fixed](#fixed-31)
- [[1.9.4] - 2026-10-26](#194---2026-10-26)
  - [Fixed](#fixed-32)
- [[1.9.3] - 2026-10-26](#193---2026-10-26)
  - [Fixed](#fixed-33)
- [[1.9.2] - 2026-10-26](#192---2026-10-26)
  - [Fixed](#fixed-34)
- [[1.9.1] - 2026-10-26](#191---2026-10-26)
  - [Added](#added-32)
  - [Fixed](#fixed-35)
- [[1.9.0] - 2026-10-26](#190---2026-10-26)
  - [Added](#added-33)
- [[1.8.0] - 2026-10-26](#180---2026-10-26)
  - [Changed](#changed-34)
  - [Added](#added-34)
- [[1.7.4] - 2026-10-25](#174---2026-10-25)
  - [Changed](#changed-35)
- [[1.7.3] - 2026-10-24](#173---2026-10-24)
  - [Changed](#changed-36)
- [[1.7.2] - 2026-10-20](#172---2026-10-20)
  - [Changed](#changed-37)
- [[1.7.1] - 2026-10-18](#171---2026-10-18)
  - [Changed](#changed-38)
- [[1.7.0] - 2026-10-14](#170---2026-10-14)
  - [Changed](#changed-39)
  - [Added](#added-35)
- [[1.6.1] - 2026-10-13](#161---2026-10-13)
  - [Security](#security-9)
- [[1.6.0] - 2026-10-13](#160---2026-10-13)
  - [Fixed](#fixed-36)
- [[1.5.0] - 2026-10-13](#150---2026-10-13)
  - [Fixed](#fixed-37)
  - [Deprecated](#deprecated-3)
  - [Changed](#changed-40)
- [[1.4.0] - 2026-10-13](#140---2026-10-13)
  - [Security](#security-10)
- [[1.3.11] - 2026-10-13](#1311---2026-10-13)
  - [Changed](#changed-41)
  - [Dependencies](#dependencies)
- [[1.3.10] - 2026-10-09](#1310---2026-10-09)
  - [Changed](#changed-42)
  - [Fixed](#fixed-38)
  - [Dependencies](#dependencies-1)
- [[1.3.9] - 2026-09-27](#139---2026-09-27)
  - [Added](#added-36)
  - [Changed](#changed-43)
  - [Fixed](#fixed-39)
- [[1.3.8] - 2026-09-07](#138---2026-09-07)
  - [Fixed](#fixed-40)
  - [Changed](#changed-44)
  - [Notes](#notes-1)
- [[1.3.7] - 2026-08-24](#137---2026-08-24)
  - [Changed](#changed-45)
  - [Notes](#notes-2)
- [[1.3.6] - 2026-08-20](#136---2026-08-20)
  - [Tests](#tests-4)
- [[1.3.5] - 2026-08-19](#135---2026-08-19)
  - [Security](#security-11)
- [[1.3.4] - 2026-08-19](#134---2026-08-19)
  - [Security](#security-12)
- [[1.3.3] - 2026-08-19](#133---2026-08-19)
  - [Security](#security-13)
- [[1.3.2] - 2026-08-19](#132---2026-08-19)
  - [Security](#security-14)
- [[1.3.1] - 2026-08-18](#131---2026-08-18)
  - [Changed](#changed-46)
- [[1.3.0] - 2026-08-04](#130---2026-08-04)
  - [Changed](#changed-47)
  - [Added](#added-37)
  - [Changed](#changed-48)
- [[1.2.0] - 2026-08-03](#120---2026-08-03)
  - [Added](#added-38)
  - [Changed](#changed-49)
  - [Compatibility](#compatibility)
- [[1.1.1] - 2026-07-30](#111---2026-07-30)
  - [Fixed](#fixed-41)
- [[1.1.0] - 2026-07-30](#110---2026-07-30)
  - [Added](#added-39)
  - [Changed](#changed-50)
  - [Documentation](#documentation-5)
- [[1.0.11] - 2026-07-29](#1011---2026-07-29)
  - [Added](#added-40)
  - [Changed](#changed-51)
  - [Removed](#removed-3)
- [[1.0.10] - 2026-07-22](#1010---2026-07-22)
  - [Changed](#changed-52)
- [[1.0.9] - 2026-07-22](#109---2026-07-22)
  - [Added](#added-41)
  - [Changed](#changed-53)
  - [Fixed](#fixed-42)
- [[1.0.8] - 2026-07-16](#108---2026-07-16)
  - [Added](#added-42)
  - [Changed](#changed-54)
- [[1.0.7] - 2026-07-13](#107---2026-07-13)
  - [Fixed](#fixed-43)
- [[1.0.6] - 2026-07-13](#106---2026-07-13)
  - [Changed](#changed-55)
- [[1.0.5] - 2026-07-08](#105---2026-07-08)
  - [Changed](#changed-56)
- [[1.0.4] - 2026-07-08](#104---2026-07-08)
  - [Added](#added-43)
  - [Changed](#changed-57)
- [[1.0.3] - 2026-07-06](#103---2026-07-06)
  - [Changed](#changed-58)
- [[1.0.2] - 2026-07-06](#102---2026-07-06)
  - [Fixed](#fixed-44)
  - [Changed](#changed-59)
- [[1.0.1] - 2026-07-06](#101---2026-07-06)
  - [Fixed](#fixed-45)
  - [Changed](#changed-60)
- [[1.0.0] - 2026-07-06](#100---2026-07-06)
  - [Added](#added-44)
  - [Requirements](#requirements)

## [Unreleased]

## [1.48.1] - 2026-12-31

### Fixed

- **`security.allow_unauthenticated` takes a literal value.** It is read while the container is built, so the value of an
  environment variable (`%env(bool:NAME)%`) was not taken into account. The build now stops with a message that names the
  option. A literal, or a `%parameter%` that holds a literal, works as before. See [UPGRADING](UPGRADING.md#to-1481).
- **`checks.block_private_urls` given as an environment variable** is off only when the variable says so: `0`, `false`, `no` or
  `off`. Empty text and any other text (`flase`) keep it on. Before, both turned it off.

## [1.48.0] - 2026-12-29

### Fixed (1.48.0, Unreleased)

- **Monitors: the tenant foreign key is enforced on MySQL 9.7.** MySQL 9.7 checks foreign keys in the SQL layer
  (`innodb_native_foreign_keys=OFF`) and skips the child-side check when the first index led by the foreign key column
  is composite and the row has NULL in a later column of it. MySQL puts UNIQUE indexes first, so the first index led by
  `uptime_monitor.tenant_id` was `uniq_uptime_monitor_origin_key (tenant_id, origin_key)`, and a monitor without an
  origin key could be written for a missing tenant. The unique index is now `(origin_key, tenant_id)` and
  `idx_uptime_monitor_tenant_next (tenant_id, next_check_at)` is replaced by `idx_uptime_monitor_next_tenant
  (next_check_at, tenant_id)` (attributes and XML mapping); the first index led by `tenant_id` is its single-column
  one. A new test writes an orphan row for every foreign key of a fresh schema and expects a refusal (SQLite, and with
  `UPTIME_TEST_DATABASE_URL` MySQL 8.4, MySQL 9.7 (new "Load readiness" cell), MariaDB 11.4 and PostgreSQL 16), and
  checks the server's key order on MySQL / MariaDB. Existing databases: `nowo:uptime:sync-schema` does not change
  existing indexes; run the statements and the orphan check query of [UPGRADING › To 1.48.0](UPGRADING.md#to-1480).

## [1.47.0] - 2026-12-25

### Added

- **Monitor page header meta** (Symfony Beacon request; `web_ui.monitor_show.header.meta`, default `false`): the header
  intro reads "<target> · <type> · every N s · last check X ago" (target masked, "not checked yet" before the first
  check). New template variable `monitor_header_meta` (type, type label, interval, last check time and age, text).
- **Status "since"** (`web_ui.monitor_show.header.status_since`, default `false`; `since_time_format` `H:i`,
  `since_date_format` `Y-m-d H:i`): the status badge, in the header or in the details card, reads "<status> since
  10:42", or the date when the change was before today, judged in the Twig date time zone. The change time is in the
  badge title. New template variables `monitor_status_since` (at, today, text, template) and
  `monitor_status_since_live` (templates, render date, zone; set whenever the option is on). The live script keeps the
  "since", rebuilds it after a change seen live in the page's zone (the date form on another day) and clears it on a
  null `status_since`.
- **`uptime_monitor.status_changed_at`** (new nullable column): the time of the check that set the current status. It is written in
  the check's unit of work on the monitor row it locks and reads again, and never moves back: a check that started
  earlier, commits later and still changes the status clears it (no "since" rather than a wrong one). It is not touched
  while the status stays the same. No event scan per page.
- **`nowo:uptime:backfill-status-since [--tenant=]`**: fills the change time of existing monitors once from their kept
  check results (one locked unit per monitor, only null times; null when no other status is kept). Each read is an
  `ORDER BY checked_at, id LIMIT 1` on the monitor's index, ties on one second broken by id; the manager is cleared
  after each page; an unknown `--tenant` fails with "Tenant not found".
- **History API:** `status_since` (ATOM or null), always present.
- Translations of the new texts in the 7 locales.

### Changed

- `nowo:uptime:clear-data` resets the change time with the status; the demo seed stores the seeded time when it creates
  a server or changes its status.
- **Docs:** SETTINGS now says that `display_timezone` is stored but not applied yet (it said the UI used it).

### Tests

- The documented DDL of the new column is the schema diff on MySQL, MariaDB, PostgreSQL and SQLite, with DBAL 4 and
  DBAL 3, and leaves no diff after it (`StatusChangedAtDdlDbTest`, which also checks that UPGRADING prints it; CI
  runs it in the load-readiness matrix, DBAL 3 cells included).
- Concurrency (`StatusSinceConcurrencyDbTest`): out-of-order commits of two checks, a check and the backfill waiting for a
  row held by another connection (MySQL / MariaDB / PostgreSQL), and an older check committed after a newer change
  (12:00:00 / 12:00:30 / 12:01: no wrong "since"). Backfill ties on the same second, unknown tenant.

## [1.46.1] - 2026-12-19

### Fixed

- **Logs:** every logged exception class (log contexts, the `apply_failed` message and the check-failure message) is
  cut at the first NUL byte, so an anonymous exception class no longer writes the path of its defining file.

### Changed

- **Docs:** the CONFIGURATION rule on the framework client now says that its HttpClient logger writes each request
  URL, query included, at `info` level in production too (keep tokens out of monitor URLs or use a client without the
  logger). USAGE: listeners must treat the event `host` as untrusted input.

### Tests

- A `302` redirect to `169.254.169.254` is refused by the SSRF guard over the host client.

## [1.46.0] - 2026-12-19

### Added

- **`checks.http_client`** (Symfony Beacon spec 223 E): optional service id of the HttpClient of HTTP checks (e.g. a
  scoped client or one decorated to count outbound calls); default `null` keeps the autowired client. The SSRF guard
  still wraps it and every request sets its own timeouts, redirect cap and TLS verification. See
  [CONFIGURATION](CONFIGURATION.md#http-client-of-the-checks-146).
- **`Event\CheckConnectionEvent`** (`UptimeEvents::CHECK_CONNECTION`): dispatched after each connection attempt of
  a TCP or SSL check (type, tenant slug, monitor id, host, port, `connected`, `latencyMs`), so a host can count these
  connections next to its HTTP calls. `TcpCheckRunner` and `SslCheckRunner` take two new last optional constructor
  arguments `?Psr\EventDispatcher\EventDispatcherInterface $eventDispatcher` and `?Psr\Log\LoggerInterface $logger`
  (autowired). A listener that throws is logged as a warning and never changes the check result.
- HTTP checks now set `verify_peer` / `verify_host` on every request (`true` unless the monitor has `ignore_tls`), so a
  client with TLS verification off by default cannot turn it off.

## [1.45.0] - 2026-12-16

### Added

- **`scheduler.lock`** (Beacon spec 298 FR-008): optional lock factory (`true` = `lock.factory`, or a service id; default
  `null` = off). The `uptime_monitor` Scheduler schedule takes a lock so two scheduler processes never dispatch the same
  tick, and each due-check scan (`nowo:uptime:run-due-checks`, `RunDueChecksMessage`) takes a non-blocking lock of the
  same factory and is skipped with a log line while it is held. The scan lock lives `max_scan_seconds +
  max_timeout_seconds + 30` s and is refreshed before each monitor; the schedule lock lives
  `max(300, max_scan_seconds + max_timeout_seconds + 60)` s; a failing release is logged, never thrown over the scan's result. No state is kept between calls (worker mode).
  `symfony/lock` is a dev dependency (needed only when the option is set).

## [1.44.0] - 2026-12-15

### Changed

- **Card actions** (Beacon UM-8, UiKit 2.86 CARD-PRIMARY): the page's primary action is drawn again at the top right of its
  list card, from the same `View\Action` instance (one gate, one dialog or link, same disabled reason). The table
  dashboard's monitors card shows *New monitor* (`web_ui.dashboard.view: table`; test id `uptime-monitor-new-card`; the page
  header keeps `uptime-monitor-new`, disabled with the plan-limit reason in both once the tenant is at its limit). The
  tenant summary's services card shows *Go to monitors* (new page header action `uptime-summary-monitors`, copy
  `uptime-summary-monitors-card`). The dashboard page is a `DashboardPage` with `primaryCard: 'monitors'` and the summary one
  with `primaryCard: 'services'`, both with `cardPrimaryAction: true`; the header's *New monitor* is marked `cardPrimary`.
  The empty monitors list and the empty summary sit inside their card (`embedded` empty state); their button is gone
  where the card header carries the same action (the monitors empty state keeps *New monitor* when the card has no copy:
  `web_ui.dashboard.new_monitor: hidden`, or `new_monitor` not in `web_ui.dashboard.actions`). New template variable
  `dashboard_empty_bare` (the empty state without its button).
- `nowo-tech/ui-kit-bundle` constraint `^2.86` (was `^2.68`): `View\Action::$cardPrimary`, the card copy and the embedded empty state.

## [1.43.0] - 2026-12-14

### Added (1.43.0, unreleased)

- **Runtime settings through a provider port (REQ-RUNTIME-004, 1.43.0):** the env-style settings are served by
  `Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface` and read on every use, so a value changed in
  the database applies to the next purge, alert, page or form without a container rebuild (FrankenPHP worker mode
  included). Runtime settings: detail retention, purge switch and batch size, audit history retention and display
  limit, tenant limits, dashboard polling, notification switches, cooldown and delivery timeout, status page title and
  latency column, latency floor.
  - New `runtime_settings.source` (`config` by default, the 1.42 behaviour; `instance_settings` layers the
    `uptime_monitor` section of `nowo-tech/instance-settings-bundle` ^1.25 over the configuration). A host can also alias
    the port to its own provider.
  - Every value is validated and clamped by the bundle; an invalid detail retention, purge switch or audit history
    retention deletes nothing (fail closed). A detail retention configured as null keeps the 1.42 behaviour (no global
    purge, per-tenant overrides apply). Whatever serves the port, the delivery timeout never exceeds the configured
    `notifications.http_timeout`, the shortest check interval and the notification cooldown never drop below the
    configured ones, a configured `limits.max_monitors` above 0 is never lifted, and the audit history is never kept
    shorter than the configured `audit.history.retention_days`.
  - **New ceilings clamp configured (YAML / env) values:** `notifications.http_timeout` ≤ 300 s,
    `retention.purge_batch_size` ≤ 100000, `notifications.cooldown_seconds` ≤ 30 days, `status_page.title` ≤ 200
    characters (a longer title falls back to the tenant name), `limits.min_interval_seconds` ≤ 7 days. The clamped keys
    are logged once when the provider is built (names only). See [UPGRADING](UPGRADING.md#to-1430-unreleased-runtime-settings-req-runtime-004).
  - Rejected stored keys are logged once per distinct set of keys per process (bounded), not on every read.
  - Env-only (never from a database): security controls (SSRF switch, probe caps, push ingest limits, roles,
    `status_page.default_public`, browser asset URLs), webhook / Slack URLs and email sender / recipients, wiring and the
    database connection.
  - Declared in code (`UptimeMonitorSettings::settings()`, `runtimeKeys()`, `envOnlyKeys()`) and in the new settings
    table of [CONFIGURATION](CONFIGURATION.md#runtime-settings-143-req-runtime-004); spec
    [`009-runtime-settings`](../specs/009-runtime-settings/spec.md).
  - `nowo-tech/instance-settings-bundle` is a dev dependency and a suggestion (conflict `<1.25`); it is not required.

### Changed

- Dependency updates (2026-12) and the code/test fixes the new tool versions require; no runtime change.
- Dev tooling: phpstan 2.4, phpstan-phpunit/symfony, extension-installer, rector, vite 8.4.2, sass 1.109, @types/node 26.6.12; chart.js lock 4.6.3 (package.json range unchanged); committed asset build rebuilt.

## [1.42.0] - 2026-12-02

### Fixed (1.42.0, unreleased)

- **Servers overview with a monitor-aware access checker (ZHL-L1):** the monitors the checker hides no longer use up the
  read budget. The overview now reads the scope in keyset pages (`id > last id read ORDER BY id`, `MAX_SERVERS + 1` rows,
  one query each, new `MonitorRepository::findPushPageByTenantSlugs()`) and decides each page, until more than 500
  monitors are visible, the scope ends, or the new bounded scan cap `ServersOverview::SCAN_PAGES` (5 pages, 2505
  monitors) is reached. Before, when the 501 lowest ids were all hidden, visible or shared servers at higher ids were never
  read and the page showed *No servers* without a notice; now they are listed, and when the scan cap stops the read the
  truncation notice shows, so the page is never silently empty while visible monitors may exist. Tenant-aware and
  dashboard-only checkers (and `allow_unauthenticated`) keep the single read and the same notice rule. No schema change:
  each page is a primary-key range.

## [1.41.0] - 2026-12-02

### Added

- **Servers overview** (`nowo_uptime_servers`, default path `<dashboard path>/tenants/servers`, enabled by default,
  `web_ui.servers`): one row per server health (push) monitor of the viewer's tenants, with its status (up, degraded,
  down, paused, or *no data* when nothing was pushed within interval + grace), last push (relative), CPU %, memory %, swap %,
  load per core and the most pressured disk %, each with its level (ok, warning, critical) against the monitor's own
  thresholds, and a link to the monitor. Filters (name, status, threshold breached: any, cpu, memory, disk) and sort
  (name, status, last push, cpu, memory, load, disk) are server-side and whitelisted; the default order is no data, down,
  breached, then by name; paging by `web_ui.servers.per_page` (else `web_ui.per_page`). A UiKit list page (cards on
  phones, UiKit tokens for the levels), template id `servers` in `web_ui.templates`, header actions and sections through
  `UptimePageEvent` (page `servers`), the labels in the seven locales.
  Scope, deny by default: the tenants come from `web_ui.servers.tenant_resolver` (a service implementing
  `MonitorSearchTenantsResolverInterface`; else `search_kit.tenant_resolver`; else the request's tenant or
  `multi_tenant.default_tenant`); no tenant is an empty list, never every monitor; every monitor is then decided by the
  access checker as the monitor list decides it. `web_ui.servers.{enabled,path,route_name,per_page}` configure the route.
- `Servers\ServersOverview` (the read model: two queries whatever the number of servers), `Servers\ServersCriteria`,
  `Servers\ServerRow` and the enums `ServerStatus`, `ServersBreach`, `ServersSort`; `PushMetricsSeries::gaugesOf()` (the
  levels of any sample and limits: the monitor page and the overview share them); `CheckResultRepository::findLatestSamplesByMonitorIds()`
  (the latest check of every monitor id in one query, scalars only) and `MonitorRepository::findPushByTenantSlugs()`.
- Index `idx_uptime_check_monitor_id` on `uptime_check_result (monitor_id, id)` for the latest-check query; the SQL is in
  [UPGRADING](UPGRADING.md#to-1410).
- `nowo:uptime:seed-demo --servers` seeds two server health monitors with a synthetic history for demos and e2e. `seed-demo` now refuses to run when `kernel.environment` is `prod` unless `--force-prod` is passed.
- The overview reads at most 500 monitors of the scope and says so (`ServersResult::$truncated`, `servers.truncated` in the seven locales) instead of cutting silently; tenant-wide access decisions are taken before the read (denied tenants are never queried) and the notice only shows when at least one read monitor is visible (a monitor-aware checker that hides every monitor read leaves the page empty without a notice; keyset paging is planned for 1.42); its metrics are the monitor's last push (the monitor page's sample), the latest check's only without one; the latest-check query is a native derived-table join (`MAX(id)` per monitor over the index, then primary-key lookups: no full-table scan on MySQL, no per-row subquery anywhere). The `seed-demo` prod guard matches the literal `prod` only.

### Changed

- Demo: Symfony 8.2.

## [1.40.2] - 2026-11-29

### Fixed

- `MonitorBackupService` types its optional event dispatcher with `Symfony\Contracts\EventDispatcher\EventDispatcherInterface`
  (was the component interface): Symfony 8.2 deprecates autowiring the component interface, so every container build
  of a host on 8.2 logged a deprecation. Works on Symfony 7.4, 8.1 and 8.2. A dispatcher that cannot list its listeners
  now gets the quota check of every imported row. A new unit test fails if `src/` imports or wires the component alias.

### Changed

- PHP 8.6: `composer.json` allows PHP below 8.7 (was below 8.6). CI adds a forward-compatibility workflow with a
  PHP 8.6 cell and a Symfony 8.2 cell (both stable, no allowed failures).

## [1.40.1] - 2026-11-26

### Fixed

- The `📦 [name] script loaded` console banner now prints once per page, even when the script is loaded twice: per-name once-guard (a `Set` on `globalThis`) in `logger.ts`, with a Vitest test and rebuilt assets (REQ-ASSETS-005).

### Removed

- The stale, unreferenced chunk `src/Resources/public/assets/monitor-form-modal-DyVTc7ej.js` (superseded by `monitor-form-modal-BBH1DrpV.js`); it was dead code publicly served after `assets:install` (audit ZAI-2).

## [1.40.0] - 2026-11-23

### Changed

- **Console**: the script-loaded line of `uptime-dashboard.js` now reads `📦 [uptime] script loaded, build: 2026-11-23 14:05 UTC`: a readable UTC build time instead of the opaque source hash. The time comes from the committed `build-info.json` (`{sourceHash, builtAt}`): the source hash stays the change detector, `builtAt` is reused while the sources are unchanged and renewed only when they change, so rebuilding unchanged sources never rewrites the committed assets (no wall-clock stamp, no git date).

### Added

- **Console**: quiet switch for the script-loaded line: `<html data-nowo-console="quiet">` or `globalThis.NOWO_CONSOLE = 'quiet'` prints nothing. The default is unchanged.

## [1.39.0] - 2026-11-23

### Changed

- Lazy dialogs (symfony-beacon rule 2026-11-23, "every dialog loads its content on demand"): the table dashboard and Settings → Tags no longer print one confirm `<dialog>` (title, message, POST form + CSRF) per row. The monitors table prints ONE shared confirm dialog (UiKit 2.68 `confirm_shared`, id `uptime-monitor-confirm`, after the table) for every row Delete, and the tag list one more (`uptime-tag-confirm`); each is filled from the row toggle when it opens. Each row keeps its own hidden POST form, target and CSRF token; CSRF, access checks and REQ-RUNTIME-003 behaviour are unchanged. The row kebab is now the UiKit `menu` partial directly (same options the `page_actions` partial passed: square icon, popover, menu items), because `page_actions` prints one dialog per confirm action. Table dashboard with 50 monitors: 52 dialogs → 3 (the shared confirm, the row detail dialog and the empty monitor form dialog), 355,228 → 309,932 bytes. Requires `nowo-tech/ui-kit-bundle` `^2.68`.

## [1.38.0] - 2026-11-22

### Changed

- **No card inside a card (UX-018, visual change).** The monitor form sections (page, dialog, new and edit) and the "Monitors of this group" block on the monitor page are flat: a heading plus a divider above every section after the first, with no border, background or radius of their own. The fieldsets and the Advanced `<details>` no longer carry the UiKit `card` slot, and their legend / summary carry `uptime-form-section__title` instead of `card_title`; the group children use `uptime-flat-section` / `uptime-flat-section__title`. `uptime-form-sections--flat` is now the default and a no-op. No new Twig variable, no worker-state change (CSS and markup only). Checked against Chrome Modern Web Guidance (`forms`, `card`, `html`, `form sections` search): the fieldset + legend grouping stays and the gap between sections is larger than the label-to-field gap.
- The bundle draws no file picker or checkbox tile of its own (native inputs and switches only), so nothing changed there.

### Fixed

- No translation changed. The existing `TranslationCatalogueTest` now also fails on a non-es value identical to the Spanish one (longer than 12 characters, different from English) unless allow-listed per locale as genuinely shared, and on stale entries of that allow-list.

## [1.37.0] - 2026-11-22

### Added

- Status pill text inks `--uptime-up-ink`, `--uptime-down-ink`, `--uptime-degraded-ink`, `--uptime-unknown-ink`, separate from the bar and fill colours (`--uptime-up`, ...); light and dark values per theme (bundle themes and the host `data-bs-theme` / `data-theme`).

### Changed

- Every status pill (status, uptime pill, sidebar pill, status badge, detail status, stat values, sync badge) uses the ink tokens and meets WCAG AA 4.5:1 in light and dark (the Operational pill was 2.28:1).
- Table dashboard: the row *More actions* is the square kebab icon button of UiKit (the `page_actions` menu without its page slot), not a labelled button.

### Fixed

- The prepended Doctrine mapping of the monitor shares no longer sets `alias` (deprecated by DoctrineBundle 3.4); see UPGRADING.

## [1.36.1] - 2026-11-21

### Fixed

- Untranslated short labels in the de/es/fr/it/nl/pt catalogues (Cancel, Loading form…, Close, Last updated, Services, Status, Tenants). `TranslationCatalogueTest` now fails on missing keys and on non-en values identical to English of any length (it used to skip values up to 15 characters and with placeholders) unless allow-listed per locale (brands, protocol names, units, loanwords, cognates), and reports stale allow-list entries.

## [1.36.0] - 2026-11-21

### Added

- Report read ports (REQ-ARCH-001 rule 7, DDD-host plan B7), autowirable, returning read models and numbers, never entities:
  - `Nowo\UptimeMonitorBundle\Query\CheckAggregateQueryInterface` (default `DoctrineCheckAggregateQuery`): `totalsByMonitor()` (the buckets of a window summed per monitor in one query: `CheckAggregateTotals` with checks, up / down, a latency weighted by checks, `uptimeRatio()` and `latencyAvgMs()`), `list()` (one page of `CheckAggregateView`, oldest first, at most `MAX_LIMIT` = 1,000) and `count()`. The period is a day by default; the window is half-open (`from <= periodStart < to`).
  - `Nowo\UptimeMonitorBundle\Query\IncidentQueryInterface` (default `DoctrineIncidentQuery`): `list()` (one page of `IncidentView` overlapping the window, newest first, at most `MAX_LIMIT` = 2,000, optionally only open or resolved incidents; URLs in the message masked), `count()` and `downtimeByMonitor()` (per monitor, the incidents overlapping the window and their seconds inside it, an open incident running until the given "now", summed in SQL over every incident: `IncidentDowntime`). The downtime sums use native SQL on MySQL / MariaDB, PostgreSQL and SQLite; other platforms get a `LogicException`.
  - The scope of both is a `Query\MonitorScope`: tenant slugs, single monitors bound to their tenant (`MonitorRef`) and an optional monitor id filter. An empty scope or window runs no query; invalid slugs and ids are dropped; every row is checked against the scope again in PHP with `===`, so a look-alike tenant that a case-insensitive collation matches is never read. Plain reads: no lock is taken, so a report never waits for a rollup or a check. See [USAGE](USAGE.md#report-reads-136).
- Id accessors on the three UI hook events (REQ-ARCH-001 rules 1 and 4, plan B4); the entity accessors keep working and are deprecated in their docblocks only (no runtime deprecation; removed in 2.0):
  - `StatusPageMonitorsEvent`: `tenantSlug` / `getTenantSlug()`, `getMonitorIds()`, `keepMonitorIds(list<int>)` (narrows the page by id; unknown ids are ignored), `occurredAt` / `getOccurredAt()` (optional third constructor argument). Deprecated: `tenant`, `getMonitors()`, `setMonitors()`.
  - `MonitorShowLiveUpdatesEvent`: `monitorId` / `getMonitorId()`, `getTenantSlug()`, `occurredAt` / `getOccurredAt()` (optional fourth constructor argument). Deprecated: `monitor`.
  - `UptimePageEvent`: `monitorId` / `getMonitorId()` (null on the dashboard), `getPage()`, `getTenantSlug()`, `occurredAt` / `getOccurredAt()` (optional fourth constructor argument). Deprecated: `monitor`.

### Fixed

- Translations: the status page texts (`status_page.overall.*`, `status_page.no_monitors`, `status_page.powered_by`) were left in English in de, fr, it, nl and pt; they are translated. A catalogue test now fails on a non-en value identical to en (brand names, URLs and technical labels are allow-listed) or on a missing key.
- Report reads: the weighted latency sum (`latencyAvgMs * checksTotal`) no longer overflows int4 on PostgreSQL for a long window of year buckets (audit YK-M1).
- The dashboard `UptimePageEvent` and the status page `StatusPageMonitorsEvent` carry the clock's time as `occurredAt`, like the monitor page (audit YK-I1).
- Docs: report-port pages can be shorter than the limit, scope size limits, ports do not decide access (audit YK-L1, YK-I2).

### Changed

- `BulkTenantProvisionerInterface::setEnabledMany()` (`TenantProvisioner`) now runs on the runner's retrying path: outside a transaction, a lock wait or deadlock is replayed (the statement is idempotent) before it surfaces as a `TransientStorageFailure` (`CONFLICT_001`); inside a caller's transaction it still surfaces at once (audit XZD-I2). Covered by a two-connection test on MySQL, MariaDB and PostgreSQL.

### Documentation

- `setEnabledMany()`: after a caller's rollback, the tenant copies the bundle's manager holds keep the new `enabled` value until that manager is dropped (next worker boundary) or the tenant is reloaded (audit XZD-I1).
- 1.35.0 note: `MonitorQuotaCheckEvent::$monitor` is no longer a declared property but a magic accessor (`__get`, `__isset`; `__set` throws). `isset($event->monitor)` and reads keep working; reflection over declared properties no longer lists it (audit XZD-I4).
- `MonitorShares` race-winner read: on PostgreSQL inside a caller's REPEATABLE READ transaction a winner committed after the caller's snapshot is not visible, so the create fails with the retry-safe `CONFLICT_001` (audit XZD-I5).

## [1.35.0] - 2026-11-21

### Added

- Cross-tenant read port `Nowo\UptimeMonitorBundle\Query\MonitorQueryInterface` (default `DoctrineMonitorQuery`, autowirable): `list()` (one page of `MonitorView` read models, each with its `LatestCheckView`), `count()`, `countActive()` (plan usage: `MonitorCounts` of non-paused monitors, groups left out, and of push monitors, in one query), `countDown()` and `findInTenant()`. Scope and filters come in a `MonitorListCriteria`: tenant slugs, single monitors bound to their tenant (`MonitorRef`), monitor ids, type, status (`MonitorListStatus`), paused, groups; sort by `MonitorListSort` (problems first by default, ties by name then id). The slug list is the only scope: an empty scope runs no query, a slug that is not a valid tenant slug is dropped (exact comparison on any collation), and every row is checked against the scope again. Returns plain values, never entities; targets are masked. See [USAGE](USAGE.md#cross-tenant-reads-and-ports-135).
- `Nowo\UptimeMonitorBundle\Service\BulkTenantProvisionerInterface::setEnabledMany(list<string> $slugs, bool $enabled): int`: one idempotent `UPDATE` for many tenants. A new interface extending `TenantProvisionerInterface` (host implementations of that interface keep compiling); `TenantProvisioner` implements it and the container aliases it.
- `Nowo\UptimeMonitorBundle\Security\MonitorIdAwareUptimeMonitorAccessCheckerInterface::canViewMonitorId(object $user, string $tenantSlug, int $monitorId)`: the id form of `canViewMonitor()`, in a new interface. The configurable and allow-all checkers implement it; when a monitor-aware checker also implements it, the bundle asks it instead of `canViewMonitor()` (monitor page, history and aggregates APIs, group children, search results), after checking that the monitor belongs to the tenant.
- `MonitorQuotaCheckEvent::$monitorId` and `MonitorQuotaCheckEvent::$paused` (an existing monitor: paused before the write; a new one: created paused), plus optional constructor arguments of the same names.
- Bundle-owned monitor shares, opt-in (`shares.enabled`, `shares.policy`): table `uptime_monitor_share` (monitor id + host user identifier, unique per pair, `ON DELETE CASCADE` with the monitor) mapped only when enabled, `Nowo\UptimeMonitorBundle\Share\MonitorSharesInterface` (`create()`, `delete()`, `usersOf()`, `sharedWith()`, `isSharedWith()`, `deleteAllForUser()`) and the host port `MonitorSharePolicyInterface` (who a monitor may be shared with; `DenyAllMonitorSharePolicy` without one). `create()` is idempotent: a repeated or concurrent submit gets the existing share (`created` false), a unique violation never escapes, and a lock conflict surfaces as a `TransientStorageFailure` (409 + Retry-After + `CONFLICT_001`, or `CONFLICT_002` when part of the request was committed). User identifiers compare exactly (binary NO PAD column on MySQL / MariaDB plus a PHP re-check); on a column without that collation, look-alike identifiers are refused with the reason `identifier_collision`. Turning shares off again makes a schema diff drop the table (see [CONFIGURATION](CONFIGURATION.md#monitor-shares-135)). DDL in [UPGRADING](UPGRADING.md#to-1350).
- `Nowo\UptimeMonitorBundle\Repository\MonitorRepositoryInterface::findInTenant(string $tenantSlug, int $id): ?Monitor`, a new interface implemented by `MonitorRepository` (exact slug).
- `MonitorBackupService::export()` accepts a tenant slug as well as a `Tenant` (the slug is compared exactly).
- Chart-ready history series: `Nowo\UptimeMonitorBundle\Chart\ChartSeriesFormatter::format()` and the Twig function `nowo_uptime_chart_series()` turn one field of a series payload (`chart_series_json`, `latency_series`) into `{labels, series: [{key, label, data}], total}`.

### Fixed

- Monitor form: whole-step number fields (`step` 1, the push thresholds of disk, inodes, memory, CPU and swap) rendered a whole value with decimals ("85.00", shown "85,00" in comma-decimal locales). They now render "85"; a fractional value is kept, and fields with another step are unchanged.

### Deprecated

- Reading `MonitorQuotaCheckEvent::$monitor` (the entity) is deprecated since 1.35 and triggers a deprecation; the property is removed in 2.0. Use `$monitorId` and `$paused`.

### Changed

- Tests: the real-server suite creates the Doctrine proxy directory before it starts worker processes. Two workers creating it at once made one of them fail with "Your proxy directory ... must be writable", so `LoadReadinessTest::testTwoProcessesCheckingOneMonitorStoreEveryCheckOnce` failed intermittently in fresh containers. Test harness only.
- Demo: runs in UiKit's demo platform shell (`nowo-tech/ui-kit-bundle` ^2.60; shared top bar, aside, page header and section cards; no demo stylesheet or `<style>`). Demo only, no bundle change.
- Demo: aligned with UiKit (`demo-nav-*` test ids on the shared `demo-masthead`, brand label as in the reference demos).

## [1.34.1] - 2026-11-20

### Fixed

- Every bundle page failed with "Maximum call stack size ... reached during compilation" (`Configuration.php` line 91) on PHP 8.3+ when PHP runs on a 512 KiB thread stack, as FrankenPHP does on Alpine (`dunglas/frankenphp:*-alpine`, classic and worker mode). The configuration tree was one fluent chain of about 700 calls, and compiling it needed 576 KiB (PHP 8.5) to 704 KiB (PHP 8.3 / 8.4) of stack; the pages load `Configuration` for its constants, so each request hit it. The tree is now built by one method per section (128 KiB is enough) and is unchanged: same keys, defaults, validation and reference dump. Affected: 1.33.0 and 1.34.0 on PHP 8.5; from about 1.18.0 on PHP 8.4 and 1.23.0 on PHP 8.3. A host CLI or PHP-FPM process (8 MiB main-thread stack) was not affected. The `zend.max_allowed_stack_size=-1` workaround is no longer needed. A test now compiles every source file and builds the tree under a 512 KiB stack.

## [1.34.0] - 2026-11-20

### Added

- Monitor search over several tenants: `search_kit.tenant_resolver` may implement `Nowo\UptimeMonitorBundle\Search\MonitorSearchTenantsResolverInterface` (a list of tenant slugs; the search covers their union, an empty list finds nothing, keys are compared exactly). A 1.32 single-tenant resolver still works (a list of one). `MonitorSearchScopeEvent` (`UptimeEvents::MONITOR_SEARCH_SCOPE`) narrows the tenants (`onlyTenants()`, `excludeTenants()`, `deny()`) and can accept a host scope chip (`acceptScope()`); the bundle's own scope `tenant:<slug>` narrows to one tenant; a scope never widens. The tenant list is applied in SQL before the candidate limit. With several tenants the SearchKit tenant is `tenants:<sha256 of the sorted slugs>` (never "all"); the resolver and the listeners may run more than once per search. A key that is not a valid slug (e.g. `ACME`) no longer matches on case-insensitive collations. See [USAGE](USAGE.md#searchkit-monitors-132).
- Search permission separate from the dashboard: `Nowo\UptimeMonitorBundle\Security\SearchAwareUptimeMonitorAccessCheckerInterface::canSearch($user, $tenantSlug)` and `MonitorSearchAccessEvent` (`UptimeEvents::MONITOR_SEARCH_ACCESS`, `grant()` / `deny()`, a denial wins), checked per tenant. The configurable and allow-all checkers implement it.

### Changed

- The `uptime_monitors` SearchKit group is no longer gated on `canAccessDashboard()`, so hosts without the bundle dashboard can offer monitor search. Search is denied unless the checker's `canSearch()` or a `MonitorSearchAccessEvent` listener grants it; the bundle's configurable checker answers with the dashboard roles, so default setups are unchanged. Every row is still checked with `canViewMonitor()`. A custom checker without `canSearch()` must add it or grant in a listener: see [UPGRADING](UPGRADING.md#to-1340). `MonitorSearchVisibility::canSearch()` is deprecated.

## [1.33.0] - 2026-11-20

### Added

- Audit trail of monitor changes (Beacon request after GHSA-fv2q-mqc7-6vgh: there was no way to check which monitors had their type, proxy or TLS setting changed since 1.25.1). Off by default: `audit.enabled`, `audit.actor_resolver`, `audit.history.enabled`, `audit.history.retention_days`, `audit.history.display_limit`. With `audit.enabled` every create, change and delete of a monitor through the bundle (new / edit forms, delete, pause / resume, push token issue / revoke, backup import, `nowo:uptime:apply-monitors`, `nowo:uptime:seed-demo`, host code using the bundle services) dispatches `MonitorChangedEvent` (`UptimeEvents::MONITOR_CHANGED`) after the commit with the actor, time, tenant, monitor id, write path (`ui`, `import`, `apply`, `demo`, `app`) and the structured diff: before → after for the plain fields (`type`, `target` and `proxy` as origin only, `ignore_tls`, `method`, `interval_seconds`, `enabled` and the other route, schedule and alerting settings), only `replaced` / `cleared` for headers, body, basic-auth username and password, URL / proxy userinfo, path and query, push URL key and token and any unknown config key (never a value or a hash). Dispatched once for a replayed unit of work, never for a refused or rolled-back write, and after the application's transaction when the bundle's write runs inside one (`MonitorChangeOutbox`, released at the end of the request, message or command only if that transaction committed: confirmed by the history rows when the history is on; without the history, no exception since the change and a commit since then are required, and a host transaction rolled back and caught, followed by another commit in the same unit, remains a known false positive). Changes still inside a transaction at the end of a unit are dropped; a write-unit replay keeps the changes an earlier unit committed. Under `switch_user` the actor is `<original> (as <user>)`; the history card hides the actor and project / group changes from viewers the page hides them from. The write path name of `withAuditSource()` must match `^[a-z_]{1,16}$`. See [USAGE](USAGE.md#monitor-change-audit-133) and [SECURITY](SECURITY.md#monitor-change-audit-133).
- Optional history table `uptime_monitor_change` (`audit.history.enabled`), written in the transaction of each change, with a read-only "Change history" card on the monitor page for whoever may view the monitor (17 new `monitor.changes.*` translation keys in the 7 locales), and the command `nowo:uptime:purge-monitor-changes` (retention purge in keyset batches; `--anonymise-actor=<id>` for GDPR erasure, also matching the `switch_user` forms). New host hook `Nowo\UptimeMonitorBundle\Audit\MonitorChangeActorResolverInterface` (record a pseudonymous id instead of the login identifier). DDL in [UPGRADING](UPGRADING.md#to-1330).
- `UptimeTransactionRunner::withAuditSource()`, optional `$audit` / `$auditSource` constructor arguments and `forBundle(..., $audit)`; optional `$runner` argument of `TenantQuota::withTenantLock()`.

### Changed

- Requires nowo-tech/transaction-doctrine ^1.8.1 (was ^1.5; 1.8.1 fixes GHSA-9wh3-m3m5-jffx and GHSA-65w2-9r4h-848g). The demo lock follows.
- PHPUnit runs with `memory_limit` 1G (the whole suite needs more than PHP's default 128M); the local `docker-compose.yml` and `make test-with-db` also run MariaDB 11.4, as CI does.
- Spec Kit: `specs/005-monitor-change-audit`; the code inventory now also maps the 1.32 SearchKit files.

## [1.32.0] - 2026-11-19

### Added

- SearchKit provider of monitors, group `uptime_monitors` (`search_kit.enabled`, `search_kit.tenant_resolver`, `search_kit.max_candidates`), wired only when `nowo-tech/search-kit-bundle` ^1.9 is installed (it needs PHP 8.3 or later; the bundle still supports PHP 8.2) and `web_ui` is enabled. It searches monitors by **name** in the viewer's tenant and shows a monitor only when the bundle's access checker lets the viewer see it; a refusal looks like no match. A result shows the name, the monitor page link, the origin of the target (`scheme://host[:port]`: userinfo, path, query and fragment are never shown) and the translated status (`Paused` for a paused monitor). New host hook `Nowo\UptimeMonitorBundle\Search\MonitorSearchTenantResolverInterface`; new translation key `search.group`. There is no "see all" link, and the stored target is never matched by SQL. See [USAGE](USAGE.md#searchkit-monitors-132).
- Monitor search building blocks (`Nowo\UptimeMonitorBundle\Search`): `MonitorSearchVisibility` (the bundle's own access checker: `canViewMonitor()`, else `canAccessTenant()`, else `canAccessDashboard()`), `MonitorSearchMapper`, `MonitorSearchHit` and `MonitorSearchUrl`.

### Changed

- CI: new `deps-floor` job (as in BreadcrumbKit). It checks that the demo lock installs every nowo-tech requirement of the bundle (`.scripts/check-demo-lock.py`), then downgrades nowo-tech/transaction-* to the lowest versions composer.json allows (`composer update 'nowo-tech/transaction-*' --prefer-lowest`) and runs PHPStan and the tests there, so a call to a newer API than the constraint allows fails the pull request.
- Demo: `make update-bundle` runs `composer update nowo-tech/uptime-monitor-bundle -w`, so the bundle's new or raised requirements reach the demo lock too.

### Fixed

- The stored basic-auth password, request body and headers followed a change of monitor type: an editor who cannot see them could turn an HTTP monitor into a TCP or SSL one on `attacker.example:80` (the password and body were copied into the new config because the old URL field was still in the form), then back to HTTP on `http://attacker.example/`, which the TCP target `attacker.example:80` made the "same origin", so the password and body were sent to that host (`attacker.example:443` with an `http://attacker.example:443/` or SSL variant worked the same way). Present since 1.25.1 for the password and headers and since 1.25.2 for the body. The secrets now stay inside the HTTP family: they are kept only when the stored monitor was HTTP or HTTPS and still is (HTTP to HTTPS with the same URL keeps everything), and a monitor of any other type is saved without `auth_password`, `body` or `headers`.
- The monitor edit form kept the stored URL secrets, headers, basic-auth password and request body for any edit that left the URL's host unchanged, so an editor who cannot see them could add or change the proxy (`http://attacker:3128`), optionally with "ignore TLS", and the secrets then travelled through that proxy: in clear text over `http://`, or interceptable with TLS verification off. Present since 1.25.1. They are now kept only while the request goes where it went: the same URL, the same proxy, no proxy or the proxy removed (a request that goes straight to the URL reaches no one new), and TLS verification not switched off. Adding or changing the proxy, moving a proxy mask to another host, or turning "ignore TLS" on makes the form ask for the URL secrets, headers, password and body again; an unchanged save keeps everything.
- `SecretRedactor::maskUrl()` and `maskEditableUrl()` read the userinfo of a URL to the first `/`, `?` or `#`, so a password written with a raw `/`, `?` or `#` was not masked: `https://admin:4242/rest@host/` was printed exactly as stored, userinfo included, on the dashboard, the monitor page and its edit form, the summary, backups, alert mails and webhook payloads. `maskUrl()` has had the gap since 1.11.0 (the first tag with the function), `maskEditableUrl()` since 1.25.1. A URL is now **ambiguous** when an `@` follows the first `/`, `?` or `#` and either the authority before it holds an `@` or a `:` stands before that `@` (`https://admin:4242/rest@host/`, `https://u:p@host/x?e=a@b`, `https://host:8443/n?to=ops@example.com`, `http://[::1]:8080/x@y:z`): no host can be told from the credentials, so `maskUrl()`, the edit form and the monitor search show `scheme://***` (`***` without a scheme) and never split it. The edit form treats an ambiguous stored URL as one opaque secret: it is restored only when the field comes back byte-identical to `scheme://***`, anything else must be retyped. `SecretRedactor::sameOrigin()` now reads the destination of the raw value (as the HTTP client does) and is false for an ambiguous value, and the new `keepsDestination()` is what keeps the stored header, basic-auth password, body and URL secrets: a submitted URL that reads as the stored host but reaches another one (`https://attacker.example/a:b@api.example.com`) no longer keeps them. Ordinary URLs with a path or query `@` and no `:` before it (`host/@me`, `host/x?email=a@b`) are unchanged.
- Demo: `demo/symfony8/composer.lock` now installs nowo-tech/transaction-doctrine 1.6.0. The locks of 1.29.0 and 1.31.0 resolved nowo-tech/transaction-doctrine 1.1.0, which the bundle already required (^1.5): the demo installs from its lock, so it would fail with class not found on the first lock conflict (`ConflictCode`). The bundle's composer.json constraint was already right; hosts are not affected.

## [1.31.0] - 2026-11-18

Concurrency (REQ-RUNTIME-003). See [CONCURRENCY.md](CONCURRENCY.md) and [UPGRADING](UPGRADING.md#to-1310).

### Added

- **Conflict codes**: every lock-conflict answer of the bundle's routes carries `CONFLICT_001` (nothing committed,
  with `Retry-After`) or `CONFLICT_002` (part may be committed, no `Retry-After`): a `code` key in the JSON body of the
  push endpoint and the JSON API (the `error` key is unchanged), and an `X-Conflict-Code` header on every answer.
- **`conflict_response.status` / `conflict_response.retry_after`**: 409 (default) or 503, and the default
  `Retry-After`. With neither set and NowoTransactionDoctrineBundle registered, the shared
  `nowo_transaction_doctrine.conflict_response` policy is used.
- `docs/CONCURRENCY.md`: write paths, codes, host options, residual risks. CI job `Load readiness` now also runs on
  MariaDB 11.4 (DBAL 4 and DBAL 3), as a required check. Real-server test: two connections writing the same tag name.

### Changed

- **Lock conflicts answer 409 instead of 503** (REQ-RUNTIME-003 rule 6): deadlocks, lock wait timeouts and
  serialization failures of a bundle route. Set `conflict_response.status: 503` to keep the old status.
- **Unique violations are no longer answered 409**: a taken tenant slug or tag name, also when a concurrent request
  took it between the check and the commit, is a form error (422) on the field; any other unique violation is a real
  error (500). Lost connections are never mapped (a 500, no `Retry-After`).
- Requires nowo-tech/transaction-doctrine ^1.5 (`ConflictCode`, serialization failures replayed by default).

### Fixed

- A duplicate tenant slug submitted on the new-tenant form answered a 409 error page instead of a form error.

## [1.30.0] - 2026-11-18

### Added

- **Monitor page by configuration** (`web_ui.monitor_show`, Beacon spec 241 T025, ARCH-1117-05, UX-1117-27). Every
  option is off by default and the page is then byte for byte the 1.29 one (a test renders the v1.29.0 template with
  the same variables and compares).
  - `slots.history` and `slots.log` replace the check history and check log regions; the history, log, group children
    and push regions are also blocks (`monitor_history`, `monitor_log`, `monitor_children`, `monitor_push`).
  - `order`: the regions (`details`, `children`, `push`, `history`, `figures`, `charts`, `log`) in a configured order
    inside the live-updates root, e.g. figures first, then history. Regions left out follow in the bundle order.
  - `log`: `sortable` (status, time, latency and code headers sort the recent check log (last 100 checks), `log_sort` / `log_dir`, kept by the
    UiKit pager; `aria-sort` on the sorted column), `align_numbers` (latency and code at the end, tabular figures),
    `time_format` (e.g. `H:i`), `time_title_format` (e.g. the full date and seconds in `title`), `per_page`.
  - `header`: `actions_layout: split` (UiKit icon buttons, one primary button, the "more" menu), `status` (the live
    status badge next to the title through UiKit `page_status`, updated by the script, tone included) and `icons`
    (bundle actions shown as icon buttons: edit, pause, resume, delete, push_token, push_revoke).
- **`MonitorShowLiveUpdatesEvent`**, dispatched on every monitor page render: `setApiHistoryUrl(null)` renders no
  `data-api-history`, so the script does not poll (e.g. live updates paused for this user); `setRootAttribute()` adds
  attributes to the script root (only `data-*`, `aria-*`, `role`, `title`, `lang`, `dir`, `class`; never `on*`,
  `style` or the bundle's own; values escaped). The event lives for one request (worker mode safe).
- Translations: `monitor.show.sort_by` in all seven locales.

### Changed

- Demo: the host layouts are UiKit's admin and guest layouts with the UiKit default theme and masthead; the Bootstrap and Bootstrap Icons CDN assets, `demo.css` and the leftover OTP demo templates are removed; the demo requires `nowo-tech/ui-kit-bundle` ^2.53; screenshots re-captured (REQ-DEMO-014). No bundle runtime change.
- Demo `.gitignore` ignores `/.pnpm-store` (REQ-GITIGNORE-003)
- README: `## Screenshots` moved to the mid-body slot after `## Quick start` (REQ-DOCS-019)

## [1.29.0] - 2026-11-15

High load readiness (Beacon spec 239). See [HIGH-LOAD.md](HIGH-LOAD.md) and [UPGRADING](UPGRADING.md#to-1290).

### Added

- Requires `nowo-tech/transaction-contract` ^1.0 and `nowo-tech/transaction-doctrine` ^1.1 (DBAL 3 and 4).
- `Transaction\UptimeTransactionRunner` (`nowo_uptime_monitor.transaction_runner`): the runner of every bundle write,
  on the bundle's private entity manager. `run()` makes one attempt; `runRetrying()` replays a deadlock or lock wait of
  the outermost transaction up to three attempts with full-jitter backoff.
- `EventSubscriber\StorageFailureSubscriber`: on the bundle's routes a transient storage failure answers `503` with
  `Retry-After`, and a unique-key conflict `409` (JSON on the push endpoint and the API).
- `MonitorRepository::claimDue()` and `lockForWrite()`, `TenantRepository::lockForWrite()`.
- `StatusTransitionService::handleAfterCheckInUnit()` and `sendCommitted()`; `Service\MonitorGoneException`.
- Optional `?UptimeTransactionRunner $transactionRunner` last constructor argument of the services and controllers that
  write (autowired; null builds a runner on the given manager).
- `docs/HIGH-LOAD.md`; CI job `Load readiness` (MySQL 8.4 and PostgreSQL 16, DBAL 4 and DBAL 3); `tests/Database`.

### Fixed

- `TenantQuota::withTenantLock()` ran `wrapInTransaction()` with a nested flush: a deadlock inside the flush answered
  the raw `1305 SAVEPOINT DOCTRINE_2 does not exist` (500) and left the connection nested for the worker's next
  requests. It now runs on the bundle's runner (one flush, the connection repaired, `TransientStorageFailure`).
- `MonitorApplier` (`nowo:uptime:apply-monitors`): the hand-written transaction rolled back a nested level twice after a
  deadlock; now a runner unit, replayed after a transient failure.
- Every scheduler consumer checked every due monitor: due monitors are claimed before their check, only while still
  due, for the interval or at least twice the request timeout plus 30 s (a slow check is not claimed twice).
- **Up to 1.28.3 a running check could revert an edit of the monitor's configuration.** A check loaded the monitor
  before its network step and, whenever it changed the configuration (failure and notification streaks, i.e. while the
  monitor was failing), wrote the whole configuration back. An edit saved during that window (up to the check timeout,
  usually the full timeout when the target is down) was silently undone, **including rotated or removed credentials**:
  auth headers, URL basic-auth credentials, proxy settings. The check's unit now locks the monitor row and reads it
  again before it stores the outcome, and the UI edit does the same. **Re-check the edits you saved while a monitor
  was failing**, in particular credentials you rotated or removed (audit QK-I1).
- Concurrent checks of one monitor lost aggregate counts, failed on the aggregate bucket's unique key, opened two
  incidents or sent a second alert: the check's unit locks the monitor row and reads it again.
- Alerts were sent before the check was stored; they now follow the commit, once, and a failure while writing what
  incident listeners left after the commit is logged and can no longer suppress them (audit QK-L1).
- The time of a sent alert is stored on the monitor row locked and read again by id, also after a replay, and never
  moved back (audit QK-L2).
- `TenantProvisioner::ensure()`: two concurrent calls for one new slug failed with a unique violation.
- Push ingest: two concurrent pushes of one monitor both passed the rate limit.
- Two settings screens saved at the same time: the later one wrote back the settings its page loaded.
- `nowo:uptime:rollup` overwrote counts recorded meanwhile and loaded every result of every monitor at once.
- Storage failures on the bundle's routes answered 500.

### Notes

- **Application entity manager:** the bundle still writes an application entity manager in two cases only, both
  unchanged in behaviour: (a) the deprecated 1.27 BC path `doctrine.flush_listener_changes` (default true) flushes what
  incident listeners left there when nothing was pending before them; (b) `TenantQuota::withTenantLock($yourManager, …)`
  called by your code with your own manager runs on a runner of that manager: it flushes and commits it, and after a
  failure clears or detaches what the unit loaded (1.28 `wrapInTransaction()` flushed it and closed it). The bundle's own
  calls always pass its private manager.

### Known issues (fixed in 1.29.x)

- `nowo:uptime:apply-monitors` and the backup import (overwrite mode) write the monitor configuration without locking
  the monitor rows first, so a check committed between their read and their write can lose one streak update (alert
  timing only). The applier's replay after a storage failure reads the tenants before locking them, so on MySQL a UI
  create committed in between can push the tenant one monitor past its quota (audit QK-L4).
- `TenantProvisioner::ensure()` inside a transaction your code opened on MySQL (REPEATABLE READ): when another request
  creates the same tenant at the same moment, the re-read cannot see it and the unique violation reaches you (as in
  1.28); retry your transaction (audit QK-L5).

### Tests

- `tests/bootstrap.php` ignores one third-party deprecation (doctrine/doctrine-bundle 2.19 calling DBAL 4.6's
  deprecated `Type::hasType()`); kernel tests build their schema with Doctrine ORM 3.8's schema editor
  API (`Tests\Support\TestSchemaTool`). The lock moves to doctrine/orm 3.8.0 and doctrine/doctrine-bundle 2.19.4.

### Documentation

- `docs/SECURITY.md`: record the audits since 1.23.0 (Appendices KE, LD, MQ, NX) and refresh the latest audit date (REQ-SEC-004).

## [1.28.3] - 2026-11-13

### Fixed

- **Unit boundary tracker: per-worker message depth, request stack (audit NX CR1–CR3).** The tracker kept one
  process-wide "message in flight" flag and judged a main request outermost without looking at other main requests.
  A Messenger worker run in-process inside a message handler ended the outer message, so the inner worker's messages
  and a main request handled later by the outer handler cleared the outer unit (CR1); a main request handled
  in-process inside another main request cleared the outer one (CR2); a message skipped by a
  `WorkerMessageReceivedEvent` listener (`shouldHandle(false)`) stayed in flight until the worker stopped (CR3). It now
  keeps a stack of the running workers (`WorkerStartedEvent` / `WorkerRunningEvent` / `WorkerStoppedEvent`), each with
  its own message, and a stack of the main requests in flight, popped by their own `kernel.finish_request` /
  `kernel.terminate` (unbalanced events heal); a skipped message ends with its received event or at its worker's next
  `WorkerRunningEvent`. Message boundaries clear only outside another message. No configuration change.
- **Unit boundary tracker: aborted worker runs, skip read, nested terminate (audit OB).** A Messenger run aborted by an
  exception thrown out of `Worker::run()` (a throwing received, handled or running listener) left its worker "in
  flight", so inside a long-running command every later worker's messages stopped clearing (OB-M1) and the worker stack
  grew with every aborted run (OB-L1); the tracker now holds weak references to the worker and to the received event of
  the message in flight, and drops a run as soon as either is gone. The `shouldHandle(false)` read at the end of a
  received event no longer ends an outer message when a listener already ended the skipped one (OB-L2). The
  `kernel.terminate` of a main request handled in-process inside another one no longer clears the outer request nor
  resets the tracker (OB-L3). Note: in hosts with Messenger, DoctrineBundle's own subscriber clears every manager after
  each message, so a worker run inside a handler keeps the bundle's pending events and memos, not the identity map.
  Audit OB2-L1: a main request also drops the requests left in flight when the oldest one is not the kernel's main
  request (host code left the `RequestStack` unbalanced, then a request threw out of `HttpKernel::handle()`), so the
  next requests keep clearing instead of never clearing again for the rest of the worker's life.
- DoctrineBundle 3.4: bundle entities resolved to the default manager when a dedicated manager is configured.
  DoctrineBundle 3.4 `auto_discover_entities` (on by default for a manager without `mappings` and `auto_mapping`, with
  Symfony 7.3+ and doctrine/orm 3.6+) gives that manager's metadata driver chain a default attribute driver, which
  claims every `#[ORM\Entity]` class. With `doctrine.entity_manager` naming a dedicated manager that maps the bundle
  entities (`register_mapping: false`) and a default manager without mappings first in the registry,
  `getManagerForClass(Monitor)` answered the default manager: the bundle's private manager ran on the default
  connection ("no such table") and the ports handed back entities of the wrong manager. `EntityManagerOptionPass` now
  also registers a driver that maps nothing for the bundle entity namespace, first in the chain of every manager that
  does not map that namespace itself (`ExcludedEntityNamespaceDriver`, only the public `addDriver()` of the
  `doctrine.orm.<manager>_metadata_driver` chain); a manager that maps it (`register_mapping`, `auto_mapping`, a host
  mapping) is unchanged, so the tables never move. Nothing changes without the option: a DDD host whose default manager
  has no mappings sets `doctrine.entity_manager` to its bundle manager. Affected in practice: 1.26.0 to 1.28.2 (every
  release with `doctrine.entity_manager`; all allow `doctrine/doctrine-bundle` `^3.0`; the `register_mapping: false`
  layout exists since 1.27.0) with DoctrineBundle 3.4.0 or later.

## [1.28.2] - 2026-11-12

### Fixed

- **Private manager repository factory (audit NX, NZ-M1):** `UptimeEntityManager` no longer builds its private entity manager on
  DoctrineBundle's shared `ContainerRepositoryFactory`, which keeps one repository per manager instance for the life
  of the process: every replaced private manager (closed, stale, on another connection, or dropped at a worker
  boundary) stayed in memory, about 58 KB each, in FrankenPHP worker mode (kernel reset false). It uses a
  bundle-owned `PrivateManagerRepositoryFactory` on a clone of the source configuration: service repositories
  (`ServiceEntityRepositoryInterface`, for example the ones a host listener on the shared event manager loads) still
  come from the source factory (the container service, not keyed by manager), every other repository is built and
  kept per manager. Regression test `PrivateManagerRepositoryFactoryTest`.

## [1.28.1] - 2026-11-12

Target: **1.28.1** (patch). No configuration, schema or data change. See [UPGRADING](UPGRADING.md#to-1281).

### Fixed

- **A failing savepoint rollback no longer hides the bundle statement's error** (audit NX U2). When a bulk bundle
  statement failed inside the application's transaction and rolling back to the savepoint failed too (connection
  lost, transaction already aborted), `UptimeSavepoint::run()` threw the rollback error instead of the statement's
  own exception. The rollback error is now ignored and the original exception is rethrown unchanged.

### Documentation

- `docs/FRANKENPHP-WORKER-AUDIT.md`: W-05 (audit NX U1) documents that the private manager has no rollback
  middleware: after the application rolls back a transaction that contained bundle writes, the private manager can
  hold stale entities until the next outermost unit-of-work boundary.

## [1.28.0] - 2026-11-12

Target: **1.28.0** (minor). REQ-RUNTIME-002 rule 4 (FrankenPHP worker mode, kernel reset false): the private entity
manager is dropped only at the OUTERMOST unit-of-work boundaries. No configuration, schema or data change. See
[UPGRADING](UPGRADING.md#to-1280).

### Fixed

- **Nested units no longer drop the outer unit's private manager.** Up to 1.27.0 `WorkerBoundaryResetListener` dropped
  the bundle's private entity manager at every `console.command` / `console.terminate` and every `kernel.terminate`,
  including those of a command run in-process by another command, a Messenger handler or a controller, and of a
  request handled in-process by a command or a handler. Every bundle entity the outer unit still held became detached
  (later changes to it were silently not written). The drop now happens only at the outermost request, message or
  command, judged by the new `Doctrine\UnitOfWorkBoundaries` tracker (copy of the audited PageBuilderKitBundle 1.15.1
  tracker: frames keyed by command and input, saved/restored message and request state, `PHP_INT_MAX` bookkeeping,
  failing frames dropped first, request counter reset at a top-level `kernel.terminate`, `WorkerMessageSkipEvent`).
  Throwing `console.terminate` / `console.error` / `kernel.exception` / `WorkerMessageReceived` listeners never leave
  the process "inside a unit": the next request, message or command drops the manager again.

### Changed

- `UptimeEntityManager::reset()` discards the manager first, then logs a warning with the entity classes and counts
  (never a value) of changes it still had pending, then clears it; a failing change-set computation, a throwing
  `onClear` listener or a failing logger never aborts the boundary. The manager receives the `logger` service
  (`nowo_uptime_monitor` Monolog channel).
- Bulk DQL statements of the bundle (retention / clear-data batch deletes, the closed-manager reschedule of
  `DueChecksRunner`) run inside a savepoint when the shared connection is already in a transaction of the application
  (`Doctrine\UptimeSavepoint`): on PostgreSQL a failing bundle statement no longer aborts the application's
  transaction. Autocommit behaviour is unchanged.

### Tests

- `tests/Integration/Worker/WorkerOutermostBoundaryKernelTest.php`: one kept-alive kernel (`http_kernel`, services
  resetter never called), 1,000 requests alternating two tenants (fresh rows, the other tenant's monitor is 404, memory
  growth under 4 MB), and the NM / NL2-v / NR-b probes (nested and unknown commands, self-recursive command with a
  throwing error listener, throwing listeners at `PHP_INT_MIN` / `PHP_INT_MAX`, message or request left open inside a
  command, failed command inside a failed message with and without `WorkerStoppedEvent`, throwing top-level
  `kernel.exception` listener, error listener running a command). Unit tests for the tracker, the listener, the
  savepoint helper and the reset warning.

## [1.27.0] - 2026-11-11

Target: **1.27.0** (minor). REQ-ARCH-001 rules 2, 6 and 8: the bundle works on its own entity manager; XML mapping;
standard-host and DDD-host kernel tests. No schema or data change. See [UPGRADING](UPGRADING.md#to-1270).

### Changed

- **Rule 6:** every bundle service and the bundle's internal repositories read and write through a private entity
  manager (`Doctrine\UptimeEntityManager`) created on the connection of the manager that maps the bundle entities, with
  that manager's mapping configuration and event manager. A bundle write flushes only bundle rows; an application
  manager is never flushed, cleared, closed or reset by the bundle (`TenantProvisioner` used to flush the host default
  manager, with whatever the host had pending). A failed bundle flush closes only the private manager, which the next
  call replaces. `ClosedEntityManagerSubscriber` and the failed-import recovery reset only that manager.
- `TenantProvisionerInterface::ensure()` returns the tenant of the application manager that maps the bundle entities;
  `CheckExecutorService::execute()` and `MonitorBackupService::import()` accept an entity of that manager and work on
  the bundle copy. The repository services by class name stay on the application registry (unchanged).
- After the incident listeners, the application manager is flushed only with `doctrine.flush_listener_changes` and
  only when nothing was pending there before the listeners (BC, with a deprecation). Listener changes left unflushed
  otherwise are reported with a warning (event class) and a deprecation: listeners must flush their own changes
  (audit MQ-U-M1). The pending-change check runs only when the events have listeners, and a failure to compute it
  counts as pending (MQ-U-L1).
- `CheckExecutorService::execute()` / `MonitorBackupService::import()` work on the bundle copy of an application
  entity, which is not updated (MQ-U-I4). `doctrine.connection` requires the application to map the bundle entities on
  a manager using the same connection for repository reads (documented, MQ-U-L2). SQL filters of the application
  manager are not copied to the bundle manager (documented).
- `nowo:uptime:sync-schema` targets the bundle's connection.

### Added

- `doctrine.connection` (rule 8, validated at build time), `doctrine.register_mapping`, `doctrine.mapping_type`
  (`attribute` | `xml`) and `doctrine.flush_listener_changes`.
- XML mapping of the six entities in `src/Resources/config/doctrine/*.orm.xml` (same tables, columns, indexes,
  constraints and PHP types as the attributes; a parity test compares the metadata and the schema).
- `EventSubscriber\WorkerBoundaryResetListener` (REQ-RUNTIME-002): drops the private manager at the main request,
  `kernel.terminate`, Messenger received / handled / failed and console command / terminate; the manager is also tagged
  `kernel.reset`.
- Kernel tests for a standard host (zero config, 1,000 kept-alive requests alternating two tenants with rows changed by
  another process, memory bound, every boundary) and a DDD host (XML-only mapping, bundle on a dedicated manager and
  connection); a DB test proving that host pending changes are untouched, host transactions include the bundle rows
  and a failed bundle flush loses no committed row.

### Deprecated

- The root `connection` key: use `doctrine.connection` (removed in 2.0).
- `doctrine.flush_listener_changes: true` (the 1.x default): 2.0 never flushes an application manager.

### Fixed

- `specs/001-baseline/code-inventory.md` lacked `EntityManagerOptionPass` (1.26.0).

## [1.26.0] - 2026-11-11

Closed-manager recovery and backup import reset only Uptime's own entity manager, never a host one; new validated doctrine.entity_manager option. See [UPGRADING](https://github.com/nowo-tech/UptimeMonitorBundle/blob/v1.26.0/docs/UPGRADING.md#to-1260).

### Fixed

- `ClosedEntityManagerSubscriber` reset **every** closed entity manager of the registry before a bundle route, host
  managers included, and `MonitorBackupService::import()` did the same after a failed import flush. Both now reset only
  the bundle's managers: the manager of the bundle entities (`getManagerForClass(Monitor)`, always included) and, for
  the import, the manager it wrote through. Rule 6 of the bundle architecture bar; standard hosts with one default
  manager see no change.

### Added

- `nowo_uptime_monitor.doctrine.entity_manager` (default `null`): an additional entity manager that maps the bundle
  entities (the host maps them there itself), reset by the bundle too. It only adds to the manager above (audit
  LD-UM-M1). The build fails when the manager does not exist or does not map `Nowo\UptimeMonitorBundle\Entity`. The
  bundle mapping and writes stay on the default manager; a dedicated manager is not supported yet.

## [1.25.2] - 2026-11-10

Target **1.25.2** (patch, security).

### Security

- **A mask with nothing stored behind it is never saved or sent as `***` (KE-U151-L1).** In 1.25.1 a mask that had no
  stored value to put back was stored and sent literally: a renamed header (`X-Other: ***`), a new or surplus
  credential-like parameter (`tokenx=***`, a third `token=***`), a masked userinfo typed into a new monitor, and, with
  `form.hidden_fields: [httpHeaders]` and a URL moved to another host, every hidden header (`Name: ***`). The monitor
  form (new and edit) now refuses such a value on its field with "type the value or remove it"
  (`form.monitor.secret_mask_unresolved`, 422 in the dialog) and saves nothing. Where it cannot be typed (a field
  hidden with `form.hidden_fields`, a backup import, a host that calls `MonitorFactory::applyFormData()` itself) the
  header, the query parameter or the userinfo is dropped instead (`SecretRedactor::stripMaskedUrl()`,
  `stripMaskedHeaders()`). New `MonitorFactory::unresolvedMasks()`.
- **The request body is write-only in the monitor form (KE-U151-L2).** The edit form rendered the stored `httpBody`
  (for example a login JSON of a keyword check), although exports already blank it. A stored body is shown as `***`
  now: leave it (or blank) to keep it, type a new body to replace it, or tick "Remove the stored body"
  (`httpBodyClear`) to delete it. Like the other secrets it is only kept for the same scheme, host and port: when the
  URL's changed the form asks for it again (`form.monitor.secret_retype`), and a hidden body is dropped.
  `MonitorUpdatedEvent` reports `httpBody` by name only, comparing the stored body. Tenant managers only; no GHSA.
- **More credential-like query names are masked (KE-U151-I1):** `jwt`, `bearer` and `hash` join `token`, `key`,
  `secret`, `pass`, `pwd`, `sig` (also `signature`), `auth`, `credential`, `session` and `code` in the dashboard, the
  monitor page, alerts, webhooks, backups and the edit form. Masking stays name-based: a secret in the URL path (a
  Slack webhook `/services/T…/B…/…`, a Telegram `/bot<token>/`) or under another parameter name is not masked
  (documented in SECURITY.md and USAGE.md).

### Added

- `SecretRedactor::stripMaskedUrl()`, `SecretRedactor::stripMaskedHeaders()`, `MonitorFactory::unresolvedMasks()`,
  `MonitorFormData::$httpBodyClear` and the `httpBodyClear` form field.

## [1.25.1] - 2026-11-10

Target **1.25.1** (patch, security).

### Security

- **Monitor form: URL / proxy credentials and header values are write-only (KE-U-I5).** The edit form rendered the
  stored URL userinfo (`https://user:pass@host`), the stored values of credential-like query parameters (`?token=`,
  `api_key=`…), the proxy URL with its userinfo, and every custom header value (`Authorization`, `X-Api-Key`,
  cookies…) back to the browser (page, dialog and re-render after an error). They are shown masked now, with the same
  rules as the monitor page and backups (`SecretRedactor`): `https://***@host/path?token=***`, `Name: ***`. A
  submitted value that still holds the mask keeps the stored one (headers matched by name, case-insensitive); a typed
  value replaces it; removing the userinfo, the parameter or the header line removes it. `MonitorUpdatedEvent` reports
  `url`, `proxy` and `httpHeaders` by name only, comparing the stored values. Pre-existing, limited to users who may
  manage the tenant; no GHSA.
- **Stored secrets are not carried to another destination.** A mask is only put back for the same scheme, host and port
  (default ports filled in). When the URL's changed, the masked URL userinfo / token values, the masked header values
  and the blank basic-auth password (the 1.25.0 "keep" rule) are refused with "type this secret again or remove it"
  on their field (`form.monitor.secret_retype`) and nothing is saved; the same for the proxy's userinfo / token values
  when the proxy's changed. A field hidden with `form.hidden_fields` cannot be retyped: that secret is dropped. A
  backup import in overwrite mode refuses such a row (counted as invalid). New
  `MonitorFactory::secretsNeedingRetype()`; `applyFormData()` never restores a secret across destinations.
- Backups and the monitor page also mask the userinfo of a proxy written without a scheme (`user:pass@proxy:3128`).

### Added

- `SecretRedactor::maskEditableUrl()`, `restoreEditableUrl()`, `maskEditableHeaders()`, `restoreEditableHeaders()`,
  `sameOrigin()`; `MonitorFactory::secretsNeedingRetype()`.

## [1.25.0] - 2026-11-10

Target **1.25.0** (minor, additive; one documented event timing change).

### Added

- **DDD ports**: `Apply\MonitorApplierInterface` (implemented by `MonitorApplier`) and
  `Service\TenantProvisionerInterface` (implemented by `TenantProvisioner`), aliased for autowiring. The classes stay
  `final`; `ApplyMonitorsCommand` type-hints the interface.
- **Scalar views on incident events**: `MonitorWentDownEvent` / `MonitorRecoveredEvent` gain `getTenantSlug()`,
  `getMonitorId()`, `getIncidentId()` and `snapshot()` (new readonly `Model\IncidentSnapshot`). The entity properties
  stay.
- **Admin UI lifecycle events**, dispatched after the commit, scalars only (tenant slug, monitor id, actor id,
  occurred-at): `MonitorCreatedEvent`, `MonitorUpdatedEvent` (changed field names, never values),
  `MonitorDeletedEvent`, `MonitorPausedEvent` (new `paused` state); names in `UptimeEvents::MONITOR_CREATED` /
  `MONITOR_UPDATED` / `MONITOR_DELETED` / `MONITOR_PAUSED`. `MonitorController` takes optional `$tokenStorage` and
  `$clock` arguments (last, with defaults).
- `StatusTransitionService::handleAfterCheckDeferred()` / `dispatchCommitted()`.

### Security

- **Monitor form: the basic-auth password is write-only.** The edit form rendered the stored password back to the
  browser (`always_empty: false`, prefilled by `MonitorFactory::toFormData()`). It is never rendered now: blank keeps
  the stored password, a typed one replaces it, and the new `authPasswordClear` checkbox removes it. Limited to users
  who may manage the tenant; no GHSA.

### Changed

- **Incident events after the commit**: `CheckExecutorService` dispatches `MonitorWentDownEvent` /
  `MonitorRecoveredEvent` after the check's flush instead of before it. The new incident's id is set; a failed flush
  dispatches nothing. What a listener persists is flushed right after the dispatch. A listener that throws is logged
  (class only) and the dashboard sync and parent group refresh still run (`StatusTransitionService` takes an optional
  logger, last argument). Same event classes and payload.
  `StatusTransitionService::handleAfterCheck()` (when called directly) keeps dispatching immediately.

### Documentation

- USAGE: new section "Using it from a DDD / hexagonal application" (where the bundle sits in a hexagonal host, the ports, events and DTOs to build an anti-corruption layer on, and the known limitations).

## [1.24.1] - 2026-11-09

Patch: dashboard assets rebuilt (vite 8.3.6, sass 1.108.0).

### Changed

- **Dependencies:** the dashboard and monitor-detail assets (`src/Resources/public/uptime-*.js`) are rebuilt with vite 8.3.6 and sass 1.108.0. Dev-only: `symfony/mercure` ^0.9 || ^0.10 in require-dev and php-cs-fixer. No API or configuration change.

## [1.24.0] - 2026-11-09

Target 1.24.0. Phone layout of the lists and the monitor page (Beacon mobile UX audit 2026-11-09).

### Added

- **Phone layout of the monitors list (MUX-21):** the table dashboard's monitors table becomes a stacked list under
  40rem of card width (a container query, so it also applies in a narrow host column): the status badge first, the
  row actions on the same line, the name on its own line, then the meta (24 h uptime, last check and latency,
  interval) on one wrapping line with their labels. No column is clipped and the page no longer scrolls sideways. The
  recent checks card stacks the same way (status, time, monitor, message). A UiKit responsive table switched to
  *scroll* by the user keeps the table; desktop is unchanged.
- **Phone check log (MUX-101):** the monitor page's check log stacks under 40rem (status, time, latency, the HTTP code
  when there is one, then the message on its own line) instead of a table 1.7 times the screen wide.
- **Layout hooks:** `uptime-phone-list` (wrapper, size container), `uptime-phone-table` (table) and
  `data-uptime-phone="status|title|meta|detail|actions|hidden"` on the cells, plus UiKit's `data-label` and
  `data-nowo-ui-priority` on the meta / low-value columns, so host templates and a UiKit list card layout read the same
  columns ([UPGRADING](UPGRADING.md#to-1241)).
- **Demo:** `UPTIME_DASHBOARD_VIEW` (tree | table) and `make test-e2e-phone`: Playwright projects `phone-chromium` and
  `phone-webkit` at 390 x 844 (status first, nothing clipped, no horizontal page overflow, two figure columns, the
  check log inside its card; a desktop check that the tables stay tables).

### Changed

- **Monitor figures on phones (MUX-100):** under 30rem the three figure tiles (24 h uptime, 30 d uptime, latency) are
  two columns, the third across both; labels wrap inside their tile (12 px) and values stay on one line.
- The check log's time cell is a `<time datetime>` element (same text).

## [1.23.0] - 2026-11-08

### Added

- **404 for a refused tenant (UM-7):** `security.denied_tenant_status: 403|404` (default `403`, today's answer). With
  `404` and a tenant-aware access checker, a refusal on any `{tenantSlug}` route (admin pages, summary, settings, the
  status / history / aggregates APIs, every mutation) answers 404 when `canAccessTenant()` is false for that user and
  tenant, so a stranger or a user who may only read shared monitors learns nothing about the tenant (Beacon spec 174
  FR-005). A tenant member refused one action (edit, settings) keeps 403. Monitor reads under a monitor-aware checker
  are unchanged: a shared monitor stays readable, any other answers 404 as since 1.21. Without a tenant-aware checker
  or without a tenant in the URL nothing changes. The 404 is the answer of a missing tenant: `{"error":"Tenant not found"}`
  (`application/json`) on the APIs, `Tenant "<slug>" not found.` on the pages, so a refused tenant and a missing one
  cannot be told apart, provided `canAccessTenant()` is false for unknown slugs too. The setting changes the status
  code, not who gets in: see UPGRADING before deleting a host listener. Audit: Appendix IQ Pass-Low; IQ-L1, IQ-L2,
  IQ-I3, IQ-I4 addressed, re-verification pending.

## [1.22.0] - 2026-11-08

`web_ui.dashboard.new_monitor: header|hidden`, a public `data-uptime-open="new-monitor"` opener and `uptime_new_monitor` for hosts (Beacon UM-6). Audit: Appendix IN, Pass.

### Added

- **New monitor placement (UM-6):** `web_ui.dashboard.new_monitor: header|hidden` (default `header`, today's
  output). `hidden` keeps New monitor out of the dashboard header, also when disabled at the monitor limit. A public
  opener `data-uptime-open="new-monitor"` opens the monitor form dialog on the dashboard (the dialog carries
  `data-uptime-new-monitor-url` / `-title` while the user may add a monitor), and the dashboard template variable
  `uptime_new_monitor` (`Ui\NewMonitorState`: `url`, `label`, `disabled()`, `reason`) gives the host the disabled
  reason. `UptimeActions::newMonitorState()` and `newMonitorPlacement()`. See
  [CONFIGURATION](CONFIGURATION.md#new-monitor-outside-the-header-122).

## [1.21.0] - 2026-11-06

Host hooks so an embedding app can drop its listeners and its monitor page override (1.21.0, minor). Every option is
off by default: the default output does not change. See [UPGRADING](UPGRADING.md#to-1210).

### Added

- **Monitor page regions** (`web_ui.monitor_show`): `charts: bundle|host|none` (default `bundle`) and
  `slots.{figures,charts,details}` — templates rendered with the page variables in place of the key figures, the
  charts (with `charts: host`) or the details card. The regions are also the blocks `monitor_details`,
  `monitor_figures` and `monitor_charts`. `uptime-monitor-detail.js` already skips missing chart canvases.
- **Cancellable quota check** `Event\UptimeEvents::MONITOR_QUOTA_CHECK` (`Event\MonitorQuotaCheckEvent`: `action`
  `create|resume`, `tenantSlug`, `type`, `monitor`, `previousType`, `deny($reason)`), dispatched inside the tenant row
  lock before a new monitor is saved, a monitor changes type or a paused monitor is resumed, from the forms, the pause
  action and backup import. A denial shows the reason in the monitor form (dialog: 422), as an `error` flash or as an
  import warning (`quota_denied`, `quota_denied_reason` in the `import()` result); nothing is written for it.
  `limits.provider` stays. See [CONFIGURATION](CONFIGURATION.md#host-quota-check).
- **Tenant provisioner** `multi_tenant.provisioner` (`Tenant\MissingTenantProvisionerInterface`): creates the tenant
  of a slug without one when an admin page or tenant API runs, after the access check; null → 404.
- **Monitor-level read access** `Security\MonitorAwareUptimeMonitorAccessCheckerInterface::canViewMonitor()`: decides
  the monitor page and its history / aggregates APIs (404 when refused); tenant-wide pages and mutations keep the
  tenant methods. Default (other checkers): tenant access, as before.
- **Settings per tenant** `web_ui.settings.sections_resolver` (`Ui\SettingsSectionsResolverInterface`): narrows
  `web_ui.settings.sections` per tenant; a tenant without a screen has no Settings action or area tab.
- **`web_ui.strict_tenant_paths`** (default `false`): on the admin routes, a tenant is served only under the path its
  slug selects (`tenant_paths` entry or the default path); any other path answers 404. The status page and the tenant
  APIs are not covered.
- **`monitor_safe`** page variable of the monitor page (`target`, `config`, masked with `SecretRedactor`), for slot
  templates: `monitor` stays the raw entity.

### Changed

- The dashboard *Settings* action and the area *Settings* tab are left out when the tenant keeps no settings screen
  (before, they led to a 404). With the default `web_ui.settings.sections` nothing changes.
- A resume and a group created from the monitor form now run in a short transaction holding the tenant row lock. The
  responses do not change.

### Security

Findings of the independent review of this release's host hooks (REQ-SEC-004 Appendix GU), all before any release. Every
one needs a host to opt in to a hook; default configuration is not affected.

- **The host quota event could be avoided (GU-M1, Medium).** Editing a monitor (unchecking `paused`, a group into a
  check, `https` into `push`) and backup import never dispatched `MONITOR_QUOTA_CHECK`. They do now, including a backup
  overwrite, and a denied import row is reported instead of written. **Hosts with a pre-1.21 listener on `new` and
  `toggle_pause` only have the same gap in their listener: move it to this event.**
- **The resume check ran outside any lock (GU-L1, Low):** concurrent resumes could each pass a counting listener. It now
  runs through `TenantQuota::withTenantLock()`, as do edits with a check and group creation.
- **`canViewMonitor` did not narrow the monitor page (GU-L2, Low):** a user shared one monitor also got the names and
  statuses of unshared children of a shared group, the parent group's name and the push ingest URL. Children are filtered
  by `canViewMonitor()`; the parent and the URL need `canAccessTenant()`.
- **The provisioner got an unvalidated slug and ran before CSRF (GU-L3, Low):** a slug outside `SLUG_PATTERN` answers 404
  before it, and a POST never provisions.
- `TenantFormType::SLUG_PATTERN` no longer accepts a trailing newline (`$` without the `D` modifier), found while fixing
  GU-L3. It reached `TenantProvisioner::ensure()` through the API routes, which have no slug requirement.

## [1.20.1] - 2026-11-06

Dialog rule v2: the monitor dialog footer shows Cancel on every step; CI checks committed assets against the build.

Dialog rule v2 (owner decision D-20261105-54) for the monitor dialog (*New monitor* / *Edit monitor*). No configuration
change. See [UPGRADING](UPGRADING.md#to-1210).

### Changed

- **The monitor dialog's footer is filled on every step.** The form's actions row (Cancel, then **Save**, the one
  primary) still moves into the UiKit dialog footer, bound with `form="uptime-monitor-form"` (1.19); the steps without
  a form — loading, a load error, a file-managed monitor refused with 409 — now show **Cancel** (secondary) in the
  footer instead of an empty, hidden footer, from a `<template data-monitor-form-footer-idle>` in
  `monitor/_monitor_edit_modal.html.twig`. New monitor and Edit monitor share the same anatomy: header (title + ×),
  scrolling body, footer outside it.
- **Focus survives the footer swap** (audit GJ-I2): when the keyboard focus is on a footer control that a step change
  replaces (the idle Cancel when the form arrives, Save on a re-render or a refused reload), it moves to the form's
  first field, else to the new Cancel, instead of falling back to the page behind the dialog.
- **CI:** the Frontend job fails when the committed `src/Resources/public` differs from a fresh `pnpm run build`
  (audit GJ-I3).
- **No dialog height of its own.** The monitor dialog keeps UiKit's wide width and takes UiKit's height: with UiKit
  **2.31** (dialog rule v2, default `theme.dialog.height: content`) the content's height capped at
  `min(--nowo-dialog-height-wide, 100dvh - 2rem)`, only the body scrolling. The bundle adds no height rule, so the
  host's `theme.dialog.height` choice applies.

## [1.20.0] - 2026-11-05

### Added

- **SSL monitors: SPKI pinning** (`expected_spki_pins`): an optional list of 1–20 `sha256/<base64>`
  SubjectPublicKeyInfo hashes (HPKP / `pins.json` format). When set, the check captures the served chain
  (`capture_peer_cert_chain`) and is *down* with `Served chain contains none of the expected SPKI pins` when no
  certificate of the issuer path linked to the leaf by signature (leaf, the intermediates that signed it, root if sent)
  matches; certificates appended without signing that path are ignored. The path's pins are kept in the result
  metadata (`served_spki_pins`). A stored value that is not a list of valid pins fails closed. The monitor form has an
  **Expected SPKI pins** textarea in the SSL card (one pin per line, `#` comments, or a pasted JSON list /
  `{"pins": [...]}`); a list with a malformed pin or more than 20 pins is refused as a whole, and backup import applies
  the same rules. Without pins the check behaves as before (expiry / validity only). Security review: appendix GA
  (GA-M1 linked path, GA-L1 bounded parsing, GA-L2 fail closed on non-list values, GA-I1 canonical base64).

## [1.19.1] - 2026-11-05

Patch release. See [UPGRADING](UPGRADING.md#to-1191).

Planned **1.19.1** (patch): follow-ups of the REQ-SEC-004 audits of 1.18 (appendix FI) and 1.19 (appendix FM).

### Fixed

- **Monitor dialog footer binding (FM-I1):** a moved footer control whose `form` attribute does not resolve to the
  dialog form (a host override of `_monitor_form_body` with another form id that copied `form="uptime-monitor-form"`,
  or that id used twice in the page) is rebound to the form; the form gets a unique id when its own is taken.
- **Late responses of an earlier dialog opening (FM-I2):** each opening of the monitor dialog has a generation; a form
  load or a save POST started for an older opening is ignored when it completes, so it can no longer re-mount its
  form, close the dialog or flash over a newer opening.
- **apply-monitors (FI-I6):** a unique-index violation on the flush (a concurrent write in a tenant that is not
  locked) is rolled back and refused as `concurrent_conflict` with **exit 6** (retry the run) instead of
  `apply_failed` (exit 1).
- **apply-monitors (FI-I9):** the token file is opened non-blocking, so a FIFO swapped in after the `lstat()` check
  no longer hangs the command; the inode check refuses it.
- **Demo reset (FI-I8):** `DemoSeedService::freshSeed()` keeps monitors owned by a monitors file (`origin = 'file'`).

### Changed

- **apply-monitors errors (FI-I2):** an invalid tenant key and an unknown key that does not look like a field name
  (letters, digits, `_`, `$`, at most 32 characters) are reported as `?` in the error pointer, so a token pasted as a
  key is never printed.
- **Schema and parser aligned (FI-I5):** the schema accepts `null` (= absent) for `project`, `description`,
  `retries`, `resend_notification_after_down`, `paused` and `thresholds`, as the parser does, and states the
  threshold maxima (100 for percentages, 10 000 for `load`); the parser refuses a `$schema` longer than 512
  characters (`too_long`), as the schema does.
- **Token reader (FI-I10):** without a valid monitors file, `PushTokenFileReader::read(…, null, …)` still checks the
  tokens but returns an empty `ExternalPushTokens`, so an inverted map never keeps a token as a key.

### Documentation

- PUSH-MONITORS / SECURITY: never put a token on the command line (Symfony may log the command line at debug level
  on a non-zero exit, FI-I3); the cross-tenant existence oracle of `url_key_taken` / `token_reused` is accepted by
  design (FI-I4); `ExternalPushTokens` must not be exported (FI-I7). TEMPLATES: footer binding of the dialog form.

## [1.19.0] - 2026-11-05

Minor release: UiKit 2.29 dialog sizes for the monitor dialog, actions in the dialog footer and the monitor form
sections drawn as UiKit cards. **Visual change** (owner decision): see [UPGRADING](UPGRADING.md#to-1190).

### Changed

- **Requires `nowo-tech/ui-kit-bundle` ^2.29.**
- **Monitor dialog** (`monitor/_monitor_edit_modal.html.twig`): the UiKit `wide` dialog size (was `xl`, which UiKit
  2.29 maps to the same size) and `footer_target: true`. The dialog body is the only scroller; header and footer stay.
- **Monitor form actions in the dialog footer.** The actions row of the form fragment
  (`monitor/_monitor_form_body.html.twig`) carries `data-nowo-ui-dialog-actions`; `monitor-form-modal.ts` moves it into
  the dialog footer (`data-nowo-ui-dialog-footer`), outside the scrolling body. The form has `id="uptime-monitor-form"`
  and the buttons `form="uptime-monitor-form"`, so they still submit it. Order: Cancel, then Save (the one primary
  action last). The 409 (stale edit) handling is unchanged. On the stand-alone form page the actions stay in the form.
- **Monitor form sections are UiKit cards by default (visual change).** Each `<fieldset class="uptime-form-section">`
  and the Advanced `<details>` carry the UiKit `card` slot, their `<legend>` / `<summary>` the `card_title` slot, and
  the bundle stylesheet draws them as cards. This inverts the flat default of 1.17 / 1.18. Opt-out: the class
  `uptime-form-sections--flat` on an ancestor of the form (or on the `.uptime-app` wrapper) restores the flat sections
  (heading + divider). The old opt-in `uptime-form-sections--cards` is now the default and has no effect.

### Removed

- The bundle's own monitor dialog flex / scroll / sticky-actions CSS (UiKit 2.29 lays out the dialog) and the dead
  Bootstrap `.modal` rules of `_host-theme.scss`.

## [1.18.0] - 2026-11-05

Monitors as code (`nowo:uptime:apply-monitors`) and a clearer monitor form. Schema change: two columns on
`uptime_monitor`. See [UPGRADING](UPGRADING.md#to-1180).

### Added

- **`nowo:uptime:apply-monitors --file=<json> [--token-file=<path>|-] [--tenant=<uuid>] [--dry-run] [--prune]`**:
  creates, updates or leaves unchanged the push monitors of a monitors file (schema
  `Resources/schema/apply-monitors.v1.json`), matched by a stable entry `key`. It is idempotent and all or nothing:
  one transaction under the tenant row locks, and any refusal applies nothing. stdout is one JSON document
  (`created` / `updated` / `unchanged` / `pruned` / `prune_candidates` / `warnings`, or `errors` as JSON pointer +
  code); the exit codes are 0 ok, 1 failure (rolled back), 2 usage, 3 invalid file, 4 token input refused, 5 tenant
  not found, 6 conflict or tenant limit. A `MonitorsAppliedEvent` listener that throws after the commit is reported
  as an `event_listener_failed` warning (exit 0, the run is applied) and the later tenants still get their event. Tenants are looked up by slug and never created. Only push monitors in this version.
- **External push tokens**: only through `--token-file` (a regular, non-symlink file of mode 0600/0400 owned by the
  process user or root, at most 64 KiB) or `--token-file=-` (a non-interactive stdin read to EOF; a terminal is
  refused), as a JSON map `{"<entry key>": "<token>"}`. Tokens must be 64–128 lowercase hex characters
  (`openssl rand -hex 32`) and pass minimum-entropy checks; each is reduced to its SHA-256 at once. A token whose hash
  differs from the stored one rotates it; the same token changes nothing. There is no token option on the command
  line, and no token, hash or token file path reaches the output, logs, events or exception messages (an error path
  names an entry key only when the monitors file has it, otherwise `token-file:/?`). The monitors file is read with a
  hard 1 MiB cap.
- **`--prune`** deletes the file-managed monitors of the listed tenants that the file no longer names (a tenant
  listed with `"monitors": []` loses all of them); without it they are reported as `prune_candidates`. Monitors made
  in the UI, by a backup import or by host code are never updated or pruned.
- **`MonitorsAppliedEvent`** (one per tenant, after the commit): entry keys, ids, changed field names and token
  states, for host audit logs.
- **`uptime_monitor.origin`** (`ui` / `file`) and **`origin_key`**, with a unique index on `(tenant_id, origin_key)`;
  `Monitor::getOrigin()`, `getOriginKey()`, `isFileManaged()`, `markFileManaged()`;
  `PushCredentials::hashToken()`.
- **File-managed monitors in the UI**: a "Managed from file (key)" badge in the monitor page header (new Twig block
  `monitor_origin_badge`), a "Managed from file (key)" detail and a short *File* badge on the dashboard rows; edit,
  delete and the push token actions are not offered and answer **409** when called anyway (the monitor dialog shows
  the server's message); pause / resume stays available.
- **Errors of every class in one run**: an invalid monitors file and a refused token input are reported together, as
  are a missing tenant and the conflicts of the tenants that exist; the exit code is the lowest class. An unknown
  option (such as `--token`) or an argument is a usage error (exit 2) in the same JSON shape.
- **Monitor form**: a one-line intro per section; units as a translated suffix (`form.monitor.unit.seconds`,
  `s` in the 7 shipped locales, hidden from screen readers) next to the interval, retry interval, timeout and grace
  inputs (no longer in the labels); help on name, interval, retry interval, timeout (it explains the
  48 s default: Uptime Kuma's 80 % of a 60 s interval, capped by `checks.max_timeout_seconds`), URL, method, keyword,
  max redirects and paused; placeholders for the text fields; switches (`role="switch"`) for paused, ignore TLS,
  upside down, certificate expiry and signed pushes; required markers on the target fields (hidden from screen
  readers: the inputs carry `required`). The server renders the selected type's sections with `hidden`, so the form
  reads right before (or without) the dialog script, and a field the browser refuses inside the folded *Advanced*
  block opens it.

### Changed

- **Monitor form layout**: *Paused* moved to General; keyword, max redirects, the TLS / upside-down / certificate
  switches, body, headers, authentication, proxy and tags are folded in one *Advanced* `<details>` block, open when
  one of them has an error or a non-default value. Push monitors no longer show the retry interval and timeout, ping no
  longer shows the port, DNS no longer shows the timeout. A section whose fields are all in `form.hidden_fields` is not
  rendered. New section keys `check-retry`, `check-timeout`, `tcp-port`; `http-options` is merged into
  `http-advanced` (the dialog script still understands it).
- **Backup export** rows carry `origin` and `origin_key` (informational); a backup import in `overwrite` mode skips
  file-managed monitors (counted as `skipped`).

### Fixed

- **An HTTP monitor without a URL, a TCP / ping / SSL monitor without a host (or TCP / SSL without a port) and a DNS
  monitor without a hostname were saved** and then failed every check. The form now refuses them on the field
  (`form.monitor.url_required`, `host_required`, `port_required`, `hostname_required`), and the dialog marks those
  fields `required` for the selected type.
- **The timeout of TCP, SSL and ping monitors was never saved**: the checks read `config.timeout`, which only HTTP
  monitors stored, so the field had no effect and the checks always used 10 s (TCP / SSL) or 5 s (ping). It is now
  saved, and an edit of an older monitor shows the value the check really used.
- **Backup import of TCP / ping / SSL / DNS monitors** now reads their host, port, hostname, record type, expected
  value, days before expiry and timeout from the backup (they were left empty).

## [1.17.2] - 2026-11-04

### Fixed

- **Dashboard layout on iOS Safari** (found by symfony-beacon on iPhone): `.uptime-kuma-layout` keeps
  `min-height: calc(100vh - 140px)` as the fallback and gets `calc(100dvh - 140px)` in an `@supports (height: 100dvh)`
  rule (the CSS minifier drops a `100vh` declaration followed by a `100dvh` one), so the layout no longer scrolls under
  the toolbars. The legacy `history-bar.css` gets the same `dvh` declaration after its `100vh` one.

## [1.17.1] - 2026-11-02

Docs, Spec Kit and dev lock (push ingest in SECURITY, specs/003, full inventory); no runtime change. See [UPGRADING](https://github.com/nowo-tech/UptimeMonitorBundle/blob/v1.17.1/docs/UPGRADING.md#to-1171).

Documentation, Spec Kit and development lock only: no change in the bundle's behaviour, configuration or output.

### Security

- **Development lock**: `composer.lock` updated within the constraints (43 packages: Symfony 7.4.x → 7.4.22,
  among them `symfony/mime` 7.4.19 → 7.4.22 for CVE-2026-45070; FormKit 2.17.0, UiKit 2.21.0, Doctrine ORM 3.7.6);
  `composer audit` is clean. Hosts resolve their own versions: check
  `composer audit` in your application lock too.
- **SECURITY.md** lists the unauthenticated push ingest `POST <push.path>/{key}` (1.14) and the tenant summary page
  (1.13) in *Scope*, with a threat-model entry for the ingest (credential theft, existence oracle, replay, floods,
  firewall advice) and a release-checklist row (REQ-SEC-001).

### Changed

- **Spec Kit**: new [`specs/003-push-monitors`](../specs/003-push-monitors/spec.md) (FR-PUSH-001–007, FR-CFG-004,
  FR-UI-007 summary); `specs/001-baseline/code-inventory.md` maps 211/211 files (the 6 push PHP files, `push-health.ts`,
  the agent, three templates and the current Vite chunk) with recomputed category counts, re-dated 2026-11-01.
  New `make check-spec-inventory`, run by `make release-check` (REQ-SPECKIT-001 / -003).
- **CONFIGURATION.md**: *Form Kit profile* (the seeded `nowo_form_kit.profiles.uptime_monitor` and how a host
  overrides it, REQ-TWIG-005 rule 11), *Push monitors* and the `push.*` keys in the reference tree.
- **README** *Tests and coverage* figures taken from CI (REQ-TEST-007); the release checklist says so.

## [1.17.0] - 2026-10-31

Monitor pages without cards inside cards, host-themed charts and badges, whole-second timeouts and compact status
code ranges. See [UPGRADING](UPGRADING.md#to-1170).

### Changed

- **Monitor form: flat sections.** The fieldsets of the monitor form (`.uptime-form-section`, page and dialog) were
  tinted cards inside the form card. They are flat now: the legend as the section heading and a rule between the
  visible sections. Add `uptime-form-sections--cards` on an ancestor to keep the 1.16 cards
  ([TEMPLATES](TEMPLATES.md#form-sections-flat-panels-and-chart-colours-117-119)).
- **Monitor page: no card in a card.** `.uptime-detail` is no longer drawn as a card wrapping the history, figures,
  charts and check log (they are sibling cards); the check log table scrolls in a plain `.uptime-table-scroll` instead
  of the `table_wrap` slot inside the log card. The status badge moved from the top of the page body to the header of
  the details card (`nowo_ui_show_sections`), as a UiKit `badge_*` slot (success / danger / warning / neutral).
- **Push health: flat inside its card.** The usage / load / disk charts are no longer cards inside the health card, the
  disk table is no longer a `table_wrap` panel inside it, and the gauges keep only their level accent.
- **Chart colours from CSS custom properties.** The monitor and push charts read `--uptime-chart-uptime`,
  `--uptime-chart-latency`, `--uptime-chart-grid`, `--uptime-chart-text` and `--uptime-chart-series-1…6` (defaults
  from the UiKit `--nowo-ui-*` tokens, so they follow light / dark mode); grid lines and tick labels are themed too.

### Fixed

- **Request timeout rendered `48.0`** (`48,0` in comma-decimal locales): the field is an integer of seconds
  (`MonitorFormData::$requestTimeoutSeconds` is an `int`). Decimal timeouts saved by older versions still load, rounded
  up to whole seconds (never below 1).
- **Accepted status codes expanded on edit.** A monitor saved with `200-299` showed `200,201,…,299` in the edit form;
  `StatusCodeMatcher::format()` writes runs of three or more codes back as ranges (`200-299,301`).
- **Raw status in the monitor page.** The live update wrote the status name (`up`) into the badge; it now writes the
  translated label (`data-status-badges`, rendered by Twig).

## [1.16.2] - 2026-10-30

Bundle routes are opt-in again on Symfony >= 7.3 (REQ-SF-004 rule 7). See [UPGRADING](UPGRADING.md#to-1162).

### Security

- **Bundle routes registered without being imported (REQ-SF-004 rule 7).** On Symfony >= 7.3 every autoconfigured
  `#[Route]` controller gets the `routing.controller` tag, so a host whose `config/routes.yaml` holds the default
  `controllers: { resource: routing.controllers }` loaded every bundle route without importing the bundle routes — and
  without their prefixes: the admin pages under `/tenants` and `/{tenantSlug}/…` instead of `dashboard.path` (outside
  a firewall or `access_control` rule written for that path), the public status page as a catch-all `/{tenantSlug}`,
  the push ingest under `/{key}`, and the admin routes even with `web_ui.enabled: false` (the route loader drops them,
  the extra copies were not). The controllers are no longer autoconfigured (no `#[AsController]` either); their
  `controller.service_arguments` / `container.service_subscriber` tags are explicit, and the routes exist only where
  the host imports them. Regression test with a kernel that only loads `routing.controllers`.

## [1.16.1] - 2026-10-29

`nowo:uptime:sync-schema` no longer drops host tables. See [UPGRADING](UPGRADING.md#to-1161).

### Security

- **`nowo:uptime:sync-schema` could drop host tables.** `SchemaSyncService::getUpdateSchemaSql()` called Doctrine's
  `SchemaTool::getUpdateSchemaSql()` with the bundle entities only. With Doctrine ORM 3 (no "save mode") that method
  compares the whole database with those entities, so the update SQL held `DROP TABLE` for every table that is not a
  bundle table (and `DROP SEQUENCE` for every sequence on PostgreSQL), and the command executed it — unless the host
  had configured a Doctrine `schema_filter` that hides its own tables. Every release up to 1.16.0 is affected when run
  on Doctrine ORM 3 (CWE-1188).

### Fixed

- `SchemaSyncService::getUpdateSchemaSql()` now builds the target schema from the bundle metadata
  (`SchemaTool::getSchemaFromMetadata()`), the source schema from only the bundle tables and sequences that already
  exist (`introspectTable()`), and returns the platform's `getAlterSchemaSQL()` of that diff: it can create, alter or
  index bundle tables, never touch another table or sequence. Covered by
  `SchemaSyncServiceDbTest::testSyncSchemaSqlNeverTouchesHostTables` on SQLite, MySQL and PostgreSQL.

## [1.16.0] - 2026-10-28

Flat summary rows and a form-sized monitor dialog

### Fixed

- **Status summary in a dark host theme**: the monitor rows of the tenant summary (`summary/index.html.twig`,
  `.uptime-summary`) were white boxes, because the 1.x boxed row of `_base.scss` (`.uptime-status-item`, background
  `--tblr-bg-surface` or `#fff`) still applied there. The summary now follows the same flat row contract as the public
  status page: transparent rows split by a `--nowo-ui-border` divider, no radius or shadow; the type and latency take
  `--nowo-ui-muted`, the status badges their UiKit tone colours, and the "n of m operational" line the
  `--nowo-ui-success-text` / `-warning-text` / `-danger-text` tokens instead of fixed light-theme colours.
- **Monitor form controls in a light host theme**: the 1.x dark-shell colours of the monitor form inputs
  (`.uptime-app .uptime-monitor-form input…`) also hit the embedded dialog, so a light host showed dark fields. They now
  apply only outside `.uptime-app--embedded`; embedded forms keep the host's controls.
- The 56rem cap of the monitor form (`.uptime-monitor-form-fields`) never applied (the wrapper is itself the
  `.uptime-app--embedded` element); it now caps the page form.

### Changed

- **Monitor dialog and form layout**: the fields of each section sit in a responsive grid — one column on narrow forms
  (phones), two columns from 36rem of form width — with long values (name, project label, URL, description, keyword,
  proxy, tags, DNS hostname / expected value, text areas) spanning the row and short ones (type, group, interval,
  retries, retry interval, timeout, method, expected status codes, port…) side by side. Sections are compact fieldsets
  with their legend. In the dialog the header (title and close button) and the Save / Cancel actions stay in view while
  only the form scrolls, and the form takes the whole `xl` dialog width. The full-page monitor form uses the same grid.
  Monitor group now follows Monitor type (it shares its row); every field name, id and `data-testid` is unchanged and
  no inline style is added.

## [1.15.1] - 2026-10-28

Dependency update

### Changed

- **Dependencies updated** within their constraints: NowoFormKitBundle 2.14.0 and NowoUiKitBundle 2.17.1 in the development lock, PHPStan 2.3.3, Symfony polyfills; the JavaScript lock file. No change in the bundle's behaviour or configuration.

## [1.15.0] - 2026-10-28

Tab icons (NowoUiKitBundle 2.17)

### Added

- **Tab icons**: the Uptime area tabs (Dashboard, Settings, Status page) and the settings section tabs carry an icon
  (UiKit 2.17 `icon`, Tabler names), so they follow the host's tab style (`data-tab-style` on `<html>`: text, icon and
  text, or icon only). Without that attribute the tabs look as before. Icons need NowoUiKitBundle **2.17** or later;
  older 2.x versions ignore them.

## [1.14.3] - 2026-10-28

### Fixed

- Settings → Status page: the reachability note stands apart from the form (a bordered note when the page is not
  public), and the monitors to show sit in a grid of bordered choices instead of one run-on line.
- The visibility help no longer names a configuration key (`status_page.default_public`): "Default" follows the
  installation setting, in the 7 locales; the not-reachable note says why in plain words.
- Spanish: the "Up" status reads "Operativo" (was "Arriba").

## [1.14.2] - 2026-10-28

### Fixed

- Settings screens and the monitor form body rendered on the dark Kuma shell (`#12141a`) in a light host: their
  `uptime-app--embedded` wrapper lacked the `uptime-theme-*` class, so the host tokens never applied.
- The tenant summary, the monitors table and the live dashboard took one 18rem column of UiKit's card grid; they take
  the whole row now. The summary's "n of m operational" line is body-sized text, not a second title.
- The 1.14.0 / 1.14.1 packages shipped the previous JavaScript build: the Server health charts and the push sections of
  the monitor form were missing. Rebuilt; unused chunks removed.

### Added

- `web_ui.back_links` (default `true`): `false` drops the "← Dashboard" link of the monitor, monitor form and settings
  pages, for hosts whose own navigation (tabs) already leads back.

## [1.14.1] - 2026-10-28

### Fixed

- The POST page actions (pause / resume, delete, push token rotate / revoke) were rendered without their CSRF token in
  every host, so the controller refused them silently: `UptimeActions` asked for the CSRF token manager and the token
  storage with `#[Autowire('@?…')]`, which is not an optional reference (the arguments were always `null`).
  `services.yaml` now wires them (`@?security.csrf.token_manager`, `@?security.token_storage`), and `UptimePages` gets
  `@?twig` the same way (the legacy-layout bridge could not see an application `layout.html.twig`).

## [1.14.0] - 2026-10-28

Server health push monitors: a server's agent pushes disk, CPU, memory and load to its own ingest URL; thresholds and
"no data" make the monitor degraded or down; a Server health view with gauges, disks and charts. See
[PUSH-MONITORS](PUSH-MONITORS.md) and [UPGRADING](UPGRADING.md#to-1140).

### Added

- Monitor type `push` (`MonitorType::Push`) and `PushCheckRunner`: no network call; the last pushed sample is judged
  against the thresholds each interval, and no push within interval + grace is down.
- Ingest route `POST <push.path>/{key}` (`PushController`, route `nowo_uptime_push`) for every tenant: opaque 128-bit key,
  write-only bearer token (SHA-256 stored, constant-time check, shown once), optional HMAC-SHA256 signature with a
  timestamp window, strict JSON schema (`PushPayload`), body limit, per-monitor rate limit, identical 401 for every
  authentication failure, tenant taken from the monitor only.
- Monitor page: credentials (generate / rotate / revoke token, routes `nowo_uptime_monitor_push_token` and
  `nowo_uptime_monitor_push_revoke`, monitor mutations) and a Server health view (gauges, disks, charts over 1 h – 7 days).
- Monitor form: *Push* section (grace, signed pushes) and *Thresholds* (warning / critical per metric).
- Configuration `push` (`enabled`, `path`, `max_body_bytes`, `signature_window_seconds`, `min_push_seconds`).
- Reference agent `Resources/public/agent/uptime-push-agent.sh` (POSIX sh, curl; secrets never on a command line) and
  systemd units in the docs.

## [1.13.0] - 2026-10-27

Host pages: settings screens chosen by the host, tag edit, Settings → Status page (visibility and the monitors shown), tenant status summary. See [UPGRADING](UPGRADING.md#to-1130).

### Added

- **Settings screens chosen by the host** (`web_ui.settings.sections`): the screens left out leave the section tabs
  and answer 404 (their actions too); the settings index opens the first one kept.
- **Tag edit**: *Settings → Tags* renames and recolours a tag (`/settings/tags/{id}`); a tag name is required and
  unique in the tenant (case-insensitive), with the reason on the form.
- **Settings → Status page**: who may open the public status page (moved from *General*) and the monitors it shows
  (none chosen: every active monitor), with the way to the page when it is reachable (`status_page_monitors` in the
  tenant settings).
- **Status summary** (`/{tenantSlug}/summary`, route `nowo_uptime_summary`): the tenant's active monitors at a glance
  for its users — how many are operational, the others by status, each monitor's latest check linking to its page,
  and the public status page when it is public (`Service\StatusSummary`).

## [1.12.1] - 2026-10-27

UiKit ^2.15.4 (workarounds removed), real deprecation gate; SEC-004 1.12 delta: empty role lists deny, tenant quota on import/edit/concurrent creates, status page re-filter, URL validation, masked URLs in check messages See [UPGRADING](UPGRADING.md#to-1121).

### Security

SEC-004 delta re-audit of 1.12.x (`af6692d`): Pass (good) / Low; its findings are fixed. See
[SECURITY](SECURITY.md#ai-security-audit) and [UPGRADING](UPGRADING.md#to-1241).

- **Empty role lists deny (P1)**: the built-in access checker no longer treats an empty list as "everyone". An area is
  allowed when the user holds a role of each non-empty list among `security.access_roles` and the area's list; both
  empty = nobody. `access_roles` and every `security.roles.<action>` list empty, with the web UI on and no
  `security.access_checker`, fails the container compile.
- **Backup import honours the tenant limits (Q1)**: monitors beyond the remaining `limits.max_monitors` quota (groups
  not counted; overwriting a group into a check takes a slot) are skipped and reported as `over_quota` (new key of
  `MonitorBackupService::import()`'s result, warning flash); imported and overwritten checks get at least
  `limits.min_interval_seconds`.
- **Group → check needs a free slot (Q2)**: editing a group monitor into a check is refused with a form error when the
  tenant is full.
- **No count-then-insert race (Q3)**: New monitor, a group → check edit and the backup import write under
  `TenantQuota::withTenantLock()` (one transaction, PESSIMISTIC_WRITE lock on the tenant row, quota counted again after
  the lock).
- **Status page event (I1)**: monitors a `StatusPageMonitorsEvent` listener sets are filtered again (same tenant, not
  paused): listeners narrow the list only.
- **Monitor URL (I2)**: HTTP(S) monitors need a full `http://` / `https://` URL with a host (`form.monitor.url_invalid`,
  backup rows included).
- **Check messages (I3)**: URLs inside stored check messages and metadata are masked like the dashboard targets
  (`SecretRedactor::maskUrlsInText()`).

### Changed

- **UiKit 2.15.4**: `nowo-tech/ui-kit-bundle` constraint raised to `^2.15.4` (root and demo locks). UiKit now spaces
  Bootstrap form rows (`mb-3`), gives file inputs the `input` slot (`form-control`), sets `data-bs-theme` with
  `data-theme` and prints the back link label once with `icon_set: none`, so the workarounds of 1.11.0 are gone: the
  demo host layout no longer mirrors `data-theme` into `data-bs-theme`, and the bundle CSS spaces only the rows of its
  own fieldsets that carry no UiKit row class (other stacks than Bootstrap), not every form row.
- **URL fields** (`url` of the monitor form, `primaryBaseUrl` of Settings → General) set `default_protocol: null` on
  every Symfony version: the value is kept as typed and the field renders as `type="url"`. On Symfony 7.4 a URL typed
  without a scheme was prefixed with `http://` (and the deprecated implicit default of symfony/form 7.1 was
  triggered); Symfony 8 already behaved like this. See [UPGRADING](UPGRADING.md#to-1210).
- **Deprecation gate** (REQ-SF-005): PHPUnit fails on any deprecation, silenced `trigger_deprecation()` calls
  included (`failOnDeprecation`, `failOnPhpunitDeprecation`, `ignoreSuppressionOfDeprecations` in
  `phpunit.xml.dist`; symfony/phpunit-bridge does nothing on PHPUnit ≥ 10). Tests of the deprecated 1.x keys assert
  their deprecations; the two Twig deprecations raised inside UiKit's `PageContractTestCase` are ignored for that one
  test ([#123](https://github.com/nowo-tech/UptimeMonitorBundle/issues/123)). `phpunit/phpunit` dev constraint
  `^11.5`.

### Fixed

- Spec Kit `code-inventory.md` lists the 1.12.0 table dashboard template and SCSS partial (REQ-SPECKIT-001); README
  coverage figures refreshed for 1.12.0 (4745/4745 lines, REQ-TEST-007).
- `dashboard/_table_view.html.twig` uses the `include()` function (Twig-CS-Fixer `make twig-lint` was failing).

## [1.12.0] - 2026-10-27

Host embedding: page actions by access, per-tenant limits, a table dashboard, a paginated check log and extension
events, so a host shows the bundle pages in its own navigation without copying templates. See
[UPGRADING](UPGRADING.md#to-1120).

### Added

- **Page actions follow the access checker** (`Ui\UptimeActions`): the dashboard's Settings / New monitor and a
  monitor's Edit only for users allowed to use them; a monitor page also offers **Pause / Resume** (back to the page)
  and **Delete** behind the UiKit confirm. `web_ui.dashboard.actions` chooses and orders the dashboard header actions.
- **Per-tenant limits** (`limits.max_monitors`, `limits.min_interval_seconds`, or a host
  `Limits\TenantLimitsInterface` as `limits.provider`): New monitor is disabled with the reason once the tenant is
  full, the form says why and refuses the monitor, and the interval field refuses checks more often than the minimum
  (groups excepted).
- **Table dashboard** (`web_ui.dashboard.view: table`): the monitors' state as counts, a UiKit responsive table
  (name, type, target with secrets masked, status — "not checked yet" until the first check —, 24 h uptime, last
  check, interval, row actions in one menu) and the latest checks newest first, paginated; the empty state offers New
  monitor. `web_ui.dashboard.header: monitors` titles the page "Monitors" for hosts that show the tenant around it.
- **Paginated check log** on the monitor page (`web_ui.per_page`, default 20) and a "not checked yet" notice in place
  of the empty history, figures and log until the first check (the page reveals them when it arrives).
- **Extension events**: `Event\UptimePageEvent` (dashboard and monitor page: header actions and host sections before
  or after the bundle content) and `Event\StatusPageMonitorsEvent` (the monitors a public status page shows; the
  overall status follows them).

### Fixed

- **Monitor form with hidden fields**: a field left out by `form.hidden_fields` (e.g. `project`) no longer breaks the
  create / edit page; the monitor page leaves out the project row then.
- **Monitor form errors**: root errors (tenant limit, expired form) are shown above the fields.

## [1.11.0] - 2026-10-27

UiKit page contract UI, 100% PHP/99% TS coverage gates, Playwright e2e + screenshots, table_prefix, clock injection, SEC-004 hardening (check limits, scan isolation, CSRF fail-closed, redaction) See [UPGRADING](UPGRADING.md#to-1110).

### Security

SEC-004 re-audit 2026-10-27 findings (M1, L1–L7 and Info items):

- **One monitor can no longer stall or exhaust the shared scan (M1)**: new `checks.max_timeout_seconds` (60),
  `checks.max_body_bytes` (1 MiB), `checks.max_redirects` (20) and `checks.max_scan_seconds` (300; 0 = no budget) caps
  (`Check\CheckLimits`); HTTP checks read the body only for a keyword and at most `max_body_bytes`; a runner that
  throws is stored as `unknown` and rescheduled, and the scan logs and skips a monitor whose execution fails. The
  monitor form refuses timeouts above the cap.
- **Unstorable check data no longer stops the scan (N1)**: check messages and metadata are scrubbed to valid, bounded
  UTF-8 (`CheckResultDto::sanitized()`, e.g. a DNS TXT record with invalid bytes); when a flush still closes the entity
  manager, `DueChecksRunner` resets it through the registry, reschedules the failing monitor with a DQL update and
  reloads the remaining monitors.
- **Redaction (N2)**: URL userinfo is masked up to the last `@` of the authority, credential-like query parameter
  values (`token`, `key`, `secret`, `sig`, …) are masked, and backup exports drop the request body.
- **Disabled admin UI (N3)**: `web_ui.enabled: false` no longer registers the admin / mutation routes, and the access
  subscriber answers 404 for those controllers if a host imports `routes.yaml` directly.
- **Fail-closed CSRF (L1, REQ-SEC-005)**: `CsrfProtectionPass` refuses to compile the container when the admin UI is
  enabled without form CSRF protection or a CSRF token manager.
- **Disabled tenants (L2)**: their monitors are no longer checked and their status page answers 404.
- **Certificate-expiry probe (L3)**: reads the certificate chain of the validated HTTP connection
  (`capture_peer_cert_chain`) instead of re-resolving the host — no DNS rebinding, proxy honoured.
- **Monitor proxies (L4)**: with `block_private_urls`, the proxy host is resolved once, validated and pinned to that IP.
- **Status page opt-in (L5)**: `status_page.default_public` (default `true`, 1.x behaviour) and a per-tenant
  *Public status page* setting (default / public / private); unknown, disabled and private tenants answer the same 404.
- **Tenant list (L6)**: a tenant-aware access checker filters `/tenants`.
- **Backups (L7)**: exports redact secrets (URL / proxy credentials, basic-auth password, custom header values);
  imports are capped (2 MB file, 1000 rows), look names up once, skip rows that fail the monitor constraints
  (`invalid` count) and show a generic error (exception class logged).
- **Info**: URL credentials (`user:pass@`) are masked in the dashboard, monitor page, alert e-mails and webhook payloads
  (`Security\SecretRedactor`); dashboard events escape status and time (`dashboard-panel.ts`); a monitor's parent group
  must belong to its tenant; `TenantProvisioner::ensure()` validates the slug; the unused *Steam API key* /
  *Chromium executable* settings were removed (dropped from the stored settings on the next save).
- **Logging (REQ-OBS-001 rule 4)**: `nowo:uptime:clear-data`, `nowo:uptime:purge-detail`, settings purge / clear
  statistics and backup export / import log start and success (tenant slug, counts) at `info` and failures at `error`
  with the exception class only.

### Added

- PHPDoc on every class and public method of `src/` (REQ-CS-001): an English summary, plus `@param` / `@return` /
  `@throws` where the native types need detail. `make validate-phpdoc` (`.scripts/complete-public-phpdoc.php`, read-only)
  fails on a missing docblock; `release-check` and the CI PHPStan job run it.
- Demo Playwright e2e (REQ-DEMO-013): `demo/symfony8/e2e` happy path (dashboard, monitor create + detail, public status page, settings) and a screenshots project; `make test-e2e` / `make demo-screenshots` (root and demo Makefiles, PNG → WebP with `sharp`). `release-check` runs `test-e2e`.
- README **Screenshots** section with `docs/images/demo/dashboard.webp` and `docs/images/demo/monitor-detail.webp`.
- Demo-only `app:uptime:demo-history` command: three extra local-probe monitors and 24 h of deterministic check history for every monitor and the group (one resolved outage, one latency spike); `reset-demo` runs it plus `nowo:uptime:rollup`.
- `web_ui` configuration (REQ-UI-003 vocabulary): `web_ui.enabled`, `web_ui.path_prefix`, `web_ui.tenant_paths`, `web_ui.layout_template`
  (null = UiKit layout), `web_ui.templates.<page>` (per-page override), `web_ui.form_themes`; `security.roles.dashboard
  | manage | settings`.
- `Ui\UptimeAreaNav`: the bundle navigation published to the UiKit area-nav registry (`uptime_monitor`,
  `uptime_monitor_settings`) for host menus.
- `docs/TEMPLATES.md` and the UiKit contract test `tests/Integration/Contract/PageContractTest.php` (every page).
- Translations for the monitor detail, tenant pages and tag delete confirmation (7 locales).
- TypeScript coverage gate (REQ-TEST-003 rule 3): Vitest tests for every dashboard module (polling, Mercure, layout
  refresh, events filter, sidebar, monitor dialog, monitor detail charts / history) — 99.08% lines, 93.63% branches;
  `vitest.config.ts` fails under 90% (lines, statements, functions, branches). `make test-ts` keeps the Vitest exit
  status (it was lost in a pipe), and CI runs a new **Frontend (Vitest, coverage gate)** job (install, coverage, build).
- Demo Playwright e2e (REQ-DEMO-013): `demo/symfony8/e2e` happy path (dashboard, monitor create + detail, public status page, settings) and a screenshots project; `make test-e2e` / `make demo-screenshots` (root and demo Makefiles, PNG → WebP with `sharp`). `release-check` runs `test-e2e`.
- README **Screenshots** section with `docs/images/demo/dashboard.webp` and `docs/images/demo/monitor-detail.webp`.
- Demo-only `app:uptime:demo-history` command: three extra local-probe monitors and 24 h of deterministic check history for every monitor and the group (one resolved outage, one latency spike); `reset-demo` runs it plus `nowo:uptime:rollup`.
- `web_ui` configuration (REQ-UI-003 vocabulary): `web_ui.enabled`, `web_ui.path_prefix`, `web_ui.tenant_paths`, `web_ui.layout_template`
  (null = UiKit layout), `web_ui.templates.<page>` (per-page override), `web_ui.form_themes`; `security.roles.dashboard
  | manage | settings`.
- `Ui\UptimeAreaNav`: the bundle navigation published to the UiKit area-nav registry (`uptime_monitor`,
  `uptime_monitor_settings`) for host menus.
- `docs/TEMPLATES.md` and the UiKit contract test `tests/Integration/Contract/PageContractTest.php` (every page).
- Translations for the monitor detail, tenant pages and tag delete confirmation (7 locales).

### Changed

- Demo README screenshots (REQ-DEMO-013): the full demo frame again — masthead, bundle UI and the Symfony web debug
  toolbar (light theme); `docs/images/demo/*.webp` refreshed.
- Root dependencies (lock, semver-safe): `nowo-tech/ui-kit-bundle` 2.15.3, `nowo-tech/form-kit-bundle` 2.13.3,
  `doctrine/doctrine-bundle` 2.19.2, `doctrine/inflector`, `masterminds/html5`; dev: `rector/rector` 2.8.1,
  `phpstan/phpstan` 2.3.2, `phpstan/phpstan-symfony` 2.1.1.
- Spec Kit baseline (REQ-SPECKIT-001/003): `specs/001-baseline/code-inventory.md` maps all 184 production files
  (socket connector, events, routing / tenant paths, form types, tenant provisioner, UI page contract); new
  `FR-CHECK-006`, `FR-EVENT-001`, `FR-SEC-002`, `FR-FORM-003`, `FR-UI-003/004`, `FR-ROUTE-001/002`, `FR-TENANT-001`.
- README: the demo is Symfony 8 only; translations ship 7 locales.
- **UiKit page contract (REQ-UI-003, REQ-UI-001)**: every admin page now extends a UiKit 2.15 page scaffold fed by
  UiKit view models built in the controllers — tenants (`page/list`), new tenant and monitor create / edit
  (`page/form`), dashboard (`page/dashboard`), monitor detail (`page/show`) and the eight settings screens
  (`page/settings`, one section tab per screen). The public status page is a declared unique page on the UiKit guest
  layout. Pages render inside `nowo_ui_kit.layouts.admin` / `.guest` (or `web_ui.layout_template`); markup uses
  `nowo-ui-*` classes and theme slots only (`nowo_ui_class()` / `nowo_ui_attrs()`), so `nowo_ui_kit.css_framework` and
  `nowo_ui_kit.theme` style every page. See [TEMPLATES.md](TEMPLATES.md).
- **Monitor dialog** is a native `<dialog>` (UiKit `dialog` partial) opened by `uptime-dashboard.js` /
  `uptime-monitor-detail.js` without Bootstrap JS; its openers are links to the form page (works without JavaScript).
- **Destructive actions** (Clear all statistics, delete tag) use the UiKit confirm dialog (`View\Action` +
  `View\Confirm`, POST + CSRF-only Form Types); the inline `onsubmit="return confirm(…)"` is gone (CSP). The monitor
  search form no longer has an inline `onsubmit` handler.
- **Bundle CSS** colours (`--uptime-*`) follow the UiKit `--nowo-ui-*` tokens first (then `--tblr-*`, then the bundle
  defaults); the per-tenant theme (Settings → Appearance) sets `data-theme` on the bundle widgets.
- **FormKit profile** seeded by the bundle (`nowo_form_kit.profiles.uptime_monitor`, when the host defines none): no
  Bootstrap classes, `convention_requires_translation: true` (no raw `*.help` / `*.placeholder` keys); the bundle
  forms use the UiKit form theme (`web_ui.form_themes`). Requires `nowo-tech/form-kit-bundle` ^2.10.
- Requires `nowo-tech/ui-kit-bundle` ^2.15.1.
- **Injected clock (REQ-DI-001)**: services, check runners, the webhook channel and the rollup command read the time
  from `Symfony\Component\Clock\ClockInterface` (the framework `clock` service; `NativeClock` when constructed by
  hand) instead of `new DateTimeImmutable()` / `time()`. `symfony/clock` is now a direct requirement.
  `DueChecksRunner::runDueChecks()` takes `?DateTimeImmutable $now = null` (defaults to the clock).
  `CheckResult` and `Incident` accept an optional timestamp as last constructor argument (default: now).
  Check latency keeps using `hrtime()` (a monotonic duration, not wall-clock time).
- **Network seams for checks**: TCP, SSL and the HTTPS certificate-expiry check open sockets through
  `Check\Network\SocketConnectorInterface` (default `StreamSocketConnector`); `MonitorUrlSsrfGuard` takes optional
  A/AAAA lookup closures; `PingCheckRunner` takes an optional command executor and OS family. Defaults are unchanged.
- **Coverage gate (REQ-TEST-003)**: PHPUnit measures all of `src/` (no exclusions; controllers, Twig extension and
  `Ui` included); `make release-check` and CI run `test-coverage-100`. Test metadata uses `#[CoversClass]`
  attributes. Repository, schema sync, dashboard read-model and command tests run against a real Doctrine ORM schema (`db` group: SQLite in memory,
  MySQL / PostgreSQL with `make test-with-db`); network checks are tested offline (MockHttpClient, fake
  connector/DNS, loopback TLS fixture).

### Deprecated

- `templates.layout` / `templates.layout_template` (a 1.x layout rendering `uptime_content` is wrapped by
  `@NowoUptimeMonitorBundle/_legacy_layout.html.twig`, also for an application override of the former
  `layout.html.twig`), `ui.framework` (only seeds `nowo_ui_kit.css_framework`), `ui.tabler.*`, `ui.bootstrap.*`,
  `ui.tailwind.*` (no effect), `dashboard.enabled`, `dashboard.path`, `dashboard.tenant_paths`, `security.dashboard_roles`,
  `security.manage_roles`, `security.settings_roles`. Removed in 2.0.
- The per-tenant "UI framework" setting no longer changes the markup (pages follow `nowo_ui_kit.css_framework`).

### Removed

- Template contract: `layout.html.twig` (CDN Tabler / Bootstrap / Tailwind layout), `_form_theme.html.twig`,
  `_monitor_actions.html.twig`, `settings/_layout.html.twig`, `settings/_nav.html.twig`, the Bootstrap modal markup of
  `monitor/_monitor_edit_modal.html.twig`, the `uptime_content` / `settings_body` / `title` / `stylesheets` /
  `javascripts` page blocks (now the UiKit canonical and data blocks), and the `uptime-ui-bootstrap.css` /
  `uptime-ui-tailwind.css` assets. See [UPGRADING.md](UPGRADING.md#to-1241).

### Fixed

- `make validate-phpdoc` (REQ-CS-001) missed methods named after a reserved word (`function new()` tokenizes as
  `T_NEW`): any token after `function` is now the method name. `MonitorController::new()` and
  `TenantController::new()` got their PHPDoc.
- Demo: `checks.block_private_urls: false` in the demo config so the local probe monitors (`http://php/demo/uptime/*` over the Compose network) are not blocked by the SSRF guard and report Down.
- **SSL check**: a peer certificate that cannot be parsed now reports "Could not parse certificate" directly (the
  intermediate PEM export step and its unreachable error are gone).

## [1.10.0] - 2026-10-27

### Added

- `dashboard.tenant_paths`: more URL prefixes for the tenant pages, chosen by tenant slug prefix (e.g. personal tenants
  `user-…` under `/uptime/{tenantSlug}` next to project tenants under `/projects/{tenantSlug}/uptime`). Each entry copies
  the tenant routes as `<name_prefix><route>` (`slug_requirement` limits the slug); `Routing\TenantPathUrlGenerator`
  (a `router` decorator) sends links of a matching slug to the copy, so templates keep generating `nowo_uptime_*`, and
  `Routing\TenantPaths::bundleRoute()` names the bundle route a copy stands for.
- `form.hidden_fields`: `MonitorFormType` fields left out of the form (e.g. `project`, `resendNotificationAfterDown`);
  a monitor keeps their stored values.

- `nowo_uptime_monitor.doctrine.table_prefix` (REQ-ORM-002): prepended to every bundle table, index and unique
  constraint by `Doctrine\TablePrefixListener` (`loadClassMetadata`, bundle entities only). Default `''` keeps the
  `uptime_*` names; `nowo:uptime:sync-schema` honours it.
- `notifications.http_timeout` (default 10 s): webhook / Slack delivery timeout and total deadline (`max_duration`).
- `make test-with-db` / `make test-coverage-with-db` run the suite against the MySQL and PostgreSQL services of the root
  `docker-compose.yml` (REQ-TEST-005); the root image ships `pdo_mysql` / `pdo_pgsql`.
- CI: `Demo smoke (HTTP 200)` job on every push / pull request; `demo-smoke.yml` now runs nightly (REQ-TEST-011).
- Docs: timeout hierarchy (CONFIGURATION, DEMO-FRANKENPHP), Messenger retry / failure-transport policy (SCHEDULING),
  logging policy and AI security audit item (SECURITY).

### Changed

- A monitor needs a name: a blank one is refused with `form.monitor.name_required` (`NowoUptimeMonitorBundle` domain)
  instead of being saved without one.
- The tenant slug constraint message is translated from the `NowoUptimeMonitorBundle` domain; the
  `validators.<locale>.yaml` catalogues were removed (REQ-I18N-003).
- `make validate-translations` lints the YAML, rejects non-`NowoUptimeMonitorBundle` catalogues and checks key parity
  across the 7 locales (REQ-MAKE-004); `release-check` runs it. `make help` lists the canonical blocks (REQ-MAKE-001).
- Webhook / Slack failures (transport error or non-2xx status) raise `NotificationDeliveryException` with a redacted
  message (endpoint origin only); `NotificationService` logs sends at `debug` / `info` and failures at `error` without
  raw exception messages (REQ-OBS-001). `RunDueChecksMessageHandler` logs the scan result and rethrows failures for
  the Messenger retry strategy (REQ-MSG-001).
- Linux ping checks add a hard `-w` deadline next to `-W` (REQ-RUNTIME-001).

### Fixed

- Demo: `FRANKENPHP_MODE=classic` no longer fails to boot (`hot_reload` without a Mercure hub), and dashboard live
  updates work in worker mode: both Caddyfiles use FrankenPHP's built-in hub (the separate `mercure` container was
  removed), with explicit PHP / Caddy / `max_wait_time` deadlines. The Flex leftover `compose.override.yaml` that
  published ports `5432` / `80` was removed (REQ-DEMO-006); the `dns:` block carries its explanatory comment
  (REQ-DEMO-009). `make up` rebuilds the (cached) image.

## [1.9.4] - 2026-10-26

### Fixed

- **Host forms re-styled by `uptime-dashboard.css`**: its unscoped `form label`, `form input`, `form select` and
  `form button[type=submit]` rules (1.5rem side margins, 480px inputs) applied to every form of a page that loads the
  stylesheet — host pages and embedded hosts included (inputs pushed out of their rows). They now apply to the
  bundle's own pages only (`.uptime-app` without `.uptime-app--embedded`), with the same specificity.

## [1.9.3] - 2026-10-26

### Fixed

- **Tag colour left empty** answered HTTP 500 (`Expected argument of type "string", "null" given at property path
  "color"`): the colour field submits `''` when empty, like the text fields since 1.9.2.

## [1.9.2] - 2026-10-26

### Fixed

- **Saving a monitor with an optional text field left empty** (project label, description, URL, body, password, …)
  answered HTTP 500 (`Expected argument of type "string", "null" given`): the bundle's text, textarea, URL and password
  fields now submit `''` when empty (`empty_data`). The form types no longer re-import `FormOptionsTrait`, which hid
  the shared field helpers of `AbstractUptimeFormType`.
- **Monitor type options** are the type names (`http`, `https`, `tcp`, …) instead of indexes, so the form's
  per-type field toggle shows the right sections.

## [1.9.1] - 2026-10-26

Hosts that show the bundle inside their own pages. See [UPGRADING](UPGRADING.md#to-191).

### Added

- **Tenant inside the host URLs**: route import `type: nowo_uptime_monitor` (`UptimeMonitorRouteLoader`). When
  `dashboard.path` holds `{tenantSlug}` (e.g. `/projects/{tenantSlug}/uptime`), the tenant pages live under it
  (`/projects/{tenantSlug}/uptime/monitors/new`) and the tenant-less pages (tenant list, new tenant) are left out.
  Without the placeholder the routes are those of `routes.yaml`.

### Fixed

- **Embedded mode**: `.uptime-app--embedded` also follows `data-theme="light|dark"` on an ancestor (UiKit / Tailwind
  hosts), not only `data-bs-theme`, and its rules now win over the framework stylesheet (`uptime-ui-tailwind.css`
  painted the dashboard dark in a light host).
- **Monitor tree**: "No monitors yet." showed its raw key (`_sidebar_tree.html.twig` had no translation domain).

## [1.9.0] - 2026-10-26

Multi-tenant hosts that own their tenants (e.g. one tenant per project of the host). See [UPGRADING](UPGRADING.md#to-190).

### Added

- **Per-tenant access**: `TenantAwareUptimeMonitorAccessCheckerInterface` (`canAccessTenant`,
  `canManageTenantMonitors`, `canManageTenantSettings` with the `{tenantSlug}` of the URL). When the configured access
  checker implements it, the access subscriber decides every request that names a tenant for that tenant; requests
  without one (tenant index, tenant creation) keep the global methods.
- **Status events**: `MonitorWentDownEvent` (monitor, incident, message) when an incident opens and
  `MonitorRecoveredEvent` (monitor, incident) when it resolves, dispatched before the check's flush — a host can open
  and close its own records (issues, tickets) in the same unit of work. The built-in notifications are independent
  (`notifications.enabled`, off by default).
- **`TenantProvisioner`**: `ensure(slug, name)` (create once, keep an existing tenant) and `setEnabled(slug, bool)` for
  hosts that create tenants themselves (with `tenants.list_enabled: false`).

## [1.8.0] - 2026-10-26

Forms in the bundle views are Symfony Form Types rendered with form_start / child loop / form_end, no raw form controls (REQ-TWIG-005). See [UPGRADING](UPGRADING.md#to-180).

### Changed

- Bundle views render every form through Symfony Form Types (REQ-TWIG-005): `settings/history.html.twig` (purge / clear statistics → `CsrfActionFormType`), `settings/tags.html.twig` (per-tag delete → `CsrfActionFormType`), `settings/backup.html.twig` (JSON import → `BackupImportFormType` with `FileType`) and the dashboard sidebar filter (`MonitorSearchFormType`, client-side only). Posted field names and CSRF token ids are unchanged; the settings controller validates the purge, clear, delete-tag and import POSTs through the Form (CSRF listener) instead of `isCsrfTokenValid()`. Template overrides of these views must render the new form variables (see UPGRADING).

### Added

- `make check-no-raw-html-form` (REQ-TWIG-005) fails on raw `<form>` / `<input>` / `<textarea>` / `<select>` in bundle and demo Twig; it runs in `release-check`.

[1.8.0]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.8.0

## [1.7.4] - 2026-10-25

Reproducible JS bundle: the build stamp is a hash of the sources instead of the build time. See [UPGRADING](UPGRADING.md#to-174).

### Changed

- **Assets:** reproducible bundle build. `__UPTIME_ASSETS_BUILD_TIME__` now holds a build id (a hash of the TypeScript/CSS sources and `pnpm-lock.yaml`) instead of the build time, so rebuilding unchanged sources (`make assets`, `make release-check`) no longer rewrites the committed JS; the console line reads `script loaded, build: <id>`.
- Assets: the stale `monitor-form-modal-B1ME1kKz.js` chunk is replaced by the rebuilt one.
- Developer tooling: `make release-check` runs the full REQ-MAKE-002 chain in order (`ensure-up` first, then `check-no-cursor-coauthor`, `check-open-prs`, `check-twig-extra`, `composer-sync`, `cs-fix`, `cs-check`, `rector-dry`, `phpstan`, `igor`, `test-coverage-90`, demo release-check, `test-ts`); `check-open-prs` also fails on conflicted pull requests (REQ-REL-003). `check-no-raw-html-form` (REQ-TWIG-005) is wired once the remaining raw form markup is migrated.

[1.7.4]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.7.4

## [1.7.3] - 2026-10-24

Bundle views render form bodies through the child loop (REQ-TWIG-003). See [UPGRADING](UPGRADING.md#to-173).

### Changed

- Views: `settings/general.html.twig`, `monitor/_monitor_form_fields.html.twig` and `tenant/form.html.twig` render
  their form body through the child loop (`{% for child in form %}` + `not child.rendered` + `form_row(child)`),
  per REQ-TWIG-003. The grouped settings sections and the per-type monitor fieldsets keep their explicit layout
  (rule 3) and a final loop renders any remaining child (e.g. fields added to the FormType or the CSRF token), so
  `general.html.twig` no longer closes the form with `render_rest: false`. Demo: the `otp_demo/show.html.twig`
  template uses the same loop.

[1.7.3]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.7.3

## [1.7.2] - 2026-10-20

Dependency refresh (bundle and demos), php-cs-fixer ParallelConfig(2). See [UPGRADING](UPGRADING.md#to-172).

### Changed

- Dependencies refreshed (Composer and pnpm/npm lock files of the bundle and its demos, campaign 2026-10-19); shipped assets rebuilt.
- `.php-cs-fixer.dist.php`: `new ParallelConfig(2)` (REQ-CS-001).
- Documentation: wave-1 REQ compliance — README Symfony badge label (7.4 | 8.0 | 8.1+), GitHub stars image and documentation list order, canonical issue templates (bug report no longer references another repository), CONTRIBUTING clone URL `UptimeMonitorBundle` and Cursor Agent settings (REQ-IDE-006), tables of contents, SPEC-DRIVEN-DEVELOPMENT Engram relationship, demo README links the FrankenPHP guide, commented demo `.env.example` (MySQL DSN), demo compose project name `uptime-monitor-bundle-demo-symfony-8`, Spec Kit inventory refresh (180/180).

[1.7.2]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.7.2

## [1.7.1] - 2026-10-18

Allows nowo-tech/ui-kit-bundle 2.x (^1.4 || ^2.2) so hosts can move to UiKit 2.2. See [UPGRADING](UPGRADING.md#to-171).

### Changed

- Allows nowo-tech/ui-kit-bundle 2.x (`^1.4 || ^2.2`); the dev lock and the demo lock use 2.2.0. Templates are unchanged (compatibility release).

[1.7.1]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.7.1

## [1.7.0] - 2026-10-14

### Changed

- **Retention purge in keyset batches:** `nowo:uptime:purge-detail`, **Settings → Monitor history → Purge** and the scheduled purge no longer run one unbounded `DELETE` over `uptime_check_result`. Expired rows are removed in batches (`SELECT id … AND id > :afterId ORDER BY id` with the platform limit, then `DELETE … WHERE id IN (…)`), each a short autocommit statement, so large check-detail tables are not locked and the binlog is not flooded. Same rows deleted, same counts and command output.
- `nowo:uptime:clear-data` deletes check results, aggregates and incidents with the same batches.
- Maintenance: applied pending Rector rewrites (null-coalescing assignment, arrow-function return type, non-static local call, early return) in `RollupCommand`, `CheckResultRepository`, `AggregateChartService`, `SummaryPayloadBuilder` and two tests; no behaviour change.

### Added

- `retention.purge_batch_size` (default `1000`, min `1`): rows per batch for the detail purge and clear-data.

[1.7.0]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.7.0

## [1.6.1] - 2026-10-13

### Security

- **SSRF / DNS:** DNS monitors now honour `checks.block_private_urls` (default `true`), like HTTP/TCP/SSL/ping. Private IP literals, `localhost`/`*.localhost` and metadata hostnames are rejected before the lookup, and an answer with a private/local A/AAAA address or a blocked CNAME/MX target is reported **Down** (`… (blocked)`) without storing or showing the resolved records. Previously any user able to create monitors could map internal (split-horizon) resolution and DNS-rebinding names through the dashboard.

[1.6.1]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.6.1

## [1.6.0] - 2026-10-13

### Fixed

- Ping checks report **Down** (`Could not resolve host …`) when DNS returns no addresses and private-URL blocking is on, like TCP/SSL. They no longer fall back to pinging the hostname, which re-resolved it after the SSRF check (DNS rebinding).
- `prepend()` no longer prepends `framework.translator` (`paths`, `fallbacks: [en]`): it overrode the host's fallback order and enabled the translator when the host had not configured it. The bundle catalogue is auto-discovered (same change as UiKit 1.14).

[1.6.0]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.6.0

## [1.5.0] - 2026-10-13

### Fixed

- `prepend()` no longer forces `framework.default_locale: en` and `framework.enabled_locales` on the host (they merged into the application's locale setup). Asset package, translator path and `en` fallback are still prepended.
- Root `enabled` option is now honoured: `false` pauses monitoring (scheduler provides no schedule; `DueChecksRunner` — used by `nowo:uptime:run-due-checks` and `RunDueChecksMessage` — executes nothing). UI and data stay available.

### Deprecated

- Never-read options now trigger a deprecation when set (removal in the next major): `environments`, `table_prefix` (tables are always `uptime_*`), `aggregates.keep_forever` (aggregates are always kept), `multi_tenant.enabled`, `multi_tenant.header` (tenant comes from the URL), `dashboard.prefix` (use `dashboard.path`), `dashboard.roles` (use `security.dashboard_roles`). `docs/CONFIGURATION.md` documents the replacements.

### Changed

- CI: drop the Symfony 7.0 matrix cell (composer requires `^7.4`); the coverage step / job run on Symfony 7.4. Dev constraints `symfony/browser-kit`, `dom-crawler`, `mailer` aligned from `^6.3 || ^7.0 || ^8.0` to `^7.4 || ^8.0`.
- Dev: `vitest` and `@vitest/coverage-v8` `^2.1.9` → `^4.1.11` (pnpm lock regenerated; config unchanged, shipped assets untouched). Vitest 4's AST-based V8 remapping counts differently: the reported TS summary moved from 16.98% to 6.31% (min metric) with the same 9 tests; no TS threshold is configured.

[1.5.0]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.5.0

## [1.4.0] - 2026-10-13

### Security

- **Access control:** creating tenants (`TenantController::new`, GET form and POST) now requires `canManageSettings` (`security.settings_roles`) instead of dashboard access; any other unsafe-method (POST/PUT/PATCH/DELETE) request to an unmapped protected action fails closed to `canManageSettings`.
- **SSRF:** `MonitorUrlSsrfGuard` now blocks `IpUtils::PRIVATE_SUBNETS` plus multicast/broadcast/IETF ranges (adds `0.0.0.0/8`, `100.64.0.0/10`, `fc00::/7`, IPv4-mapped IPv6 such as `::ffff:127.0.0.1`, `::`, `*.localhost`, decimal IPv4 forms) and checks every A/AAAA record.
- **SSRF:** with `checks.block_private_urls: true`, HTTP checks use `NoPrivateNetworkHttpClient` (each redirect hop and the connected IP are re-validated, defeating redirect and DNS-rebinding bypasses) and reject a per-monitor `proxy` on a private network.
- **SSRF:** TCP and SSL checks now honour `checks.block_private_urls`; TCP/SSL/ping connect to the validated, pinned address (SSL keeps SNI/name verification via `peer_name`).
- **Ping:** hosts starting with `-` are rejected (`Invalid ping host`) to prevent option injection into the `ping` binary.

[1.4.0]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.4.0

## [1.3.11] - 2026-10-13

### Changed

- Development: `composer.json` pins `config.platform.php` to 8.2.0 so the committed lock stays installable on the minimum PHP; CI overrides the platform per matrix cell.
- Repository: `.twig-cs-fixer.cache` is now git-ignored.

### Dependencies

- `symfony/mercure` 0.8.0 → 0.9.0 (require-dev constraint + development lock; #97).
- `@types/node` 26.6.4 → 26.6.5 (frontend tooling; #98).
- `nowo-tech/ui-kit-bundle` 1.9.2 → 1.11.0 (development lock; #99).
- `nowo-tech/form-kit-bundle` 2.6.1 → 2.7.1 (development lock; #100).
- `doctrine/orm` 3.7.4 → 3.7.5 (development lock; #101).
- `happy-dom` 20.14.5 → 20.14.6 (frontend tooling; #102).
- `vite` 8.3.2 → 8.3.4 (frontend tooling; #103).

[1.3.11]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.3.11

## [1.3.10] - 2026-10-09

### Changed

- **Doctrine ORM SortDirection:** replace string `'ASC'`/`'DESC'` in `#[ORM\OrderBy]` and QueryBuilder `orderBy`/`addOrderBy` with `SortDirection::Ascending`/`Descending` (doctrine/orm deprecation, https://github.com/doctrine/orm/issues/11313); require `doctrine/orm` `^3.7` where applicable.

### Fixed

- **Assets:** the published bundle now ships `assets/monitor-form-modal-CDzwPBdm.js`, the chunk that `uptime-dashboard.js` / `uptime-monitor-detail.js` import for the monitor form modal (it was missing from the 2026-10-06 rebuild). Unreferenced hashed chunks from older builds were removed.
- **Dashboard:** dropped an always-true Mercure topic `!== null` check (PHPStan 2.3); behaviour unchanged.

### Dependencies

- Dependabot: `doctrine/orm` 3.7.2, `doctrine/dbal` 4.5.0, `nowo-tech/form-kit-bundle` 2.5.3, `nowo-tech/ui-kit-bundle` 1.8.5, `igor-php/igor-php` `^0.10.0` (dev), `friendsofphp/php-cs-fixer` 3.95.27, phpstan group, `nowo-tech/phpstan-frankenphp` 1.2.1; JS dev tooling `vite` 8.3.2, `sass` 1.105.1, `happy-dom` 20.14.5, `@types/node` 26.6.4 (assets rebuilt).
- Composer refresh: `nowo-tech/form-kit-bundle` 2.6.1, `nowo-tech/ui-kit-bundle` 1.9.2, `doctrine/orm` 3.7.4, Symfony 7.4.20 components (lockfile); dev tooling `phpstan/phpstan` 2.3.1, `rector/rector` 2.7.0.
- Demo: Symfony 8.1.8, `doctrine/orm` 3.7.4, `doctrine/dbal` 4.5.0, `twig/twig` 3.30.0; regenerated `config/reference.php`.

[1.3.10]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.3.10

## [1.3.9] - 2026-09-27

### Added

- **REQ-CS-008:** `igor-php/igor-php` (require-dev only), root `igor.json`, Composer/`Makefile` `igor` target, and `release-check` wiring for FrankenPHP worker-state audit.

### Changed

- **Worker safety (Igor):** justified `// @igor-ignore` annotations and/or `ResetInterface` / request-scoped fixes so `make igor` passes on package `src/`.

### Fixed

- **FrankenPHP worker mode (no kernel reset):** the `uptime_theme` / `uptime_ui_framework` Twig globals no longer depend on the current tenant (Twig caches globals for the whole worker). New Twig functions `uptime_theme()` and `uptime_ui_framework()` resolve the tenant values per request (memoized per `Request`, `UptimeUiExtension` implements `ResetInterface`); bundle templates use them.
- **FrankenPHP worker mode:** new `ClosedEntityManagerSubscriber` resets a closed Doctrine manager before bundle routes run, and `MonitorBackupService::import()` resets a closed manager when the flush fails (new optional `ManagerRegistry` argument), so a failed flush no longer breaks later requests of the same worker.
- Fixed PHPStan findings (0 errors at level 8).

[1.3.9]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.3.9

## [1.3.8] - 2026-09-07

### Fixed

- **Schema sync:** treat MySQL `duplicate foreign key` errors as already-applied so idempotent schema sync does not fail when constraints already exist.

### Changed

- **Deps (dev):** phpstan / rector / twig-cs-fixer / php-cs-fixer and frontend tooling bumps.
- **Demos/CI:** stabilize demo-smoke MySQL boot and PDO setup.

### Notes

- **No API or configuration changes** for integrators.

[1.3.8]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.3.8

## [1.3.7] - 2026-08-24

### Changed

- **Demos:** MySQL env policy in FrankenPHP stack (REQ-DEMO-011).
- **QA:** add `phpstan-frankenphp` extension (REQ-CS-005).
- **Docs:** PHP-FIG PSR evaluation (REQ-CS-007).
- **Style:** PHP CS Fixer alignment.

### Notes

- **No API or configuration changes** for integrators unless noted above.

[1.3.7]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.3.7

## [1.3.6] - 2026-08-20

### Tests

- **SSRF regression:** expand `MonitorUrlSsrfGuard` coverage (RFC1918, metadata, IPv6, empty host) and assert HTTP/Ping runners block private targets when `block_private_urls` is enabled (and allow when disabled).

## [1.3.5] - 2026-08-19

### Security

- **Flex recipe:** ship `security_nowo_uptime_monitor.yaml` access rules (REQ-SEC-004). Prefer **`^1.3.5`** over `v1.3.4`.

## [1.3.4] - 2026-08-19

### Security

- **Flex recipe:** `security.access_control` for uptime monitor routes (REQ-SEC-004).

[1.3.4]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.3.4

## [1.3.3] - 2026-08-19

### Security

- **CI:** run `composer audit --locked` after dependency install (REQ-SEC / P3).

[1.3.3]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.3.3

## [1.3.2] - 2026-08-19

### Security

- **Flex recipe `when@prod`:** enforce `checks.block_private_urls: true` to mitigate SSRF in uptime checks.

[1.3.2]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.3.2

## [1.3.1] - 2026-08-18

### Changed

- **Demos:** pin `nowo-tech/hot-reload-bundle` to `^1.4` with FrankenPHP Mercure/`hot_reload` (`dev`/`test` only).
- **Demos:** Symfony 8 only; Symfony 6/7 demo apps removed.

[1.3.1]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.3.1

## [1.3.0] - 2026-08-04

### Changed

- **FormKitBundle:** depend on [`nowo-tech/form-kit-bundle`](https://github.com/nowo-tech/FormKitBundle) ^2.0. Admin form types use `FormOptionsTrait` + profile `uptime_monitor` (`#[FormKitConfig]`). Extension prepends that profile when missing; form types are tagged `form.type` so `FormOptionsMerger` is injected.

### Added
- **REQ-TWIG-004:** require `twig/extra-bundle` + `twig/string-extra`; `make check-twig-extra` in `release-check`; demos register `TwigExtraBundle`.
- **Twig-CS-Fixer:** `vincentlanglet/twig-cs-fixer`, `.twig-cs-fixer.php`, `composer twig:lint` / `twig:fix`.

### Changed

- **REQ-UI-001-kit:** Twig screens import `@NowoUiKitBundle/macros/ui.html.twig` instead of a local `_ui_macros.html.twig` (deleted). Domain monitor open/edit actions live in `_monitor_actions.html.twig`. Requires `nowo-tech/ui-kit-bundle` `^1.4`. Extension seeds `nowo_ui_kit.css_framework` from `ui.framework` when the host has not configured UiKit.

[1.3.0]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.3.0

## [1.2.0] - 2026-08-03

### Added

- **REQ-UI-002:** canonical `security.access_roles` (default `[ROLE_ADMIN]`), `security.access_checker`, `security.allow_unauthenticated` (default `false`), and `AllowAllUptimeMonitorAccessChecker`.
- Compile-time SecurityBundle guard when the dashboard is enabled and `allow_unauthenticated` is `false`.
- `UptimeMonitorAccessSubscriber` enforces `UptimeMonitorAccessCheckerInterface` on admin/manage/API controllers (public status page remains ungated).
- Demos set `allow_unauthenticated: true` (never copy to production).

### Changed

- `ConfigurableUptimeMonitorAccessChecker` applies the general `access_roles` gate before area `dashboard_roles` / `manage_roles` / `settings_roles`.
- Docs: CONFIGURATION / SECURITY / recipe; demo MERCURE.md translated to English.
- Demo `release-verify`: run `sync-schema` + `reset-demo` before HTTP smoke (avoids 500 on empty DB).
- Vitest: add `text-summary` reporter and `coverage-ts` output dir (TS coverage parse + avoid PHP `coverage/` lock).
- Dev deps (Dependabot): php-cs-fixer 3.95.18, rector 2.5.9, phpstan group, vite 8.2.0, `@types/node`, `actions/stale` v11, `phpstan-frankenphp` 1.0.2, symfony/phpunit-bridge.

### Compatibility

- PHP `>=8.2 <8.6`; Symfony `^7.4 || ^8.0`.
- Dashboard with default security settings requires **SecurityBundle** (or set `allow_unauthenticated: true` for trusted local demos).

## [1.1.1] - 2026-07-30

### Fixed

- **Security (REQ-SEC-005):** settings backup import POST now validates CSRF (`backup-import`), matching purge-history / clear-stats.
- **Demo / FrankenPHP** — entrypoint waits for `vendor/autoload_runtime.php` before starting worker mode so `make demo-smoke` / `make up` work on a clean CI checkout (workers no longer exit before Composer).

## [1.1.0] - 2026-07-30

### Added

- **REQ-UI-001 naming aliases (BC):** `templates.layout_template` ≡ `templates.layout`; `ui.css_framework` ≡ `ui.framework`. Twig global alias **`nowo_uptime_layout_template`** (same value as `uptime_layout`).
- Unit coverage for **`TwigPathsPass`** (addPath / prependPath override directory).

### Changed

- Admin pages (`dashboard`, `monitor/form`, `monitor/show`) stack CSS/JS with **`{{ parent() }}`** so host layouts keep their assets when `templates.layout` points at the project (REQ-UI-001).
- Default **`layout.html.twig`**: stylesheets / javascripts live inside blocks so `parent()` stacking works.

### Documentation

- **[USAGE](USAGE.md):** Overriding templates (REQ-TWIG-001) — freeze rule, procedure, correct `NowoUptimeMonitorBundle` override path, layout / CSS stack table.
- **[CONFIGURATION](CONFIGURATION.md):** document layout / `css_framework` aliases and `nowo_uptime_layout_template`.
- **[UPGRADING](UPGRADING.md)** section **Upgrading to 1.1.0**.

## [1.0.11] - 2026-07-29

### Added

- FrankenPHP Friendly banner + canonical README sentence (REQ-DOCS-017).
- Root **`make demo-smoke`** + `.github/workflows/demo-smoke.yml` (REQ-TEST-011).
- `.scripts/check-open-prs.sh` in `release-check` (REQ-REL-003 / MAKE-002).
- Composer keywords `php`, `frankenphp` (REQ-PKG-004).
- README badges: GitHub stars + Coverage (REQ-DOCS-004).
- Ping checks honor `MonitorUrlSsrfGuard` / `block_private_urls` (SSRF harden).

### Changed

- **UI-002**: default `security.dashboard_roles` / `manage_roles` / `settings_roles` and `dashboard.roles` → `ROLE_ADMIN` (demos override to `[]` with firewall off).
- **CS-006**: `ignoreErrors: []`; removed `phpstan-baseline.neon`.
- PHPUnit / CI: `SYMFONY_DEPRECATIONS_HELPER=max[direct]=0` (REQ-SF-005).
- Demo Dockerfiles: FrankenPHP **php8.5** (REQ-DEMO-010).
- README Documentation order; `GITHUB_CI` under Additional (REQ-DOCS-002).
- `validate-translations` paths → `NowoUptimeMonitorBundle.*.yaml`.
- Demo Makefiles: absolute `DOCKER_BIN` (REQ-MAKE-010).
- Demos: `dashboard.sync: polling` by default so localhost smoke avoids Mercure cookie domain errors (Mercure still documented).

### Removed

- Stale PHPStan baseline file.

## [1.0.10] - 2026-07-22

### Changed

- Apply PHP CS Fixer `fully_qualified_strict_types.import_symbols` across `src/` and `tests/` (follow-up to 1.0.9 config change; clears stale-cache gap).
- Demo `symfony7`/`symfony8`: `config/bundles.php` import style aligned with CS Fixer; `composer.lock` synced (`doctrine/dbal` 4.4.4, `twig-inspector-bundle` v1.0.37, path bundle ref).
- Dev: `doctrine/dbal` 4.4.4, `doctrine/doctrine-bundle` 2.18.4 (`composer.lock`).

## [1.0.9] - 2026-07-22

### Added

- Demo `symfony7`/`symfony8`: `FRANKENPHP_MODE` (`classic`|`worker`, default `worker`) via `.env` / Compose and shared `docker/entrypoint.sh` (REQ-DEMO-010). Documented in [`DEMO-FRANKENPHP.md`](DEMO-FRANKENPHP.md).

### Changed

- Demo `symfony7`/`symfony8`: `composer.lock` synced (`nowo-tech/twig-inspector-bundle` v1.0.35).
- Frontend dev toolchain (Dependabot): Vite 8.1.5, happy-dom 20.11.0.
- `.php-cs-fixer.dist.php`: `fully_qualified_strict_types.import_symbols` enabled.

### Fixed

- Demo entrypoints: `git safe.directory` for `/var/uptime-monitor-bundle` (was a leftover `/var/otp-input-bundle` path).

## [1.0.8] - 2026-07-16

### Added

- Contributor Covenant [`CODE_OF_CONDUCT.md`](../CODE_OF_CONDUCT.md); linked from README and [CONTRIBUTING](CONTRIBUTING.md).
- [`docs/GITHUB_CI.md`](GITHUB_CI.md): REQ-GIT-001 (no Cursor co-author trailers) — CI job, hooks, and maintainer scripts.
- `.scripts/check-no-cursor-coauthor.sh`, `.scripts/strip-cursor-coauthor-from-history.sh`, `.githooks/commit-msg`, `.cursor/rules/01-git-commits.mdc`.
- Translation keys for public status page and form cancel/loading across `de`, `fr`, `it`, `nl`, `pt` catalogues (new keys fall back to English where not yet localized).
- Unit test: `UptimeMonitorBundle::build()` registers Twig paths compiler pass.

### Changed

- CI: `git-hygiene` job; Dependabot bumps `actions/checkout` v7, `actions/github-script` v9; `@types/node` 26.1.1.
- Dev: `friendsofphp/php-cs-fixer` 3.95.15, `rector/rector` 2.5.7 (`composer.lock`).
- `make release-check` runs `check-no-cursor-coauthor`; `make setup-hooks` installs `commit-msg`.
- PHPUnit Clover gate: exclude Controllers, Forms, Repositories, Commands, Check runners, Services, Entities, and thin wiring from aggregate coverage (VaultBundle policy); covered by integration/E2E.
- [RELEASE](RELEASE.md): re-run `check-no-cursor-coauthor` after the release commit, before push.
- `.php-cs-fixer.dist.php`: exclude demo `config/reference.php` so CS Fixer does not fight the Symfony generator.

## [1.0.7] - 2026-07-13

### Fixed

- Demo `symfony7`/`symfony8`: `config/reference.php` aligned with Symfony generator output (omit `declare(strict_types=1);`) so PHP CS Fixer CI no longer rewrites auto-generated demo config on every run.

## [1.0.6] - 2026-07-13

### Changed

- `.gitignore`: ignore `.cursor/sandbox.json` (machine-specific Cursor sandbox; REQ-IDE-005).
- Dev: `friendsofphp/php-cs-fixer` 3.95.13, `rector/rector` 2.5.6 (`composer.lock`).
- Demo `symfony7` and `symfony8`: `composer.lock` synced after `make update-deps` (path bundle ref to v1.0.5).
- Demo `symfony7`/`symfony8`: `config/reference.php` — restore `declare(strict_types=1);` (PHP CS Fixer CI).

## [1.0.5] - 2026-07-08

### Changed

- Demo `symfony7` and `symfony8`: `composer.lock` synced after `make update-deps` (path bundle ref, `nowo-tech/twig-inspector-bundle` v1.0.34 in demo dev deps).
- Demo `symfony7`/`symfony8`: regenerated `config/reference.php` (Symfony config schema, including `nowo_uptime_monitor.checks.block_private_urls`).

## [1.0.4] - 2026-07-08

### Added

- GitHub Spec Kit integration: `.specify/`, Cursor Agent skills (`.cursor/skills/speckit-*`), and baseline specs under `specs/001-baseline/` (`spec.md`, `code-inventory.md` covering 100% of `src/`).
- [`docs/SPEC-KIT.md`](SPEC-KIT.md) — install, init, structure, and maintainer workflow for Spec Kit.

### Changed

- [`docs/SPEC-DRIVEN-DEVELOPMENT.md`](SPEC-DRIVEN-DEVELOPMENT.md): three-layer model (Spec Kit baseline, product behavior, `REQ-*` traceability) and contributor workflow.
- README: link to GitHub Spec Kit manual in Documentation.
- Dev: `friendsofphp/php-cs-fixer` 3.95.12 (`composer.lock`).

## [1.0.3] - 2026-07-06

### Changed

- Demo `symfony7` and `symfony8`: `composer.lock` synced after `make update-deps` (follow-up to the Makefile fixes in 1.0.2).

## [1.0.2] - 2026-07-06

### Fixed

- `demo/Makefile`: fixed `Makefile.demo-aggregate-update-deps.mk` include (unterminated `abspath` call); `make update-deps` no longer fails at the demo aggregator.
- Demo `symfony7` and `symfony8` Makefiles: set `COMPOSE` and `SERVICE_PHP` so per-demo `make update-deps` runs reliably.

### Changed

- Frontend dev toolchain (Dependabot): Vite 8.1.3, TypeScript 6.0.3, happy-dom 20.10.6, sass 1.101.0, `@types/node` 26.1.0.
- Dev: PHPUnit 11.5.56, Rector 2.5.4.
- CI: `softprops/action-gh-release` v3.

## [1.0.1] - 2026-07-06

### Fixed

- Unit tests aligned with current service and controller APIs (`MonitorUrlSsrfGuard`, `MonitorRetryService`, `DashboardViewBuilder`, `TenantRepository` in retention services, and related constructors).
- CI Symfony **8.1** matrix: dependency resolution when `doctrine/doctrine-bundle` 2.x conflicted with Symfony 8 components.

### Changed

- Dev dependency: `symfony/mercure` bumped to `^0.7.2` (Symfony 8 compatible).
- CI: pins all bundle Symfony components to the matrix version; uses `doctrine/doctrine-bundle` ^3.2 on Symfony 8.x and ^2.18 on Symfony 7.x.
- CI: Dependabot bumps (`actions/cache` v6, `codecov/codecov-action` v7).

## [1.0.0] - 2026-07-06

First stable release of `nowo-tech/uptime-monitor-bundle`.

### Added

- Synthetic check runners: HTTP/HTTPS, TCP, DNS, SSL certificate, and Ping (ICMP).
- Symfony Scheduler integration and `nowo:uptime:run-due-checks` command.
- Doctrine persistence: tenants, monitors, check results, perpetual aggregates, and incidents.
- YAML retention (`detail_days`) with optional purge; aggregates kept forever (`nowo:uptime:rollup`, `nowo:uptime:purge-detail`).
- Multi-tenant dashboard at `/uptime/{tenantSlug}` with CRUD for monitors and tenants.
- REST summary API (`GET /api/uptime/{tenantSlug}/summary`) with `?since=` delta polling.
- Vite + TypeScript dashboard assets and Chart.js charts.
- Public read-only status page per tenant (`/status/{tenantSlug}`).
- Notifications on status change: email, webhook, and Slack (with cooldown).
- Uptime Kuma–style tenant **Settings** UI (`/uptime/{tenantSlug}/settings`).
- Mercure real-time dashboard sync (`dashboard.sync: mercure`, optional `symfony/mercure-bundle`).
- UI framework options: Tabler (default), Bootstrap, Tailwind, or custom host theme.
- SSRF mitigation for HTTP monitor targets (`MonitorUrlSsrfGuard`).
- Console commands: `nowo:uptime:sync-schema`, `nowo:uptime:seed-demo`, `nowo:uptime:clear-data`.
- Symfony Flex recipe (`.symfony/recipe/nowo-tech/uptime-monitor-bundle/1.0.0/`).
- Translations for UI and validators (`en`, `es`).
- Demo applications under `demo/symfony7` and `demo/symfony8` (FrankenPHP).
- Makefile targets for QA (`release-check`, tests, coverage, PHPStan, Rector) and `update-deps` (REQ-MAKE-008).
- Documentation: Installation, Configuration, Usage, Scheduling, Check types, Monitor configuration, Settings, Notifications, Mercure, Security, Contributing, Release, Engram, and spec-driven development.

### Requirements

- PHP `>=8.2 <8.6`
- Symfony components `^7.4 || ^8.0`
- Doctrine ORM/DBAL (see `composer.json`)

[Unreleased]: https://github.com/nowo-tech/UptimeMonitorBundle/compare/v1.48.1...HEAD
[1.48.1]: https://github.com/nowo-tech/UptimeMonitorBundle/compare/v1.48.0...v1.48.1
[1.48.0]: https://github.com/nowo-tech/UptimeMonitorBundle/compare/v1.47.0...v1.48.0
[1.47.0]: https://github.com/nowo-tech/UptimeMonitorBundle/compare/v1.46.1...v1.47.0
[1.46.1]: https://github.com/nowo-tech/UptimeMonitorBundle/compare/v1.46.0...v1.46.1
[1.46.0]: https://github.com/nowo-tech/UptimeMonitorBundle/compare/v1.45.0...v1.46.0
[1.45.0]: https://github.com/nowo-tech/UptimeMonitorBundle/compare/v1.44.0...v1.45.0
[1.2.0]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.2.0
[1.1.1]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.1.1
[1.1.0]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.1.0
[1.0.11]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.11
[1.0.10]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.10
[1.0.9]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.9
[1.0.8]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.8
[1.0.7]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.7
[1.0.6]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.6
[1.0.5]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.5
[1.0.4]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.4
[1.0.3]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.3
[1.0.2]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.2
[1.0.1]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.1
[1.0.0]: https://github.com/nowo-tech/UptimeMonitorBundle/releases/tag/v1.0.0
