<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Controller;

use DateTimeImmutable;
use Nowo\UiKitBundle\View\Action;
use Nowo\UiKitBundle\View\ListPage;
use Nowo\UptimeMonitorBundle\Controller\ServersController;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Event\UptimePageEvent;
use Nowo\UptimeMonitorBundle\Push\PushMetricsSeries;
use Nowo\UptimeMonitorBundle\Query\LatestSample;
use Nowo\UptimeMonitorBundle\Repository\CheckResultRepository;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Search\MonitorSearchTenantsResolverInterface;
use Nowo\UptimeMonitorBundle\Security\UptimeMonitorAccessCheckerInterface;
use Nowo\UptimeMonitorBundle\Servers\ServerRow;
use Nowo\UptimeMonitorBundle\Servers\ServersOverview;
use Nowo\UptimeMonitorBundle\Tests\Unit\Support\ControllerContainerTrait;
use Nowo\UptimeMonitorBundle\Ui\UptimePages;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

use function array_map;
use function array_values;
use function end;

#[CoversClass(ServersController::class)]
final class ServersControllerTest extends TestCase
{
    use ControllerContainerTrait;

    /**
     * Three servers of `main`: web-1 down at critical CPU, web-2 up, web-3 without a push.
     *
     * @param array<string, mixed> $webUi
     */
    private function controller(array $webUi = [], ?EventDispatcher $dispatcher = null): ServersController
    {
        $tenant   = new Tenant('main', 'Main');
        $monitors = [];
        $latest   = [];
        foreach ([[1, 'web-1', CheckStatus::Down, 99.0], [2, 'web-2', CheckStatus::Up, 10.0], [3, 'web-3', null, null]] as [$id, $name, $status, $cpu]) {
            $monitor = new Monitor($tenant, $name, MonitorType::Push, 'push');
            (new ReflectionProperty($monitor, 'id'))->setValue($monitor, $id);
            if ($cpu !== null) {
                $monitor->recordPush(new DateTimeImmutable('2026-12-01 11:59:30'), ['cpu_pct' => $cpu])->setLastKnownStatus($status);
                $latest[$id] = new LatestSample(new DateTimeImmutable('2026-12-01 11:59:30'), $status ?? CheckStatus::Up, ['cpu_pct' => $cpu]);
            }
            $monitors[] = $monitor;
        }
        $repository = $this->createStub(MonitorRepository::class);
        $repository->method('findPushByTenantSlugs')->willReturn($monitors);
        $checks = $this->createStub(CheckResultRepository::class);
        $checks->method('findLatestSamplesByMonitorIds')->willReturn($latest);
        $resolver = new class implements MonitorSearchTenantsResolverInterface {
            public function resolveTenants(string $userIdentifier): array
            {
                return ['main'];
            }
        };
        $tokens = new TokenStorage();
        $tokens->setToken(new UsernamePasswordToken(new InMemoryUser('ana', null), 'main'));
        $clock    = new MockClock(new DateTimeImmutable('2026-12-01 12:00:00'));
        $overview = new ServersOverview($resolver, $repository, $checks, new PushMetricsSeries($this->createStub(CheckResultRepository::class)), $this->createStub(UptimeMonitorAccessCheckerInterface::class), $tokens, true, $clock);

        return new ServersController($overview, new UptimePages(), $webUi, $dispatcher, $clock);
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return list<string> the names of the listed servers
     */
    private function names(ServersController $controller, array $query = []): array
    {
        $request = Request::create('/tenants/servers', 'GET', $query);
        $this->bindController($controller, true, $request);
        $response = $controller->index($request);

        self::assertSame('rendered', $response->getContent());
        self::assertSame('no-store, private', $response->headers->get('Cache-Control'));
        self::assertInstanceOf(ListPage::class, $this->renderedContext['page']);

        return array_values(array_map(static fn (ServerRow $row): string => $row->name, $this->renderedContext['page']->rows));
    }

    public function testTheDefaultOrderListsNoDataFirstThenDown(): void
    {
        self::assertSame(['web-3', 'web-1', 'web-2'], $this->names($this->controller()));
        self::assertSame(3, $this->renderedContext['servers_total']);
        self::assertFalse($this->renderedContext['servers_truncated']);
        self::assertSame(500, $this->renderedContext['servers_max']);
        self::assertSame((new DateTimeImmutable('2026-12-01 12:00:00'))->getTimestamp(), $this->renderedContext['servers_now']);
        self::assertSame(['before' => [], 'after' => []], $this->renderedContext['page_sections']);
        $page = $this->renderedContext['page'];
        self::assertSame('uptime-servers', $page->attributes['data-testid']);
        self::assertSame(UptimePages::BUNDLE, $page->bundle);
        self::assertSame(['name', 'status', 'last_push', 'cpu', 'memory', 'swap', 'load', 'disk'], array_map(static fn ($c): string => $c->key, $page->columns));
    }

    public function testRowsOpenTheMonitorPage(): void
    {
        $this->names($this->controller());
        $page    = $this->renderedContext['page'];
        $actions = $page->rowActions($page->rows[0], 0);

        self::assertCount(1, $actions);
        self::assertInstanceOf(Action::class, $actions[0]);
        self::assertSame(['nowo_uptime_monitor_show', ['tenantSlug' => 'main', 'id' => 3]], end($this->generatedUrls));
    }

    public function testFiltersComeFromTheWhitelistedChoices(): void
    {
        self::assertSame(['web-1'], $this->names($this->controller(), ['status' => 'down']));
        self::assertSame(['web-1'], $this->names($this->controller(), ['breach' => 'cpu']));
        self::assertSame(['web-2'], $this->names($this->controller(), ['q' => ' WEB-2 ']));
        self::assertSame(['web-3'], $this->names($this->controller(), ['status' => 'no_data', 'breach' => '', 'q' => 'web']));
    }

    public function testAnInvalidFilterSubmissionFiltersNothing(): void
    {
        self::assertSame(['web-3', 'web-1', 'web-2'], $this->names($this->controller(), ['status' => 'down; DROP TABLE', 'breach' => 'cpu']));
        self::assertSame(['web-3', 'web-1', 'web-2'], $this->names($this->controller(), ['status' => ['x'], 'q' => ['y']]));
    }

    public function testTheSortKeyIsWhitelisted(): void
    {
        self::assertSame(['web-1', 'web-2', 'web-3'], $this->names($this->controller(), ['sort' => 'cpu', 'dir' => 'desc']));
        self::assertSame(['web-2', 'web-1', 'web-3'], $this->names($this->controller(), ['sort' => 'cpu', 'dir' => 'asc']), 'no value always last');
        self::assertSame(['web-1', 'web-2', 'web-3'], $this->names($this->controller(), ['sort' => 'cpu', 'dir' => 'bogus']), 'an unknown direction is the first-click one');
        self::assertSame(['web-3', 'web-2', 'web-1'], $this->names($this->controller(), ['sort' => 'name', 'dir' => 'desc']));
        foreach (['m.name; DROP TABLE uptime_monitor', 'problem', 'swap', '', ['cpu']] as $raw) {
            self::assertSame(['web-3', 'web-1', 'web-2'], $this->names($this->controller(), ['sort' => $raw, 'dir' => 'desc']), 'an unknown sort key is the default order');
        }
    }

    public function testPagingFollowsThePerPageSetting(): void
    {
        self::assertSame(['web-3', 'web-1'], $this->names($this->controller(['servers' => ['per_page' => 2], 'per_page' => 50])));
        self::assertSame(2, $this->renderedContext['page']->pagination->totalPages);
        self::assertSame(['web-2'], $this->names($this->controller(['servers' => ['per_page' => 2]]), ['page' => 2]));
        self::assertSame(['web-3', 'web-1'], $this->names($this->controller(['servers' => ['per_page' => null], 'per_page' => 2])));
        self::assertCount(3, $this->names($this->controller()), '20 by default');
        self::assertSame(1, $this->renderedContext['page']->pagination->totalPages);
    }

    public function testListenersAddHeaderActionsAndSections(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(UptimePageEvent::class, static function (UptimePageEvent $event): void {
            $event->addAction(new Action('custom', 'Host action', '/host'));
            $event->addSection('host/_section.html.twig', ['note' => 'n'], 'before');
            $event->addSection('host/_after.html.twig', [], 'after');
            self::assertSame(['servers', ''], [$event->getPage(), $event->getTenantSlug()]);
        });

        $this->names($this->controller(dispatcher: $dispatcher));

        self::assertCount(1, $this->renderedContext['page']->header->actions);
        self::assertSame('host/_section.html.twig', $this->renderedContext['page_sections']['before'][0]['template']);
        self::assertSame('host/_after.html.twig', $this->renderedContext['page_sections']['after'][0]['template']);
    }
}
