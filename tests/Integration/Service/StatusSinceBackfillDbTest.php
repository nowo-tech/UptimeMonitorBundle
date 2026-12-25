<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Integration\Service;

use DateTimeImmutable;
use Doctrine\DBAL\Configuration as DbalConfiguration;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\UptimeMonitorBundle\Command\BackfillStatusSinceCommand;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Service\StatusSinceBackfillService;
use Nowo\UptimeMonitorBundle\Tests\Support\BeforeStatementMiddleware;
use Nowo\UptimeMonitorBundle\Tests\Support\SqliteEntityManagerFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * 1.47: `nowo:uptime:backfill-status-since` fills the change time of monitors stored before 1.47 from their kept check
 * results, once: the first check after the latest one with another status; null when none differs.
 */
#[Group('db')]
#[CoversClass(StatusSinceBackfillService::class)]
#[CoversClass(BackfillStatusSinceCommand::class)]
final class StatusSinceBackfillDbTest extends TestCase
{
    private EntityManagerInterface $em;
    private Tenant $main;
    private Tenant $other;

    protected function setUp(): void
    {
        $this->em    = SqliteEntityManagerFactory::create();
        $this->main  = new Tenant('main', 'Main');
        $this->other = new Tenant('other', 'Other');
        $this->em->persist($this->main);
        $this->em->persist($this->other);
        $this->em->flush();
    }

    public function testTheTimeComesFromTheKeptResultsAndOnlyNullTimesAreFilled(): void
    {
        $changed   = $this->monitor($this->main, 'changed', CheckStatus::Down, ['up' => '09:00', 'down' => '09:01', 'down2' => '09:02']);
        $unchanged = $this->monitor($this->main, 'unchanged', CheckStatus::Up, ['up' => '09:00', 'up2' => '09:05']);
        $stored    = $this->monitor($this->main, 'stored', CheckStatus::Down, ['up' => '09:00', 'down' => '09:01']);
        $stored->setStatusChangedAt(new DateTimeImmutable('2026-12-24 12:00:00'));
        $never    = $this->monitor($this->main, 'never', null, []);
        $foreign  = $this->monitor($this->other, 'foreign', CheckStatus::Down, ['up' => '09:00', 'down' => '09:03']);
        $mismatch = $this->monitor($this->main, 'mismatch', CheckStatus::Up, ['up' => '09:00', 'down' => '09:04']);
        $this->em->flush();
        $service = new StatusSinceBackfillService($this->em);

        self::assertSame(['scanned' => 3, 'filled' => 1], $service->backfill('main', 1), 'keyset pages of one');

        self::assertSame('2026-12-24 09:01:00', $this->since($changed));
        self::assertNull($this->since($unchanged), 'no other status kept: no change time');
        self::assertSame('2026-12-24 12:00:00', $this->since($stored), 'a stored time is never touched');
        self::assertNull($this->since($never));
        self::assertNull($this->since($foreign), 'another tenant');
        self::assertNull($this->since($mismatch), 'the latest result is not the known status');

        $tester = new CommandTester(new BackfillStatusSinceCommand($service));
        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('Filled the status change time of 1 of 3 monitor(s)', $tester->getDisplay());
        self::assertSame('2026-12-24 09:03:00', $this->since($foreign));

        self::assertSame(['scanned' => 2, 'filled' => 0], $service->backfill(), 'a second run writes nothing');
    }

    public function testATimeStoredBetweenTheListAndTheLockIsKept(): void
    {
        $race     = new BeforeStatementMiddleware();
        $em       = SqliteEntityManagerFactory::create((new DbalConfiguration())->setMiddlewares([$race]));
        $this->em = $em;
        $tenant   = new Tenant('main', 'Main');
        $em->persist($tenant);
        $monitor = $this->monitor($tenant, 'raced', CheckStatus::Down, ['up' => '09:00', 'down' => '09:01']);
        $em->flush();
        // After the candidate list, before the row lock: a check stores its own change time.
        $race->before('status_changed_at IS NULL', static function () use ($race, $em, $monitor): void {
            $race->before('uptime_monitor', static function () use ($em, $monitor): void {
                $em->getConnection()->executeStatement("UPDATE uptime_monitor SET status_changed_at = '2026-12-24 12:00:00' WHERE id = " . (int) $monitor->getId());
            });
        });

        self::assertSame(['scanned' => 1, 'filled' => 0], (new StatusSinceBackfillService($em))->backfill());
        self::assertSame('2026-12-24 12:00:00', $this->since($monitor));
    }

    public function testResultsOnTheSameSecondAreOrderedByTheirId(): void
    {
        // Known up; the latest other status (down) and the up after it were stored on the same second.
        $monitor = $this->monitor($this->main, 'tie', CheckStatus::Up, ['up' => '09:00', 'down' => '09:01', 'up2' => '09:01', 'up3' => '09:02']);
        // The reverse order on the same second: the latest result is down, not the known status.
        $reverse = $this->monitor($this->main, 'reverse', CheckStatus::Up, ['up' => '09:01', 'down' => '09:01']);
        $this->em->flush();

        self::assertSame(['scanned' => 2, 'filled' => 1], (new StatusSinceBackfillService($this->em))->backfill());
        self::assertSame('2026-12-24 09:01:00', $this->since($monitor), 'the up stored after the down on 09:01');
        self::assertNull($this->since($reverse));
    }

    public function testAnUnknownTenantFails(): void
    {
        $tester = new CommandTester(new BackfillStatusSinceCommand(new StatusSinceBackfillService($this->em)));

        self::assertSame(Command::FAILURE, $tester->execute(['--tenant' => 'nope']));
        self::assertStringContainsString('Tenant "nope" not found', $tester->getDisplay());
    }

    public function testAnEmptyTenantOptionIsRefused(): void
    {
        $tester = new CommandTester(new BackfillStatusSinceCommand(new StatusSinceBackfillService($this->em)));

        self::assertSame(Command::INVALID, $tester->execute(['--tenant' => '']));
        self::assertStringContainsString('--tenant needs a tenant slug', $tester->getDisplay());
    }

    /**
     * @param array<string, string> $results status (suffix ignored) => time on 2026-12-24
     */
    private function monitor(Tenant $tenant, string $name, ?CheckStatus $status, array $results): Monitor
    {
        $monitor = new Monitor($tenant, $name, MonitorType::Https, 'https://' . $name . '.test');
        $monitor->setLastKnownStatus($status);
        $this->em->persist($monitor);
        foreach ($results as $result => $time) {
            $this->em->persist(new CheckResult($monitor, CheckStatus::from(rtrim($result, '0123456789')), 5, null, null, null, new DateTimeImmutable('2026-12-24 ' . $time . ':00')));
        }

        return $monitor;
    }

    private function since(Monitor $monitor): ?string
    {
        $value = $this->em->getConnection()->fetchOne('SELECT status_changed_at FROM uptime_monitor WHERE id = ?', [$monitor->getId()]);

        return $value === null || $value === false ? null : (new DateTimeImmutable((string) $value))->format('Y-m-d H:i:s');
    }
}
