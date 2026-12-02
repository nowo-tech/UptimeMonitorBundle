<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Servers;

use DateTimeImmutable;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Push\PushMetricsSeries;
use Nowo\UptimeMonitorBundle\Query\LatestSample;
use Nowo\UptimeMonitorBundle\Repository\CheckResultRepository;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Search\MonitorSearchTenantResolverInterface;
use Nowo\UptimeMonitorBundle\Search\MonitorSearchTenantsResolverInterface;
use Nowo\UptimeMonitorBundle\Security\TenantAwareUptimeMonitorAccessCheckerInterface;
use Nowo\UptimeMonitorBundle\Security\UptimeMonitorAccessCheckerInterface;
use Nowo\UptimeMonitorBundle\Servers\ServerRow;
use Nowo\UptimeMonitorBundle\Servers\ServersBreach;
use Nowo\UptimeMonitorBundle\Servers\ServersCriteria;
use Nowo\UptimeMonitorBundle\Servers\ServersOverview;
use Nowo\UptimeMonitorBundle\Servers\ServersResult;
use Nowo\UptimeMonitorBundle\Servers\ServersSort;
use Nowo\UptimeMonitorBundle\Servers\ServerStatus;
use Nowo\UptimeMonitorBundle\Tests\Support\IdAndMonitorAwareChecker;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

use function array_filter;
use function array_map;
use function array_slice;
use function array_values;
use function count;
use function in_array;
use function mb_strlen;
use function str_repeat;
use function usort;

/**
 * The servers overview without a database: scope (deny by default), access, status, levels, filters and order.
 */
#[CoversClass(ServersOverview::class)]
#[CoversClass(ServersCriteria::class)]
#[CoversClass(ServersResult::class)]
#[CoversClass(ServerRow::class)]
#[CoversClass(LatestSample::class)]
final class ServersOverviewTest extends TestCase
{
    private const NOW = '2026-12-01 12:00:00';

    private Tenant $main;
    private Tenant $acme;

    /** @var list<Monitor> */
    private array $monitors = [];

    /** @var array<int, LatestSample> */
    private array $latest = [];

    protected function setUp(): void
    {
        $this->main = new Tenant('main', 'Main');
        $this->acme = new Tenant('acme', 'Acme Corp');
        $disks      = [['mount' => '/', 'used_pct' => 70.0, 'inodes_pct' => 10.0], ['mount' => '/data', 'used_pct' => 50.0, 'inodes_pct' => 99.0], ['mount' => '/tmp', 'inodes_pct' => 50.0]];

        // Fresh pushes (window: interval 60 + grace 60).
        $this->add(1, $this->main, 'web-10', '11:59:30', CheckStatus::Up, ['cpu_pct' => 10.0, 'mem_pct' => 50, 'swap_pct' => 0.0, 'load5' => 1.0, 'cpu_count' => 4, 'disks' => [['mount' => '/', 'used_pct' => 40.0, 'inodes_pct' => 10.0]]]);
        $this->add(2, $this->main, 'web-2', '11:59:40', CheckStatus::Down, ['cpu_pct' => 99.0, 'mem_pct' => 20, 'load5' => 12.0, 'cpu_count' => 2, 'disks' => $disks]);
        $this->add(3, $this->main, 'db-1', '11:00:00', CheckStatus::Up, ['cpu_pct' => 1.0]);
        $this->add(4, $this->main, 'old', null, null, null);
        $this->add(5, $this->main, 'paused', '11:59:50', CheckStatus::Up, ['cpu_pct' => 5.0], paused: true);
        $this->add(6, $this->acme, 'ac-1', '11:59:55', CheckStatus::Degraded, ['mem_pct' => 92.0, 'disks' => []]);
        $this->add(8, $this->acme, 'nolast', '11:59:55', null, ['cpu_pct' => 3.0], latest: CheckStatus::Up);
        $this->add(9, $this->acme, 'nocheck', '11:59:55', null, null);
        $this->add(10, $this->acme, 'unknown', '11:59:55', CheckStatus::Unknown, ['cpu_pct' => 3.0]);
        $this->add(11, $this->acme, 'dup', '11:59:55', CheckStatus::Up, ['cpu_pct' => 3.0, 'mem_pct' => 30.0]);
        $this->add(12, $this->acme, 'dup', '11:59:55', CheckStatus::Up, ['cpu_pct' => 3.0, 'mem_pct' => 31.0]);
        // A look-alike tenant a case-insensitive collation could return: dropped byte for byte.
        $this->add(13, new Tenant('Main', 'Look-alike'), 'lookalike', '11:59:55', CheckStatus::Up, ['cpu_pct' => 1.0]);
    }

    /**
     * @param array<string, mixed>|null $sample
     */
    private function add(int $id, Tenant $tenant, string $name, ?string $pushedAt, ?CheckStatus $known, ?array $sample, bool $paused = false, ?CheckStatus $latest = null): void
    {
        $monitor = new Monitor($tenant, $name, MonitorType::Push, 'push');
        (new ReflectionProperty($monitor, 'id'))->setValue($monitor, $id);
        if ($pushedAt !== null) {
            $monitor->recordPush(new DateTimeImmutable('2026-12-01 ' . $pushedAt), $sample ?? []);
        }
        $monitor->setLastKnownStatus($known)->setPaused($paused);
        $this->monitors[] = $monitor;
        if ($sample !== null || $latest instanceof CheckStatus) {
            $this->latest[$id] = new LatestSample(new DateTimeImmutable('2026-12-01 ' . ($pushedAt ?? '11:00:00')), $latest ?? $known ?? CheckStatus::Up, $sample);
        }
    }

    /**
     * @param list<string>|null $resolved
     */
    private function overview(?array $resolved = ['main', 'acme'], ?UptimeMonitorAccessCheckerInterface $checker = null, bool $signedIn = true, bool $allowUnauthenticated = false, ?MonitorRepository $monitors = null, ?CheckResultRepository $checks = null): ServersOverview
    {
        $resolver = new class($resolved) implements MonitorSearchTenantsResolverInterface {
            /** @param list<string>|null $keys */
            public function __construct(private readonly ?array $keys)
            {
            }

            public function resolveTenants(string $userIdentifier): array
            {
                return $this->keys ?? [];
            }
        };
        $monitors ??= $this->monitorRepository();
        $checks ??= $this->checkRepository();
        $tokens = new TokenStorage();
        if ($signedIn) {
            $tokens->setToken(new UsernamePasswordToken(new InMemoryUser('ana', null), 'main'));
        }
        if (!$checker instanceof UptimeMonitorAccessCheckerInterface) {
            $checker = $this->createStub(TenantAwareUptimeMonitorAccessCheckerInterface::class);
            $checker->method('canAccessTenant')->willReturn(true);
        }

        return new ServersOverview($resolver, $monitors, $checks, new PushMetricsSeries($this->createStub(CheckResultRepository::class)), $checker, $tokens, $allowUnauthenticated, new MockClock(new DateTimeImmutable(self::NOW)));
    }

    private function monitorRepository(): MonitorRepository
    {
        $repository = $this->createStub(MonitorRepository::class);
        $repository->method('findPushByTenantSlugs')->willReturn($this->monitors);
        $repository->method('findPushPageByTenantSlugs')->willReturnCallback(fn (array $slugs, int $afterId, int $limit): array => self::page($this->monitors, $afterId, $limit));

        return $repository;
    }

    /**
     * What the keyset read answers over these monitors: ids above the cursor, in id order, at most the limit.
     *
     * @param list<Monitor> $monitors
     *
     * @return list<Monitor>
     */
    private static function page(array $monitors, int $afterId, int $limit): array
    {
        $page = array_values(array_filter($monitors, static fn (Monitor $monitor): bool => $monitor->getId() > $afterId));
        usort($page, static fn (Monitor $a, Monitor $b): int => $a->getId() <=> $b->getId());

        return array_slice($page, 0, $limit);
    }

    /**
     * Push monitors of the main tenant with consecutive ids.
     *
     * @return list<Monitor>
     */
    private function many(int $firstId, int $count): array
    {
        $many = [];
        for ($i = 0; $i < $count; ++$i) {
            $monitor = new Monitor($this->main, 'srv-' . ($firstId + $i), MonitorType::Push, 'push');
            (new ReflectionProperty($monitor, 'id'))->setValue($monitor, $firstId + $i);
            $many[] = $monitor;
        }

        return $many;
    }

    /**
     * A repository whose keyset read pages over these monitors, expected to be asked exactly `$pages` times; the
     * tenant-wide read is never asked.
     *
     * @param list<Monitor> $monitors
     */
    private function keysetRepository(array $monitors, int $pages): MonitorRepository
    {
        $repository = $this->createMock(MonitorRepository::class);
        $repository->expects(self::never())->method('findPushByTenantSlugs');
        $repository->expects(self::exactly($pages))->method('findPushPageByTenantSlugs')
            ->willReturnCallback(static function (array $slugs, int $afterId, int $limit) use ($monitors): array {
                self::assertSame(['main', 'acme'], $slugs);
                self::assertSame(ServersOverview::MAX_SERVERS + 1, $limit);

                return self::page($monitors, $afterId, $limit);
            });

        return $repository;
    }

    /**
     * A monitor-aware checker that shows only these monitor ids.
     *
     * @param list<int> $visible
     */
    private function showing(array $visible): IdAndMonitorAwareChecker
    {
        $checker = $this->createStub(IdAndMonitorAwareChecker::class);
        $checker->method('canViewMonitorId')->willReturnCallback(static fn (object $user, string $slug, int $id): bool => in_array($id, $visible, true));

        return $checker;
    }

    private function checkRepository(): CheckResultRepository
    {
        $repository = $this->createStub(CheckResultRepository::class);
        $repository->method('findLatestSamplesByMonitorIds')->willReturn($this->latest);

        return $repository;
    }

    /**
     * @return list<int>
     */
    private function ids(ServersOverview $overview, ?ServersCriteria $criteria = null): array
    {
        return array_map(static fn (ServerRow $row): int => $row->id, $overview->servers($criteria ?? new ServersCriteria()));
    }

    public function testNoTenantReadsNothing(): void
    {
        $monitors = $this->createMock(MonitorRepository::class);
        $monitors->expects(self::never())->method('findPushByTenantSlugs');
        $checks = $this->createMock(CheckResultRepository::class);
        $checks->expects(self::never())->method('findLatestSamplesByMonitorIds');

        self::assertSame([], $this->ids($this->overview([], monitors: $monitors, checks: $checks)));
        self::assertSame([], $this->ids($this->overview(['', 'Main', 'a b', 'ACME'], monitors: $monitors, checks: $checks)), 'keys that are not tenant slugs are dropped');
    }

    public function testOnlyValidDistinctSlugsAreRead(): void
    {
        $monitors = $this->createMock(MonitorRepository::class);
        $monitors->expects(self::once())->method('findPushByTenantSlugs')->with(['main', 'acme'], ServersOverview::MAX_SERVERS + 1)->willReturn([]);
        $checks = $this->createMock(CheckResultRepository::class);
        $checks->expects(self::never())->method('findLatestSamplesByMonitorIds');

        self::assertSame([], $this->ids($this->overview(['main', 'Main', 'acme', 'main', ''], monitors: $monitors, checks: $checks)));
    }

    public function testTheSingleTenantResolverOf132IsAListOfOne(): void
    {
        $resolver = new class implements MonitorSearchTenantResolverInterface {
            public function resolve(string $userIdentifier): ?string
            {
                return $userIdentifier === 'ana' ? 'acme' : null;
            }
        };
        $monitors = $this->createMock(MonitorRepository::class);
        $monitors->expects(self::once())->method('findPushByTenantSlugs')->with(['acme'])->willReturn([]);
        $tokens = new TokenStorage();
        $tokens->setToken(new UsernamePasswordToken(new InMemoryUser('ana', null), 'main'));
        $dashboard = $this->createStub(UptimeMonitorAccessCheckerInterface::class);
        $dashboard->method('canAccessDashboard')->willReturn(true);
        $overview = new ServersOverview($resolver, $monitors, $this->createStub(CheckResultRepository::class), new PushMetricsSeries($this->createStub(CheckResultRepository::class)), $dashboard, $tokens);
        self::assertSame([], $overview->servers(new ServersCriteria()));

        $none = new ServersOverview($resolver, $this->createMock(MonitorRepository::class), $this->createStub(CheckResultRepository::class), new PushMetricsSeries($this->createStub(CheckResultRepository::class)), $this->createStub(UptimeMonitorAccessCheckerInterface::class), $this->tokensFor('bob'));
        self::assertSame([], $none->servers(new ServersCriteria()), 'no tenant: an empty list, never every monitor');
    }

    private function tokensFor(string $user): TokenStorage
    {
        $tokens = new TokenStorage();
        $tokens->setToken(new UsernamePasswordToken(new InMemoryUser($user, null), 'main'));

        return $tokens;
    }

    public function testNoViewerSeesNothingUnlessUnauthenticatedIsAllowed(): void
    {
        $monitors = $this->createMock(MonitorRepository::class);
        $monitors->expects(self::never())->method('findPushByTenantSlugs');
        self::assertSame([], $this->ids($this->overview(signedIn: false, monitors: $monitors)));

        $checker = $this->createMock(UptimeMonitorAccessCheckerInterface::class);
        $checker->expects(self::never())->method('canAccessDashboard');
        self::assertNotSame([], $this->ids($this->overview(checker: $checker, signedIn: false, allowUnauthenticated: true)));
    }

    public function testAnotherTenantAndALookAlikeAreNeverListed(): void
    {
        $ids = $this->ids($this->overview(['acme']));

        self::assertNotContains(13, $ids, 'a look-alike slug is dropped byte for byte');
        self::assertNotContains(1, $ids, 'a monitor of a tenant the resolver did not give');
        self::assertContains(6, $ids);
    }

    public function testATenantTheCheckerRefusesIsAskedOnceAndHidesItsServers(): void
    {
        $checker = $this->createMock(TenantAwareUptimeMonitorAccessCheckerInterface::class);
        $checker->expects(self::exactly(2))->method('canAccessTenant')->willReturnCallback(static fn (object $user, string $slug): bool => $slug === 'main');

        $ids = $this->ids($this->overview(checker: $checker));

        self::assertSame([3, 4, 2, 1, 5], $ids, 'acme is refused (asked once for its six monitors), the look-alike is never asked');
    }

    public function testAPlainCheckerDecidesWithTheDashboardPermission(): void
    {
        $denied = $this->createMock(UptimeMonitorAccessCheckerInterface::class);
        $denied->expects(self::once())->method('canAccessDashboard')->willReturn(false);
        $checks = $this->createMock(CheckResultRepository::class);
        $checks->expects(self::never())->method('findLatestSamplesByMonitorIds');
        self::assertSame([], $this->ids($this->overview(checker: $denied, checks: $checks)));

        $allowed = $this->createStub(UptimeMonitorAccessCheckerInterface::class);
        $allowed->method('canAccessDashboard')->willReturn(true);
        self::assertCount(11, $this->ids($this->overview(checker: $allowed)));
    }

    public function testAMonitorAwareCheckerDecidesEachMonitorById(): void
    {
        $checker = $this->createMock(IdAndMonitorAwareChecker::class);
        $checker->method('canViewMonitorId')->willReturnCallback(static fn (object $user, string $slug, int $id): bool => in_array($id, [1, 6], true));
        $checker->expects(self::never())->method('canAccessTenant');

        self::assertSame([6, 1], $this->ids($this->overview(checker: $checker)));
    }

    public function testStatusLevelsAndTheBusiestDisk(): void
    {
        $rows = [];
        foreach ($this->overview()->servers(new ServersCriteria()) as $row) {
            $rows[$row->id] = $row;
        }

        self::assertSame(ServerStatus::Up, $rows[1]->status);
        self::assertSame(['value' => 10.0, 'level' => 'ok'], $rows[1]->metrics['cpu']);
        self::assertSame(['value' => 0.25, 'level' => 'ok'], $rows[1]->metrics['load'], 'load per core');
        self::assertSame(['value' => 40.0, 'level' => 'ok'], $rows[1]->metrics['disk']);
        self::assertSame('/', $rows[1]->diskMount);
        self::assertSame('ok', $rows[1]->worstLevel());
        self::assertFalse($rows[1]->isBreached());
        self::assertSame(['id' => 1, 'tenant' => 'main', 'name' => 'Main'], ['id' => $rows[1]->id, 'tenant' => $rows[1]->tenantSlug, 'name' => $rows[1]->tenantName]);
        self::assertEquals(new DateTimeImmutable('2026-12-01 11:59:30'), $rows[1]->lastPushAt);

        self::assertSame(ServerStatus::Down, $rows[2]->status);
        self::assertSame(['value' => 99.0, 'level' => 'critical'], $rows[2]->metrics['cpu']);
        self::assertSame(['value' => 6.0, 'level' => 'critical'], $rows[2]->metrics['load']);
        self::assertSame(['value' => 50.0, 'level' => 'critical'], $rows[2]->metrics['disk'], 'the most pressured disk (its inodes), not the fullest');
        self::assertSame('/data', $rows[2]->diskMount);
        self::assertNull($rows[2]->metrics['swap']);
        self::assertEqualsCanonicalizing(['cpu', 'load', 'disk'], $rows[2]->breached);
        self::assertSame('critical', $rows[2]->worstLevel());

        self::assertSame(ServerStatus::NoData, $rows[3]->status, 'the last push is older than interval + grace');
        self::assertSame(['cpu' => null, 'memory' => null, 'swap' => null, 'load' => null, 'disk' => null], $rows[3]->metrics, 'no value of a stale sample');
        self::assertSame('none', $rows[3]->worstLevel());
        self::assertSame(ServerStatus::NoData, $rows[4]->status, 'never pushed');
        self::assertNull($rows[4]->lastPushAt);
        self::assertSame(ServerStatus::Paused, $rows[5]->status);
        self::assertSame(['value' => 5.0, 'level' => 'ok'], $rows[5]->metrics['cpu']);
        self::assertSame(ServerStatus::Degraded, $rows[6]->status);
        self::assertSame(['value' => 92.0, 'level' => 'warn'], $rows[6]->metrics['memory']);
        self::assertSame('warn', $rows[6]->worstLevel());
        self::assertNull($rows[6]->diskMount);
        self::assertSame(ServerStatus::Up, $rows[8]->status, 'no known status: the latest check says');
        self::assertSame(ServerStatus::NoData, $rows[9]->status, 'a fresh push nothing has judged yet');
        self::assertSame(ServerStatus::NoData, $rows[10]->status, 'an unknown status is not a status');
    }

    public function testTheDefaultOrderIsNoDataDownBreachedThenName(): void
    {
        self::assertSame([3, 9, 4, 10, 2, 6, 11, 12, 8, 1, 5], $this->ids($this->overview()));
        self::assertSame([3, 9, 4, 10, 2, 6, 11, 12, 8, 1, 5], $this->ids($this->overview(), new ServersCriteria(descending: true)), 'the default order has no direction');
    }

    /**
     * @return iterable<string, array{ServersCriteria, list<int>}>
     */
    public static function filtersAndSorts(): iterable
    {
        yield 'status down' => [new ServersCriteria(ServerStatus::Down), [2]];
        yield 'status no data' => [new ServersCriteria(ServerStatus::NoData), [3, 9, 4, 10]];
        yield 'breach any' => [new ServersCriteria(breach: ServersBreach::Any), [2, 6]];
        yield 'breach cpu' => [new ServersCriteria(breach: ServersBreach::Cpu), [2]];
        yield 'breach memory' => [new ServersCriteria(breach: ServersBreach::Memory), [6]];
        yield 'breach disk' => [new ServersCriteria(breach: ServersBreach::Disk), [2]];
        yield 'status and breach' => [new ServersCriteria(ServerStatus::Up, ServersBreach::Any), []];
        yield 'name, any case' => [new ServersCriteria(name: ' WEB '), [2, 1]];
        yield 'name asc' => [new ServersCriteria(sort: ServersSort::Name), [6, 3, 11, 12, 9, 8, 4, 5, 10, 2, 1]];
        yield 'name desc' => [new ServersCriteria(sort: ServersSort::Name, descending: true), [1, 2, 10, 5, 4, 8, 9, 11, 12, 3, 6]];
        yield 'status asc' => [new ServersCriteria(sort: ServersSort::Status), [3, 9, 4, 10, 2, 6, 11, 12, 8, 1, 5]];
        yield 'status desc' => [new ServersCriteria(sort: ServersSort::Status, descending: true), [5, 11, 12, 8, 1, 6, 2, 3, 9, 4, 10]];
        yield 'last push asc' => [new ServersCriteria(sort: ServersSort::LastPush), [4, 3, 1, 2, 5, 6, 11, 12, 9, 8, 10]];
        yield 'last push desc' => [new ServersCriteria(sort: ServersSort::LastPush, descending: true), [6, 11, 12, 9, 8, 10, 5, 2, 1, 3, 4]];
        yield 'cpu desc, no value last' => [new ServersCriteria(sort: ServersSort::Cpu, descending: true), [2, 1, 5, 11, 12, 8, 10, 6, 3, 9, 4]];
        yield 'cpu asc, no value last' => [new ServersCriteria(sort: ServersSort::Cpu), [11, 12, 8, 10, 5, 1, 2, 6, 3, 9, 4]];
        yield 'memory desc' => [new ServersCriteria(sort: ServersSort::Memory, descending: true), [6, 1, 12, 11, 2, 3, 9, 8, 4, 5, 10]];
        yield 'load desc' => [new ServersCriteria(sort: ServersSort::Load, descending: true), [2, 1, 6, 3, 11, 12, 9, 8, 4, 5, 10]];
        yield 'disk desc' => [new ServersCriteria(sort: ServersSort::Disk, descending: true), [2, 1, 6, 3, 11, 12, 9, 8, 4, 5, 10]];
    }

    /**
     * @param list<int> $expected
     */
    #[DataProvider('filtersAndSorts')]
    public function testFiltersAndSorts(ServersCriteria $criteria, array $expected): void
    {
        // The look-alike (13) is never part of any answer.
        self::assertSame($expected, $this->ids($this->overview(), $criteria));
    }

    public function testTheNameFilterIsTrimmedAndCapped(): void
    {
        $criteria = new ServersCriteria(name: '  ' . str_repeat('é', 150) . ' ');

        self::assertSame(ServersCriteria::MAX_NAME, mb_strlen($criteria->name));
        self::assertSame('web', (new ServersCriteria(name: ' web '))->name);
    }

    public function testAServerWithoutAnyCheckIsListed(): void
    {
        $this->latest = [];

        self::assertContains(1, $this->ids($this->overview()));
        self::assertCount(count($this->monitors) - 1, $this->ids($this->overview()));
        $row = $this->overview()->servers(new ServersCriteria(name: 'web-10'))[0];
        self::assertSame(['value' => 10.0, 'level' => 'ok'], $row->metrics['cpu'], 'the last accepted push, until a check carries it');
        self::assertSame(ServerStatus::Up, $row->status, 'the monitor keeps its own last status');
    }

    public function testThePushSampleOfTheMonitorWinsAndTheLatestCheckIsTheFallback(): void
    {
        // The check carries an older sample than the last accepted push (the monitor page reads the push).
        $this->latest[1] = new LatestSample(new DateTimeImmutable('2026-12-01 11:00:00'), CheckStatus::Up, ['cpu_pct' => 97.0]);
        $row             = $this->overview()->servers(new ServersCriteria(name: 'web-10'))[0];
        self::assertSame(['value' => 10.0, 'level' => 'ok'], $row->metrics['cpu']);

        // Without a push sample the latest check's sample is used.
        $this->monitors[0]->recordPush(new DateTimeImmutable('2026-12-01 11:59:30'), []);
        $row = $this->overview()->servers(new ServersCriteria(name: 'web-10'))[0];
        self::assertSame(['value' => 97.0, 'level' => 'critical'], $row->metrics['cpu']);
    }

    public function testTheScopeIsReadOneBeyondTheCapAndTheCutIsReported(): void
    {
        $many = [];
        for ($i = 1; $i <= ServersOverview::MAX_SERVERS + 1; ++$i) {
            $monitor = new Monitor($this->main, 'srv-' . $i, MonitorType::Push, 'push');
            (new ReflectionProperty($monitor, 'id'))->setValue($monitor, 1000 + $i);
            $many[] = $monitor;
        }
        $monitors = $this->createMock(MonitorRepository::class);
        $monitors->expects(self::once())->method('findPushByTenantSlugs')->with(['main', 'acme'], ServersOverview::MAX_SERVERS + 1)->willReturn($many);
        $monitors->expects(self::never())->method('findPushPageByTenantSlugs');

        $result = $this->overview(monitors: $monitors)->overview(new ServersCriteria());
        self::assertTrue($result->truncated);
        self::assertCount(ServersOverview::MAX_SERVERS, $result->rows);

        $this->latest = [];
        self::assertFalse($this->overview()->overview(new ServersCriteria())->truncated);
        self::assertFalse($this->overview([])->overview(new ServersCriteria())->truncated);
    }

    public function testTheCapIsNotReportedWhenNothingReadIsVisible(): void
    {
        $many = $this->many(1001, ServersOverview::MAX_SERVERS + 1);

        // A monitor-aware checker that hides every monitor of the scope: no notice (it would tell that hidden monitors
        // exist); the full page is followed by an empty one, the scope ends.
        $result = $this->overview(checker: $this->showing([]), monitors: $this->keysetRepository($many, 2))->overview(new ServersCriteria());
        self::assertSame([], $result->rows);
        self::assertFalse($result->truncated);

        // One visible monitor among the 501 of the scope: the whole scope was read, nothing is cut.
        $result = $this->overview(checker: $this->showing([1001]), monitors: $this->keysetRepository($many, 2))->overview(new ServersCriteria());
        self::assertCount(1, $result->rows);
        self::assertFalse($result->truncated);
    }

    public function testHiddenMonitorsAtLowIdsNeverHideVisibleOnesAtHigherIds(): void
    {
        // ZHL-L1: 1200 monitors in scope, the first 1197 hidden from the viewer, the last three visible (shared).
        $many    = $this->many(1, 1200);
        $checker = $this->showing([1198, 1199, 1200]);

        $result = $this->overview(checker: $checker, monitors: $this->keysetRepository($many, 3))->overview(new ServersCriteria());
        self::assertSame([1198, 1199, 1200], array_map(static fn (ServerRow $row): int => $row->id, $result->rows));
        self::assertFalse($result->truncated, 'the scope ended (a short third page): nothing is cut');
    }

    public function testMoreVisibleMonitorsThanTheCapAreCutAsSoonAsTheyAreFound(): void
    {
        // Every monitor visible: the first page holds one more than the cap, the read stops there.
        $many   = $this->many(1, 3 * (ServersOverview::MAX_SERVERS + 1));
        $result = $this->overview(checker: $this->showing(array_map(static fn (Monitor $m): int => (int) $m->getId(), $many)), monitors: $this->keysetRepository($many, 1))->overview(new ServersCriteria());
        self::assertCount(ServersOverview::MAX_SERVERS, $result->rows);
        self::assertTrue($result->truncated);
        self::assertNotContains(ServersOverview::MAX_SERVERS + 1, array_map(static fn (ServerRow $row): int => $row->id, $result->rows), 'the lowest ids are kept');
    }

    public function testTheScanCapIsReportedSoTheListIsNeverSilentlyEmpty(): void
    {
        // More monitors than the scan cap, every one within it hidden: the read stops after SCAN_PAGES full pages and
        // the notice shows (the visible monitor past the cap is not reached, the viewer is told the list is cut).
        $scanned = ServersOverview::SCAN_PAGES * (ServersOverview::MAX_SERVERS + 1);
        $many    = $this->many(1, $scanned + 10);

        $result = $this->overview(checker: $this->showing([$scanned + 5]), monitors: $this->keysetRepository($many, ServersOverview::SCAN_PAGES))->overview(new ServersCriteria());
        self::assertSame([], $result->rows);
        self::assertTrue($result->truncated);

        // A visible monitor inside the cap is listed, and the cut is still reported.
        $result = $this->overview(checker: $this->showing([$scanned]), monitors: $this->keysetRepository($many, ServersOverview::SCAN_PAGES))->overview(new ServersCriteria());
        self::assertSame([$scanned], array_map(static fn (ServerRow $row): int => $row->id, $result->rows));
        self::assertTrue($result->truncated);

        // Exactly the cap and nothing past it read with a full last page: the cut is reported (nothing tells it ended).
        $result = $this->overview(checker: $this->showing([1]), monitors: $this->keysetRepository($this->many(1, $scanned), ServersOverview::SCAN_PAGES))->overview(new ServersCriteria());
        self::assertSame([1], array_map(static fn (ServerRow $row): int => $row->id, $result->rows));
        self::assertTrue($result->truncated);
    }

    public function testTheKeysetReadDropsALookAlikeTenant(): void
    {
        // The keyset page is the database's answer as read: the overview re-checks each slug byte for byte.
        $lookalike = new Monitor(new Tenant('Main', 'Look-alike'), 'lookalike', MonitorType::Push, 'push');
        (new ReflectionProperty($lookalike, 'id'))->setValue($lookalike, 7);
        $result = $this->overview(checker: $this->showing([1, 7]), monitors: $this->keysetRepository([...$this->many(1, 1), $lookalike], 1))->overview(new ServersCriteria());
        self::assertSame([1], array_map(static fn (ServerRow $row): int => $row->id, $result->rows));
    }

    public function testAllowUnauthenticatedKeepsTheSingleRead(): void
    {
        // `allow_unauthenticated` skips every check, a monitor-aware checker included: the tenant-wide single read.
        $monitors = $this->createMock(MonitorRepository::class);
        $monitors->expects(self::once())->method('findPushByTenantSlugs')->with(['main', 'acme'], ServersOverview::MAX_SERVERS + 1)->willReturn($this->monitors);
        $monitors->expects(self::never())->method('findPushPageByTenantSlugs');
        $checker = $this->createMock(IdAndMonitorAwareChecker::class);
        $checker->expects(self::never())->method('canViewMonitorId');

        self::assertCount(11, $this->ids($this->overview(checker: $checker, signedIn: false, allowUnauthenticated: true, monitors: $monitors)));
    }

    public function testTenantWideDecisionsAreTakenBeforeTheRead(): void
    {
        // A tenant-aware checker: only the allowed tenants reach the query (denied ones never use the read budget).
        $checker = $this->createStub(TenantAwareUptimeMonitorAccessCheckerInterface::class);
        $checker->method('canAccessTenant')->willReturnCallback(static fn (object $user, string $slug): bool => $slug === 'acme');
        $monitors = $this->createMock(MonitorRepository::class);
        $monitors->expects(self::once())->method('findPushByTenantSlugs')->with(['acme'], ServersOverview::MAX_SERVERS + 1)->willReturn([]);
        $monitors->expects(self::never())->method('findPushPageByTenantSlugs');
        self::assertFalse($this->overview(checker: $checker, monitors: $monitors)->overview(new ServersCriteria())->truncated);

        // A dashboard-only checker that refuses, and a tenant-aware one that refuses every tenant: nothing is read.
        $deny = $this->createStub(UptimeMonitorAccessCheckerInterface::class);
        $deny->method('canAccessDashboard')->willReturn(false);
        $never = $this->createMock(MonitorRepository::class);
        $never->expects(self::never())->method('findPushByTenantSlugs');
        $result = $this->overview(checker: $deny, monitors: $never)->overview(new ServersCriteria());
        self::assertSame([], $result->rows);
        self::assertFalse($result->truncated);

        $noTenant = $this->createStub(TenantAwareUptimeMonitorAccessCheckerInterface::class);
        $noTenant->method('canAccessTenant')->willReturn(false);
        self::assertSame([], $this->overview(checker: $noTenant, monitors: $never)->overview(new ServersCriteria())->rows);
    }

    public function testADiskThatReportsOnlyInodesFillsTheDiskCell(): void
    {
        $this->monitors[0]->recordPush(new DateTimeImmutable('2026-12-01 11:59:30'), ['cpu_pct' => 10.0, 'disks' => [['mount' => '/srv', 'inodes_pct' => 99.0]]]);
        $row = $this->overview()->servers(new ServersCriteria(name: 'web-10'))[0];
        self::assertSame(['value' => 99.0, 'level' => 'critical'], $row->metrics['disk'], 'the inode use stands in for the missing used space');
        self::assertSame('/srv', $row->diskMount);
        self::assertContains('disk', $row->breached);
    }
}
