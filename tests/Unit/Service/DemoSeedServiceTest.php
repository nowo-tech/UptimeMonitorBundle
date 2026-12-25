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
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Repository\TenantRepository;
use Nowo\UptimeMonitorBundle\Service\DemoSeedService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

use function array_filter;
use function array_map;
use function array_values;

#[CoversClass(DemoSeedService::class)]
final class DemoSeedServiceTest extends TestCase
{
    public function testSeedCreatesTenantAndMonitors(): void
    {
        $tenantRepository = $this->createMock(TenantRepository::class);
        $tenantRepository->method('findOneBySlug')->willReturn(null);

        $monitorRepository = $this->createMock(MonitorRepository::class);
        $monitorRepository->method('findOneBy')->willReturn(null);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::atLeastOnce())->method('persist');
        $entityManager->expects(self::atLeastOnce())->method('flush');

        $service = new DemoSeedService($entityManager, $tenantRepository, $monitorRepository);
        $result  = $service->seed('main', 'Main');

        self::assertSame('main', $result['tenant']->getSlug());
        self::assertSame(3, $result['monitors_created']);
    }

    public function testFreshSeedRemovesMonitorsBeforeCreate(): void
    {
        $tenant = new Tenant('main', 'Main');

        $tenantRepository = $this->createMock(TenantRepository::class);
        $tenantRepository->method('findOneBySlug')->willReturn($tenant);

        $child             = new Monitor($tenant, 'Old', MonitorType::Https, 'https://example.test');
        $fromFile          = (new Monitor($tenant, 'Agent', MonitorType::Push, ''))->markFileManaged('vps-1.resources');
        $monitorRepository = $this->createMock(MonitorRepository::class);
        $monitorRepository->method('findByTenantSlug')->willReturn([$child, $fromFile]);
        $monitorRepository->method('findOneBy')->willReturn(null);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        // A file-managed monitor survives the demo reset (audit FI-I8).
        $entityManager->expects(self::once())->method('remove')->with($child);
        $entityManager->expects(self::atLeastOnce())->method('persist');
        $entityManager->expects(self::atLeastOnce())->method('flush');

        $service = new DemoSeedService($entityManager, $tenantRepository, $monitorRepository);
        $result  = $service->freshSeed();

        self::assertSame(1, $result['monitors_removed']);
        self::assertSame(3, $result['monitors_created']);
    }

    public function testSeedSkipsExistingMonitors(): void
    {
        $tenant = new Tenant('main', 'Main');

        $tenantRepository = $this->createMock(TenantRepository::class);
        $tenantRepository->method('findOneBySlug')->willReturn($tenant);

        $monitorRepository = $this->createMock(MonitorRepository::class);
        $monitorRepository->method('findOneBy')->willReturnCallback(
            static fn (array $criteria): Monitor => new Monitor(
                $tenant,
                (string) ($criteria['name'] ?? 'existing'),
                $criteria['type'] ?? MonitorType::Http,
                'target',
            ),
        );

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');

        $service = new DemoSeedService($entityManager, $tenantRepository, $monitorRepository);
        $result  = $service->seed();

        self::assertSame(0, $result['monitors_created']);
    }

    public function testSeedServersCreatesTwoPushMonitorsWithAnHourOfHistory(): void
    {
        $tenantRepository = $this->createStub(TenantRepository::class);
        $tenantRepository->method('findOneBySlug')->willReturn(null);
        $monitorRepository = $this->createStub(MonitorRepository::class);
        $monitorRepository->method('findOneBy')->willReturn(null);

        $persisted     = [];
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });
        $clock   = new MockClock(new DateTimeImmutable('2026-12-01 12:00:00'));
        $service = new DemoSeedService($entityManager, $tenantRepository, $monitorRepository, $clock);

        $result = $service->seedServers('main', 'Main');

        self::assertSame(2, $result['monitors_created']);
        self::assertSame('main', $result['tenant']->getSlug());
        $monitors = array_values(array_filter($persisted, static fn (object $e): bool => $e instanceof Monitor));
        $checks   = array_values(array_filter($persisted, static fn (object $e): bool => $e instanceof CheckResult));
        self::assertSame(['demo_server_web', 'demo_server_db'], array_map(static fn (Monitor $m): string => $m->getName(), $monitors));
        self::assertSame([MonitorType::Push, MonitorType::Push], array_map(static fn (Monitor $m): MonitorType => $m->getType(), $monitors));
        self::assertCount(120, $checks, 'one check a minute for an hour, per server');
        self::assertEquals(new DateTimeImmutable('2026-12-01 12:00:00'), $monitors[0]->getPushLastAt());
        self::assertSame(CheckStatus::Up, $monitors[0]->getLastKnownStatus());
        self::assertSame(CheckStatus::Degraded, $monitors[1]->getLastKnownStatus());
        self::assertSame(92.0, $monitors[1]->getPushSample()['mem_pct'] ?? null);
        self::assertEquals(new DateTimeImmutable('2026-12-01 11:00:00'), $monitors[0]->getStatusChangedAt(), 'since the oldest sample');
    }

    public function testAReSeedStoresTheSeededTimeOnlyWhenItChangesTheStatus(): void
    {
        $tenant           = new Tenant('main', 'Main');
        $web              = (new Monitor($tenant, 'demo_server_web', MonitorType::Push, ''))->setLastKnownStatus(CheckStatus::Up)->setStatusChangedAt(new DateTimeImmutable('2026-11-30 08:00:00'));
        $db               = (new Monitor($tenant, 'demo_server_db', MonitorType::Push, ''))->setLastKnownStatus(CheckStatus::Down)->setStatusChangedAt(new DateTimeImmutable('2026-11-30 08:00:00'));
        $servers          = ['demo_server_web' => $web, 'demo_server_db' => $db];
        $tenantRepository = $this->createStub(TenantRepository::class);
        $tenantRepository->method('findOneBySlug')->willReturn($tenant);
        $monitorRepository = $this->createStub(MonitorRepository::class);
        $monitorRepository->method('findOneBy')->willReturnCallback(static fn (array $criteria): Monitor => $servers[(string) $criteria['name']]);
        $service = new DemoSeedService($this->createStub(EntityManagerInterface::class), $tenantRepository, $monitorRepository, new MockClock(new DateTimeImmutable('2026-12-01 12:00:00')));

        $service->seedServers();

        self::assertEquals(new DateTimeImmutable('2026-11-30 08:00:00'), $web->getStatusChangedAt(), 'still up: the stored time is kept');
        self::assertSame(CheckStatus::Degraded, $db->getLastKnownStatus());
        self::assertEquals(new DateTimeImmutable('2026-12-01 12:00:00'), $db->getStatusChangedAt(), 'down to degraded: the seeded time');

        $web->setStatusChangedAt(null);
        $service->seedServers();
        self::assertEquals(new DateTimeImmutable('2026-12-01 12:00:00'), $web->getStatusChangedAt(), 'no stored time: the seeded time');
    }

    public function testSeedServersIsIdempotent(): void
    {
        $tenant           = new Tenant('main', 'Main');
        $tenantRepository = $this->createStub(TenantRepository::class);
        $tenantRepository->method('findOneBySlug')->willReturn($tenant);
        $monitorRepository = $this->createStub(MonitorRepository::class);
        $monitorRepository->method('findOneBy')->willReturnCallback(static fn (array $criteria): Monitor => new Monitor($tenant, (string) $criteria['name'], MonitorType::Push, ''));

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $service = new DemoSeedService($entityManager, $tenantRepository, $monitorRepository, new MockClock(new DateTimeImmutable('2026-12-01 12:00:00')));

        self::assertSame(0, $service->seedServers()['monitors_created'], 'an existing server only gets a fresh push, no second history');
    }
}
