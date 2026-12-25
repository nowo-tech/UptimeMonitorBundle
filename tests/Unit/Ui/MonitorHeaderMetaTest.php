<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Ui;

use DateTimeImmutable;
use DateTimeZone;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Translation\UptimeTranslation;
use Nowo\UptimeMonitorBundle\Ui\MonitorHeaderMeta;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

#[CoversClass(MonitorHeaderMeta::class)]
final class MonitorHeaderMetaTest extends TestCase
{
    private const UTC_NOW = '2026-12-24 23:30:00 UTC';

    /**
     * @return iterable<string, array{int, string, int}>
     */
    public static function ages(): iterable
    {
        yield 'negative' => [-5, 'servers.ago.seconds', 0];
        yield '59 s' => [59, 'servers.ago.seconds', 59];
        yield '61 s' => [61, 'servers.ago.minutes', 1];
        yield '61 min' => [3660, 'servers.ago.hours', 1];
        yield '25 h' => [90000, 'servers.ago.days', 1];
    }

    #[DataProvider('ages')]
    public function testAgoBoundaries(int $seconds, string $key, int $count): void
    {
        self::assertSame([$key, $count], MonitorHeaderMeta::agoParts($seconds));
    }

    public function testMetaLineWithTheLatestCheck(): void
    {
        $monitor = $this->monitor(MonitorType::Https, 'https://user:secret@example.test/health');
        $latest  = new CheckResult($monitor, CheckStatus::Down, 10, 503, null, null, new DateTimeImmutable('2026-12-24 23:28:00 UTC'));

        $meta = MonitorHeaderMeta::meta($monitor, $latest, new DateTimeImmutable(self::UTC_NOW), $this->translator('en'));

        self::assertSame('https', $meta['type']);
        self::assertSame('HTTPS', $meta['type_label']);
        self::assertSame(60, $meta['interval_seconds']);
        self::assertSame(120, $meta['last_checked_ago_seconds']);
        self::assertSame($latest->getCheckedAt(), $meta['last_checked_at']);
        self::assertStringNotContainsString('secret', $meta['text'], 'the target is masked');
        self::assertStringEndsWith(' · HTTPS · every 60 s · last check 2 min ago', $meta['text']);
    }

    public function testMetaLineBeforeTheFirstCheckAndInSpanish(): void
    {
        $meta = MonitorHeaderMeta::meta($this->monitor(MonitorType::Push, ''), null, new DateTimeImmutable(self::UTC_NOW), $this->translator('es'));

        self::assertNull($meta['last_checked_at']);
        self::assertNull($meta['last_checked_ago_seconds']);
        self::assertStringEndsWith(' · cada 60 s · aún sin comprobar', $meta['text']);
    }

    public function testSinceOnlyForTheStatusItWasStoredFor(): void
    {
        $monitor = $this->monitor(MonitorType::Https, 'https://example.test');
        $at      = new DateTimeImmutable('2026-12-24 09:42:00 UTC');
        $monitor->setLastKnownStatus(CheckStatus::Down)->setStatusChangedAt($at);

        self::assertSame($at, MonitorHeaderMeta::sinceAt($monitor, CheckStatus::Down));
        self::assertNull(MonitorHeaderMeta::sinceAt($monitor, CheckStatus::Up), 'another status shown');
        self::assertNull(MonitorHeaderMeta::sinceAt($monitor, null), 'never checked');
        self::assertNull(MonitorHeaderMeta::sinceAt($monitor->setStatusChangedAt(null), CheckStatus::Down), 'no change stored');
    }

    public function testSinceTodayIsJudgedInTheTwigTimeZone(): void
    {
        $monitor = $this->monitor(MonitorType::Https, 'https://example.test');
        // 23:30 UTC on the 24th is 00:30 on the 25th in Madrid: a change at 22:50 UTC (23:50 in Madrid) is "today" in UTC only.
        $monitor->setLastKnownStatus(CheckStatus::Down)->setStatusChangedAt(new DateTimeImmutable('2026-12-24 22:50:00 UTC'));
        $latest = new CheckResult($monitor, CheckStatus::Down, 10);
        $now    = new DateTimeImmutable(self::UTC_NOW);

        $utc = MonitorHeaderMeta::statusSince($monitor, $latest, $now, new DateTimeZone('UTC'), 'H:i', 'Y-m-d H:i', $this->translator('es'));
        self::assertNotNull($utc);
        self::assertTrue($utc['today']);
        self::assertSame('desde 22:50', $utc['text']);
        self::assertSame('desde %time%', $utc['template']);

        $madrid = MonitorHeaderMeta::statusSince($monitor, $latest, $now, new DateTimeZone('Europe/Madrid'), 'H:i', 'Y-m-d H:i', $this->translator('it'));
        self::assertNotNull($madrid);
        self::assertFalse($madrid['today']);
        self::assertSame('dal 2026-12-24 23:50', $madrid['text']);
        self::assertSame('dalle %time%', $madrid['template']);
    }

    public function testNoSinceWithoutAStoredChangeForTheShownStatus(): void
    {
        $monitor = $this->monitor(MonitorType::Https, 'https://example.test');
        $monitor->setLastKnownStatus(CheckStatus::Up);

        self::assertNull(MonitorHeaderMeta::statusSince($monitor, new CheckResult($monitor, CheckStatus::Up, 10), new DateTimeImmutable(self::UTC_NOW), new DateTimeZone('UTC'), 'H:i', 'Y-m-d H:i', $this->translator('en')));
    }

    public function testTheLiveDataUseTheRenderDateAndTheZone(): void
    {
        $live = MonitorHeaderMeta::liveSince(new DateTimeImmutable('2026-12-24 23:30:00 UTC'), new DateTimeZone('Europe/Madrid'), $this->translator('es'));

        self::assertSame(['template' => 'desde %time%', 'date_template' => 'desde el %date%', 'today' => '2026-12-25', 'zone' => 'Europe/Madrid'], $live);
    }

    private function monitor(MonitorType $type, string $target): Monitor
    {
        return new Monitor(new Tenant('main', 'Main'), 'Site', $type, $target);
    }

    private function translator(string $locale): Translator
    {
        $translator = new Translator($locale);
        $translator->addLoader('yaml', new YamlFileLoader());
        $translator->addResource('yaml', __DIR__ . '/../../../src/Resources/translations/NowoUptimeMonitorBundle.' . $locale . '.yaml', $locale, UptimeTranslation::DOMAIN);

        return $translator;
    }
}
