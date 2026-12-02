<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Servers;

/**
 * The answer of {@see ServersOverview::overview()} (since 1.41): the servers and whether the scope held more than the
 * overview reads ({@see ServersOverview::MAX_SERVERS}), so a page can say the list is cut.
 */
final readonly class ServersResult
{
    /**
     * @param list<ServerRow> $rows The servers, filtered and sorted
     * @param bool $truncated Whether more monitors than the overview reads are in scope
     */
    public function __construct(
        public array $rows,
        public bool $truncated = false,
    ) {
    }
}
