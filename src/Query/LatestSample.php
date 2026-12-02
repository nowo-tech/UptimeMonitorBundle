<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Query;

use DateTimeImmutable;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;

/**
 * The latest stored check of a monitor with the metrics it carries (since 1.41, servers overview): plain values, never
 * an entity.
 */
final readonly class LatestSample
{
    /**
     * @param DateTimeImmutable $checkedAt When the check ran
     * @param CheckStatus $status Its result
     * @param array<string, mixed>|null $metadata The sample of a push check (null: the check carries none)
     */
    public function __construct(
        public DateTimeImmutable $checkedAt,
        public CheckStatus $status,
        public ?array $metadata = null,
    ) {
    }
}
