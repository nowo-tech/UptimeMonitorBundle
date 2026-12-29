<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Integration\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Nowo\UptimeMonitorBundle\Service\SchemaSyncService;
use Nowo\UptimeMonitorBundle\Tests\Support\ForeignKeyOrphanProbe;
use Nowo\UptimeMonitorBundle\Tests\Support\SqliteEntityManagerFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

use function file_get_contents;
use function str_contains;
use function version_compare;

/**
 * 1.48: the `uptime_monitor` index statements of docs/UPGRADING.md ("To 1.48.0") turn a 1.47 table into exactly what
 * the 1.48 mapping creates (no schema diff afterwards), and the tenant foreign key refuses a missing tenant again. The
 * 1.47 layout is rebuilt first (the UNIQUE and the plain index led by `tenant_id`, then the single-column one); on MySQL
 * 9.7 it accepts a monitor of no tenant, which the orphan check query of the guide finds. Every statement is in the
 * guide verbatim.
 */
#[Group('db')]
#[CoversNothing]
final class ForeignKeyIndexOrderDdlDbTest extends TestCase
{
    /** 1.47's indexes of the table, in its key order (rebuilds an old install from a fresh 1.48 schema). */
    public const LAYOUT_147 = [
        'mysql' => ['ALTER TABLE uptime_monitor DROP INDEX uniq_uptime_monitor_origin_key, DROP INDEX idx_uptime_monitor_next_tenant, DROP INDEX IDX_CBC426E7727ACA70, DROP INDEX IDX_CBC426E79033212A, ADD UNIQUE INDEX uniq_uptime_monitor_origin_key (tenant_id, origin_key), ADD INDEX idx_uptime_monitor_tenant_next (tenant_id, next_check_at), ADD INDEX IDX_CBC426E7727ACA70 (parent_id), ADD INDEX IDX_CBC426E79033212A (tenant_id)'],
        'other' => ['DROP INDEX uniq_uptime_monitor_origin_key', 'DROP INDEX idx_uptime_monitor_next_tenant', 'CREATE UNIQUE INDEX uniq_uptime_monitor_origin_key ON uptime_monitor (tenant_id, origin_key)', 'CREATE INDEX idx_uptime_monitor_tenant_next ON uptime_monitor (tenant_id, next_check_at)'],
    ];

    /** The documented upgrade (docs/UPGRADING.md, "To 1.48.0"). */
    public const UPGRADE = [
        'mysql' => ['ALTER TABLE uptime_monitor DROP INDEX uniq_uptime_monitor_origin_key, ADD UNIQUE INDEX uniq_uptime_monitor_origin_key (origin_key, tenant_id), DROP INDEX idx_uptime_monitor_tenant_next, ADD INDEX idx_uptime_monitor_next_tenant (next_check_at, tenant_id)'],
        'other' => [
            'DROP INDEX uniq_uptime_monitor_origin_key',
            'CREATE UNIQUE INDEX uniq_uptime_monitor_origin_key ON uptime_monitor (origin_key, tenant_id)',
            'DROP INDEX idx_uptime_monitor_tenant_next',
            'CREATE INDEX idx_uptime_monitor_next_tenant ON uptime_monitor (next_check_at, tenant_id)',
            'CREATE INDEX IF NOT EXISTS IDX_CBC426E79033212A ON uptime_monitor (tenant_id)',
        ],
    ];

    /** The documented upgrade when the table has no single-column `tenant_id` index. */
    public const UPGRADE_WITHOUT_TENANT_INDEX = 'ALTER TABLE uptime_monitor ADD INDEX IDX_CBC426E79033212A (tenant_id), DROP INDEX uniq_uptime_monitor_origin_key, ADD UNIQUE INDEX uniq_uptime_monitor_origin_key (origin_key, tenant_id), DROP INDEX idx_uptime_monitor_tenant_next, ADD INDEX idx_uptime_monitor_next_tenant (next_check_at, tenant_id)';

    public const ORPHANS = 'SELECT m.id, m.tenant_id FROM uptime_monitor m LEFT JOIN uptime_tenant t ON t.id = m.tenant_id WHERE t.id IS NULL';

    public function testTheDocumentedStatementsFixA147Table(): void
    {
        $em         = SqliteEntityManagerFactory::create();
        $connection = $em->getConnection();
        $service    = new SchemaSyncService($em);
        $fresh      = $service->getUpdateSchemaSql();
        $this->execute($connection, self::LAYOUT_147[$this->platform($connection)]);

        if ($connection->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            self::assertSame(['uptime_monitor(tenant_id) -> uptime_tenant: first index uniq_uptime_monitor_origin_key (tenant_id, origin_key), origin_key nullable'], (new ForeignKeyOrphanProbe($connection))->compositeFirstIndexes());
        }
        self::assertSame($this->isMySql97($connection) ? ['uptime_monitor(tenant_id) -> uptime_tenant'] : [], (new ForeignKeyOrphanProbe($connection))->orphansAccepted());
        $this->assertOrphanQueryFindsAMonitorOfNoTenant($connection);

        $this->execute($connection, self::UPGRADE[$this->platform($connection)]);
        self::assertSame($fresh, $service->getUpdateSchemaSql(), 'the same schema as a fresh 1.48 install');
        self::assertSame([], (new ForeignKeyOrphanProbe($connection))->compositeFirstIndexes());
        self::assertSame([], (new ForeignKeyOrphanProbe($connection))->orphansAccepted());
        $connection->close();
    }

    public function testTheVariantWithoutTheSingleColumnIndexFixesTheTableOnMySql(): void
    {
        $em         = SqliteEntityManagerFactory::create();
        $connection = $em->getConnection();
        if (!$connection->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            $connection->close();
            self::markTestSkipped('MySQL / MariaDB statement (' . SqliteEntityManagerFactory::DATABASE_URL_ENV . ').');
        }
        $service = new SchemaSyncService($em);
        $fresh   = $service->getUpdateSchemaSql();
        $connection->executeStatement('ALTER TABLE uptime_monitor DROP INDEX uniq_uptime_monitor_origin_key, DROP INDEX idx_uptime_monitor_next_tenant, ADD UNIQUE INDEX uniq_uptime_monitor_origin_key (tenant_id, origin_key), ADD INDEX idx_uptime_monitor_tenant_next (tenant_id, next_check_at), DROP INDEX IDX_CBC426E79033212A');

        $connection->executeStatement(self::UPGRADE_WITHOUT_TENANT_INDEX);
        self::assertSame($fresh, $service->getUpdateSchemaSql());
        self::assertSame([], (new ForeignKeyOrphanProbe($connection))->compositeFirstIndexes());
        self::assertSame([], (new ForeignKeyOrphanProbe($connection))->orphansAccepted());
        $connection->close();
    }

    public function testEveryStatementIsInTheUpgradeGuide(): void
    {
        $guide = (string) file_get_contents(__DIR__ . '/../../../docs/UPGRADING.md');
        foreach ([...self::UPGRADE['mysql'], ...self::UPGRADE['other'], self::UPGRADE_WITHOUT_TENANT_INDEX, self::ORPHANS] as $sql) {
            self::assertTrue(str_contains($guide, $sql . ';'), $sql);
        }
    }

    /** The orphan check query of the guide finds a monitor of no tenant (written with the checks off). */
    private function assertOrphanQueryFindsAMonitorOfNoTenant(Connection $connection): void
    {
        $mysql = $connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;
        if (!$mysql && !$connection->getDatabasePlatform() instanceof SQLitePlatform) {
            return; // PostgreSQL cannot write it without superuser settings
        }
        $connection->executeStatement($mysql ? 'SET FOREIGN_KEY_CHECKS = 0' : 'PRAGMA foreign_keys = OFF');
        $connection->executeStatement("INSERT INTO uptime_monitor (id, tenant_id, name, type, target, config, interval_seconds, paused, created_at) VALUES (999, 32000, 'orphan', 'http', 'https://example.test', '[]', 60, 0, '2026-01-01 00:00:00')");
        $connection->executeStatement($mysql ? 'SET FOREIGN_KEY_CHECKS = 1' : 'PRAGMA foreign_keys = ON');
        self::assertEquals([['id' => 999, 'tenant_id' => 32000]], $connection->fetchAllAssociative(self::ORPHANS));
        $connection->executeStatement('DELETE FROM uptime_monitor WHERE id = 999');
    }

    /** @param list<string> $statements */
    private function execute(Connection $connection, array $statements): void
    {
        foreach ($statements as $sql) {
            $connection->executeStatement($sql);
        }
    }

    private function platform(Connection $connection): string
    {
        return $connection->getDatabasePlatform() instanceof AbstractMySQLPlatform ? 'mysql' : 'other';
    }

    /** MySQL 9.7 or later (not MariaDB): foreign keys checked in the SQL layer. */
    private function isMySql97(Connection $connection): bool
    {
        if (!$connection->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            return false;
        }
        $version = (string) $connection->fetchOne('SELECT VERSION()');

        return !str_contains($version, 'MariaDB') && version_compare($version, '9.7', '>=');
    }
}
