<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Support;

use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfig;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface;

/**
 * Host-style provider whose answer the test changes between two uses of the same service instance (a value saved in
 * the database while a FrankenPHP worker keeps the container alive). `$calls` counts the reads.
 */
final class MutableUptimeMonitorConfigProvider implements UptimeMonitorConfigProviderInterface
{
    public int $calls = 0;

    public function __construct(public UptimeMonitorConfig $config = new UptimeMonitorConfig())
    {
    }

    /**
     * @param array<string, mixed> $values
     */
    public function set(array $values): void
    {
        $this->config = new UptimeMonitorConfig($values);
    }

    public function current(): UptimeMonitorConfig
    {
        ++$this->calls;

        return $this->config;
    }
}
