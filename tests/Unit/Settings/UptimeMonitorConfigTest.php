<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Settings;

use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfig;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorSettings as S;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

use function json_encode;
use function str_repeat;

use const JSON_THROW_ON_ERROR;

/**
 * REQ-RUNTIME-004 rule 9 (1.43): every value a provider returns is validated and clamped by the bundle; the
 * data-deleting settings fail closed; the env-only guards bound whatever a store or a host provider returns.
 */
#[CoversClass(UptimeMonitorConfig::class)]
final class UptimeMonitorConfigTest extends TestCase
{
    public function testDefaultsAreTheConfigurationDefaults(): void
    {
        $config = new UptimeMonitorConfig();

        self::assertSame(30, $config->detailRetentionDays());
        self::assertTrue($config->detailPurgeEnabled());
        self::assertSame(1000, $config->purgeBatchSize());
        self::assertSame(365, $config->auditHistoryRetentionDays());
        self::assertSame(50, $config->auditHistoryDisplayLimit());
        self::assertSame(0, $config->maxMonitors());
        self::assertSame(30, $config->minIntervalSeconds());
        self::assertSame(30_000, $config->dashboardPollIntervalMs());
        self::assertFalse($config->notificationsEnabled());
        self::assertSame(300, $config->notificationCooldownSeconds());
        self::assertSame(10.0, $config->notificationHttpTimeout());
        self::assertFalse($config->channelEnabled('email'));
        self::assertFalse($config->channelEnabled('webhook'));
        self::assertFalse($config->channelEnabled('slack'));
        self::assertNull($config->statusPageTitle());
        self::assertTrue($config->statusPageShowLatency());
        self::assertSame(0, $config->minLatencyMs());
        self::assertSame([], $config->invalidSettings());
    }

    public function testResolvedEnvStringsAreParsed(): void
    {
        $config = new UptimeMonitorConfig([
            S::RETENTION_DETAIL_DAYS          => ' 14 ',
            S::RETENTION_PURGE_ENABLED        => 'off',
            S::LIMITS_MAX_MONITORS            => '25',
            S::NOTIFICATIONS_ENABLED          => 'yes',
            S::NOTIFICATIONS_HTTP_TIMEOUT     => '2.5',
            S::NOTIFICATIONS_EMAIL_ENABLED    => 1,
            S::NOTIFICATIONS_WEBHOOK_ENABLED  => true,
            S::NOTIFICATIONS_SLACK_ENABLED    => '0',
            S::STATUS_PAGE_TITLE              => '  Acme status ',
            S::STATUS_PAGE_SHOW_LATENCY       => 'false',
            S::NOTIFICATIONS_COOLDOWN_SECONDS => 60,
            S::CHECKS_MIN_LATENCY_MS          => '5',
        ]);

        self::assertSame(14, $config->detailRetentionDays());
        self::assertFalse($config->detailPurgeEnabled());
        self::assertSame(25, $config->maxMonitors());
        self::assertTrue($config->notificationsEnabled());
        self::assertSame(2.5, $config->notificationHttpTimeout());
        self::assertTrue($config->channelEnabled('email'));
        self::assertTrue($config->channelEnabled('webhook'));
        self::assertFalse($config->channelEnabled('slack'));
        self::assertFalse($config->channelEnabled('sms'), 'an unknown channel is off');
        self::assertSame('Acme status', $config->statusPageTitle());
        self::assertFalse($config->statusPageShowLatency());
        self::assertSame(60, $config->notificationCooldownSeconds());
        self::assertSame(5, $config->minLatencyMs());
        self::assertSame([], $config->invalidSettings());
    }

    public function testNumbersAreClampedAndReported(): void
    {
        $config = new UptimeMonitorConfig([
            S::RETENTION_PURGE_BATCH_SIZE  => 0,
            S::AUDIT_HISTORY_DISPLAY_LIMIT => 10_000,
            S::DASHBOARD_POLL_INTERVAL_MS  => 10,
            S::NOTIFICATIONS_HTTP_TIMEOUT  => 9_999,
            S::RETENTION_DETAIL_DAYS       => 1_000_000,
            S::LIMITS_MIN_INTERVAL_SECONDS => 0,
        ]);

        self::assertSame(1, $config->purgeBatchSize());
        self::assertSame(500, $config->auditHistoryDisplayLimit());
        self::assertSame(1000, $config->dashboardPollIntervalMs());
        self::assertSame(300.0, $config->notificationHttpTimeout());
        self::assertSame(36_500, $config->detailRetentionDays(), 'a long retention keeps more: clamped, not refused');
        self::assertSame(1, $config->minIntervalSeconds());
        self::assertSame([
            S::RETENTION_DETAIL_DAYS,
            S::RETENTION_PURGE_BATCH_SIZE,
            S::AUDIT_HISTORY_DISPLAY_LIMIT,
            S::LIMITS_MIN_INTERVAL_SECONDS,
            S::DASHBOARD_POLL_INTERVAL_MS,
            S::NOTIFICATIONS_HTTP_TIMEOUT,
        ], $config->invalidSettings());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidRetentions(): iterable
    {
        yield 'negative' => [-1];
        yield 'not a number' => ['thirty'];
        yield 'float' => [1.5];
        yield 'boolean' => [true];
        yield 'object' => [new stdClass()];
    }

    #[DataProvider('invalidRetentions')]
    public function testAnInvalidRetentionFailsClosed(mixed $value): void
    {
        $config = new UptimeMonitorConfig([S::RETENTION_DETAIL_DAYS => $value, S::AUDIT_HISTORY_RETENTION_DAYS => $value]);

        self::assertNull($config->detailRetentionDays());
        self::assertFalse($config->detailPurgeEnabled(), 'nothing is deleted by a rule the bundle could not read');
        self::assertNull($config->auditHistoryRetentionDays());
        self::assertSame([S::RETENTION_DETAIL_DAYS, S::AUDIT_HISTORY_RETENTION_DAYS], $config->invalidSettings());
    }

    public function testAnInvalidPurgeSwitchFailsClosed(): void
    {
        $config = new UptimeMonitorConfig([S::RETENTION_PURGE_ENABLED => 'maybe']);

        self::assertFalse($config->detailPurgeEnabled());
        self::assertSame(30, $config->detailRetentionDays());
        self::assertSame([S::RETENTION_PURGE_ENABLED], $config->invalidSettings());
    }

    public function testInvalidValuesOfOtherSettingsKeepTheDefault(): void
    {
        $config = new UptimeMonitorConfig([
            S::LIMITS_MAX_MONITORS        => 'many',
            S::NOTIFICATIONS_ENABLED      => 'perhaps',
            S::NOTIFICATIONS_HTTP_TIMEOUT => 'fast',
            S::STATUS_PAGE_SHOW_LATENCY   => [true],
            S::STATUS_PAGE_TITLE          => 42,
        ]);

        self::assertSame(0, $config->maxMonitors());
        self::assertFalse($config->notificationsEnabled());
        self::assertSame(10.0, $config->notificationHttpTimeout());
        self::assertTrue($config->statusPageShowLatency());
        self::assertNull($config->statusPageTitle());
        self::assertSame([
            S::LIMITS_MAX_MONITORS,
            S::NOTIFICATIONS_ENABLED,
            S::NOTIFICATIONS_HTTP_TIMEOUT,
            S::STATUS_PAGE_TITLE,
            S::STATUS_PAGE_SHOW_LATENCY,
        ], $config->invalidSettings());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidTitles(): iterable
    {
        yield 'line break' => ["Status\nInjected"];
        yield 'escape' => ["Status\e[31m"];
        yield 'line separator' => ["Status\u{2028}x"];
        yield 'too long' => [str_repeat('a', 201)];
        yield 'invalid UTF-8' => ["Status \xC3\x28"];
    }

    #[DataProvider('invalidTitles')]
    public function testAnInvalidTitleIsRefused(string $title): void
    {
        $config = new UptimeMonitorConfig([S::STATUS_PAGE_TITLE => $title]);

        self::assertNull($config->statusPageTitle());
        self::assertSame([S::STATUS_PAGE_TITLE], $config->invalidSettings());
    }

    public function testBlankValuesTakeTheDefault(): void
    {
        $config = new UptimeMonitorConfig([S::RETENTION_DETAIL_DAYS => '  ', S::STATUS_PAGE_TITLE => '', 'checks.block_private_urls' => false]);

        self::assertSame(30, $config->detailRetentionDays());
        self::assertNull($config->statusPageTitle());
        self::assertSame([], $config->invalidSettings(), 'an env-only key given to the value object is ignored');
    }

    public function testWithLayersValuesAndKeepsTheCurrentOneForBlankOrInvalid(): void
    {
        $base  = new UptimeMonitorConfig([S::LIMITS_MAX_MONITORS => 5, S::NOTIFICATIONS_ENABLED => true, S::STATUS_PAGE_TITLE => 'Base']);
        $layer = $base->with([
            S::LIMITS_MAX_MONITORS        => 'lots',
            S::NOTIFICATIONS_ENABLED      => '',
            S::DASHBOARD_POLL_INTERVAL_MS => 5000,
            S::STATUS_PAGE_TITLE          => null,
            'notifications.webhook.url'   => 'https://attacker.example/hook',
        ]);

        self::assertSame(5, $layer->maxMonitors(), 'invalid: the value underneath stays');
        self::assertTrue($layer->notificationsEnabled(), 'blank: the value underneath stays');
        self::assertSame(5000, $layer->dashboardPollIntervalMs());
        self::assertSame('Base', $layer->statusPageTitle());
        self::assertSame([S::LIMITS_MAX_MONITORS], $layer->invalidSettings());
        self::assertSame(30_000, $base->dashboardPollIntervalMs(), 'immutable');
    }

    public function testWithFailsClosedOnAnInvalidStoredRetentionAndStaysClosed(): void
    {
        $base  = new UptimeMonitorConfig([S::RETENTION_DETAIL_DAYS => 90, S::AUDIT_HISTORY_RETENTION_DAYS => 400]);
        $layer = $base->with([S::RETENTION_DETAIL_DAYS => '-5', S::AUDIT_HISTORY_RETENTION_DAYS => 'x', S::RETENTION_PURGE_ENABLED => 'nope']);

        self::assertNull($layer->detailRetentionDays());
        self::assertNull($layer->auditHistoryRetentionDays());
        self::assertFalse($layer->detailPurgeEnabled());
        self::assertSame([S::RETENTION_DETAIL_DAYS, S::RETENTION_PURGE_ENABLED, S::AUDIT_HISTORY_RETENTION_DAYS], $layer->invalidSettings());

        // A later layer (or the bounding) keeps the blocked retention blocked.
        $again = $layer->with([S::NOTIFICATIONS_ENABLED => true])->boundedBy(new UptimeMonitorConfig([S::NOTIFICATIONS_HTTP_TIMEOUT => 1]));
        self::assertNull($again->detailRetentionDays());
        self::assertNull($again->auditHistoryRetentionDays());
        self::assertFalse($again->detailPurgeEnabled());
        self::assertTrue($again->notificationsEnabled());
    }

    public function testWithAcceptsZeroAsKeepForever(): void
    {
        $layer = (new UptimeMonitorConfig())->with([S::RETENTION_DETAIL_DAYS => 0, S::AUDIT_HISTORY_RETENTION_DAYS => '0']);

        self::assertSame(0, $layer->detailRetentionDays());
        self::assertTrue($layer->detailPurgeEnabled());
        self::assertSame(0, $layer->auditHistoryRetentionDays());
        self::assertSame([], $layer->invalidSettings());
    }

    public function testBoundedByCapsTheTimeoutAndRaisesTheInterval(): void
    {
        $configured = new UptimeMonitorConfig([S::NOTIFICATIONS_HTTP_TIMEOUT => 5, S::LIMITS_MIN_INTERVAL_SECONDS => 60]);
        $stored     = new UptimeMonitorConfig([S::NOTIFICATIONS_HTTP_TIMEOUT => 120, S::LIMITS_MIN_INTERVAL_SECONDS => 1, S::LIMITS_MAX_MONITORS => 9]);

        $bounded = $stored->boundedBy($configured);

        self::assertSame(5.0, $bounded->notificationHttpTimeout(), 'a store never lengthens an outbound request');
        self::assertSame(60, $bounded->minIntervalSeconds(), 'a store never makes checks more frequent');
        self::assertSame(9, $bounded->maxMonitors());
        self::assertSame([S::LIMITS_MIN_INTERVAL_SECONDS, S::NOTIFICATIONS_HTTP_TIMEOUT], $bounded->invalidSettings());
    }

    public function testBoundedByRaisesTheCooldownToTheConfiguredOne(): void
    {
        $configured = new UptimeMonitorConfig([S::NOTIFICATIONS_COOLDOWN_SECONDS => 600]);

        $raised = (new UptimeMonitorConfig([S::NOTIFICATIONS_COOLDOWN_SECONDS => 0]))->boundedBy($configured);
        self::assertSame(600, $raised->notificationCooldownSeconds(), 'a store never makes alerts more frequent');
        self::assertSame([S::NOTIFICATIONS_COOLDOWN_SECONDS], $raised->invalidSettings());

        self::assertSame(3600, (new UptimeMonitorConfig([S::NOTIFICATIONS_COOLDOWN_SECONDS => 3600]))->boundedBy($configured)->notificationCooldownSeconds());
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function quotaProvider(): iterable
    {
        yield 'a stored 0 (no limit) cannot lift a configured quota' => [5, 0, 5];
        yield 'a stored quota above the configured one is capped' => [5, 50, 5];
        yield 'a stored quota below the configured one is kept' => [5, 2, 2];
        yield 'no configured quota: a stored quota applies' => [0, 7, 7];
        yield 'no configured quota: a stored 0 stays no limit' => [0, 0, 0];
    }

    #[DataProvider('quotaProvider')]
    public function testBoundedByNeverLiftsAConfiguredQuota(int $configuredQuota, int $storedQuota, int $expected): void
    {
        $bounded = (new UptimeMonitorConfig([S::LIMITS_MAX_MONITORS => $storedQuota]))
            ->boundedBy(new UptimeMonitorConfig([S::LIMITS_MAX_MONITORS => $configuredQuota]));

        self::assertSame($expected, $bounded->maxMonitors());
        self::assertSame($expected !== $storedQuota ? [S::LIMITS_MAX_MONITORS] : [], $bounded->invalidSettings());
    }

    /**
     * @return iterable<string, array{int|string, int|string, int|null}>
     */
    public static function auditRetentionProvider(): iterable
    {
        yield 'a shorter stored retention is raised to the configured one' => [90, 7, 90];
        yield 'a longer stored retention is kept' => [90, 400, 400];
        yield 'a stored 0 (keep forever) is kept' => [90, 0, 0];
        yield 'a configured 0 keeps forever whatever is stored' => [0, 30, 0];
        yield 'a configured 0 and a stored 0' => [0, 0, 0];
        yield 'an unreadable configured retention blocks the purge' => [-1, 30, null];
        yield 'a blocked stored retention stays blocked' => [90, 'never', null];
    }

    #[DataProvider('auditRetentionProvider')]
    public function testBoundedByNeverShortensTheAuditHistory(int|string $configuredDays, int|string $storedDays, ?int $expected): void
    {
        $bounded = (new UptimeMonitorConfig([S::AUDIT_HISTORY_RETENTION_DAYS => $storedDays]))
            ->boundedBy(new UptimeMonitorConfig([S::AUDIT_HISTORY_RETENTION_DAYS => $configuredDays]));

        self::assertSame($expected, $bounded->auditHistoryRetentionDays());
        if ($expected !== $storedDays) {
            self::assertContains(S::AUDIT_HISTORY_RETENTION_DAYS, $bounded->invalidSettings());
        }
    }

    public function testBoundedByReturnsTheSameValueWithinTheGuards(): void
    {
        $configured = new UptimeMonitorConfig([S::NOTIFICATIONS_HTTP_TIMEOUT => 20, S::LIMITS_MIN_INTERVAL_SECONDS => 30]);
        $stored     = new UptimeMonitorConfig([S::NOTIFICATIONS_HTTP_TIMEOUT => 3, S::LIMITS_MIN_INTERVAL_SECONDS => 120]);

        self::assertSame($stored, $stored->boundedBy($configured));
    }

    public function testJsonViewHasTheValuesAndTheRejectedKeysOnly(): void
    {
        $config = new UptimeMonitorConfig([S::LIMITS_MAX_MONITORS => 'secret-looking-value']);

        $json = json_encode($config, JSON_THROW_ON_ERROR);

        self::assertStringContainsString('"limits_max_monitors":0', $json);
        self::assertStringContainsString('"invalid":["limits_max_monitors"]', $json);
        self::assertStringNotContainsString('secret-looking-value', $json);
    }
}
