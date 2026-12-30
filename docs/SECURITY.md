# Security Policy

## Table of contents

- [Supported Versions](#supported-versions)
- [Reporting a Vulnerability](#reporting-a-vulnerability)
- [Scope and attack surface](#scope-and-attack-surface)
- [Threat model and mitigations](#threat-model-and-mitigations)
- [Monitor search (SearchKit, 1.32 / 1.34)](#monitor-search-searchkit-132--134)
- [Monitor change audit (1.33)](#monitor-change-audit-133)
- [Runtime settings and env-only controls (1.43)](#runtime-settings-and-env-only-controls-143)
- [Logging policy](#logging-policy)
- [Dependencies and updates](#dependencies-and-updates)
- [Release security checklist (12.4.1)](#release-security-checklist-1241)
- [AI security audit](#ai-security-audit)
  - [Findings (2026-10-27, all fixed in PR #121)](#findings-2026-10-27-all-fixed-in-pr-121)
  - [Findings (2026-10-27, 1.12.x delta `af6692d`, fixed on branch `sec-quota`)](#findings-2026-10-27-112x-delta-af6692d-fixed-on-branch-sec-quota)
  - [Findings (2026-11-06, 1.21.0 host hooks, Appendix GU, fixed on PR #149, re-verified at `80747e4`)](#findings-2026-11-06-1210-host-hooks-appendix-gu-fixed-on-pr-149-re-verified-at-80747e4)

## Supported Versions

| Version | Supported          |
| ------- | ------------------ |
| 1.x     | :white_check_mark: |

## Reporting a Vulnerability

Please report vulnerabilities privately by email: **hectorfranco@nowo.tech**.

Do not open public issues for security-sensitive reports.

## Scope and attack surface

This bundle provides:

- Scheduled synthetic checks (HTTP, TCP, DNS, SSL, ICMP ping) against configured targets
- Operator dashboard and CRUD for tenants/monitors (`web_ui.path_prefix`, default `/uptime/...`, plus any
  `web_ui.tenant_paths` copies of the tenant pages)
- Public read-only status page (`/status/...`, per-tenant opt-in)
- **Unauthenticated push ingest** `POST <push.path>/{key}` (default `/uptime-push/{key}`, since 1.14, on by default
  where `routes.yaml` is imported; `push.enabled: false` answers 404): servers of push monitors send their health with
  a per-monitor bearer token, optionally signed — see [PUSH-MONITORS.md](PUSH-MONITORS.md#security)
- Tenant status summary inside the admin UI (`<web_ui.path_prefix>/{tenantSlug}/summary`, since 1.13; same access
  checks as the dashboard)
- JSON APIs under `/api/uptime/...` (a separate prefix: protect it in the host firewall too)
- Backup export / import of monitor definitions (Settings → Backup)
- Console command `nowo:uptime:apply-monitors` (1.18): applies push monitors from a file, with external push tokens
  read from a 0600 file or a non-interactive stdin only — see [PUSH-MONITORS.md](PUSH-MONITORS.md#monitors-as-code)
- Optional notifications (email, webhook, Slack)
- Optional audit trail of monitor changes (1.33, off by default): `MonitorChangedEvent` and the
  `uptime_monitor_change` history — see [Monitor change audit](#monitor-change-audit-133)
- Doctrine persistence for check results and aggregates
- Host hooks (1.21, all off by default): monitor page slots, `MONITOR_QUOTA_CHECK`, `multi_tenant.provisioner`,
  `canViewMonitor()`, `web_ui.settings.sections_resolver`, `web_ui.strict_tenant_paths` — see
  [CONFIGURATION.md](CONFIGURATION.md#host-hooks-121)

## Threat model and mitigations

- **Host hooks (1.21)**: host code and host templates are trusted as written; the bundle only calls them. Nothing here
  changes anonymous push ingest or the public status page.
  - **Quota bypass by a tenant manager**: `MONITOR_QUOTA_CHECK` fires inside the tenant row lock on every UI and backup
    write that may count: new monitor, type change, resume (form, pause action, import row). A denial writes nothing.
    `nowo:uptime:apply-monitors` is an operator command and does not fire it. A listener should call `deny()`: a throw
    also refuses the write but closes the EntityManager. Residual: the lock is per tenant, so a host limit spanning
    several tenants can be raced.
  - **Over-exposure to a shared read-only user**: under a monitor-aware checker a user without `canAccessTenant()` gets
    only the group children `canViewMonitor()` allows, no parent group name and no push ingest URL; every mutation is 403
    and unshared monitors 404. Residuals: a group's own roll-up counts all its children; the dashboard is not filtered
    per monitor, so the host must return `canAccessTenant()` false for those users; slot templates receive the raw
    `monitor` entity, so they must print `monitor_safe` and nothing else of it to such users.
  - **Tenant existence (1.23, UM-7)**: by default a user the checker keeps out of a tenant gets 403 on its tenant-wide
    routes and mutations, which tells a valid slug (403) from a missing one. `security.denied_tenant_status: 404` answers
    there, whenever `canAccessTenant()` is false, what a missing tenant answers: `{"error":"Tenant not found"}`
    (`application/json`) on the APIs, `Tenant "<slug>" not found.` on HTML pages and POST actions. The monitor reads keep
    `canViewMonitor()` (shared monitors stay readable). A member refused one action keeps 403. The setting changes the
    status code, never who gets in. Host contract: `canAccessTenant()` must be false for unknown slugs too, or a missing
    tenant passes the check and answers differently from a refused one; it must be false for users who may only read
    shared monitors, or they read the whole tenant. Anonymous users get 404 instead of the firewall's login redirect
    unless `access_control` requires login first. Residuals: the status page (`/status/{slug}`) has its own rules;
    response timing is not masked; the debug error page shows the exception message.
  - **Tenant creation by URL**: the provisioner runs after the access check, on safe requests only (never with a POST,
    whose CSRF token is checked later), and never for a slug outside `TenantFormType::SLUG_PATTERN`, the status page or
    the push endpoint. It does run on GET for read-only users: a host whose checker ignores the slug must decide there
    who may create what. With `security.allow_unauthenticated: true` it decides alone.
  - **Wrong path for a tenant**: `web_ui.strict_tenant_paths` covers admin routes only, not the status page or the APIs.
  - **Settings per tenant**: a section outside the resolver's list answers 404 on every route of that section.
- **SSRF / outbound requests**: HTTP/HTTPS, TCP, SSL and ping monitors use `MonitorUrlSsrfGuard` when `checks.block_private_urls` is `true` (default). Blocked ranges are `IpUtils::PRIVATE_SUBNETS` (loopback, RFC1918, link-local, `0.0.0.0/8`, `100.64.0.0/10`, `fc00::/7`, IPv4-mapped IPv6, …) plus multicast/broadcast; every A/AAAA record is checked. HTTP checks run through `NoPrivateNetworkHttpClient`, so redirects and the connected IP are re-validated (DNS rebinding), and a private per-monitor `proxy` is rejected. TCP/SSL/ping connect to the validated, pinned IP. DNS monitors (system resolver, no connection) validate the hostname (private IP literals, `localhost`, metadata hosts) before the lookup and report an answer with any private/local A/AAAA address or blocked CNAME/MX target as blocked, without exposing the resolved records. Restrict who can create monitors; default UI roles require **`ROLE_ADMIN`**. Regression coverage: `tests/Unit/Security/MonitorUrlSsrfGuardTest.php`, `HttpCheckRunnerTest`, `PingCheckRunnerTest`, `DnsCheckRunnerTest`.
- **Monitors as code (`nowo:uptime:apply-monitors`, 1.18)**: external push tokens enter only through
  `--token-file` (a regular file, not a symlink, `lstat`/`fstat` inode match, mode `& 077 == 0`, owned by the
  process user or root when ext-posix is present, at most 64 KiB) or a non-interactive stdin (`-`, read to EOF under
  the same cap; a terminal is refused before any read). There is no token option or argument (`/proc/<pid>/cmdline`
  and the option list are tested). Tokens are 64–128 lowercase hex with entropy heuristics and a denylist; only
  `sha256(token)` is stored, the same token twice (in the file or against any stored hash) is refused, and a token
  never contains its `url_key`. The plaintext is overwritten with `sodium_memzero()` when ext-sodium is present, but
  that is **best effort only**: PHP strings are shared copy-on-write (the decoded JSON keeps its own copy), so other
  copies may stay in memory until the process ends. Error paths name a token's entry key only when it is an entry of
  the monitors file, otherwise `token-file:/?` (an inverted map `{"<token>": "<key>"}` never echoes the token). The
  monitors file is read with a hard cap (1 MiB + 1 byte), not trusted by its reported size. Every method that receives a token or the raw file text marks it
  `#[\SensitiveParameter]`; refusals carry JSON pointers and codes only; database exceptions are replaced by
  `ApplyFailedException('apply_failed: <class>')` with no previous exception (a DBAL message can quote the bound
  hash). Tests walk every failure path's exception chain, trace and `FlattenException` (how hosts ship exceptions).
  The run is validated first, then applied in one transaction under per-tenant row locks (slug order) with the
  conflicts and the tenant quota re-checked under the lock; any error rolls back. Monitors with `origin = 'ui'` are
  never selected for update or prune; cross-tenant `url_key` conflicts are refused without naming the tenant (the
  codes `url_key_taken` / `token_reused` still tell a shell-level operator that some tenant uses that URL key or
  token: accepted by design). A unique violation on the flush (a concurrent write in a tenant outside the run's locks)
  is rolled back and refused with exit 6 `concurrent_conflict` (1.19.1). Error pointers print `?` for an invalid
  tenant key or an unknown key that is not field-name shaped (a token pasted as a key is not echoed). The token file
  is opened non-blocking (`O_NONBLOCK`), so a FIFO swapped in after `lstat()` cannot hang the command before the
  inode check refuses it. Without a valid monitors file the token reader keeps nothing. `ExternalPushTokens` hides
  the hashes from `var_dump` / `print_r` and refuses serialization; `var_export()`, `(array)` casts and reflection
  still show them, so do not export or log the object. Never pass a token on the command line: Symfony's console
  error listener logs the command line at debug level on a non-zero exit. In the
  UI, file-managed monitors refuse edit, delete and token actions with 409 (pause stays). A `MonitorsAppliedEvent`
  listener that throws after the commit does not report "nothing applied": the run exits 0 with an
  `event_listener_failed` entry in `warnings` (the listener's class is logged), and the later tenants still get their
  event. Replay and floods on the
  ingest route stay the host's job (HTTPS, Traefik IP allow-list and rate limit); signed file pushes are future work.
- **SSRF hardening details**: the per-monitor proxy is resolved once, validated and pinned to that IP; the HTTPS
  certificate-expiry probe reads the certificate chain of the validated HTTP connection (no second lookup).
- **Shared scan / DoS (M1)**: every check is capped by `checks.max_timeout_seconds` (60 s), `checks.max_redirects` (20)
  and `checks.max_body_bytes` (1 MiB, body read only for a keyword); a throwing check is stored as `unknown` and
  rescheduled, a failing monitor execution is logged and skipped, and `checks.max_scan_seconds` (default 300 s) bounds
  one scan. Check messages and metadata are scrubbed to valid, bounded UTF-8 before storage, and a flush that still
  closes the entity manager resets it and reschedules the failing monitor, so one target cannot stop monitoring for
  every tenant. Every
  outbound call has an explicit deadline and checks run only in CLI/worker processes — see
  [CONFIGURATION.md → Check limits](CONFIGURATION.md#check-limits-sec-004) and
  [Timeouts](CONFIGURATION.md#timeouts-frankenphp-safe-req-runtime-001). Detail rows are purged in keyset batches.
- **SSL SPKI pins (1.20)**: pins are compared with the issuer path linked to the verified leaf by signature
  (`openssl_x509_verify()`, at most 10 certificates), never with every certificate the server sends, so an appended
  public intermediate cannot satisfy a pin. Pins are public key hashes (not secrets, not redacted in exports). A pin
  must be canonical base64 of 32 bytes. A trust-store root that the server does not send is never seen, so it cannot be
  pinned. On a mismatch the path's pins are stored in the check metadata (`served_spki_pins`): public data that no
  page displays today; keep it to authenticated views if SSL metadata is ever shown (status pages are public). Invalid
  stored pins fail closed; form and import input is capped (4 096 bytes, 21 entries parsed). See
  [CHECK-TYPES.md](CHECK-TYPES.md).
- **Stored data**: check results may contain response snippets and DNS/SSL metadata; monitor configs hold the secrets
  monitor managers enter (basic-auth password, custom headers such as `Authorization`, proxy and URL credentials).
  Protect database access and database backups.
- **Credentials in targets**: URL userinfo (`https://user:pass@host`, up to the last `@` of the authority) is masked as
  `***@`, and the values of credential-like query parameters (`token`, `key`, `secret`, `pass`, `pwd`, `sig` — so also
  `signature` —, `auth`, `credential`, `session`, `code`, and since 1.25.2 `jwt`, `bearer`, `hash` — case-insensitive
  substrings of the name) as `***`, in the dashboard, the monitor page, alert e-mails and webhook payloads
  (`SecretRedactor`). Since 1.25.1 the monitor edit form shows them masked too, with every header value (and since
  1.25.2 the request body), and keeps the stored value where the mask is submitted unchanged. A mask with nothing
  stored behind it is refused by the form and never saved or sent as `***` (since 1.25.2).
  A kept value never follows a new destination: when the scheme, host or port of the URL changes, the masked URL
  credentials, header values, request body and the blank basic-auth password must be typed again (or removed), and the same for the
  proxy credentials when the proxy's changes; the form refuses the save until then
  (`MonitorFactory::secretsNeedingRetype()`).
  **Masking is pattern-based.** Secrets elsewhere in a URL are not detected and are shown in the form, on the monitor
  page and in exports: path segments (a Slack webhook `https://hooks.slack.com/services/T…/B…/…`, a Telegram
  `https://api.telegram.org/bot<token>/…`) and parameters whose name matches none of the names above (`q`, `id`,
  `t`…). Put secrets in headers, basic auth or a credential-named parameter instead.
- **Bundle backups** (Settings → Backup): exports mask URL / proxy credentials and credential-like query parameters,
  and drop the basic-auth password, the request body and every custom header value. Treat the file as internal all the
  same — monitor names, targets and paths remain — and re-enter the secrets after an import. Imports are
  capped (2 MB, 1000 monitors), rows that fail the monitor constraints are skipped, and errors are shown as a generic
  message (exception class logged).
- **Public status page**: exposes monitor names and last status only (paused monitors hidden). Public per tenant when
  *Settings → General → Public status page* says so, or by `status_page.default_public` (default `true`, 1.x behaviour;
  set `false` for opt-in). Unknown, disabled and private tenants answer the same 404. Disable all of them with
  `status_page.enabled: false`.
- **Push ingest (`POST <push.path>/{key}`, 1.14)**: public by design — no session, cookie or CSRF; the per-monitor
  bearer token is the credential and the tenant is always the monitor's (never read from the URL, headers or body).
  - *Credential theft / guessing*: the URL key is 128 random bits (no ids or slugs, no enumeration); the token is 256
    random bits, shown once, stored as SHA-256 only and compared in constant time; it travels in `Authorization: Bearer`,
    never in the URL. Rotate and revoke are CSRF-protected monitor mutations (`manage` access). A stolen token can
    only feed its own monitor (false *up* / *down* or metrics), never read data or reach another tenant.
  - *Existence oracle*: unknown key, missing / wrong / revoked token and bad signature give the same
    `401 {"error":"unauthorized"}` at the same cost (dummy hash when no monitor matches); `403` (paused monitor,
    disabled tenant) only after authentication.
  - *Replay*: with *Require signed pushes* each push carries `X-Uptime-Timestamp` and
    `X-Uptime-Signature = hex(HMAC-SHA256(secret, timestamp + "." + body))` within `push.signature_window_seconds`
    (default 300 s). The secret is derived from `kernel.secret`, the key and the token hash and never stored, so a
    database dump alone cannot sign. Without signing, a captured push can be replayed until the token is rotated
    (TLS keeps it from being captured on the wire). Replays inside the window are bounded by the rate limit below.
  - *Floods / DoS*: the body is read up to `push.max_body_bytes` (default 8 KiB; 413 whatever `Content-Length` says);
    strict JSON schema (known keys, ranges, ≤ 32 disks; 422 never echoes the input); one accepted push per
    `max(push.min_push_seconds, interval / 2)` per monitor (429 + `Retry-After`); nothing is stored for a refused push.
    Unauthenticated requests are not rate-limited by the bundle (each costs one indexed lookup and one hash): limit
    them at the reverse proxy (`limit_req` on the `push.path` prefix) and keep `push.enabled: false` when no push
    monitor is used.
  - *Firewall*: hosts with `access_control` on every URL must let `^/uptime-push/` (or their `push.path`) through as
    `PUBLIC_ACCESS`; do not put it under the admin prefix's role rule. Answers are JSON with `Cache-Control: no-store`
    and `X-Content-Type-Options: nosniff`.
  - *Agent*: the reference agent runs unprivileged, reads only `/proc` and `df`, parses (never sources) its config,
    keeps the token and secret off the command line and executes nothing the server answers; pushes carry no
    hostnames, IPs, users or process names.
- **Disabled tenants**: monitors of a disabled tenant (`TenantProvisioner::setEnabled(false)`) are not checked.
- **ICMP ping**: requires the OS `ping` binary; hosts are validated and private/local targets are blocked under the
  same SSRF guard as HTTP when `block_private_urls` is enabled.
- **Webhooks / Slack**: URLs and tokens belong in environment configuration, not in git. Delivery errors are reported
  with the endpoint origin only (`scheme://host[:port]`), never the path/query that carries the token.
- **CSRF (REQ-SEC-005)**: every admin mutation is a Symfony form with a CSRF token — monitor create/edit (modal form),
  tenant creation, settings screens, tag delete, history purge / clear statistics (`CsrfActionFormType`) and backup
  import (`backup-import`). Invalid tokens fail closed (no side effects). `CsrfProtectionPass` refuses to compile the
  container when the admin UI is enabled without form CSRF protection or a token manager, so a host cannot turn the
  checks off silently.
- **Output escaping**: Twig auto-escaping for every page; the dashboard script escapes every API value it renders
  (monitor names, messages, statuses, times).
- **Disabled admin UI**: with `web_ui.enabled: false` the admin pages and their mutation routes are not registered by
  the `nowo_uptime_monitor` route loader, and the access subscriber answers 404 for them even if a host imports
  `routes.yaml` directly; only the status page and the JSON APIs stay.
- **Access control (REQ-UI-002 / REQ-UI-003)**: the admin UI is private by default. Canonical keys:
  - `security.access_roles` (default `[ROLE_ADMIN]`) — general gate (at least one role).
  - `security.roles.<action>` — `dashboard` (dashboard, read and polling APIs), `manage` (monitor mutations),
    `settings` (tenant settings, tenant creation and any unmapped POST/PUT/PATCH/DELETE action). Defaults
    `[ROLE_ADMIN]`; the former `dashboard_roles` / `manage_roles` / `settings_roles` keys are deprecated aliases.
  - `security.access_checker` — optional custom `UptimeMonitorAccessCheckerInterface`. A checker implementing
    `TenantAwareUptimeMonitorAccessCheckerInterface` decides every request that carries a `{tenantSlug}` per tenant
    (`canAccessTenant`, `canManageTenantMonitors`, `canManageTenantSettings`) and filters the `/tenants` list.
  - `security.allow_unauthenticated` (default `false`) — **demo/dev only**; never enable in production.

  Enforcement: `UptimeMonitorAccessSubscriber` calls the access checker before every admin controller and API
  controller runs — including the `web_ui.tenant_paths` copies of the tenant pages. The public status page
  (`status_page.path`) is excluded. Keep a host firewall rule for **every** prefix — the admin prefix, each
  `web_ui.tenant_paths` path and `/api/uptime`:

  ```yaml
  security:
      access_control:
          - { path: ^/uptime, roles: ROLE_ADMIN }
          - { path: ^/api/uptime, roles: ROLE_ADMIN }
          # one line per web_ui.tenant_paths entry whose path is outside ^/uptime
  ```

## Monitor search (SearchKit, 1.32 / 1.34)

The group `uptime_monitors` exists only with SearchKit installed. Since 1.34:

- **Permission:** search has its own check, denied by default: `SearchAwareUptimeMonitorAccessCheckerInterface::canSearch()`
  per tenant, then `MonitorSearchAccessEvent` (a denial wins). The bundle's configurable checker keeps the 1.32 behaviour
  (dashboard roles); a custom checker that implements neither gives no results. Granting search shows nothing by
  itself: every row is still checked with `canViewMonitor()` (else the tenant / dashboard check) and SearchKit's host event.
- **Tenants:** the resolver's list is the upper bound. `MonitorSearchScopeEvent` listeners and the client scope can only
  narrow it; keys are compared exactly (a key that is not a valid slug matches nothing); an empty list finds nothing.
  The list is applied in SQL before the candidate limit, so rows of tenants the viewer does not search never take places
  in the window. Rows hidden by `canViewMonitor()` are filtered in PHP and may still take places in the window (the
  group is not `sensitive()`); the total is then reported as SearchKit computes it.
- **Shown:** name, origin of the target, status; never credentials (see [USAGE](USAGE.md#searchkit-monitors-132)).

## Monitor change audit (1.33)

Off by default (`audit.enabled: false`, `audit.history.enabled: false`). When on, every create, change and delete of a
monitor through the bundle is recorded: who (`audit.actor_resolver`, default the security token's user identifier),
when, tenant, monitor id, write path and the field changes.

**Recorded with their values (before → after):** `name`, `type`, `target` and `proxy` reduced to their origin
(`scheme://host[:port]` through `MonitorSearchUrl::display()`; an ambiguous URL is `scheme://***`, an unreadable one is
no value), `ignore_tls`, `enabled`, `interval_seconds`, `project`, `parent_id`, `origin`, `origin_key`, and the known
non-secret settings (`method`, timeouts, `max_redirects`, `expected_status_codes`, `keyword`, `upside_down`,
`check_cert_expiry`, `resend_notification_after_down`, `body_encoding`, `auth_method`, `retries`,
`retry_interval_seconds`, DNS / SSL / push options including the public SPKI pins, `tags`, `description`). Text values
are cut at 200 characters.

**Recorded only as `replaced` or `cleared`, never with a value and never with a hash of it:** the URL's and the
proxy's userinfo, path, query and fragment (`target_details`, `proxy_details`), request `headers` and `body`,
`auth_username`, `auth_password`, the push URL key (`push_url_key`) and token (`push_token`), and every config key the
bundle does not know (`config.<key>`: fails closed). Write-only values live in memory only while one flush is
compared; they are never written, logged or put in the event.

**Not recorded:** the check state (next check, last status, failure and notification streaks, push samples and
timestamps), changes of a group's children when the group is deleted (the database sets their parent to null; the
group's own `deleted` record stands for it), monitors removed by deleting their tenant (the history goes with the
tenant: `ON DELETE CASCADE`), and writes that bypass the bundle services (raw SQL, another entity manager).

**Integrity.** The history row is inserted in the transaction of the change: a change cannot commit without its
record, and a rolled-back or refused write leaves none. The event is dispatched after the commit only. The history is
append-only from the bundle's side (the only update is the actor anonymisation); a database user that can write the
bundle tables can still alter it, so hosts that need tamper evidence should forward `MonitorChangedEvent` to their own
append-only store.

**Access.** The monitor page shows the history to whoever may view the monitor (the same access check as the page);
the write-only fields show only their marker. A viewer shown only this monitor (a monitor-aware checker without
`canAccessTenant()`) sees neither the actor nor the `project` / `parent_id` changes, and `form.hidden_fields: [project]`
hides the `project` changes from everyone, as the page itself does. A monitor's history moves with it: after a monitor
is moved in from another group or project, the viewers of its new place see its older changes (old project, old group
id, old values). There is no history API and no export.

**Actor.** The default actor is the security token's user identifier; under `switch_user` it is
`<original user> (as <impersonated user>)`, so an impersonated change still names who made it.

**Delivery.** `MonitorChangedEvent` of a write inside a host transaction is confirmed by the history rows when the
history is on (exact). Without the history a host that rolls its transaction back, catches the failure and then commits
something else in the same unit can still receive the event of the rolled-back change (see USAGE). Without the commit ledger (NowoTransactionDoctrineBundle not registered, or its `commit_detection` off) and with the history off, a host transaction rolled back and caught is enough on its own to release a phantom event. Turn the history on, or commit detection on.

**Personal data (GDPR).** The actor identifier is personal data. Minimise it with `audit.actor_resolver` (a
pseudonymous user id instead of an e-mail address), bound it with `audit.history.retention_days` and a scheduled
`nowo:uptime:purge-monitor-changes`, and honour erasure requests with
`nowo:uptime:purge-monitor-changes --anonymise-actor=<id>` (replaces the actor with `(anonymised)` in every row that
names the identifier, including the `switch_user` forms `<id> (as …)` and `… (as <id>)`; the field changes stay). Copies kept by `MonitorChangedEvent` listeners are the host's responsibility.

## Runtime settings and env-only controls (1.43)

REQ-RUNTIME-004. The runtime settings may come from the database (`runtime_settings.source: instance_settings` or a host
provider). An admin who can edit those settings must not be able to weaken a security control or send data to a host of
their choice, so these settings are **env-only** (never read from a database, not on the port):

| Setting | Why env-only |
|---------|--------------|
| `checks.block_private_urls` | SSRF guard of every check (rule 6: security control). |
| `checks.max_timeout_seconds`, `checks.max_body_bytes`, `checks.max_redirects`, `checks.max_scan_seconds` | Caps of every outbound probe and of the shared scan (rule 8: timeouts and redirects of outbound requests). |
| `push.max_body_bytes`, `push.signature_window_seconds`, `push.min_push_seconds` | Limits of the public ingest endpoint (size, replay window, rate). |
| `notifications.webhook.url`, `notifications.slack.webhook_url` | Outbound targets (rule 8); the Slack URL carries the token (secret). |
| `notifications.email.from`, `notifications.email.to` | Recipients of alerts that name monitors and their targets (rule 8). |
| `security.*`, `dashboard.roles`, `status_page.default_public`, `tenants.list_enabled` | Access control and public exposure. |
| `ui.bootstrap.*`, `ui.tailwind.*`, `ui.tabler.skip_cdn` | Script and stylesheet URLs loaded by every page. |
| `runtime_settings.source`, routes, mappings, scheduler, Mercure, `doctrine.*`, `connection` | Wiring, needed before the database, or the database itself. |

On the port, the env-only configuration bounds every provider (host aliases included): the notification delivery
timeout is capped at the configured `notifications.http_timeout`; the shortest check interval and the notification
cooldown are raised to the configured `limits.min_interval_seconds` and `notifications.cooldown_seconds`; a configured
`limits.max_monitors` above 0 is never lifted (a stored 0 included); the audit history is never kept shorter than the
configured `audit.history.retention_days` (a configured 0 keeps forever). Every value is validated by the bundle; the detail retention, the purge switch and the
audit history retention fail closed (an invalid value deletes nothing). A store that cannot be read falls back to the
configuration and logs the exception class only; rejected keys are logged by name, never their values, once per distinct
set of keys per process. No secret is on the port.

## Logging policy

REQ-OBS-001. The bundle logs through the injected PSR-3 `LoggerInterface` (host Monolog channel `app` unless you wire
another) — never `dump()`, `var_dump()` or `error_log()` in `src/`. Context is structured (`bundle`, `channel`,
`monitor_id`, `transition`, `message`, `error`), not interpolated user data.

| Event | Level | Context |
|-------|-------|---------|
| Notification about to be sent (`NotificationService`) | `debug` | `channel`, `monitor_id`, `transition` |
| Notification sent | `info` | `channel`, `monitor_id`, `transition` |
| Notification failed (webhook / Slack / e-mail) | `error` | same + `error`: the redacted `NotificationDeliveryException` message (channel, endpoint origin, HTTP status or transport error class) — for any other exception only its **class** |
| Due-check scan (`RunDueChecksMessageHandler`) done | `debug` | `message` class, `executed` count |
| Due-check scan failed (rethrown for Messenger retry) | `error` | `message` class, `error`: exception **class** |
| One monitor's execution failed (`DueChecksRunner`, scan continues) | `error` | `monitor_id`, `error`: exception **class** |
| Scan budget spent (`checks.max_scan_seconds`) | `warning` | `seconds`, `executed` |
| Data clear started / done (`nowo:uptime:clear-data`, Settings → History → Clear statistics) | `info` | `tenant` (slug or `*`), then `checks`, `aggregates`, `incidents`, `monitors_reset` |
| Detail purge started / done (`nowo:uptime:purge-detail`, Settings → History → Purge) | `info` | `tenant`, `days`, then `deleted` |
| Backup export | `info` | `tenant`, `count` |
| Backup import started / done | `info` | `tenant`, `mode`, `rows`, then `imported`, `skipped`, `overwritten`, `invalid` |
| Monitors apply started / done (`nowo:uptime:apply-monitors`) | `info` | `tenants` (slugs), `dry_run`, `prune`, `file_sha256`, then `created`, `updated`, `unchanged`, `pruned`, `tokens_changed` (counts) |
| Monitors apply refused | `warning` | `exit_code`, `error_codes` (codes only: no paths, no values) |
| Monitors apply failed | `error` | `error`: exception **class** (the database exception is replaced, never chained) |
| Clear / purge / import failed | `error` (`warning` for a rejected import file) | `tenant`, `error`: exception **class** |
| `MonitorChangedEvent` listener failed after the commit (1.33) | `error` | `monitor_id`, `exception_class` |
| Monitor change events dropped at a reset (their transaction never ended, 1.33) | `warning` | `count` |

**Never logged:** push tokens, their SHA-256, the token file path or contents, signing secrets, webhook / Slack URLs (their path or query is the secret), HTTP basic-auth credentials and custom
headers of monitors, proxy URLs, alert e-mail recipients, alert bodies, monitor targets, database DSNs, Mercure JWTs,
session ids or request payloads. Check failures are *data*, not logs: the transport error of a failing target is
stored on the check result (visible to dashboard roles only) and is not written to the log.

When you add logging (custom channels, decorators), follow the same rules: structured ids, redact URLs to their
origin, prefer exception classes over raw exception messages from HTTP / mailer / DBAL layers.

## Dependencies and updates

- Run `composer audit` regularly.
- Keep Symfony, Doctrine, and dev tooling updated.
- Review `pnpm` / Vite dependency advisories for dashboard assets.

## Release security checklist (12.4.1)

Before tagging a release, confirm:

| Item | Notes |
|------|--------|
| **SECURITY.md** | Current and linked from README. |
| **`.gitignore` and `.env`** | No committed secrets; demos use `.env.example` only. |
| **Recipe / Flex** | Default recipe ships no production secrets. |
| **Input / output** | Monitor targets validated where possible; Twig escapes output. |
| **Dependencies** | `composer audit` run; issues triaged. |
| **Permissions** | Document `security.access_roles`, `security.roles.<action>`, tenant-aware checkers and firewall `access_control` for the admin prefix, `web_ui.tenant_paths` and `/api/uptime`. Confirm `allow_unauthenticated: false` in production. |
| **Outbound checks** | Document SSRF risk for HTTP monitors; `checks.block_private_urls` stays `true` by default; `checks.max_*` caps keep their defaults. |
| **CSRF** | `CsrfProtectionPass` still fails closed; every admin mutation is a form with a CSRF token. |
| **Push ingest** | `POST <push.path>/{key}` still answers one uniform 401 before authentication, stores only token hashes, caps the body / schema / rate (`push.*`), and stays documented as public in the firewall advice. |
| **Backups** | Exports still redact secrets; import caps (2 MB / 1000 rows) and row validation unchanged. |
| **No-secret logs** | [Logging policy](#logging-policy) still holds: no webhook URLs, credentials, recipients or payloads in log calls (`grep -rn 'logger' src/`). |
| **Cryptography** | No custom cryptography; TLS verification stays on for SSL checks (only the per-monitor "ignore TLS errors" option disables it, for that HTTP check). |
| **Limits / DoS** | Every outbound call keeps an explicit deadline ([Timeouts](CONFIGURATION.md#timeouts-frankenphp-safe-req-runtime-001)); purge stays batched. |
| **AI security audit (REQ-SEC-004)** | Package **passes** the latest AI security audit: grade **Pass (good)** / risk **Low** (full re-audit 2026-10-27, PR #121; later deltas through 1.28.x, latest Appendix NX 2026-11-12, see [AI security audit](#ai-security-audit)), recorded in the Nowo monorepo `BUNDLES_SECURITY_ANALYSIS.md`. Re-run the audit when outbound checks, notifications or access control change, and do not release on a failing grade. |

Record confirmation in the release PR or tag notes.

Recommended commands:

```bash
composer audit
make release-check
```

## AI security audit

| Field | Value |
| ----- | ----- |
| Latest audit | 2026-11-12 (Appendix NX batch audit, 1.28.x worker boundaries: 1.28.0 approved and released, 1.28.1 / 1.28.2 / 1.28.3 follow-ups); full re-audit 2026-10-27 (1.12.x delta `af6692d`, findings fixed in PR #121) |
| Method | Claude Code security review (static: `src/`, config defaults, Twig, TypeScript, security docs), cross-checked against Symfony HttpClient 7.4 and Doctrine ORM 3 |
| Grade | **Pass (good)** |
| Risk | Low |
| Record | `BUNDLES_SECURITY_ANALYSIS.md` (Nowo bundles monorepo), REQ-SEC-004 table, Appendix AH (+ 1.12.x delta) |
| 1.25.0 to 1.27.0 | Appendix KE (2026-11-10): 1.25.0, 1.25.1 and 1.25.2 OK to tag (stored basic-auth password, header values and request body are write-only; KE-U151-L1 and L2 closed in 1.25.2). Appendix LD (1.26.0, entity-manager scoping): LD-UM-M1 resolved at `416219b`. Appendix MQ (2026-11-11, 1.27.0, bundle-owned entity manager): MQ-U-M1 Medium handled with a warning and a deprecation, MQ-U-L1, L2 and I4 fixed or documented. No GHSA |
| 1.23.0 `denied_tenant_status` (UM-7) | Appendix IQ (2026-11-08, PR #151 at `2e0e814`): **Pass / Low**. IQ-L1 (API 404 shape, unknown-slug contract), IQ-L2 (UPGRADING precondition), IQ-I3 (anonymous users) and IQ-I4 (text) addressed on the same PR (`abc0ad9`); Delta IQ: **Pass** (IQ-I7, IQ-I8 Info) |
| 1.21.0 host hooks | Appendix GU (2026-11-06, PR #149): audited at `04cce18` as Pass (conditional) / Medium; fixes re-verified at `80747e4`: **Pass (good) / Low**, no open Critical, High or Medium. Open residual (Low): the tenant row lock does not serialise a host limit spanning several tenants |
| Residual | Host firewall for the admin prefix, every `web_ui.tenant_paths` path and `/api/uptime`; `block_private_urls: false` re-opens SSRF to private networks by design; `status_page.default_public: true` keeps tenant status pages public unless a tenant opts out; URL secrets outside userinfo / credential-like query names are not masked (also in stored check messages); `limits.max_monitors` defaults to 0 (no quota; the scan stays bounded by `max_scan_seconds`); a host `security.access_checker` or `TenantLimitsInterface` is trusted as written; `StatusPageMonitorsEvent` listeners can still hide monitors (only narrowing is enforced) |

### Findings (2026-10-27, all fixed in PR #121)

| Id | Severity | Finding | Fix |
| -- | -------- | ------- | --- |
| M1 | Medium | Unbounded timeout / body / redirects, no per-monitor isolation in the shared scan | `CheckLimits` (60 s, 20 redirects, 1 MiB keyword-only body), per-monitor try/catch, throwing checks stored as `unknown` |
| N1 | Medium | An unstorable result (e.g. DNS TXT with invalid UTF-8) closed the entity manager for the whole scan, every tick | `CheckResultDto::sanitized()` (valid, bounded UTF-8); `DueChecksRunner` resets the manager, reschedules the monitor (DQL) and reloads the rest |
| L1 | Low | Form-Type CSRF fail-open when the host disables form CSRF | `CsrfProtectionPass` |
| L2 | Low | `Tenant::enabled` ignored | `findDue()` filter, status page 404 |
| L3 | Low | Certificate-expiry probe re-resolved the host | Peer certificate chain of the validated connection |
| L4 | Low | Proxy hostname not pinned | Resolved once, validated, pinned IP |
| L5 | Low | Status page public for every tenant | Per-tenant visibility + `status_page.default_public`; uniform 404 |
| L6 | Low | Tenant index unfiltered under a tenant-aware checker | Filtered with `canAccessTenant()` |
| L7 | Low | Backup export secrets, uncapped import, raw error flash | Redaction, 2 MB / 1000 rows, model constraints, generic flash |
| N2 | Low | Query-string tokens / request body kept, raw `@` userinfo leak | Last-`@` userinfo, credential-like query values, body dropped in exports |
| N3 | Low | `web_ui.enabled: false` kept the admin mutation routes | Route loader drops them; subscriber answers 404 |
| N4 | Low | No default scan budget | `checks.max_scan_seconds` default 300 |

### Findings (2026-10-27, 1.12.x delta `af6692d`, fixed on branch `sec-quota`)

| Id | Severity | Finding | Fix |
| -- | -------- | ------- | --- |
| P1 | Low | An empty role list allowed everyone (`access_roles: []` + empty area list) | Empty lists never grant; an area with both lists empty is denied; every list empty with the web UI on fails the container compile |
| Q1 | Low | Backup import ignored `limits.max_monitors` and `limits.min_interval_seconds` | Rows beyond the remaining quota (groups not counted, group overwritten into a check included) are skipped and counted as `over_quota` (warning flash); intervals raised to the tenant minimum |
| Q2 | Low | Editing a group into a check bypassed `max_monitors` (groups are not counted) | The type change needs a free slot (form error otherwise) |
| Q3 | Low | Count-then-insert race on New monitor / import | `TenantQuota::withTenantLock()`: one transaction, PESSIMISTIC_WRITE lock on the tenant row, quota counted again after the lock |
| I1 | Info | `StatusPageMonitorsEvent` listeners could add monitors of another tenant or paused ones | The page re-filters the listener result (same tenant, not paused) |
| I2 | Info | A URL without a scheme was only caught by the check | HTTP(S) monitors validate a full `http://` / `https://` URL with a host (`form.monitor.url_invalid`; backup rows too) |
| I3 | Info | Transport errors stored the target URL with its credentials in the check message | `CheckResultDto::sanitized()` masks URLs in the message and metadata (`SecretRedactor::maskUrlsInText()`) |

### Findings (2026-11-06, 1.21.0 host hooks, Appendix GU, fixed on PR #149, re-verified at `80747e4`)

| Id | Severity | Finding | Fix |
| -- | -------- | ------- | --- |
| GU-M1 | Medium | `MONITOR_QUOTA_CHECK` avoidable by editing a monitor (`paused` unchecked, group into check, type change) and by backup import | Edit and import dispatch `resume` / `create`, per row in an import; a denied row is not written and is counted as `quota_denied` |
| GU-L1 | Low | Resume check outside any lock | Runs through `TenantQuota::withTenantLock()`, as do edits with a check and group creation |
| GU-L2 | Low | `canViewMonitor` did not narrow the monitor page (unshared children, parent name, push ingest URL) | `Security\MonitorReadScope`: children by `canViewMonitor()`, parent and URL by `canAccessTenant()` |
| GU-L3 | Low | Provisioner got an unvalidated slug, on POST before CSRF | 404 for a slug outside `SLUG_PATTERN` before it (the pattern also stops accepting a trailing newline); unsafe requests never provision. It still runs on GET for readers: documented |
| GU-I1 | Info | `strict_tenant_paths` scope | Documented: admin routes only |
| GU-I2 | Info | Dashboard rows are not filtered by `canViewMonitor` | Documented: left to `canAccessTenant()` |
| GU-I3 | Info | A throwing quota listener closes the EntityManager | Documented: call `deny()` |
| GU-I4 | Info | This file did not mention the hooks | This section and the threat model above |
| GU-I5 | Info | Slug case on API routes without a requirement (case-insensitive collation) | Not changed for default config. With a provisioner the subscriber's slug check answers 404 first |
| GU-I6 | Info | Slot templates get the raw `monitor` | Documented; masked `monitor_safe` added |
