<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Service;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Repository\IncidentRepository;
use Nowo\UptimeMonitorBundle\Service\NotificationService;
use Nowo\UptimeMonitorBundle\Service\StatusTransitionService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Since 1.47: the time of the last status change is stored on the monitor at the transition, never moved back and
 * left alone while the status stays the same.
 */
#[CoversClass(StatusTransitionService::class)]
final class StatusChangedAtTest extends TestCase
{
    private Monitor $monitor;

    private StatusTransitionService $service;

    protected function setUp(): void
    {
        $this->monitor = new Monitor(new Tenant('main', 'Main'), 'Site', MonitorType::Https, 'https://example.test');
        $this->service = new StatusTransitionService(
            $this->createMock(EntityManagerInterface::class),
            $this->createMock(IncidentRepository::class),
            $this->createMock(NotificationService::class),
            ['enabled' => false, 'cooldown_seconds' => 300],
        );
    }

    public function testTheFirstCheckAndEveryChangeStoreTheCheckTime(): void
    {
        self::assertNull($this->monitor->getStatusChangedAt());

        $this->check(CheckStatus::Up, '2026-12-24 08:00:00');
        self::assertEquals(new DateTimeImmutable('2026-12-24 08:00:00'), $this->monitor->getStatusChangedAt(), 'the first check');

        $this->check(CheckStatus::Up, '2026-12-24 08:01:00');
        self::assertEquals(new DateTimeImmutable('2026-12-24 08:00:00'), $this->monitor->getStatusChangedAt(), 'same status: untouched');

        $this->check(CheckStatus::Down, '2026-12-24 10:42:00');
        self::assertEquals(new DateTimeImmutable('2026-12-24 10:42:00'), $this->monitor->getStatusChangedAt(), 'up to down');

        $this->check(CheckStatus::Degraded, '2026-12-24 10:43:00');
        self::assertEquals(new DateTimeImmutable('2026-12-24 10:43:00'), $this->monitor->getStatusChangedAt(), 'down to degraded is a change too');

        $this->check(CheckStatus::Up, '2026-12-24 11:00:00');
        self::assertEquals(new DateTimeImmutable('2026-12-24 11:00:00'), $this->monitor->getStatusChangedAt(), 'recovery');
    }

    public function testAnOlderCheckCommittedLaterClearsTheTime(): void
    {
        $this->check(CheckStatus::Down, '2026-12-24 10:42:00');
        // A check whose network step started before the stored change, committed after it: the status still flips
        // (1.46 semantics), the stored time belongs to the other status, so it is cleared, never kept wrong.
        $this->check(CheckStatus::Up, '2026-12-24 10:41:00');

        self::assertSame(CheckStatus::Up, $this->monitor->getLastKnownStatus());
        self::assertNull($this->monitor->getStatusChangedAt());

        $this->check(CheckStatus::Up, '2026-12-24 10:43:00');
        self::assertNull($this->monitor->getStatusChangedAt(), 'same status: still no since');

        $this->check(CheckStatus::Down, '2026-12-24 10:44:00');
        self::assertEquals(new DateTimeImmutable('2026-12-24 10:44:00'), $this->monitor->getStatusChangedAt(), 'the next change stores it again');
    }

    public function testAChangeAtTheSameSecondKeepsTheTime(): void
    {
        $this->check(CheckStatus::Down, '2026-12-24 10:42:00');
        $this->check(CheckStatus::Up, '2026-12-24 10:42:00');

        self::assertEquals(new DateTimeImmutable('2026-12-24 10:42:00'), $this->monitor->getStatusChangedAt());
    }

    public function testAReplayedUnitWritesTheSameValue(): void
    {
        $this->monitor->setLastKnownStatus(CheckStatus::Up);
        $result = new CheckResult($this->monitor, CheckStatus::Down, 10, 503, 'down', null, new DateTimeImmutable('2026-12-24 10:42:00'));

        $this->service->handleAfterCheckInUnit($this->monitor, $result);
        // The replay works on the state read again under the lock: the 1.46 status, the time of the failed attempt kept.
        $this->monitor->setLastKnownStatus(CheckStatus::Up);
        $this->service->handleAfterCheckInUnit($this->monitor, $result);

        self::assertEquals(new DateTimeImmutable('2026-12-24 10:42:00'), $this->monitor->getStatusChangedAt());
    }

    private function check(CheckStatus $status, string $at): void
    {
        $this->service->handleAfterCheckInUnit($this->monitor, new CheckResult($this->monitor, $status, 10, null, null, null, new DateTimeImmutable($at)));
    }
}
