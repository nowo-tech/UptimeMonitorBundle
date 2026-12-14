<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Settings;

use Doctrine\ORM\EntityManagerInterface;
use Nowo\UptimeMonitorBundle\Audit\MonitorChangeHistory;
use Nowo\UptimeMonitorBundle\Audit\MonitorChangeRecorder;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Limits\ConfigurableTenantLimits;
use Nowo\UptimeMonitorBundle\Notification\Channel\EmailNotificationChannel;
use Nowo\UptimeMonitorBundle\Notification\Channel\WebhookNotificationChannel;
use Nowo\UptimeMonitorBundle\Notification\NotificationChannelInterface;
use Nowo\UptimeMonitorBundle\Notification\UptimeAlert;
use Nowo\UptimeMonitorBundle\Repository\TenantRepository;
use Nowo\UptimeMonitorBundle\Service\CheckLatencyNormalizer;
use Nowo\UptimeMonitorBundle\Service\DetailRetentionService;
use Nowo\UptimeMonitorBundle\Service\NotificationService;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorSettings as S;
use Nowo\UptimeMonitorBundle\Tests\Support\MutableUptimeMonitorConfigProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\MailerInterface;

/**
 * REQ-RUNTIME-004 rule 3 (1.43): every consumer asks the settings port on each use. One service instance (as in a
 * FrankenPHP worker without kernel reset) sees a value changed between two calls; env-only values (targets,
 * recipients) stay those of the configuration whatever the port says.
 */
#[CoversClass(ConfigurableTenantLimits::class)]
#[CoversClass(NotificationService::class)]
#[CoversClass(EmailNotificationChannel::class)]
#[CoversClass(WebhookNotificationChannel::class)]
#[CoversClass(CheckLatencyNormalizer::class)]
#[CoversClass(DetailRetentionService::class)]
#[CoversClass(MonitorChangeHistory::class)]
final class RuntimeSettingsConsumersTest extends TestCase
{
    public function testTenantLimitsFollowThePort(): void
    {
        $port   = new MutableUptimeMonitorConfigProvider();
        $limits = new ConfigurableTenantLimits(99, 99, $port);

        self::assertSame(0, $limits->maxMonitors('main'), 'the port wins over the constructor values');
        $port->set([S::LIMITS_MAX_MONITORS => 4, S::LIMITS_MIN_INTERVAL_SECONDS => 120]);
        self::assertSame(4, $limits->maxMonitors('main'));
        self::assertSame(120, $limits->minIntervalSeconds('main'));

        $legacy = new ConfigurableTenantLimits(7, 45);
        self::assertSame(7, $legacy->maxMonitors('main'), 'no port: the 1.42 constructor values');
        self::assertSame(45, $legacy->minIntervalSeconds('main'));
    }

    public function testNotificationMasterSwitchIsReadOnEveryAlert(): void
    {
        $channel = $this->createMock(NotificationChannelInterface::class);
        $channel->method('isEnabled')->willReturn(true);
        $channel->method('getName')->willReturn('test');
        $channel->method('send')->willReturn(true);
        $port    = new MutableUptimeMonitorConfigProvider();
        $service = new NotificationService([$channel], ['enabled' => true], null, $port);

        self::assertSame(0, $service->notify($this->alert()), 'the port says off');
        $port->set([S::NOTIFICATIONS_ENABLED => true]);
        self::assertSame(1, $service->notify($this->alert()));
        $port->set([S::NOTIFICATIONS_ENABLED => 'false']);
        self::assertSame(0, $service->notify($this->alert()));
    }

    public function testEmailChannelSwitchesComeFromThePortRecipientsFromTheConfiguration(): void
    {
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send');
        $port    = new MutableUptimeMonitorConfigProvider();
        $channel = new EmailNotificationChannel(['email' => ['from' => 'alerts@example.test', 'to' => ['ops@example.test']]], $mailer, $port);

        self::assertFalse($channel->isEnabled());
        $port->set([S::NOTIFICATIONS_ENABLED => true]);
        self::assertFalse($channel->isEnabled(), 'the email switch is still off');
        $port->set([S::NOTIFICATIONS_ENABLED => true, S::NOTIFICATIONS_EMAIL_ENABLED => true]);
        self::assertTrue($channel->isEnabled());
        self::assertTrue($channel->send($this->alert()));
    }

    public function testWebhookChannelUsesTheConfiguredUrlAndThePortTimeout(): void
    {
        $seen   = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$seen): MockResponse {
            $seen[] = [$url, $options['timeout'], $options['max_duration']];

            return new MockResponse('ok', ['http_code' => 200]);
        });
        $port    = new MutableUptimeMonitorConfigProvider();
        $channel = new WebhookNotificationChannel(['webhook' => ['url' => 'https://hooks.example.test/in']], $client, WebhookNotificationChannel::CHANNEL_GENERIC, settings: $port);

        self::assertFalse($channel->isEnabled());
        $port->set([S::NOTIFICATIONS_ENABLED => true, S::NOTIFICATIONS_WEBHOOK_ENABLED => true, S::NOTIFICATIONS_HTTP_TIMEOUT => 3]);
        self::assertTrue($channel->isEnabled());
        self::assertTrue($channel->send($this->alert()));
        $port->set([S::NOTIFICATIONS_ENABLED => true, S::NOTIFICATIONS_WEBHOOK_ENABLED => true, S::NOTIFICATIONS_HTTP_TIMEOUT => 7.5]);
        self::assertTrue($channel->send($this->alert()));

        self::assertSame([['https://hooks.example.test/in', 3.0, 3.0], ['https://hooks.example.test/in', 7.5, 7.5]], $seen);

        $slack = new WebhookNotificationChannel(['slack' => ['webhook_url' => 'https://hooks.slack.example/T/B/x']], $client, WebhookNotificationChannel::CHANNEL_SLACK, settings: $port);
        self::assertFalse($slack->isEnabled(), 'the Slack switch is separate');
    }

    public function testLatencyFloorIsReadOnEveryCheck(): void
    {
        $port       = new MutableUptimeMonitorConfigProvider();
        $normalizer = new CheckLatencyNormalizer(['min_latency_ms' => 50], $port);
        $monitor    = new Monitor(new Tenant('main', 'Main'), 'API', MonitorType::Https, 'https://x.test');

        self::assertSame(3, $normalizer->normalize($monitor, 3));
        $port->set([S::CHECKS_MIN_LATENCY_MS => 20]);
        self::assertSame(20, $normalizer->normalize($monitor, 3));

        self::assertSame(50, (new CheckLatencyNormalizer(['min_latency_ms' => 50]))->normalize($monitor, 3), 'no port: the configuration');
    }

    public function testDetailPurgeFailsClosedOnAnInvalidPortValue(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('createQueryBuilder');
        $tenants = $this->createMock(TenantRepository::class);
        $tenants->method('findAll')->willReturn([new Tenant('main', 'Main')]);
        $port = new MutableUptimeMonitorConfigProvider();
        $port->set([S::RETENTION_DETAIL_DAYS => 'garbage']);

        $service = new DetailRetentionService($em, $tenants, ['detail_days' => 1, 'purge_enabled' => true], settings: $port);

        self::assertSame(0, $service->purgeExpiredDetail());
        self::assertSame(0, $service->purgeExpiredDetailForTenant('main'));

        $port->set([S::RETENTION_PURGE_ENABLED => 'not-a-bool']);
        self::assertSame(0, $service->purgeExpiredDetailForTenant('main'));

        $port->set([S::RETENTION_DETAIL_DAYS => 0]);
        self::assertSame(0, $service->purgeExpiredDetailForTenant('main'), '0 keeps the detail forever');
    }

    public function testHistoryPurgeAndDisplayLimitFollowThePort(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('createQueryBuilder');
        $port = new MutableUptimeMonitorConfigProvider();
        $port->set([S::AUDIT_HISTORY_RETENTION_DAYS => -1]);

        $history = new MonitorChangeHistory($em, new MonitorChangeRecorder(), 1, settings: $port);

        self::assertSame(0, $history->purge(), 'invalid retention: nothing deleted');
        $port->set([S::AUDIT_HISTORY_RETENTION_DAYS => 0]);
        self::assertSame(0, $history->purge(), '0 keeps everything');
        self::assertSame(2, $port->calls);
    }

    private function alert(): UptimeAlert
    {
        return new UptimeAlert(
            new Monitor(new Tenant('main', 'Main'), 'API', MonitorType::Https, 'https://x.test'),
            UptimeAlert::TRANSITION_DOWN,
            CheckStatus::Down,
            CheckStatus::Up,
        );
    }
}
