<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Servers;

use function mb_substr;
use function trim;

/**
 * Filters and order of the servers overview (since 1.41). Built from whitelisted values only: the controller maps the
 * query parameters through the enums, so a raw parameter never reaches the ordering.
 */
final readonly class ServersCriteria
{
    /** Longest name filter kept. */
    public const MAX_NAME = 100;

    /** The name filter, trimmed and capped ('' = none). */
    public string $name;

    /**
     * @param ServerStatus|null $status Only servers in this status
     * @param ServersBreach|null $breach Only servers with a metric at warning or critical
     * @param string $name Only servers whose name contains this text (case-insensitive)
     * @param ServersSort $sort Sort key
     * @param bool $descending Reverse the sort key (ignored by {@see ServersSort::Problem})
     */
    public function __construct(
        public ?ServerStatus $status = null,
        public ?ServersBreach $breach = null,
        string $name = '',
        public ServersSort $sort = ServersSort::Problem,
        public bool $descending = false,
    ) {
        $this->name = mb_substr(trim($name), 0, self::MAX_NAME);
    }
}
