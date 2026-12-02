<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Servers;

use DateTimeImmutable;

use function array_column;
use function array_filter;
use function in_array;

/**
 * One server of the overview (since 1.41): plain values, never an entity.
 */
final readonly class ServerRow
{
    /** Metric keys of {@see self::$metrics}, in column order. */
    public const METRICS = ['cpu', 'memory', 'swap', 'load', 'disk'];

    /**
     * @param int $id Monitor id
     * @param string $tenantSlug Slug of its tenant
     * @param string $tenantName Display name of its tenant
     * @param string $name Monitor name
     * @param ServerStatus $status Status (no data when no push in the expected interval)
     * @param DateTimeImmutable|null $lastPushAt Time of the last push (null: never)
     * @param array<string, array{value: float, level: string}|null> $metrics Value and level (`ok`, `warn`, `critical`) of cpu, memory, swap, load (per core) and the busiest disk; null: no value
     * @param string|null $diskMount Mount of the busiest disk
     * @param list<string> $breached Metric keys at warning or critical
     */
    public function __construct(
        public int $id,
        public string $tenantSlug,
        public string $tenantName,
        public string $name,
        public ServerStatus $status,
        public ?DateTimeImmutable $lastPushAt,
        public array $metrics,
        public ?string $diskMount,
        public array $breached,
    ) {
    }

    /**
     * Whether a metric is at warning or critical.
     */
    public function isBreached(): bool
    {
        return $this->breached !== [];
    }

    /**
     * The worst level of the row's metrics: `critical`, `warn`, `ok`, or `none` without any value.
     */
    public function worstLevel(): string
    {
        $levels = array_column(array_filter($this->metrics), 'level');

        return match (true) {
            in_array('critical', $levels, true) => 'critical',
            in_array('warn', $levels, true)     => 'warn',
            $levels === []                      => 'none',
            default                             => 'ok',
        };
    }
}
