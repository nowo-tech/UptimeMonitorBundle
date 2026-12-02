<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Integration\Routing;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Tests\Support\HostRoutingKernel;
use Nowo\UptimeMonitorBundle\Tests\Support\TestSchemaTool;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;

/**
 * The servers overview through a real kernel (the bundle routes imported, SQLite, allow_unauthenticated): the DI wiring
 * of the overview and its resolver, the route (default path, disabled, moved with an alias), the tenant scope
 * (`multi_tenant.default_tenant`), the filters and the page contract on the real templates.
 */
#[CoversNothing]
#[IgnoreDeprecations]
final class ServersKernelTest extends TestCase
{
    private ?HostRoutingKernel $kernel = null;

    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
    }

    /**
     * @param array<string, mixed> $servers `web_ui.servers`
     */
    private function boot(array $servers = []): void
    {
        $this->kernel = new HostRoutingKernel(true, $servers === [] ? [] : ['servers' => $servers]);
        $this->kernel->boot();
        $em = $this->kernel->getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $em);
        TestSchemaTool::of($em)->createSchema($em->getMetadataFactory()->getAllMetadata());

        $main  = new Tenant('main', 'Main');
        $other = new Tenant('other', 'Other');
        $em->persist($main);
        $em->persist($other);
        $now = new DateTimeImmutable();
        foreach ([[$main, 'web-1', 96.0, CheckStatus::Down], [$main, 'web-2', 12.0, CheckStatus::Up], [$other, 'secret-db', 50.0, CheckStatus::Up]] as [$tenant, $name, $cpu, $status]) {
            $monitor = new Monitor($tenant, $name, MonitorType::Push, 'push');
            $monitor->recordPush($now, ['cpu_pct' => $cpu, 'mem_pct' => 30.0, 'disks' => [['mount' => '/', 'used_pct' => 60.0]]])->setLastKnownStatus($status);
            $em->persist($monitor);
            $em->persist(new CheckResult($monitor, $status, 0, null, null, ['cpu_pct' => $cpu, 'mem_pct' => 30.0, 'disks' => [['mount' => '/', 'used_pct' => 60.0]]], $now));
        }
        $em->flush();
    }

    private function get(string $path): Response
    {
        self::assertNotNull($this->kernel);

        return $this->kernel->handle(Request::create($path));
    }

    public function testTheOverviewListsTheServersOfTheResolverTenantOnly(): void
    {
        $this->boot();

        $response = $this->get('/uptime/tenants/servers');
        $html     = (string) $response->getContent();

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($response->headers->hasCacheControlDirective('no-store') && $response->headers->hasCacheControlDirective('private'));
        self::assertStringContainsString('data-testid="uptime-servers"', $html);
        self::assertStringContainsString('web-1', $html);
        self::assertStringContainsString('web-2', $html);
        self::assertStringNotContainsString('secret-db', $html, 'the tenant of another context never appears');
        self::assertMatchesRegularExpression('#data-testid="uptime-server-cpu"[^>]*data-level="critical"|data-level="critical"[^>]*data-testid="uptime-server-cpu"#', $html);
        self::assertStringContainsString('96.0 %', $html);
        self::assertStringContainsString('href="/uptime/main/monitors/', $html);
        // Down comes before up in the default order.
        self::assertLessThan((int) strpos($html, 'web-2'), (int) strpos($html, 'web-1'));
    }

    public function testFiltersAndSortRunOnTheServer(): void
    {
        $this->boot();

        $down = (string) $this->get('/uptime/tenants/servers?status=down')->getContent();
        self::assertStringContainsString('web-1', $down);
        self::assertStringNotContainsString('web-2', $down);

        $asc = (string) $this->get('/uptime/tenants/servers?sort=cpu&dir=asc')->getContent();
        self::assertLessThan((int) strpos($asc, 'web-1'), (int) strpos($asc, 'web-2'));

        $raw = $this->get('/uptime/tenants/servers?sort=m.name%3B%20DROP%20TABLE%20x&dir=desc&status=%27or%271%27%3D%271');
        self::assertSame(200, $raw->getStatusCode());
        self::assertStringContainsString('web-2', (string) $raw->getContent(), 'a value the whitelist does not know filters and sorts nothing');
    }

    public function testTheTenantDashboardStillOwnsItsSlug(): void
    {
        $this->boot();

        // A tenant called "servers" keeps its dashboard: the overview is not at /uptime/servers.
        $response = $this->get('/uptime/servers');
        self::assertSame(404, $response->getStatusCode(), 'an unknown tenant, not the overview');
    }

    public function testItCanBeDisabled(): void
    {
        $this->boot(['enabled' => false]);

        self::assertSame(404, $this->get('/uptime/tenants/servers')->getStatusCode());
        self::assertNotNull($this->kernel);
        $router = $this->kernel->getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        self::assertNull($router->getRouteCollection()->get('nowo_uptime_servers'));
    }

    public function testItCanBeMovedAndNamed(): void
    {
        $this->boot(['path' => '/dashboard/uptime/servers', 'route_name' => 'app_uptime_servers', 'per_page' => 5]);

        self::assertSame(200, $this->get('/dashboard/uptime/servers')->getStatusCode());
        self::assertSame(404, $this->get('/uptime/tenants/servers')->getStatusCode());
        self::assertNotNull($this->kernel);
        $router = $this->kernel->getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        self::assertSame('/dashboard/uptime/servers', $router->generate('app_uptime_servers'));
        self::assertSame('/dashboard/uptime/servers', $router->generate('nowo_uptime_servers'));
    }
}
