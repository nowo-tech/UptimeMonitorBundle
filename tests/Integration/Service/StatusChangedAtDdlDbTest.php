<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Integration\Service;

use Composer\InstalledVersions;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\UptimeMonitorBundle\Service\SchemaSyncService;
use Nowo\UptimeMonitorBundle\Tests\Support\SqliteEntityManagerFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function array_filter;
use function array_values;
use function file_get_contents;
use function implode;
use function str_contains;
use function str_starts_with;

/**
 * 1.47: the `uptime_monitor.status_changed_at` DDL printed in docs/UPGRADING.md ("To 1.47.0") is exactly what Doctrine
 * expects, per platform and DBAL major, for hosts that write their migrations by hand: on a 1.46 schema (the column
 * dropped with the documented rollback) the bundle's schema diff asks for exactly the documented statements, and once
 * they ran it asks for nothing more about the column (no diff afterwards). Every statement is in UPGRADING verbatim.
 */
#[Group('db')]
#[CoversClass(SchemaSyncService::class)]
final class StatusChangedAtDdlDbTest extends TestCase
{
    /** Platform => [DBAL 4 add statements, DBAL 3 add statements, rollback] */
    public const DDL = [
        'mysql' => [
            ['ALTER TABLE uptime_monitor ADD status_changed_at DATETIME DEFAULT NULL'],
            ["ALTER TABLE uptime_monitor ADD status_changed_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'"],
            'ALTER TABLE uptime_monitor DROP status_changed_at',
        ],
        'postgresql' => [
            ['ALTER TABLE uptime_monitor ADD status_changed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL'],
            ['ALTER TABLE uptime_monitor ADD status_changed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL', "COMMENT ON COLUMN uptime_monitor.status_changed_at IS '(DC2Type:datetime_immutable)'"],
            'ALTER TABLE uptime_monitor DROP status_changed_at',
        ],
        'sqlite' => [
            ['ALTER TABLE uptime_monitor ADD COLUMN status_changed_at DATETIME DEFAULT NULL'],
            ['ALTER TABLE uptime_monitor ADD COLUMN status_changed_at DATETIME DEFAULT NULL'],
            'ALTER TABLE uptime_monitor DROP COLUMN status_changed_at',
        ],
    ];

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->em = SqliteEntityManagerFactory::create();
    }

    public function testTheDocumentedDdlIsTheSchemaDiffAndLeavesNoneAfterIt(): void
    {
        [$add4, $add3, $rollback] = self::DDL[$this->platform()];
        $dbal3                    = str_starts_with((string) InstalledVersions::getVersion('doctrine/dbal'), '3.');
        $add                      = $dbal3 ? $add3 : $add4;
        $service                  = new SchemaSyncService($this->em);
        $connection               = $this->em->getConnection();
        $baseline                 = $service->getUpdateSchemaSql();

        $connection->executeStatement($rollback);
        self::assertSame($add, $this->columnStatements($service->getUpdateSchemaSql()), 'the 1.46 schema: the diff is the documented DDL');

        foreach ($add as $sql) {
            $connection->executeStatement($sql);
        }
        if ($dbal3 && $this->platform() === 'sqlite') {
            // DBAL 3 keeps SQLite column comments inside CREATE TABLE: after ADD COLUMN its comparator asks once for a
            // rebuild of the table that records `--(DC2Type:datetime_immutable)`; sync-schema runs it, then nothing.
            $rebuild = $service->getUpdateSchemaSql();
            self::assertStringStartsWith('CREATE TEMPORARY TABLE __temp__uptime_monitor', $rebuild[0] ?? '');
            foreach ($rebuild as $sql) {
                $connection->executeStatement($sql);
            }
        }
        self::assertSame([], $this->columnStatements($service->getUpdateSchemaSql()), 'no diff about the column after the documented DDL');
        self::assertSame($baseline, $service->getUpdateSchemaSql(), 'the same schema as a fresh install');
    }

    public function testEveryStatementIsInTheUpgradeGuide(): void
    {
        $guide = (string) file_get_contents(__DIR__ . '/../../../docs/UPGRADING.md');
        foreach (self::DDL as [$add4, $add3, $rollback]) {
            foreach ([...$add4, ...$add3, $rollback] as $sql) {
                self::assertStringContainsString($sql . ';', $guide);
            }
        }
    }

    /**
     * @param list<string> $statements
     *
     * @return list<string>
     */
    private function columnStatements(array $statements): array
    {
        return array_values(array_filter($statements, static fn (string $sql): bool => str_contains($sql, 'status_changed_at')));
    }

    private function platform(): string
    {
        $platform = $this->em->getConnection()->getDatabasePlatform();

        return match (true) {
            $platform instanceof AbstractMySQLPlatform => 'mysql',
            $platform instanceof PostgreSQLPlatform    => 'postgresql',
            $platform instanceof SQLitePlatform        => 'sqlite',
            default                                    => throw new RuntimeException('Unsupported platform: ' . implode(', ', [$platform::class])),
        };
    }
}
