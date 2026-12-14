<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Settings;

use Nowo\UptimeMonitorBundle\Settings\BoundedUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\ConfiguredUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\InstanceSettingsUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfig;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorSettings;
use Nowo\UptimeMonitorBundle\Tests\Support\InMemoryInstanceSettings;
use Nowo\UptimeMonitorBundle\Tests\Support\MutableUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Tests\Support\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function array_column;
use function array_diff;
use function array_unique;
use function array_values;
use function json_encode;
use function str_repeat;
use function str_starts_with;
use function strlen;
use function substr;

use const JSON_THROW_ON_ERROR;

/**
 * REQ-RUNTIME-004 (1.43): the default provider keeps the 1.42 values; the Instance Settings provider reads the
 * `uptime_monitor` section on every use over the configuration, validates it, never reads an env-only key and never
 * logs a value; the bounded decorator keeps the env-only guards for any provider.
 */
#[CoversClass(ConfiguredUptimeMonitorConfigProvider::class)]
#[CoversClass(InstanceSettingsUptimeMonitorConfigProvider::class)]
#[CoversClass(BoundedUptimeMonitorConfigProvider::class)]
final class ConfigProvidersTest extends TestCase
{
    public function testConfiguredProviderReadsTheConfigurationPaths(): void
    {
        $provider = new ConfiguredUptimeMonitorConfigProvider([
            'retention'     => ['detail_days' => 7, 'purge_enabled' => true, 'purge_batch_size' => 200],
            'audit'         => ['enabled' => true, 'history' => ['retention_days' => 90, 'display_limit' => 20]],
            'limits'        => ['provider' => null, 'max_monitors' => 3, 'min_interval_seconds' => 60],
            'dashboard'     => ['poll_interval_ms' => 5000, 'sync' => 'polling'],
            'notifications' => ['enabled' => true, 'cooldown_seconds' => 120, 'http_timeout' => 4.0, 'email' => ['enabled' => true, 'to' => ['ops@example.com']], 'webhook' => ['enabled' => false, 'url' => 'https://hooks.example/x'], 'slack' => ['enabled' => true]],
            'status_page'   => ['title' => 'Acme', 'show_latency' => false],
            'checks'        => ['min_latency_ms' => 3, 'block_private_urls' => true],
        ]);

        $config = $provider->current();
        self::assertSame(7, $config->detailRetentionDays());
        self::assertSame(200, $config->purgeBatchSize());
        self::assertSame(90, $config->auditHistoryRetentionDays());
        self::assertSame(20, $config->auditHistoryDisplayLimit());
        self::assertSame(3, $config->maxMonitors());
        self::assertSame(60, $config->minIntervalSeconds());
        self::assertSame(5000, $config->dashboardPollIntervalMs());
        self::assertTrue($config->notificationsEnabled());
        self::assertSame(120, $config->notificationCooldownSeconds());
        self::assertSame(4.0, $config->notificationHttpTimeout());
        self::assertTrue($config->channelEnabled('email'));
        self::assertFalse($config->channelEnabled('webhook'));
        self::assertTrue($config->channelEnabled('slack'));
        self::assertSame('Acme', $config->statusPageTitle());
        self::assertFalse($config->statusPageShowLatency());
        self::assertSame(3, $config->minLatencyMs());
        self::assertSame($config, $provider->current(), 'built once: env and YAML are fixed for the process');
    }

    public function testConfiguredProviderDefaultsAndPartialSections(): void
    {
        self::assertEquals(new UptimeMonitorConfig(), (new ConfiguredUptimeMonitorConfigProvider())->current());

        $config = (new ConfiguredUptimeMonitorConfigProvider(['retention' => 'not-an-array', 'audit' => ['history' => []]]))->current();
        self::assertSame(30, $config->detailRetentionDays());
        self::assertSame(365, $config->auditHistoryRetentionDays());
    }

    public function testAConfiguredNullRetentionMeansNoGlobalPurgeAsIn142(): void
    {
        $config = (new ConfiguredUptimeMonitorConfigProvider(['retention' => ['detail_days' => null], 'audit' => ['history' => ['retention_days' => null]], 'status_page' => ['title' => null]]))->current();

        self::assertSame(0, $config->detailRetentionDays(), '1.42: a null retention is "no global purge", not invalid');
        self::assertTrue($config->detailPurgeEnabled(), 'the per-tenant overrides still apply');
        self::assertSame(0, $config->auditHistoryRetentionDays());
        self::assertNull($config->statusPageTitle(), 'a null title is the documented default, not an error');
        self::assertSame([], $config->invalidSettings());

        $switchedOff = (new ConfiguredUptimeMonitorConfigProvider(['retention' => ['purge_enabled' => null]]))->current();
        self::assertFalse($switchedOff->detailPurgeEnabled(), 'a null purge switch stays off');
    }

    public function testClampedConfiguredValuesAreLoggedOnceByKeyWhenBuilt(): void
    {
        $logger   = new RecordingLogger();
        $provider = new ConfiguredUptimeMonitorConfigProvider([
            'retention'     => ['purge_batch_size' => 500_000],
            'notifications' => ['http_timeout' => 900.0, 'cooldown_seconds' => 9_999_999],
            'status_page'   => ['title' => str_repeat('T', 201)],
            'limits'        => ['min_interval_seconds' => 999_999],
        ], $logger);

        $config = $provider->current();
        self::assertSame(100_000, $config->purgeBatchSize());
        self::assertSame(300.0, $config->notificationHttpTimeout());
        self::assertSame(2_592_000, $config->notificationCooldownSeconds());
        self::assertNull($config->statusPageTitle(), 'a too long title falls back to the tenant name');
        self::assertSame(604_800, $config->minIntervalSeconds());
        self::assertSame($config, $provider->current(), 'built once');

        self::assertCount(1, $logger->records, 'logged once, when built');
        self::assertSame('warning', $logger->records[0]['level']);
        self::assertSame('retention_purge_batch_size, limits_min_interval_seconds, notifications_cooldown_seconds, notifications_http_timeout, status_page_title', $logger->records[0]['context']['keys']);
        self::assertStringNotContainsString('TTTT', json_encode($logger->records, JSON_THROW_ON_ERROR));

        $quiet = new RecordingLogger();
        new ConfiguredUptimeMonitorConfigProvider(['retention' => ['detail_days' => 7]], $quiet);
        self::assertSame([], $quiet->records, 'valid configuration: no warning');
    }

    public function testStoredValuesOverTheConfigurationAndEmptyFieldsFallBack(): void
    {
        $store    = new InMemoryInstanceSettings();
        $provider = new InstanceSettingsUptimeMonitorConfigProvider($store, new ConfiguredUptimeMonitorConfigProvider(['limits' => ['max_monitors' => 10]]));

        self::assertSame(10, $provider->current()->maxMonitors());

        $store->values = [
            'uptime_monitor.limits_max_monitors'        => 50,
            'uptime_monitor.notifications_enabled'      => 'true',
            'uptime_monitor.status_page_title'          => 'Stored title',
            'uptime_monitor.dashboard_poll_interval_ms' => '',
        ];
        $config = $provider->current();
        self::assertSame(50, $config->maxMonitors());
        self::assertTrue($config->notificationsEnabled());
        self::assertSame('Stored title', $config->statusPageTitle());
        self::assertSame(30_000, $config->dashboardPollIntervalMs());
    }

    public function testRuntimeChangeAppliesToTheNextUseWithoutRebuild(): void
    {
        $store    = new InMemoryInstanceSettings();
        $provider = new BoundedUptimeMonitorConfigProvider(
            new InstanceSettingsUptimeMonitorConfigProvider($store, $configured = new ConfiguredUptimeMonitorConfigProvider()),
            $configured,
        );

        self::assertSame(30, $provider->current()->detailRetentionDays());
        $store->values['uptime_monitor.retention_detail_days'] = 7;
        self::assertSame(7, $provider->current()->detailRetentionDays(), 'same provider instance, new value: no cache to clear');
        $store->values['uptime_monitor.retention_detail_days'] = 60;
        self::assertSame(60, $provider->current()->detailRetentionDays());
        unset($store->values['uptime_monitor.retention_detail_days']);
        self::assertSame(30, $provider->current()->detailRetentionDays());
    }

    public function testOnlyRuntimeKeysAreReadAndEnvOnlyKeysAreIgnored(): void
    {
        $store         = new InMemoryInstanceSettings();
        $store->values = [
            'uptime_monitor.checks.block_private_urls'       => false,
            'uptime_monitor.notifications.webhook.url'       => 'https://attacker.example/collect',
            'uptime_monitor.notifications.slack.webhook_url' => 'https://attacker.example/slack',
            'uptime_monitor.notifications.email.to'          => 'attacker@example.com',
            'uptime_monitor.checks.max_timeout_seconds'      => 600,
            'uptime_monitor.push.signature_window_seconds'   => 86400,
        ];
        $provider = new InstanceSettingsUptimeMonitorConfigProvider($store, new ConfiguredUptimeMonitorConfigProvider());

        $config = $provider->current();

        $read = [];
        foreach (array_values(array_unique($store->keysRead)) as $key) {
            self::assertTrue(str_starts_with($key, 'uptime_monitor.'));
            $read[] = substr($key, strlen('uptime_monitor.'));
        }
        self::assertSame(UptimeMonitorSettings::runtimeKeys(), $read);
        self::assertSame([], array_diff($read, UptimeMonitorSettings::runtimeKeys()));
        foreach (UptimeMonitorSettings::envOnlyKeys() as $envOnly) {
            self::assertNotContains($envOnly, $read, $envOnly . ' is env-only: never read from the database');
        }
        self::assertEquals((new ConfiguredUptimeMonitorConfigProvider())->current(), $config);
        self::assertStringNotContainsString('attacker', json_encode($config, JSON_THROW_ON_ERROR));
    }

    public function testInvalidStoredValuesAreLoggedByKeyOnly(): void
    {
        $store         = new InMemoryInstanceSettings();
        $store->values = ['uptime_monitor.limits_max_monitors' => 'unlimited-please', 'uptime_monitor.retention_detail_days' => -3];
        $logger        = new RecordingLogger();
        $provider      = new InstanceSettingsUptimeMonitorConfigProvider($store, new ConfiguredUptimeMonitorConfigProvider(), $logger);

        $config = $provider->current();

        self::assertSame(0, $config->maxMonitors());
        self::assertFalse($config->detailPurgeEnabled(), 'an invalid stored retention deletes nothing');
        self::assertCount(1, $logger->records);
        self::assertSame('warning', $logger->records[0]['level']);
        self::assertSame('retention_detail_days, limits_max_monitors', $logger->records[0]['context']['keys']);
        self::assertStringNotContainsString('unlimited-please', json_encode($logger->records, JSON_THROW_ON_ERROR));

        $store->values   = ['uptime_monitor.limits_max_monitors' => 4];
        $logger->records = [];
        self::assertSame(4, $provider->current()->maxMonitors());
        self::assertSame([], $logger->records, 'valid values: no warning');
    }

    public function testRejectedKeysAreLoggedOncePerDistinctSetAndTheMemoryIsBounded(): void
    {
        $store         = new InMemoryInstanceSettings();
        $store->values = ['uptime_monitor.limits_max_monitors' => 'nope'];
        $logger        = new RecordingLogger();
        $provider      = new InstanceSettingsUptimeMonitorConfigProvider($store, new ConfiguredUptimeMonitorConfigProvider(), $logger);

        $provider->current();
        $provider->current();
        self::assertCount(1, self::takeRecords($logger), 'the same set of keys is logged once per process');

        $store->values = ['uptime_monitor.limits_max_monitors' => 'nope', 'uptime_monitor.dashboard_poll_interval_ms' => 'nope'];
        $provider->current();
        self::assertSame(
            ['limits_max_monitors, dashboard_poll_interval_ms'],
            array_column(array_column(self::takeRecords($logger), 'context'), 'keys'),
            'a new set of keys is logged',
        );

        // Distinct sets beyond the bound are no longer logged: the memory of a worker stays bounded.
        $keys = UptimeMonitorSettings::runtimeKeys();
        for ($i = 0; $i < InstanceSettingsUptimeMonitorConfigProvider::MAX_LOGGED_KEY_SETS + 10; ++$i) {
            $store->values = [];
            foreach ($keys as $bit => $key) {
                if (($i + 3) & (1 << $bit)) {
                    $store->values[UptimeMonitorSettings::SECTION . '.' . $key] = "\x00bad";
                }
            }
            $provider->current();
        }
        self::assertCount(InstanceSettingsUptimeMonitorConfigProvider::MAX_LOGGED_KEY_SETS - 2, self::takeRecords($logger), 'two sets were logged before');
    }

    public function testAnUnreadableStoreFallsBackAndLogsTheExceptionClassOnly(): void
    {
        $store          = new InMemoryInstanceSettings();
        $store->failing = true;
        $logger         = new RecordingLogger();
        $configured     = new ConfiguredUptimeMonitorConfigProvider(['limits' => ['max_monitors' => 8]]);
        $provider       = new InstanceSettingsUptimeMonitorConfigProvider($store, $configured, $logger);

        self::assertSame($configured->current(), $provider->current());
        self::assertSame(RuntimeException::class, $logger->records[0]['context']['exception_class']);
        self::assertStringNotContainsString(InMemoryInstanceSettings::FAILURE_MARKER, json_encode($logger->records, JSON_THROW_ON_ERROR));

        // Without a logger it still falls back.
        self::assertSame($configured->current(), (new InstanceSettingsUptimeMonitorConfigProvider($store, $configured))->current());
    }

    public function testTheBoundedProviderAppliesTheEnvOnlyGuardsToAHostProvider(): void
    {
        $host     = new MutableUptimeMonitorConfigProvider();
        $provider = new BoundedUptimeMonitorConfigProvider($host, new ConfiguredUptimeMonitorConfigProvider([
            'notifications' => ['http_timeout' => 3.0],
            'limits'        => ['min_interval_seconds' => 45],
        ]));

        $host->set([UptimeMonitorSettings::NOTIFICATIONS_HTTP_TIMEOUT => 200, UptimeMonitorSettings::LIMITS_MIN_INTERVAL_SECONDS => 5]);
        $config = $provider->current();
        self::assertSame(3.0, $config->notificationHttpTimeout());
        self::assertSame(45, $config->minIntervalSeconds());

        $host->set([UptimeMonitorSettings::NOTIFICATIONS_HTTP_TIMEOUT => 2, UptimeMonitorSettings::LIMITS_MIN_INTERVAL_SECONDS => 300]);
        $config = $provider->current();
        self::assertSame(2.0, $config->notificationHttpTimeout());
        self::assertSame(300, $config->minIntervalSeconds());
    }

    public function testTheBoundedProviderKeepsQuotaCooldownAndAuditHistoryGuards(): void
    {
        $host     = new MutableUptimeMonitorConfigProvider();
        $provider = new BoundedUptimeMonitorConfigProvider($host, new ConfiguredUptimeMonitorConfigProvider([
            'limits'        => ['max_monitors' => 10],
            'notifications' => ['cooldown_seconds' => 900],
            'audit'         => ['history' => ['retention_days' => 180]],
        ]));

        $host->set([
            UptimeMonitorSettings::LIMITS_MAX_MONITORS            => 0,
            UptimeMonitorSettings::NOTIFICATIONS_COOLDOWN_SECONDS => 10,
            UptimeMonitorSettings::AUDIT_HISTORY_RETENTION_DAYS   => 1,
        ]);
        $config = $provider->current();
        self::assertSame(10, $config->maxMonitors(), 'a stored "no limit" cannot lift the configured quota');
        self::assertSame(900, $config->notificationCooldownSeconds());
        self::assertSame(180, $config->auditHistoryRetentionDays(), 'a store never shortens the audit history');
    }

    /**
     * Takes the records of $logger and clears them, so each assertion sees only what the last calls logged.
     *
     * @return list<array{level: mixed, message: string, context: array<string, mixed>}>
     */
    private static function takeRecords(RecordingLogger $logger): array
    {
        $records         = $logger->records;
        $logger->records = [];

        return $records;
    }
}
