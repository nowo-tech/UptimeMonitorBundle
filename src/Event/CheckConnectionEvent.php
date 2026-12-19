<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Event;

use Nowo\UptimeMonitorBundle\Enum\MonitorType;

/**
 * A TCP or SSL (TLS) check opened, or tried to open, a connection to its target (since 1.46). Dispatched once per
 * attempt, right after it, so a host can count these outbound connections next to the HTTP requests it counts on the
 * HTTP client of the checks (`checks.http_client`). A target refused before connecting (SSRF guard, unresolvable
 * host, invalid SPKI pins) makes no attempt and dispatches nothing.
 *
 * It carries scalars only: never a credential, a certificate or a check result beyond `connected`. Listeners run
 * inside the check; keep them cheap. A listener that throws is logged as a warning (exception class only) and never
 * changes the check result.
 */
final readonly class CheckConnectionEvent
{
    /**
     * Creates the event of one connection attempt.
     *
     * @param MonitorType $type MonitorType::Tcp or MonitorType::Ssl
     * @param string $tenantSlug Tenant of the monitor
     * @param int|null $monitorId Monitor id (null for a monitor that is not persisted)
     * @param string $host Host the monitor targets (as configured, before resolution)
     * @param int $port Port of the connection
     * @param bool $connected Whether the TCP connection (and, for SSL, the verified TLS handshake) succeeded
     * @param int $latencyMs Duration of the attempt in milliseconds
     */
    public function __construct(
        public MonitorType $type,
        public string $tenantSlug,
        public ?int $monitorId,
        public string $host,
        public int $port,
        public bool $connected,
        public int $latencyMs,
    ) {
    }
}
