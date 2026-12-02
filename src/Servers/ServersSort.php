<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Servers;

/**
 * Sort keys of the servers overview (since 1.41), the whitelist of the `sort` query parameter: nothing else is ever
 * used to order the list. Ties are always broken by name, then id.
 */
enum ServersSort: string
{
    /** No data first, then down, then breached, then up, then paused; then by name. */
    case Problem = 'problem';

    case Name = 'name';

    case Status = 'status';

    case LastPush = 'last_push';

    case Cpu = 'cpu';

    case Memory = 'memory';

    case Load = 'load';

    case Disk = 'disk';
}
