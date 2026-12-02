<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Command;

use Doctrine\ORM\EntityManagerInterface;
use Nowo\UptimeMonitorBundle\Command\SeedDemoCommand;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Repository\TenantRepository;
use Nowo\UptimeMonitorBundle\Service\DemoSeedService;
use Nowo\UptimeMonitorBundle\Tests\Unit\Support\SyncDispatcherTestTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(SeedDemoCommand::class)]
final class SeedDemoCommandTest extends TestCase
{
    use SyncDispatcherTestTrait;

    public function testExecuteReportsCreatedMonitors(): void
    {
        $tenant = new Tenant('acme', 'Acme');

        $tenantRepo = $this->getMockBuilder(TenantRepository::class)
            ->onlyMethods(['findOneBySlug'])
            ->disableOriginalConstructor()
            ->getMock();
        $tenantRepo->method('findOneBySlug')->willReturn($tenant);

        $monitorRepo = $this->getMockBuilder(MonitorRepository::class)
            ->onlyMethods(['findOneBy'])
            ->disableOriginalConstructor()
            ->getMock();
        $monitorRepo->method('findOneBy')->willReturn(null);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('persist');
        $em->method('flush');

        $command = new SeedDemoCommand(
            new DemoSeedService($em, $tenantRepo, $monitorRepo),
            $this->pollingSyncDispatcher(),
        );
        $tester = new CommandTester($command);
        $tester->execute(['--tenant' => 'acme', '--name' => 'Acme Corp']);

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('acme', $tester->getDisplay());
    }

    public function testServersOptionAlsoSeedsTheServerHealthMonitors(): void
    {
        $tenant     = new Tenant('acme', 'Acme');
        $tenantRepo = $this->createStub(TenantRepository::class);
        $tenantRepo->method('findOneBySlug')->willReturn($tenant);
        $monitorRepo = $this->createStub(MonitorRepository::class);
        $monitorRepo->method('findOneBy')->willReturn(null);

        $command = new SeedDemoCommand(new DemoSeedService($this->createMock(EntityManagerInterface::class), $tenantRepo, $monitorRepo), $this->pollingSyncDispatcher());
        $tester  = new CommandTester($command);

        $tester->execute(['--tenant' => 'acme', '--servers' => true]);
        self::assertStringContainsString('Server health monitors of "acme" ready (2 new)', $tester->getDisplay());

        $plain = new CommandTester($command);
        $plain->execute(['--tenant' => 'acme']);
        self::assertStringNotContainsString('Server health monitors', $plain->getDisplay());
    }

    public function testItRefusesInProdUnlessForced(): void
    {
        $tenantRepo = $this->createStub(TenantRepository::class);
        $tenantRepo->method('findOneBySlug')->willReturn(new Tenant('acme', 'Acme'));
        $monitorRepo = $this->createStub(MonitorRepository::class);
        $monitorRepo->method('findOneBy')->willReturn(null);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::atLeastOnce())->method('persist');

        $command = new SeedDemoCommand(new DemoSeedService($em, $tenantRepo, $monitorRepo), $this->pollingSyncDispatcher(), 'prod');
        $tester  = new CommandTester($command);

        self::assertSame(1, $tester->execute(['--tenant' => 'acme', '--fresh' => true, '--servers' => true]));
        self::assertStringContainsString('Refusing to seed demo data in the prod environment', $tester->getDisplay());

        self::assertSame(0, $tester->execute(['--tenant' => 'acme', '--force-prod' => true]));
    }
}
