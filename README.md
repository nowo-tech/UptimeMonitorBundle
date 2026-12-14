# Uptime Monitor Bundle

[![CI](https://github.com/nowo-tech/UptimeMonitorBundle/actions/workflows/ci.yml/badge.svg)](https://github.com/nowo-tech/UptimeMonitorBundle/actions/workflows/ci.yml) [![Packagist Version](https://img.shields.io/packagist/v/nowo-tech/uptime-monitor-bundle.svg?style=flat)](https://packagist.org/packages/nowo-tech/uptime-monitor-bundle) [![Packagist Downloads](https://img.shields.io/packagist/dt/nowo-tech/uptime-monitor-bundle.svg)](https://packagist.org/packages/nowo-tech/uptime-monitor-bundle) [![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE) [![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php)](https://php.net) [![Symfony](https://img.shields.io/badge/Symfony-7.4%20%7C%208.0%20%7C%208.1%2B-000000?logo=symfony)](https://symfony.com) [![GitHub stars](https://img.shields.io/github/stars/nowo-tech/UptimeMonitorBundle.svg?style=social&label=Star)](https://github.com/nowo-tech/UptimeMonitorBundle) [![Coverage](https://img.shields.io/badge/PHP%20coverage-100%25-brightgreen)](#tests-and-coverage)

> ⭐ **Found this useful?** Give it a star on GitHub! It helps us maintain and improve the project.

**Symfony bundle for synthetic uptime monitoring** (Uptime Kuma–style): scheduled checks, detail retention, perpetual aggregates, multi-tenant dashboard with polling sync, public status page, and notifications.

> 📋 **Compatible with Symfony 7.4+ and 8.x** (PHP 8.2+)

![FrankenPHP Friendly Worker Mode](docs/images/frankenphp-friendly.png)

This bundle is **FrankenPHP worker mode friendly**. Checks and notifications run only in CLI / Messenger workers with
explicit per-call deadlines, so they never pin a FrankenPHP thread — see [Timeouts](docs/CONFIGURATION.md#timeouts-frankenphp-safe-req-runtime-001).

## Features

- ✅ HTTP/HTTPS, TCP, DNS, SSL certificate, and Ping (ICMP) checks
- ✅ Symfony Scheduler + `nowo:uptime:run-due-checks`
- ✅ Ops CLI: `nowo:uptime:rollup`, `nowo:uptime:purge-detail`, `nowo:uptime:clear-data` (plus `sync-schema` / `seed-demo`)
- ✅ Doctrine entities: tenant, monitor, check result, aggregates, incidents
- ✅ YAML retention (`detail_days`) + aggregates kept forever
- ✅ REST summary API for dashboard polling (`?since=` delta support)
- ✅ Vite + TypeScript dashboard and Chart.js charts
- ✅ Public status page per tenant (`/status/{tenantSlug}`)
- ✅ Email, webhook, Slack notifications (on status change)
- ✅ CRUD for monitors and tenants (Twig UI)
- ✅ Symfony 8 demo (FrankenPHP) — see [docs/DEMO-FRANKENPHP.md](docs/DEMO-FRANKENPHP.md)
- ✅ Mercure real-time dashboard sync (`dashboard.sync: mercure`)
- ✅ Monitors as code: `nowo:uptime:apply-monitors` applies push monitors from a JSON file (schema shipped), with push
  tokens from a 0600 file or stdin only — see [docs/PUSH-MONITORS.md](docs/PUSH-MONITORS.md#monitors-as-code)
- ✅ Servers overview (1.41): every server health push monitor of your tenants in one filterable, sortable list with status,
  last push and CPU / memory / swap / load / disk levels — see [docs/USAGE.md](docs/USAGE.md#servers-overview-141)
- ✅ Multi-tenant access checkers: per-tenant and per-monitor decisions, and `security.denied_tenant_status: 404` to
  hide tenants a user may not access — see [docs/CONFIGURATION.md](docs/CONFIGURATION.md#security-req-ui-002)
- ✅ Ports for multi-tenant and DDD hosts: cross-tenant monitor lists and counts as read models, bulk tenant switch,
  access by monitor id, and opt-in monitor shares — see [docs/USAGE.md](docs/USAGE.md#cross-tenant-reads-and-ports-135)
- ✅ Runtime settings (1.43, REQ-RUNTIME-004): retention, limits, notification switches and more from `.env` or the
  database through one provider port, read on every use; security controls stay env-only — see
  [docs/CONFIGURATION.md](docs/CONFIGURATION.md#runtime-settings-143-req-runtime-004)

## Quick start

```bash
composer require nowo-tech/uptime-monitor-bundle
```

```yaml
# config/packages/nowo_uptime_monitor.yaml
nowo_uptime_monitor:
    retention:
        detail_days: 30
```

```bash
php bin/console nowo:uptime:sync-schema
php bin/console nowo:uptime:seed-demo
php bin/console nowo:uptime:run-due-checks
# ops: nowo:uptime:rollup · nowo:uptime:purge-detail · nowo:uptime:clear-data
```

Dashboard: `/uptime/{tenantSlug}` · Status page: `/status/{tenantSlug}` (default tenant `main`).

## Screenshots

<table>
  <tr>
    <td align="center" width="50%">
      <img src="docs/images/demo/dashboard.webp" alt="Uptime dashboard: monitor tree with uptime percentages and heartbeat bars, status counters and the recent checks feed" />
      <br /><sub>Multi-tenant dashboard — heartbeat history, live status counters and recent checks</sub>
    </td>
    <td align="center" width="50%">
      <img src="docs/images/demo/monitor-detail.webp" alt="Monitor detail page with 24 h check history, uptime ratios and the response-time chart" />
      <br /><sub>Monitor detail — 24 h heartbeat, uptime ratios and response-time chart</sub>
    </td>
  </tr>
</table>

Captured from the Symfony 8 demo (seeded monitors + 24 h of history) by Playwright: `make demo-screenshots` refreshes them.

## Development

```bash
make up
make test
make assets
make -C demo up-symfony8
```

Demo Playwright e2e and README screenshots (**REQ-DEMO-013**, Playwright runs in the official Docker image against `demo/symfony8`):

```bash
make test-e2e           # dashboard, monitor create + detail, public status page, settings
make demo-screenshots   # reseeds the demo and refreshes docs/images/demo/*.webp
```

## Documentation

- [Installation](docs/INSTALLATION.md)
- [Configuration](docs/CONFIGURATION.md)
- [Usage](docs/USAGE.md)
- [Templates (UiKit page contract)](docs/TEMPLATES.md)
- [Contributing](docs/CONTRIBUTING.md)
- [Code of Conduct](CODE_OF_CONDUCT.md)
- [Changelog](docs/CHANGELOG.md)
- [Upgrading](docs/UPGRADING.md)
- [Release process](docs/RELEASE.md)
- [Security](docs/SECURITY.md)
- [Engram](docs/ENGRAM.md)
- [Spec-driven development](docs/SPEC-DRIVEN-DEVELOPMENT.md)
- [GitHub Spec Kit](docs/SPEC-KIT.md)

### Additional documentation

- [PSR evaluation (REQ-CS-007)](docs/PSR.md)
- [GitHub Actions CI requirements](docs/GITHUB_CI.md)
- [Scheduling](docs/SCHEDULING.md)
- [Concurrency (REQ-RUNTIME-003): write paths, 409 + CONFLICT codes, residual risks](docs/CONCURRENCY.md)
- [High load (Beacon spec 239): transactions, races, lock order](docs/HIGH-LOAD.md)
- [Check types](docs/CHECK-TYPES.md)
- [Push monitors — server health](docs/PUSH-MONITORS.md) (and [monitors as code](docs/PUSH-MONITORS.md#monitors-as-code): `nowo:uptime:apply-monitors`)
- [Monitor configuration (Uptime Kuma parity)](docs/MONITOR-CONFIGURATION.md)
- [Tenant settings (Uptime Kuma parity)](docs/SETTINGS.md)
- [Translations (en, es, fr, it, pt, de, nl)](docs/TRANSLATIONS.md)
- [Notifications](docs/NOTIFICATIONS.md)
- [Mercure real-time sync](docs/MERCURE.md)
- [Demo with FrankenPHP](docs/DEMO-FRANKENPHP.md)

## Tests and coverage

Figures of CI run [41183697424](https://github.com/nowo-tech/UptimeMonitorBundle/actions/runs/41183697424) on `f0b257c` (v1.17.0; the source is unchanged since). Refresh them from the CI run of the release SHA:

| Language | Line coverage | Gate | Command |
|----------|---------------|------|---------|
| PHP | **100%** (5447/5447 lines, 657/657 methods; 896 tests) | 100% — `composer test-coverage-100` fails below it (CI `coverage` job, `make release-check`) | `make test-coverage-100` |
| TypeScript | **98.9%** lines (815/824), 93.6% branches (Vitest v8; 92 tests) | 90% — `vitest.config.ts` thresholds (CI `frontend` job, `make test-ts`) | `make test-ts` |
| Python | N/A (no Python code) | — | — |

- **PHP** — PHPUnit `tests/Unit` and `tests/Integration`. Repository, schema-sync, dashboard read-model, backup and
  console-command tests run against a real Doctrine ORM schema (PHPUnit group `db`: `vendor/bin/phpunit --group db`)
  on in-memory SQLite, and on MySQL and PostgreSQL with `make test-with-db` (`UPTIME_TEST_DATABASE_URL`). Network
  checks run offline: `MockHttpClient` for HTTP, a fake `SocketConnectorInterface` and DNS lookups for
  TCP/SSL/DNS/ping, and a loopback-only TLS server for the default socket connector. Time-dependent code is tested with `Symfony\Component\Clock\MockClock`.
- **Deprecations** — `phpunit.xml.dist` fails the run on any deprecation, Symfony's silenced `trigger_deprecation()`
  calls included (`failOnDeprecation`, `ignoreSuppressionOfDeprecations`); tests of the deprecated 1.x config keys
  assert their deprecation.
- **Measured scope** — all of `src/` (controllers and the Twig extension included); no exclusion in
  `phpunit.xml.dist` and no `@codeCoverageIgnore`.
- **TypeScript** — Vitest specs for the dashboard assets (`src/Resources/assets/src/*.test.ts`); the run fails below
  the 90% thresholds of `vitest.config.ts`.

```bash
make test
make test-coverage
make test-coverage-100
make test-ts
make release-check
```

## License

MIT — see [LICENSE](LICENSE).
