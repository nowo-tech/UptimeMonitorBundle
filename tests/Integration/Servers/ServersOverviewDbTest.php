<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Integration\Servers;

use DateTimeImmutable;
use Doctrine\DBAL\Configuration as DbalConfiguration;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Push\PushMetricsSeries;
use Nowo\UptimeMonitorBundle\Query\LatestSample;
use Nowo\UptimeMonitorBundle\Repository\CheckResultRepository;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Search\MonitorSearchTenantsResolverInterface;
use Nowo\UptimeMonitorBundle\Security\TenantAwareUptimeMonitorAccessCheckerInterface;
use Nowo\UptimeMonitorBundle\Servers\ServerRow;
use Nowo\UptimeMonitorBundle\Servers\ServersCriteria;
use Nowo\UptimeMonitorBundle\Servers\ServersOverview;
use Nowo\UptimeMonitorBundle\Tests\Support\SqliteEntityManagerFactory;
use Nowo\UptimeMonitorBundle\Tests\Support\StatementLog;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

use function array_keys;
use function array_map;
use function count;
use function implode;
use function intval;
use function preg_match_all;
use function range;
use function simplexml_load_file;
use function sprintf;
use function strtoupper;

/**
 * The servers overview over a real schema (SQLite by default; MySQL, MariaDB and PostgreSQL with
 * UPTIME_TEST_DATABASE_URL): the latest check of every monitor in one query, the tenant scope in SQL, the same number of
 * statements for 5 and for 50 servers, and the `(monitor_id, id)` index the latest-check query reads.
 */
#[Group('db')]
#[CoversClass(ServersOverview::class)]
#[CoversClass(CheckResultRepository::class)]
#[CoversClass(MonitorRepository::class)]
#[CoversClass(LatestSample::class)]
final class ServersOverviewDbTest extends TestCase
{
    private const NOW = '2026-12-01 12:00:00';

    private StatementLog $log;
    private EntityManagerInterface $em;
    private MonitorRepository $monitors;
    private CheckResultRepository $checks;

    protected function setUp(): void
    {
        $this->log = new StatementLog();
        $this->em  = SqliteEntityManagerFactory::create((new DbalConfiguration())->setMiddlewares([$this->log]));
        $registry  = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($this->em);
        $registry->method('getManager')->willReturn($this->em);
        $this->monitors = new MonitorRepository($registry);
        $this->checks   = new CheckResultRepository($registry);
    }

    /**
     * @param list<string> $names
     *
     * @return list<Monitor>
     */
    private function servers(Tenant $tenant, array $names, bool $push = true): array
    {
        $created = [];
        foreach ($names as $name) {
            $monitor = new Monitor($tenant, $name, $push ? MonitorType::Push : MonitorType::Https, 'push');
            $monitor->recordPush(new DateTimeImmutable('2026-12-01 11:59:30'), ['cpu_pct' => 10.0])->setLastKnownStatus(CheckStatus::Up);
            $this->em->persist($monitor);
            $created[] = $monitor;
        }

        return $created;
    }

    /**
     * The statements the connection ran since the log was last emptied (a method: the middleware writes the log).
     */
    private function statements(): int
    {
        return count($this->log->statements);
    }

    private function check(Monitor $monitor, string $at, float $cpu, CheckStatus $status = CheckStatus::Up): void
    {
        $this->em->persist(new CheckResult($monitor, $status, 0, null, null, ['cpu_pct' => $cpu], new DateTimeImmutable('2026-12-01 ' . $at)));
    }

    /**
     * @param list<string> $tenants
     */
    private function overview(array $tenants, ?TenantAwareUptimeMonitorAccessCheckerInterface $checker = null): ServersOverview
    {
        $resolver = new class($tenants) implements MonitorSearchTenantsResolverInterface {
            /** @param list<string> $tenants */
            public function __construct(private readonly array $tenants)
            {
            }

            public function resolveTenants(string $userIdentifier): array
            {
                return $this->tenants;
            }
        };
        $tokens = new TokenStorage();
        $tokens->setToken(new UsernamePasswordToken(new InMemoryUser('ana', null), 'main'));
        if (!$checker instanceof TenantAwareUptimeMonitorAccessCheckerInterface) {
            $checker = $this->createStub(TenantAwareUptimeMonitorAccessCheckerInterface::class);
            $checker->method('canAccessTenant')->willReturn(true);
        }

        return new ServersOverview($resolver, $this->monitors, $this->checks, new PushMetricsSeries($this->checks), $checker, $tokens, false, new MockClock(new DateTimeImmutable(self::NOW)));
    }

    public function testTheLatestCheckOfEveryMonitorComesInOneQuery(): void
    {
        $tenant = new Tenant('alpha', 'Alpha');
        $this->em->persist($tenant);
        [$a, $b, $none] = $this->servers($tenant, ['a', 'b', 'none']);
        $this->check($a, '11:00:00', 10.0);
        $this->check($a, '11:59:00', 55.0, CheckStatus::Degraded);
        // The highest id wins, not the latest time: ids grow with time, and this is the one the index serves.
        $this->check($b, '11:30:00', 20.0);
        $this->check($b, '11:10:00', 30.0, CheckStatus::Down);
        $this->em->persist(new CheckResult($b, CheckStatus::Up, 0));
        $this->em->flush();
        $this->em->clear();
        $managed               = $this->em->getUnitOfWork()->size();
        $this->log->statements = [];

        $latest = $this->checks->findLatestSamplesByMonitorIds([(int) $a->getId(), (int) $b->getId(), (int) $none->getId(), 0, -4]);

        self::assertSame(1, $this->statements(), 'one query for every id');
        self::assertSame($managed, $this->em->getUnitOfWork()->size(), 'scalars: nothing is loaded or managed');
        self::assertEqualsCanonicalizing([(int) $a->getId(), (int) $b->getId()], array_map(intval(...), array_keys($latest)));
        self::assertSame(CheckStatus::Degraded, $latest[(int) $a->getId()]->status);
        self::assertSame(['cpu_pct' => 55.0], $latest[(int) $a->getId()]->metadata);
        self::assertEquals(new DateTimeImmutable('2026-12-01 11:59:00'), $latest[(int) $a->getId()]->checkedAt);
        self::assertSame(CheckStatus::Up, $latest[(int) $b->getId()]->status, 'the highest id: the check without metadata');
        self::assertNull($latest[(int) $b->getId()]->metadata);

        $this->log->statements = [];
        self::assertSame([], $this->checks->findLatestSamplesByMonitorIds([]));
        self::assertSame([], $this->checks->findLatestSamplesByMonitorIds([0, -1]));
        self::assertSame(0, $this->statements(), 'no id, no query');
    }

    public function testThePushMonitorsOfTheNamedTenantsOnly(): void
    {
        $alpha = new Tenant('alpha', 'Alpha');
        $beta  = new Tenant('beta', 'Beta');
        $this->em->persist($alpha);
        $this->em->persist($beta);
        $this->servers($alpha, ['a-1', 'a-2']);
        $this->servers($alpha, ['a-http'], push: false);
        $this->servers($beta, ['b-1']);
        $this->em->flush();
        $this->em->clear();

        $found = $this->monitors->findPushByTenantSlugs(['alpha']);
        self::assertSame(['a-1', 'a-2'], array_map(static fn (Monitor $m): string => $m->getName(), $found));
        self::assertSame(['alpha', 'alpha'], array_map(static fn (Monitor $m): string => $m->getTenant()->getSlug(), $found));
        self::assertCount(3, $this->monitors->findPushByTenantSlugs(['alpha', 'beta']));
        self::assertCount(1, $this->monitors->findPushByTenantSlugs(['alpha', 'beta'], 1), 'the limit');
        self::assertCount(1, $this->monitors->findPushByTenantSlugs(['alpha', 'beta'], 0), 'at least one');
        $this->log->statements = [];
        self::assertSame([], $this->monitors->findPushByTenantSlugs([]), 'no tenant: nothing, never every monitor');
        self::assertSame(0, $this->statements());
        self::assertSame([], $this->monitors->findPushByTenantSlugs(['gamma']));
    }

    public function testAKeysetPageStartsAfterTheCursorInIdOrder(): void
    {
        $alpha = new Tenant('alpha', 'Alpha');
        $beta  = new Tenant('beta', 'Beta');
        $this->em->persist($alpha);
        $this->em->persist($beta);
        $this->servers($alpha, ['a-1', 'a-2']);
        $this->servers($alpha, ['a-http'], push: false);
        $this->servers($beta, ['b-1', 'b-2']);
        $this->em->flush();
        $this->em->clear();

        $this->log->statements = [];
        $first                 = $this->monitors->findPushPageByTenantSlugs(['alpha', 'beta'], 0, 2);
        self::assertSame(1, $this->statements(), 'one query per page');
        self::assertSame(['a-1', 'a-2'], array_map(static fn (Monitor $m): string => $m->getName(), $first));
        $next = $this->monitors->findPushPageByTenantSlugs(['alpha', 'beta'], (int) $first[1]->getId(), 2);
        self::assertSame(['b-1', 'b-2'], array_map(static fn (Monitor $m): string => $m->getName(), $next), 'ids above the cursor, push only');
        self::assertSame([], $this->monitors->findPushPageByTenantSlugs(['alpha', 'beta'], (int) $next[1]->getId(), 2), 'past the last id: nothing');
        self::assertCount(1, $this->monitors->findPushPageByTenantSlugs(['beta'], -5, 0), 'a negative cursor reads from the first, at least one row');
        $this->log->statements = [];
        self::assertSame([], $this->monitors->findPushPageByTenantSlugs([], 0, 10), 'no tenant: nothing, never every monitor');
        self::assertSame(0, $this->statements());
    }

    public function testTheOverviewListsOnlyTheTenantsOfTheResolver(): void
    {
        $alpha = new Tenant('alpha', 'Alpha');
        $beta  = new Tenant('beta', 'Beta');
        $this->em->persist($alpha);
        $this->em->persist($beta);
        $this->servers($alpha, ['a-1']);
        $this->servers($beta, ['b-1', 'b-2']);
        $this->em->flush();
        $this->em->clear();

        $names = static fn (array $rows): array => array_map(static fn (ServerRow $row): string => $row->name, $rows);
        self::assertSame(['a-1'], $names($this->overview(['alpha'])->servers(new ServersCriteria())));
        self::assertSame(['b-1', 'b-2'], $names($this->overview(['beta'])->servers(new ServersCriteria())));
        self::assertSame(['a-1', 'b-1', 'b-2'], $names($this->overview(['alpha', 'beta'])->servers(new ServersCriteria())));

        $this->log->statements = [];
        self::assertSame([], $this->overview([])->servers(new ServersCriteria()), 'no tenant: an empty list');
        self::assertSame([], $this->overview(['unknown'])->servers(new ServersCriteria()));
        self::assertSame(1, $this->statements(), 'an empty scope runs no query; an unknown tenant one');

        $refuse = $this->createStub(TenantAwareUptimeMonitorAccessCheckerInterface::class);
        $refuse->method('canAccessTenant')->willReturnCallback(static fn (object $user, string $slug): bool => $slug === 'beta');
        self::assertSame(['b-1', 'b-2'], $names($this->overview(['alpha', 'beta'], $refuse)->servers(new ServersCriteria())), 'the access checker has the last word');
    }

    public function testTheNumberOfQueriesDoesNotGrowWithTheNumberOfServers(): void
    {
        $counts = [];
        foreach ([5, 50] as $size) {
            $tenant = new Tenant(sprintf('fleet-%d', $size), 'Fleet ' . $size);
            $this->em->persist($tenant);
            foreach ($this->servers($tenant, array_map(static fn (int $i): string => 'srv-' . $i, range(1, $size))) as $monitor) {
                $this->check($monitor, '11:00:00', 10.0);
                $this->check($monitor, '11:59:00', 90.0);
            }
            $this->em->flush();
            $this->em->clear();
            $this->log->statements = [];

            $rows = $this->overview([sprintf('fleet-%d', $size)])->servers(new ServersCriteria());

            self::assertCount($size, $rows);
            self::assertSame(10.0, $rows[0]->metrics['cpu']['value'] ?? null, 'the last accepted push of the monitor');
            $counts[$size] = $this->statements();
        }

        self::assertSame($counts[5], $counts[50], 'same statements for 5 and for 50 servers');
        self::assertSame(2, $counts[50], 'the monitors with their tenants, and the latest check of every one');
    }

    public function testTheLatestCheckQueryHasNoPerRowSubquery(): void
    {
        $tenant = new Tenant('plan', 'Plan');
        $this->em->persist($tenant);
        $monitors = $this->servers($tenant, ['p1', 'p2', 'p3']);
        $this->em->flush();
        // A sizeable history (each monitor 3,000 checks) bulk inserted: the query must stay one grouped pass.
        $connection = $this->em->getConnection();
        $table      = $this->em->getClassMetadata(CheckResult::class)->getTableName();
        $connection->beginTransaction();
        foreach ($monitors as $monitor) {
            for ($i = 0; $i < 3000; ++$i) {
                $connection->insert($table, ['monitor_id' => $monitor->getId(), 'checked_at' => '2026-11-30 10:00:00', 'status' => 'up', 'latency_ms' => 0]);
            }
        }
        $connection->commit();
        $this->em->clear();

        $this->log->statements = [];
        $latest                = $this->checks->findLatestSamplesByMonitorIds(array_map(static fn (Monitor $m): int => (int) $m->getId(), $monitors));
        self::assertCount(3, $latest);
        self::assertSame(1, $this->statements());
        $sql = implode("\n", $this->log->statements);
        self::assertSame(1, preg_match_all('/\bSELECT\b/i', $sql) - 1, 'the outer query and one derived table');
        self::assertMatchesRegularExpression('/\bJOIN\s*\(\s*SELECT\s+MAX\(/i', $sql, 'a derived-table join, not IN (SELECT MAX ...)');
        self::assertDoesNotMatchRegularExpression('/\bIN\s*\(\s*SELECT\b/i', $sql);

        // EXPLAIN guard: the engine's own plan has no per-row (correlated / dependent) subquery and the outer table is
        // read by primary key, never scanned whole.
        $ids      = array_map(static fn (Monitor $m): int => (int) $m->getId(), $monitors);
        $platform = $connection->getDatabasePlatform();
        if ($platform instanceof SQLitePlatform) {
            $plan = implode("\n", array_map(static fn (array $row): string => (string) ($row['detail'] ?? ''), $connection->fetchAllAssociative('EXPLAIN QUERY PLAN ' . $sql, $ids)));
            self::assertStringNotContainsStringIgnoringCase('CORRELATED', $plan, $plan);
            self::assertDoesNotMatchRegularExpression('/\bSCAN c\b/', $plan, $plan);
        } elseif ($platform instanceof PostgreSQLPlatform) {
            $plan = implode("\n", $connection->fetchFirstColumn('EXPLAIN ' . $sql, $ids));
            self::assertStringNotContainsString('SubPlan', $plan, $plan);
        } else {
            $connection->fetchAllAssociative('ANALYZE TABLE ' . $table); // returns a result set: fetched, not executed
            // MySQL 9.7 prints a tree by default (explain_format): ask for the tabular plan; MariaDB has no FORMAT=TRADITIONAL.
            $explain = $platform instanceof MariaDBPlatform ? 'EXPLAIN ' : 'EXPLAIN FORMAT=TRADITIONAL ';
            $plan    = $connection->fetchAllAssociative($explain . $sql, $ids);
            $text    = implode("\n", array_map(static fn (array $row): string => implode(' | ', array_map(static fn (mixed $v): string => (string) $v, $row)), $plan));
            $outer   = 0;
            foreach ($plan as $row) {
                self::assertNotSame('DEPENDENT SUBQUERY', strtoupper((string) ($row['select_type'] ?? '')), $text);
                if (($row['table'] ?? null) === 'c') {
                    ++$outer;
                    self::assertNotContains(strtolower((string) ($row['type'] ?? '')), ['all', 'index'], $text);
                    self::assertLessThanOrEqual(10, (int) ($row['rows'] ?? 0), $text);
                }
            }
            self::assertSame(1, $outer, $text);
        }
    }

    public function testTheLatestCheckIsReadFromTheMonitorIdIndex(): void
    {
        $table = $this->em->getClassMetadata(CheckResult::class)->table;
        self::assertSame(['monitor_id', 'id'], $table['indexes']['idx_uptime_check_monitor_id']['columns'] ?? null);

        $xml = simplexml_load_file(__DIR__ . '/../../../src/Resources/config/doctrine/CheckResult.orm.xml');
        self::assertNotFalse($xml);
        $xml->registerXPathNamespace('d', 'http://doctrine-project.org/schemas/orm/doctrine-mapping');
        $index = $xml->xpath('//d:index[@name="idx_uptime_check_monitor_id"]');
        self::assertIsArray($index);
        self::assertSame('monitor_id,id', (string) $index[0]['columns'], 'the XML mapping declares the same index');
    }
}
