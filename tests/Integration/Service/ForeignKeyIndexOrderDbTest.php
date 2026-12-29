<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Integration\Service;

use Nowo\UptimeMonitorBundle\Tests\Support\ForeignKeyOrphanProbe;
use Nowo\UptimeMonitorBundle\Tests\Support\SqliteEntityManagerFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

use function count;
use function implode;

/**
 * 1.48: every foreign key of a fresh schema refuses a row that points at a missing parent while the row's nullable
 * columns are NULL. MySQL 9.7 (`innodb_native_foreign_keys=OFF`) skipped that check when the first index led by the
 * foreign key column was composite and the row had NULL in a later column of it: `uptime_monitor.tenant_id`, first
 * index `uniq_uptime_monitor_origin_key (tenant_id, origin_key)` (MySQL puts UNIQUE indexes first), accepted a monitor
 * of no tenant. SQLite (with `foreign_keys` on) by default; MySQL 8.4 and 9.7, MariaDB and PostgreSQL with
 * UPTIME_TEST_DATABASE_URL (CI "Load readiness" job). On MySQL and MariaDB the server's own key order is checked too.
 */
#[Group('db')]
#[CoversNothing]
final class ForeignKeyIndexOrderDbTest extends TestCase
{
    /** @return iterable<string, array{bool}> */
    public static function schemas(): iterable
    {
        yield 'bundle tables' => [false];
        yield 'with monitor shares' => [true];
    }

    #[DataProvider('schemas')]
    public function testEveryForeignKeyRefusesAMissingParent(bool $withShares): void
    {
        $em    = SqliteEntityManagerFactory::create(withShares: $withShares);
        $probe = new ForeignKeyOrphanProbe($em->getConnection());

        self::assertGreaterThanOrEqual($withShares ? 8 : 7, count($probe->foreignKeys()), implode("\n", $probe->foreignKeys()));
        self::assertSame([], $probe->compositeFirstIndexes());
        self::assertSame([], $probe->orphansAccepted());
        $em->getConnection()->close();
    }
}
