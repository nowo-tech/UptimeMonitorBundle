<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Routing;

use Nowo\UptimeMonitorBundle\Controller\DashboardController;
use Nowo\UptimeMonitorBundle\Controller\MonitorController;
use Nowo\UptimeMonitorBundle\Controller\ServersController;
use Nowo\UptimeMonitorBundle\Controller\SettingsController;
use Nowo\UptimeMonitorBundle\Controller\SummaryController;
use Nowo\UptimeMonitorBundle\Controller\TenantController;
use Nowo\UptimeMonitorBundle\EventSubscriber\TenantPathGuardSubscriber;
use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

use function is_string;
use function ltrim;
use function preg_quote;
use function rtrim;
use function str_contains;
use function str_starts_with;
use function strlen;
use function strpos;
use function substr;
use function substr_replace;

/**
 * Route import `type: nowo_uptime_monitor` (since 1.9.1): the bundle routes, as `Resources/config/routes.yaml` declares
 * them, with the tenant inside the host's own URLs when `dashboard.path` holds `{tenantSlug}` — e.g.
 * `/projects/{tenantSlug}/uptime` gives `/projects/{tenantSlug}/uptime/monitors/new` instead of
 * `/uptime/{tenantSlug}/monitors/new`. The tenant-less pages (tenant list, new tenant) are left out in that mode: the
 * host owns its tenants. Without the placeholder the routes are those of `routes.yaml`.
 *
 * With `web_ui.strict_tenant_paths` (since 1.21) every tenant route carries {@see self::TENANT_PATH_ATTRIBUTE}, so a
 * tenant is served only under the path its slug prefix selects.
 *
 * With `web_ui.enabled: false` the admin pages (dashboard, monitors, settings, tenants) are not registered at all —
 * only the status page and the JSON APIs remain (SEC-004 N3).
 */
final class UptimeMonitorRouteLoader extends Loader
{
    public const TYPE         = 'nowo_uptime_monitor';
    private const PLACEHOLDER = '{tenantSlug}';

    /** `routes.yaml` prefixes the admin routes with this parameter; the router resolves it after loading. */
    private const PATH_PARAMETER = '%nowo_uptime_monitor.dashboard.path%';

    /**
     * Route default naming the tenant path copy a tenant route belongs to (`''` = the default path, else the
     * `name_prefix`), set with `web_ui.strict_tenant_paths` (since 1.21) for {@see TenantPathGuardSubscriber}.
     */
    public const TENANT_PATH_ATTRIBUTE = '_nowo_uptime_tenant_path';

    /** Controllers of the admin UI, dropped when `web_ui.enabled` is false. */
    public const ADMIN_CONTROLLERS = [DashboardController::class, MonitorController::class, ServersController::class, SettingsController::class, SummaryController::class, TenantController::class];

    /**
     * @param list<array{slug_prefix: string, path: string, name_prefix: string, slug_requirement: string|null}> $tenantPaths
     * @param array<string, mixed> $webUi `web_ui` configuration (only `enabled` is read)
     */
    public function __construct(
        #[Autowire('%nowo_uptime_monitor.dashboard.path%')]
        private readonly string $dashboardPath,
        ?string $env = null,
        #[Autowire('%nowo_uptime_monitor.dashboard.tenant_paths%')]
        private readonly array $tenantPaths = [],
        #[Autowire('%nowo_uptime_monitor.web_ui%')]
        private readonly array $webUi = [],
    ) {
        parent::__construct($env);
    }

    /**
     * Imports the bundle routes and, when the dashboard path holds `{tenantSlug}`, copies the tenant routes under
     * that path and under every configured tenant path.
     *
     * @param mixed $resource Route resource (unused: the loader always imports the bundle routes.yaml)
     */
    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        /** @var RouteCollection $routes */
        $routes = $this->import('@UptimeMonitorBundle/Resources/config/routes.yaml');
        $this->configureServers($routes);
        if (($this->webUi['enabled'] ?? true) === false) {
            foreach ($routes->all() as $name => $route) {
                if (self::isAdminRoute($route)) {
                    // @igor-ignore - Route collection built by this load() call at cache warm-up; not request state.
                    $routes->remove($name);
                }
            }

            return $routes;
        }
        if (!str_contains($this->dashboardPath, self::PLACEHOLDER)) {
            return $routes;
        }

        $prefix = rtrim($this->dashboardPath, '/');
        $strict = ($this->webUi['strict_tenant_paths'] ?? false) === true;
        /** @var array<string, array{0: Route, 1: string}> $tenantRoutes */
        $tenantRoutes = [];
        foreach ($routes->all() as $name => $route) {
            if ($name === ServersController::ROUTE && $this->serversPath() !== null) {
                // `web_ui.servers.path` is a full path of its own: not a tenant route, never removed here.
                continue;
            }
            $path = $route->getPath();
            if (str_starts_with(ltrim($path, '/'), self::PATH_PARAMETER)) {
                $tail = substr(ltrim($path, '/'), strlen(self::PATH_PARAMETER));
            } elseif (str_starts_with($path, $prefix)) {
                $tail = substr($path, strlen($prefix));
            } else {
                continue;
            }
            $inner = strpos($tail, '/' . self::PLACEHOLDER);
            if ($inner === false) {
                // Under the admin prefix without a tenant of its own: the tenant list / new tenant pages.
                // @igor-ignore - Route collection built by this load() call at cache warm-up; not request state.
                $routes->remove($name);
                continue;
            }
            $rest = substr_replace($tail, '', $inner, strlen('/' . self::PLACEHOLDER));
            // @igor-ignore - Route collection built by this load() call at cache warm-up; not request state.
            $route->setPath($prefix . $rest);
            $tenantRoutes[$name] = [$route, $rest];
            if ($strict) {
                // @igor-ignore - Route collection built by this load() call at cache warm-up; not request state.
                $route->setDefault(self::TENANT_PATH_ATTRIBUTE, '');
            }
        }

        // dashboard.tenant_paths: the tenant pages once more per slug prefix (TenantPathUrlGenerator links to them).
        foreach ($this->tenantPaths as $tenantPath) {
            $requirement = $tenantPath['slug_requirement'] ?? (preg_quote($tenantPath['slug_prefix'], '#') . '[a-z0-9\-]+');
            foreach ($tenantRoutes as $name => [$route, $rest]) {
                $copy = clone $route;
                $copy->setPath(rtrim($tenantPath['path'], '/') . $rest);
                $copy->setRequirement('tenantSlug', $requirement);
                if ($strict) {
                    $copy->setDefault(self::TENANT_PATH_ATTRIBUTE, $tenantPath['name_prefix']);
                }
                // @igor-ignore - Route collection built by this load() call at cache warm-up; not request state.
                $routes->add($tenantPath['name_prefix'] . $name, $copy);
            }
        }

        return $routes;
    }

    /**
     * The servers overview route (since 1.41): removed with `web_ui.servers.enabled: false`, moved to
     * `web_ui.servers.path` when set, and reachable under `web_ui.servers.route_name` too (an alias).
     */
    private function configureServers(RouteCollection $routes): void
    {
        $route = $routes->get(ServersController::ROUTE);
        if ($route instanceof Route) {
            $this->applyServers($routes, $route);
        }
    }

    private function applyServers(RouteCollection $routes, Route $route): void
    {
        if (($this->webUi['servers']['enabled'] ?? true) === false) {
            // @igor-ignore - Route collection built by this load() call at cache warm-up; not request state.
            $routes->remove(ServersController::ROUTE);

            return;
        }
        $path = $this->serversPath();
        if ($path !== null) {
            // @igor-ignore - Route collection built by this load() call at cache warm-up; not request state.
            $route->setPath($path);
        }
        $name = $this->webUi['servers']['route_name'] ?? ServersController::ROUTE;
        if (is_string($name) && $name !== '' && $name !== ServersController::ROUTE) {
            // @igor-ignore - Route collection built by this load() call at cache warm-up; not request state.
            $routes->addAlias($name, ServersController::ROUTE);
        }
    }

    /**
     * `web_ui.servers.path`, or null for the default path under the admin prefix.
     */
    private function serversPath(): ?string
    {
        $path = $this->webUi['servers']['path'] ?? null;

        return is_string($path) && $path !== '' ? $path : null;
    }

    /**
     * Whether the route is served by one of the {@see self::ADMIN_CONTROLLERS}.
     */
    public static function isAdminRoute(Route $route): bool
    {
        $controller = (string) $route->getDefault('_controller');
        foreach (self::ADMIN_CONTROLLERS as $class) {
            if (str_starts_with($controller, $class . '::')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the import is of the `nowo_uptime_monitor` route type.
     *
     * @param mixed $resource Route resource (unused)
     */
    public function supports(mixed $resource, ?string $type = null): bool
    {
        return $type === self::TYPE;
    }
}
