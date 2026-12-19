<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Support;

use Nowo\UptimeMonitorBundle\Event\CheckConnectionEvent;

/**
 * Listener that records every {@see CheckConnectionEvent} (tests only).
 */
final class ConnectionEventRecorder
{
    /** @var list<CheckConnectionEvent> */
    public array $events = [];

    public function __invoke(CheckConnectionEvent $event): void
    {
        $this->events[] = $event;
    }
}
