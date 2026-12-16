<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Service;

use LogicException;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Service\CheckExecutorService;
use Nowo\UptimeMonitorBundle\Service\DueChecksRunner;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use ReflectionClass;
use RuntimeException;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\SharedLockInterface;
use Symfony\Component\Lock\Store\InMemoryStore;

/**
 * 1.45 (Beacon spec 298 FR-008): a due-check scan takes a non-blocking lock of `scheduler.lock` when one is set.
 */
#[CoversClass(DueChecksRunner::class)]
final class DueChecksRunnerLockTest extends TestCase
{
    public function testAScanWhileTheLockIsHeldIsSkippedWithALogLine(): void
    {
        $factory = new LockFactory(new InMemoryStore());
        $held    = $factory->createLock(DueChecksRunner::LOCK_KEY);
        self::assertTrue($held->acquire());

        $repo = $this->createMock(MonitorRepository::class);
        $repo->expects(self::never())->method('findDue');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('info')->with(self::stringContains('skipped'));

        self::assertSame(0, $this->runner($repo, $factory, 300, $logger)->runDueChecks());
        self::assertTrue($held->isAcquired(), 'the holder keeps its lock');
    }

    public function testAScanTakesAndReleasesTheLock(): void
    {
        $factory = new LockFactory(new InMemoryStore());
        $repo    = $this->createMock(MonitorRepository::class);
        $repo->expects(self::exactly(2))->method('findDue')->willReturnCallback(static function () use ($factory): array {
            self::assertFalse($factory->createLock(DueChecksRunner::LOCK_KEY)->acquire(), 'held during the scan');

            return [];
        });

        self::assertSame(0, $this->runner($repo, $factory, 300)->runDueChecks());
        // Unbounded scans (max_scan_seconds 0) take the lock too, and it was released after the first one.
        self::assertSame(0, $this->runner($repo, $factory, 0)->runDueChecks());
        self::assertTrue($factory->createLock(DueChecksRunner::LOCK_KEY)->acquire());
    }

    public function testTheLockIsReleasedWhenTheScanFails(): void
    {
        $factory = new LockFactory(new InMemoryStore());
        $repo    = $this->createMock(MonitorRepository::class);
        $repo->method('findDue')->willThrowException(new RuntimeException('db down'));

        try {
            $this->runner($repo, $factory, 300)->runDueChecks();
            self::fail('The scan failure must propagate.');
        } catch (RuntimeException) {
            self::assertTrue($factory->createLock(DueChecksRunner::LOCK_KEY)->acquire());
        }
    }

    public function testWithoutAFactoryScansAreNotLocked(): void
    {
        $repo = $this->createMock(MonitorRepository::class);
        $repo->expects(self::once())->method('findDue')->willReturn([]);

        self::assertSame(0, $this->runner($repo, null, 300)->runDueChecks());
    }

    private function runner(MonitorRepository $repo, ?LockFactory $factory, int $maxScanSeconds, ?LoggerInterface $logger = null): DueChecksRunner
    {
        $executor = (new ReflectionClass(CheckExecutorService::class))->newInstanceWithoutConstructor();

        return new DueChecksRunner($repo, $executor, true, new MockClock(), $maxScanSeconds, $logger ?? $this->createMock(LoggerInterface::class), null, $factory);
    }

    public function testTheLockIsRefreshedBeforeAMonitorWhenHalfOfItsLifetimeIsGone(): void
    {
        $lock = $this->createMock(SharedLockInterface::class);
        $lock->method('acquire')->willReturn(true);
        // lifetime = 300 + 60 + 30 = 390: 100 s left is under half, 300 s is not.
        $lock->method('getRemainingLifetime')->willReturnOnConsecutiveCalls(100.0, 300.0);
        $lock->expects(self::once())->method('refresh');
        $lock->expects(self::once())->method('release');
        $factory = $this->createMock(LockFactory::class);
        $factory->expects(self::once())->method('createLock')->with(DueChecksRunner::LOCK_KEY, 390.0)->willReturn($lock);

        $tenant = new Tenant('main', 'Main');
        $repo   = $this->createMock(MonitorRepository::class);
        $repo->method('findDue')->willReturn([
            new Monitor($tenant, 'A', MonitorType::Https, 'https://a.test'),
            new Monitor($tenant, 'B', MonitorType::Https, 'https://b.test'),
        ]);

        $this->runner($repo, $factory, 300)->runDueChecks();
    }

    public function testAFailingReleaseNeitherHidesTheScanExceptionNorFailsAGoodScan(): void
    {
        $lock = $this->createMock(SharedLockInterface::class);
        $lock->method('acquire')->willReturn(true);
        $lock->method('release')->willThrowException(new RuntimeException('store gone'));
        $factory = $this->createMock(LockFactory::class);
        $factory->method('createLock')->willReturn($lock);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::exactly(2))->method('warning')->with(self::stringContains('could not be released'), self::callback(static fn (array $c): bool => $c['error'] === RuntimeException::class));

        $ok = $this->createMock(MonitorRepository::class);
        $ok->method('findDue')->willReturn([]);
        self::assertSame(0, $this->runner($ok, $factory, 300, $logger)->runDueChecks());

        $failing = $this->createMock(MonitorRepository::class);
        $failing->method('findDue')->willThrowException(new LogicException('scan failed'));
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('scan failed');
        $this->runner($failing, $factory, 300, $logger)->runDueChecks();
    }
}
