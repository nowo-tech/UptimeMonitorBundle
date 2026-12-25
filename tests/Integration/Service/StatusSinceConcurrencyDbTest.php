<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Integration\Service;

use DateTimeImmutable;
use Doctrine\DBAL\Configuration as DbalConfiguration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\UptimeMonitorBundle\Check\CheckRunnerInterface;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Model\CheckResultDto;
use Nowo\UptimeMonitorBundle\Repository\CheckAggregateRepository;
use Nowo\UptimeMonitorBundle\Repository\CheckResultRepository;
use Nowo\UptimeMonitorBundle\Repository\IncidentRepository;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Service\AggregateService;
use Nowo\UptimeMonitorBundle\Service\CheckExecutorService;
use Nowo\UptimeMonitorBundle\Service\CheckLatencyNormalizer;
use Nowo\UptimeMonitorBundle\Service\DashboardSyncDispatcher;
use Nowo\UptimeMonitorBundle\Service\MonitorRetryService;
use Nowo\UptimeMonitorBundle\Service\NotificationService;
use Nowo\UptimeMonitorBundle\Service\StatusSinceBackfillService;
use Nowo\UptimeMonitorBundle\Service\StatusTransitionService;
use Nowo\UptimeMonitorBundle\Service\SummaryPayloadBuilder;
use Nowo\UptimeMonitorBundle\Service\TenantDashboardSerializer;
use Nowo\UptimeMonitorBundle\Service\UptimeMetricsService;
use Nowo\UptimeMonitorBundle\Tests\Database\Support\DatabaseSupport;
use Nowo\UptimeMonitorBundle\Tests\Support\BeforeStatementMiddleware;
use Nowo\UptimeMonitorBundle\Tests\Support\SingleManagerRegistry;
use Nowo\UptimeMonitorBundle\Tests\Support\SqliteEntityManagerFactory;
use Nowo\UptimeMonitorBundle\Transaction\UptimeTransactionRunner;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Throwable;

/**
 * 1.47 (REQ-RUNTIME-003): the time of the last status change under concurrent writers of one monitor. A check stores it
 * in its unit of work, on the monitor row it locked and read again; it never moves back; the backfill command fills a
 * still-null time only, under the same row lock. The out-of-order commits run on every database (a second entity
 * manager on the same connection plays the other worker, as in {@see LoadReadinessDbTest}); the held row locks need
 * MySQL / MariaDB or PostgreSQL (a second connection keeps the row locked until the first attempt timed out).
 */
#[Group('db')]
#[CoversClass(StatusTransitionService::class)]
#[CoversClass(CheckExecutorService::class)]
#[CoversClass(StatusSinceBackfillService::class)]
final class StatusSinceConcurrencyDbTest extends TestCase
{
    private BeforeStatementMiddleware $race;
    private EntityManagerInterface $em;
    private Tenant $tenant;
    private ?Connection $holder = null;

    /** @var (callable(): void)|null What the other worker does while the check's network step runs */
    private $meanwhile;

    protected function setUp(): void
    {
        $this->race   = new BeforeStatementMiddleware();
        $this->em     = SqliteEntityManagerFactory::create((new DbalConfiguration())->setMiddlewares([$this->race]));
        $this->tenant = new Tenant('main', 'Main');
        $this->em->persist($this->tenant);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        if ($this->holder instanceof Connection) {
            try {
                $this->holder->rollBack();
            } catch (Throwable) {
            }
            $this->holder->close();
        }
        $this->em->getConnection()->close();
    }

    public function testAChangeCommittedMeanwhileIsReadAgainUnderTheLock(): void
    {
        $monitor = $this->monitor(CheckStatus::Up, '2026-12-24 11:00:00');
        $other   = new EntityManager($this->em->getConnection(), $this->em->getConfiguration());
        // The other worker's check started later but commits first: it is the change (up to down at 12:00:30).
        $this->meanwhile = function () use ($other, $monitor): void {
            $this->meanwhile = null;
            $this->executor($other, CheckStatus::Down, '2026-12-24 12:00:30')->execute($other->find(Monitor::class, $monitor->getId()) ?? $monitor);
        };

        $this->executor($this->em, CheckStatus::Down, '2026-12-24 12:00:00')->execute($monitor);

        self::assertSame(['down', '2026-12-24 12:00:30'], $this->stored($monitor), 'this check found down already: no change of its own');
    }

    public function testAnOlderCheckCommittedLaterNeverMovesTheTimeBack(): void
    {
        $monitor = $this->olderDownCommittedAfterANewerUp();

        // The 12:00:00 check flipped the status back to down (1.46 semantics); 12:00:30 is the time it went up.
        self::assertSame(['down', null], $this->stored($monitor), 'no since rather than a wrong one');
    }

    public function testTheNextCheckOfTheSameStatusShowsNoWrongSince(): void
    {
        $monitor = $this->olderDownCommittedAfterANewerUp();
        $this->em->clear();

        $this->executor($this->em, CheckStatus::Down, '2026-12-24 12:01:00')->execute($this->em->find(Monitor::class, $monitor->getId()) ?? $monitor);

        self::assertSame(['down', null], $this->stored($monitor), 'not "down since 12:00:30" (the time it went up)');
    }

    public function testACheckWaitingForAHeldRowIsReplayedOnTheCommittedChange(): void
    {
        $this->requireServer();
        $monitor = $this->monitor(CheckStatus::Up, '2026-12-24 11:00:00');
        // Another worker holds the row: its check turned the monitor down at 12:00:30 and has not committed yet.
        $holder = $this->hold((int) $monitor->getId(), "last_known_status = 'down', status_changed_at = '2026-12-24 12:00:30'");
        $this->race->before('FOR UPDATE', function () use ($holder): void {
            $this->race->before('FOR UPDATE', static function () use ($holder): void {
                $holder->commit();
            });
        });

        $this->executor($this->em, CheckStatus::Down, '2026-12-24 12:00:10')->execute($monitor);

        self::assertSame(['down', '2026-12-24 12:00:30'], $this->stored($monitor), 'the replay judged the committed status');
        self::assertSame(1, SqliteEntityManagerFactory::count($this->em, 'uptime_check_result'), 'one result: the unit was replayed, the check not run again');
    }

    public function testTheBackfillWaitsForAHeldRowAndKeepsTheTimeACheckStored(): void
    {
        $this->requireServer();
        $monitor = $this->monitor(CheckStatus::Down, null);
        $this->em->persist(new CheckResult($monitor, CheckStatus::Up, 5, null, null, null, new DateTimeImmutable('2026-12-24 09:00:00')));
        $this->em->persist(new CheckResult($monitor, CheckStatus::Down, 5, null, null, null, new DateTimeImmutable('2026-12-24 09:01:00')));
        $this->em->flush();
        $holder = $this->hold((int) $monitor->getId(), "status_changed_at = '2026-12-24 12:00:30'");
        $this->race->before('FOR UPDATE', function () use ($holder): void {
            $this->race->before('FOR UPDATE', static function () use ($holder): void {
                $holder->commit();
            });
        });

        $result = (new StatusSinceBackfillService($this->em, new UptimeTransactionRunner($this->em, backoffBaseMilliseconds: 0)))->backfill();

        self::assertSame(['scanned' => 1, 'filled' => 0], $result);
        self::assertSame(['down', '2026-12-24 12:00:30'], $this->stored($monitor), 'a time stored meanwhile wins');
    }

    /**
     * Stored down since 11:00; a down check starts at 12:00:00, an up check (12:00:30) commits during its network
     * step, then the 12:00:00 check commits.
     */
    private function olderDownCommittedAfterANewerUp(): Monitor
    {
        $monitor         = $this->monitor(CheckStatus::Down, '2026-12-24 11:00:00');
        $other           = new EntityManager($this->em->getConnection(), $this->em->getConfiguration());
        $this->meanwhile = function () use ($other, $monitor): void {
            $this->meanwhile = null;
            $this->executor($other, CheckStatus::Up, '2026-12-24 12:00:30')->execute($other->find(Monitor::class, $monitor->getId()) ?? $monitor);
        };

        $this->executor($this->em, CheckStatus::Down, '2026-12-24 12:00:00')->execute($monitor);

        return $monitor;
    }

    private function requireServer(): void
    {
        if (!SqliteEntityManagerFactory::onServer()) {
            self::markTestSkipped('Row lock waits need MySQL / MariaDB or PostgreSQL.');
        }
        DatabaseSupport::lockTimeout($this->em->getConnection(), 1);
    }

    /**
     * Another connection updates the monitor row in a transaction it keeps open (the row stays locked).
     */
    private function hold(int $id, string $set): Connection
    {
        $this->holder = DriverManager::getConnection(SqliteEntityManagerFactory::params());
        $this->holder->beginTransaction();
        $this->holder->executeStatement('UPDATE uptime_monitor SET ' . $set . ' WHERE id = ' . $id);

        return $this->holder;
    }

    private function monitor(CheckStatus $status, ?string $since): Monitor
    {
        $monitor = new Monitor($this->tenant, 'API', MonitorType::Https, 'https://api.test');
        $monitor->setRetries(0)->setLastKnownStatus($status)->setStatusChangedAt($since === null ? null : new DateTimeImmutable($since));
        $this->em->persist($monitor);
        $this->em->flush();

        return $monitor;
    }

    /**
     * @return array{0: string, 1: string|null} Stored status and change time, read from the database
     */
    private function stored(Monitor $monitor): array
    {
        $row = $this->em->getConnection()->fetchAssociative('SELECT last_known_status, status_changed_at FROM uptime_monitor WHERE id = ?', [$monitor->getId()]);
        self::assertIsArray($row);
        $since = $row['status_changed_at'] === null ? null : (new DateTimeImmutable((string) $row['status_changed_at']))->format('Y-m-d H:i:s');

        return [(string) $row['last_known_status'], $since];
    }

    private function executor(EntityManagerInterface $em, CheckStatus $status, string $now): CheckExecutorService
    {
        $registry = new SingleManagerRegistry($em);
        $clock    = new MockClock($now);
        $runner   = $this->createStub(CheckRunnerInterface::class);
        $runner->method('supports')->willReturn(true);
        $runner->method('run')->willReturnCallback(function () use ($status): CheckResultDto {
            if ($this->meanwhile !== null) {
                ($this->meanwhile)();
            }

            return new CheckResultDto($status, 5, null, $status === CheckStatus::Up ? null : 'down');
        });
        $transactions = new UptimeTransactionRunner($em, backoffBaseMilliseconds: 0);

        return new CheckExecutorService(
            [$runner],
            $em,
            new AggregateService($em, new CheckAggregateRepository($registry), ['periods' => ['day']], $clock),
            new StatusTransitionService($em, new IncidentRepository($registry), new NotificationService([], ['enabled' => false]), ['enabled' => false, 'cooldown_seconds' => 0], null, $clock, transactionRunner: $transactions),
            new DashboardSyncDispatcher(new SummaryPayloadBuilder(new MonitorRepository($registry), new CheckResultRepository($registry), new UptimeMetricsService(), new TenantDashboardSerializer()), ['sync' => 'polling']),
            new CheckLatencyNormalizer(['min_latency_ms' => 0]),
            new MonitorRetryService(),
            $clock,
            $transactions,
        );
    }
}
