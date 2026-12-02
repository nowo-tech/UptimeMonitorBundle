<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Servers;

/**
 * Threshold filter of the servers overview (since 1.41): the servers with a metric at warning or critical level.
 */
enum ServersBreach: string
{
    /** Any metric (CPU, memory, swap, load, disk) at warning or critical. */
    case Any = 'any';

    case Cpu = 'cpu';

    case Memory = 'memory';

    case Disk = 'disk';
}
