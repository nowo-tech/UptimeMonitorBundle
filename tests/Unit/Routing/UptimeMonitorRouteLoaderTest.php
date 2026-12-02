<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Routing;

use Nowo\UptimeMonitorBundle\Controller\Api\StatusApiController;
use Nowo\UptimeMonitorBundle\Controller\DashboardController;
use Nowo\UptimeMonitorBundle\Controller\MonitorController;
use Nowo\UptimeMonitorBundle\Controller\ServersController;
use Nowo\UptimeMonitorBundle\Controller\SettingsController;
use Nowo\UptimeMonitorBundle\Controller\StatusPageController;
use Nowo\UptimeMonitorBundle\Controller\TenantController;
use Nowo\UptimeMonitorBundle\Routing\UptimeMonitorRouteLoader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\Config\Loader\LoaderResolver;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

use function array_keys;

final class UptimeMonitorRouteLoaderTest extends TestCase
{
    public function testWithoutPlaceholderTheRoutesAreThoseOfRoutesYaml(): void
    {
        $routes = $this->loader('/uptime')->load('.', UptimeMonitorRouteLoader::TYPE);

        self::assertSame('/%nowo_uptime_monitor.dashboard.path%/{tenantSlug}/monitors/new', $routes->get('nowo_uptime_monitor_new')?->getPath());
        self::assertNotNull($routes->get('nowo_uptime_tenant_index'));
    }

    public function testThePlaceholderPutsTheTenantInsideTheHostUrls(): void
    {
        $routes = $this->loader('/projects/{tenantSlug}/uptime/')->load('.', UptimeMonitorRouteLoader::TYPE);

        self::assertSame('/projects/{tenantSlug}/uptime', $routes->get('nowo_uptime_dashboard')?->getPath());
        self::assertSame('/projects/{tenantSlug}/uptime/monitors/new', $routes->get('nowo_uptime_monitor_new')?->getPath());
        self::assertSame('/projects/{tenantSlug}/uptime/settings/general', $routes->get('nowo_uptime_settings_general')?->getPath());
        self::assertSame('/projects/{tenantSlug}/uptime/monitors/{id}', $routes->get('nowo_uptime_monitor_show')?->getPath(), 'an already resolved prefix');
        self::assertNull($routes->get('nowo_uptime_tenant_index'), 'the host owns its tenants');
        self::assertSame('/status/{tenantSlug}', $routes->get('nowo_uptime_status_page')?->getPath());
        self::assertSame('/api/uptime/{tenantSlug}/summary', $routes->get('nowo_uptime_api_summary')?->getPath());
    }

    public function testStrictTenantPathsMarkEachCopy(): void
    {
        $tenantPaths = [['slug_prefix' => 'user-', 'path' => '/uptime/{tenantSlug}', 'name_prefix' => 'personal_', 'slug_requirement' => null]];
        $strict      = $this->loader('/projects/{tenantSlug}/uptime', $tenantPaths, strict: true)->load('.', UptimeMonitorRouteLoader::TYPE);

        self::assertSame('', $strict->get('nowo_uptime_monitor_new')?->getDefault(UptimeMonitorRouteLoader::TENANT_PATH_ATTRIBUTE));
        self::assertSame('personal_', $strict->get('personal_nowo_uptime_monitor_new')?->getDefault(UptimeMonitorRouteLoader::TENANT_PATH_ATTRIBUTE));
        self::assertNull($strict->get('nowo_uptime_status_page')?->getDefault(UptimeMonitorRouteLoader::TENANT_PATH_ATTRIBUTE), 'not a tenant path route');

        $default = $this->loader('/projects/{tenantSlug}/uptime', $tenantPaths)->load('.', UptimeMonitorRouteLoader::TYPE);
        self::assertFalse($default->get('nowo_uptime_monitor_new')?->hasDefault(UptimeMonitorRouteLoader::TENANT_PATH_ATTRIBUTE));
        self::assertFalse($default->get('personal_nowo_uptime_monitor_new')?->hasDefault(UptimeMonitorRouteLoader::TENANT_PATH_ATTRIBUTE));
    }

    public function testTenantPathsCopyTheTenantRoutes(): void
    {
        $routes = $this->loader('/projects/{tenantSlug}/uptime', [
            ['slug_prefix' => 'user-', 'path' => '/uptime/{tenantSlug}/', 'name_prefix' => 'personal_', 'slug_requirement' => null],
            ['slug_prefix' => 'team-', 'path' => '/teams/{tenantSlug}/uptime', 'name_prefix' => 'team_', 'slug_requirement' => 'team-\\d+'],
        ])->load('.', UptimeMonitorRouteLoader::TYPE);

        self::assertSame('/uptime/{tenantSlug}/monitors/new', $routes->get('personal_nowo_uptime_monitor_new')?->getPath());
        $personal = $routes->get('personal_nowo_uptime_dashboard');
        self::assertSame(['/uptime/{tenantSlug}', 'user\\-[a-z0-9\\-]+'], [$personal?->getPath(), $personal?->getRequirement('tenantSlug')]);
        $team = $routes->get('team_nowo_uptime_monitor_show');
        self::assertSame(['/teams/{tenantSlug}/uptime/monitors/{id}', 'team-\\d+'], [$team?->getPath(), $team?->getRequirement('tenantSlug')]);
        self::assertNull($routes->get('personal_nowo_uptime_status_page'), 'not a tenant page under the dashboard path');
        self::assertSame('/projects/{tenantSlug}/uptime/monitors/new', $routes->get('nowo_uptime_monitor_new')?->getPath(), 'the default path stays');
    }

    public function testADisabledWebUiRegistersNoAdminRoute(): void
    {
        $routes = $this->loader('/projects/{tenantSlug}/uptime', [
            ['slug_prefix' => 'user-', 'path' => '/uptime/{tenantSlug}', 'name_prefix' => 'personal_', 'slug_requirement' => null],
        ], false)->load('.', UptimeMonitorRouteLoader::TYPE);

        self::assertSame(['nowo_uptime_status_page', 'nowo_uptime_api_summary'], array_keys($routes->all()));
    }

    public function testTheServersRouteIsUnderTheAdminPrefixAndAbsentUnderAPlaceholderPath(): void
    {
        self::assertSame('/%nowo_uptime_monitor.dashboard.path%/tenants/servers', $this->loader('/uptime')->load('.', UptimeMonitorRouteLoader::TYPE)->get('nowo_uptime_servers')?->getPath());
        self::assertNull($this->loader('/projects/{tenantSlug}/uptime')->load('.', UptimeMonitorRouteLoader::TYPE)->get('nowo_uptime_servers'), 'the host owns its tenants: set web_ui.servers.path');
    }

    public function testTheServersRouteCanBeDisabledMovedAndAliased(): void
    {
        $off = $this->loader('/uptime', webUi: ['servers' => ['enabled' => false]])->load('.', UptimeMonitorRouteLoader::TYPE);
        self::assertNull($off->get('nowo_uptime_servers'));
        self::assertNotNull($off->get('nowo_uptime_tenant_index'), 'only this page');

        $moved = $this->loader('/uptime', webUi: ['servers' => ['path' => '/dashboard/uptime/servers', 'route_name' => 'app_servers']])->load('.', UptimeMonitorRouteLoader::TYPE);
        self::assertSame('/dashboard/uptime/servers', $moved->get('nowo_uptime_servers')?->getPath());
        self::assertSame('nowo_uptime_servers', $moved->getAlias('app_servers')?->getId());

        $same = $this->loader('/uptime', webUi: ['servers' => ['route_name' => 'nowo_uptime_servers']])->load('.', UptimeMonitorRouteLoader::TYPE);
        self::assertNull($same->getAlias('nowo_uptime_servers'), 'the default name needs no alias');
        $empty = $this->loader('/uptime', webUi: ['servers' => ['path' => '', 'route_name' => '']])->load('.', UptimeMonitorRouteLoader::TYPE);
        self::assertSame('/%nowo_uptime_monitor.dashboard.path%/tenants/servers', $empty->get('nowo_uptime_servers')?->getPath());
        self::assertSame([], array_keys($empty->getAliases()));
    }

    public function testAServersPathOfItsOwnSurvivesAPlaceholderDashboardPathAndTenantPaths(): void
    {
        $routes = $this->loader('/projects/{tenantSlug}/uptime', [
            ['slug_prefix' => 'user-', 'path' => '/uptime/{tenantSlug}', 'name_prefix' => 'personal_', 'slug_requirement' => null],
        ], webUi: ['servers' => ['path' => '/dashboard/uptime/servers']])->load('.', UptimeMonitorRouteLoader::TYPE);

        self::assertSame('/dashboard/uptime/servers', $routes->get('nowo_uptime_servers')?->getPath());
        self::assertNull($routes->get('personal_nowo_uptime_servers'), 'not a tenant route');
    }

    public function testADisabledWebUiRemovesTheServersPageToo(): void
    {
        $routes = $this->loader('/uptime', webUiEnabled: false)->load('.', UptimeMonitorRouteLoader::TYPE);

        self::assertNull($routes->get('nowo_uptime_servers'));
    }

    public function testItHandlesItsOwnImportTypeOnly(): void
    {
        $loader = $this->loader('/uptime');

        self::assertTrue($loader->supports('.', UptimeMonitorRouteLoader::TYPE));
        self::assertFalse($loader->supports('.', 'attribute'));
    }

    /**
     * @param list<array{slug_prefix: string, path: string, name_prefix: string, slug_requirement: string|null}> $tenantPaths
     * @param array<string, mixed> $webUi More `web_ui` keys (`servers`)
     */
    private function loader(string $dashboardPath, array $tenantPaths = [], bool $webUiEnabled = true, bool $strict = false, array $webUi = []): UptimeMonitorRouteLoader
    {
        $bundleRoutes = new class extends Loader {
            public function load(mixed $resource, ?string $type = null): RouteCollection
            {
                $routes = new RouteCollection();
                $prefix = '/%nowo_uptime_monitor.dashboard.path%';
                $routes->add('nowo_uptime_tenant_index', new Route($prefix . '/tenants', ['_controller' => TenantController::class . '::index']));
                $routes->add('nowo_uptime_servers', new Route($prefix . '/tenants/servers', ['_controller' => ServersController::class . '::index']));
                $routes->add('nowo_uptime_dashboard', new Route($prefix . '/{tenantSlug}', ['_controller' => DashboardController::class . '::index']));
                $routes->add('nowo_uptime_monitor_new', new Route($prefix . '/{tenantSlug}/monitors/new', ['_controller' => MonitorController::class . '::new']));
                $routes->add('nowo_uptime_settings_general', new Route($prefix . '/{tenantSlug}/settings/general', ['_controller' => SettingsController::class . '::general']));
                $routes->add('nowo_uptime_monitor_show', new Route('/projects/{tenantSlug}/uptime/{tenantSlug}/monitors/{id}', ['_controller' => MonitorController::class . '::show']));
                $routes->add('nowo_uptime_status_page', new Route('/status/{tenantSlug}', ['_controller' => StatusPageController::class . '::index']));
                $routes->add('nowo_uptime_api_summary', new Route('/api/uptime/{tenantSlug}/summary', ['_controller' => StatusApiController::class . '::summary']));

                return $routes;
            }

            public function supports(mixed $resource, ?string $type = null): bool
            {
                return $resource === '@UptimeMonitorBundle/Resources/config/routes.yaml';
            }
        };
        $loader = new UptimeMonitorRouteLoader($dashboardPath, null, $tenantPaths, ['enabled' => $webUiEnabled, 'strict_tenant_paths' => $strict] + $webUi);
        $loader->setResolver(new LoaderResolver([$bundleRoutes, $loader]));

        return $loader;
    }
}
