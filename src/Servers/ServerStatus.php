<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Servers;

/**
 * Status of a server health monitor in the servers overview (since 1.41). Declared in the order the default list shows
 * them: no data first, then down.
 */
enum ServerStatus: string
{
    /** No push in the expected interval (interval plus grace), or none yet. */
    case NoData = 'no_data';

    case Down = 'down';

    case Degraded = 'degraded';

    case Up = 'up';

    case Paused = 'paused';
}
