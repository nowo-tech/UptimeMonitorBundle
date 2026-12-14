# Feature Specification: Runtime settings through a provider port (REQ-RUNTIME-004)

**Feature Branch**: `feat/1.43.0-runtime-settings`  
**Created**: 2026-12-14  
**Status**: Implemented (Unreleased, 1.43.0)  
**Input**: REQ-RUNTIME-004 wave 2 (owner 2026-12-02): every env-style setting of the bundle can be served from `.env` or
from the database through one provider port, without a container rebuild; security controls and outbound targets stay
env-only.

**Related docs**: [`docs/CONFIGURATION.md`](../../docs/CONFIGURATION.md#runtime-settings-143-req-runtime-004),
[`docs/UPGRADING.md`](../../docs/UPGRADING.md#unreleased), [`docs/SECURITY.md`](../../docs/SECURITY.md#runtime-settings-and-env-only-controls-143),
previous [`008-servers-overview/spec.md`](../008-servers-overview/spec.md)

---

## Requirements

- **FR-RTS-001** One typed port `Settings\UptimeMonitorConfigProviderInterface::current(): UptimeMonitorConfig`, no
  framework types (REQ-ARCH-001 rule 3).
- **FR-RTS-002** Default implementation `ConfiguredUptimeMonitorConfigProvider` (the 1.42 values, env placeholders resolved
  at runtime). With `runtime_settings.source: instance_settings` (env-only, default `config`) the `uptime_monitor` Instance
  Settings section (`nowo-tech/instance-settings-bundle` ^1.25, otherwise the build fails) is layered over it; an empty
  field falls back. No BC break for a host that does not opt in.
- **FR-RTS-003** Read per use: the retention purges, the audit history, the tenant limits, the notification service,
  transitions and channels, the latency normalizer, the dashboard, the status page and the settings pages ask the port
  on each use. No value of the port is decided at compile time. Worker-safe (FrankenPHP, no kernel reset): providers
  keep nothing across calls (the configured one holds the immutable configuration only).
- **FR-RTS-004** A host overrides by aliasing the port; nothing else.
- **FR-RTS-005** Declared: `UptimeMonitorSettings::SETTINGS` / `settings()` / `runtimeKeys()` / `envOnlyKeys()` and the table
  of `docs/CONFIGURATION.md` (key, type, default, secret, env-only), kept in sync by a test; every default equals the
  configuration default (test).
- **FR-RTS-006** Env-only (never read from a database): security controls (SSRF switch, probe caps, push ingest limits,
  roles, `security.*`, `status_page.default_public`, browser asset URLs), outbound targets and recipients (webhook URL,
  Slack URL, email sender and recipients), wiring and the database connection. The Instance Settings provider reads only
  the runtime keys; the section offers only them.
- **FR-RTS-007** Validation in the bundle (rule 9): types parsed strictly, numbers clamped to the declared bounds, an
  invalid value keeps the configured one; the detail retention, the purge switch and the audit history retention fail
  closed (nothing deleted). Env-only guards bound every provider, host aliases included
  (`BoundedUptimeMonitorConfigProvider`): the delivery timeout never above the configured one, the shortest check interval
  never below the configured one.
- **FR-RTS-008** Logging: an unreadable store falls back to the configuration and logs the exception class only; rejected
  keys are logged by name, never their values. The bundle owns no secret on the port.

## Acceptance

1. Unit tests: defaults, parsing, clamping, fail closed, `with()` / `boundedBy()`, providers (store over configuration,
   unreadable store, env-only keys never read, logs without values), the section, the declared list and the docs table.
2. A compiled container serves a store change to the same service instance without a rebuild, the env-only floor holding.
3. Every consumer reads the port per call (one instance, two values).
4. No BC break: new classes, one config key with a default, optional constructor arguments.
