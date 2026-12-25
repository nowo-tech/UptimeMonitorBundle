<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Controller;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\UiKitBundle\View\ShowPage;
use Nowo\UptimeMonitorBundle\Controller\MonitorController;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Repository\CheckAggregateRepository;
use Nowo\UptimeMonitorBundle\Repository\CheckResultRepository;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Repository\TenantRepository;
use Nowo\UptimeMonitorBundle\Service\AggregateChartService;
use Nowo\UptimeMonitorBundle\Tests\Unit\Support\ControllerContainerTrait;
use Nowo\UptimeMonitorBundle\Tests\Unit\Support\EntityIdTrait;
use Nowo\UptimeMonitorBundle\Tests\Unit\Support\SyncDispatcherTestTrait;
use Nowo\UptimeMonitorBundle\Ui\UptimePages;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Extension\CoreExtension;
use Twig\Loader\ArrayLoader;

use function strtr;

/**
 * Since 1.47: the monitor page passes the header meta (`web_ui.monitor_show.header.meta`) as the header intro and the
 * status "since" (`header.status_since`) judged in the Twig date time zone; both null by default.
 */
#[CoversClass(MonitorController::class)]
final class MonitorShowHeaderMetaTest extends TestCase
{
    use ControllerContainerTrait;
    use EntityIdTrait;
    use SyncDispatcherTestTrait;

    public function testDefaultsKeepTheTargetIntroAndNoSince(): void
    {
        [$controller] = $this->controller([]);

        $controller->show('main', 4);

        self::assertNull($this->renderedContext['monitor_header_meta']);
        self::assertNull($this->renderedContext['monitor_status_since']);
        self::assertNull($this->renderedContext['monitor_status_since_live']);
        $page = $this->renderedContext['page'];
        self::assertInstanceOf(ShowPage::class, $page);
        self::assertSame('https://x.test', $page->header->intro);
    }

    public function testMetaAndSinceInTheTwigTimeZone(): void
    {
        [$controller, $monitor] = $this->controller(['meta' => true, 'status_since' => true]);
        $twig                   = new Environment(new ArrayLoader([
            '@NowoUptimeMonitorBundle/monitor/show.html.twig' => '{{ monitor_status_since.text }}|{{ monitor_status_since.today ? "today" : "before" }}|{{ monitor_status_since_live.today }}|{{ monitor_status_since_live.zone }}|{{ monitor_status_since_live.date_template }}',
        ]));
        $twig->getExtension(CoreExtension::class)->setTimezone('Europe/Madrid');
        $container = (fn (): ContainerInterface => $this->container)->call($controller);
        self::assertInstanceOf(Container::class, $container);
        $container->set('twig', $twig);

        // 23:30 UTC is 00:30 the next day in Madrid: the change at 22:50 UTC (23:50 there) is "before today" there.
        self::assertSame('monitor.show.status_since_date{%date%=2026-12-24 23:50}|before|2026-12-25|Europe/Madrid|monitor.show.status_since_date{%date%=%date%}', $controller->show('main', 4)->getContent());

        $monitor->setStatusChangedAt(new DateTimeImmutable('2026-12-24 23:20:00 UTC'));
        self::assertSame('monitor.show.status_since_time{%time%=00:20}|today|2026-12-25|Europe/Madrid|monitor.show.status_since_date{%date%=%date%}', $controller->show('main', 4)->getContent());

        // A monitor without a stored change still gets the live data (a change seen live can show a since).
        $monitor->setStatusChangedAt(null);
        self::assertSame('|before|2026-12-25|Europe/Madrid|monitor.show.status_since_date{%date%=%date%}', $controller->show('main', 4)->getContent());
    }

    public function testMetaReplacesTheIntroWithAMockedTwig(): void
    {
        [$controller] = $this->controller(['meta' => true, 'status_since' => true]);

        $controller->show('main', 4);

        $meta = $this->renderedContext['monitor_header_meta'];
        self::assertSame(120, $meta['last_checked_ago_seconds']);
        $page = $this->renderedContext['page'];
        self::assertInstanceOf(ShowPage::class, $page);
        self::assertIsString($page->header->intro);
        self::assertSame($meta['text'], $page->header->intro);
        self::assertStringStartsWith('monitor.show.header_meta{', $meta['text']);
        // A mocked Twig has no core extension: PHP's default zone (UTC in the test run) decides "today".
        self::assertSame('2026-12-24 22:50:00', $this->renderedContext['monitor_status_since']['at']->format('Y-m-d H:i:s'));
    }

    /**
     * @param array<string, mixed> $header
     *
     * @return array{0: MonitorController, 1: Monitor}
     */
    private function controller(array $header): array
    {
        $monitor = new Monitor(new Tenant('main', 'Main'), 'API', MonitorType::Https, 'https://x.test');
        $this->setEntityId($monitor, 4);
        $monitor->setLastKnownStatus(CheckStatus::Down)->setStatusChangedAt(new DateTimeImmutable('2026-12-24 22:50:00 UTC'));

        $tenantRepo = $this->createStub(TenantRepository::class);
        $tenantRepo->method('findOneBySlug')->willReturn($monitor->getTenant());
        $monitorRepo = $this->createStub(MonitorRepository::class);
        $monitorRepo->method('find')->willReturn($monitor);
        $checks = $this->createStub(CheckResultRepository::class);
        $checks->method('findLatestForMonitor')->willReturn(new CheckResult($monitor, CheckStatus::Down, 10, 503, null, null, new DateTimeImmutable('2026-12-24 23:28:00 UTC')));
        $aggregates = $this->createStub(CheckAggregateRepository::class);
        $aggregates->method('findForMonitorInRange')->willReturn([]);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static function (string $id, array $parameters = []): string {
            $params = '';
            foreach ($parameters as $key => $value) {
                $params .= ($params === '' ? '' : ',') . $key . '=' . strtr((string) $value, ['{' => '', '}' => '']);
            }

            return $parameters === [] ? $id : $id . '{' . $params . '}';
        });

        $controller = new MonitorController(
            $translator,
            $tenantRepo,
            $monitorRepo,
            $checks,
            $this->monitorFactory($monitorRepo),
            new AggregateChartService($aggregates),
            $this->dashboardViewBuilder($monitorRepo, $checks),
            $this->createStub(EntityManagerInterface::class),
            new UptimePages(),
            webUi: $header === [] ? [] : ['monitor_show' => ['header' => $header]],
            clock: new MockClock('2026-12-24 23:30:00 UTC'),
        );
        $this->bindController($controller);

        return [$controller, $monitor];
    }
}
