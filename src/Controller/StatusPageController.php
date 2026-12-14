<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Controller;

use Nowo\UiKitBundle\View\PageHeader;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Event\StatusPageMonitorsEvent;
use Nowo\UptimeMonitorBundle\Monitor\TenantSettings;
use Nowo\UptimeMonitorBundle\Repository\CheckResultRepository;
use Nowo\UptimeMonitorBundle\Repository\MonitorRepository;
use Nowo\UptimeMonitorBundle\Repository\TenantRepository;
use Nowo\UptimeMonitorBundle\Settings\ConfiguredUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface;
use Nowo\UptimeMonitorBundle\Ui\UptimePages;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

use function in_array;
use function sprintf;

/**
 * Public read-only status page per tenant (no CRUD links).
 */
final class StatusPageController extends AbstractController
{
    private readonly UptimeMonitorConfigProviderInterface $settings;

    /**
     * @param array<string, mixed> $statusPageConfig
     * @param EventDispatcherInterface|null $eventDispatcher Dispatches {@see StatusPageMonitorsEvent} (since 1.12)
     * @param ClockInterface $clock Occurred-at of the page event (since 1.36)
     * @param UptimeMonitorConfigProviderInterface|null $settings 1.43: title and latency column from the settings port
     *                                                            on every page (null = $statusPageConfig)
     */
    public function __construct(
        private readonly TenantRepository $tenantRepository,
        private readonly MonitorRepository $monitorRepository,
        private readonly CheckResultRepository $checkResultRepository,
        #[Autowire('%nowo_uptime_monitor.status_page%')]
        private readonly array $statusPageConfig,
        private readonly UptimePages $pages = new UptimePages(),
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        private readonly ClockInterface $clock = new NativeClock(),
        ?UptimeMonitorConfigProviderInterface $settings = null,
    ) {
        $this->settings = $settings ?? new ConfiguredUptimeMonitorConfigProvider(['status_page' => $statusPageConfig]);
    }

    /**
     * Renders the public status page of a tenant (its unpaused monitors — those chosen in Settings → Status page, if
     * any — and the overall status).
     *
     * @param string $tenantSlug Tenant slug from the route
     *
     * @throws NotFoundHttpException When the status page is disabled or the tenant does not exist
     */
    #[Route(
        path: '/{tenantSlug}',
        name: 'nowo_uptime_status_page',
        requirements: ['tenantSlug' => '[a-z0-9\-]+'],
    )]
    public function index(string $tenantSlug): Response
    {
        if (!($this->statusPageConfig['enabled'] ?? true)) {
            throw $this->createNotFoundException('Status page is disabled.');
        }

        $tenant = $this->tenantRepository->findOneBySlug($tenantSlug);
        // Unknown, disabled and private tenants answer the same 404 (no tenant enumeration) — SEC-004 L2 / L5.
        if (
            !$tenant instanceof Tenant
            || !$tenant->isEnabled()
            || !TenantSettings::from($tenant)->isStatusPagePublic((bool) ($this->statusPageConfig['default_public'] ?? true))
        ) {
            throw $this->createNotFoundException(sprintf('Tenant "%s" not found.', $tenantSlug));
        }

        $monitors = array_values(array_filter(
            $this->monitorRepository->findByTenantSlug($tenantSlug),
            static fn (Monitor $m): bool => !$m->isPaused(),
        ));
        // Settings → Status page (since 1.13): the monitors the tenant chose; none chosen: every active one.
        $chosen = TenantSettings::from($tenant)->getStatusPageMonitorIds();
        if ($chosen !== []) {
            $monitors = array_values(array_filter($monitors, static fn (Monitor $m): bool => in_array((int) $m->getId(), $chosen, true)));
        }
        if ($this->eventDispatcher instanceof EventDispatcherInterface) {
            // Listeners may only narrow the list (SEC-004 I1): monitors of another tenant or paused ones are dropped.
            $monitors = array_values(array_filter(
                $this->eventDispatcher->dispatch(new StatusPageMonitorsEvent($tenant, $monitors, $this->clock->now()))->getMonitors(),
                static fn (Monitor $m): bool => $m->getTenant()->getSlug() === $tenantSlug && !$m->isPaused(),
            ));
        }

        $ids = array_values(array_filter(array_map(
            static fn (Monitor $m): ?int => $m->getId(),
            $monitors,
        )));
        $latestResults = $this->checkResultRepository->findLatestByMonitorIds($ids);

        $rows = [];
        foreach ($monitors as $monitor) {
            $monitorId = $monitor->getId();
            $latest    = $monitorId !== null ? ($latestResults[$monitorId] ?? null) : null;
            $rows[]    = [
                'monitor' => $monitor,
                'latest'  => $latest,
            ];
        }

        $settings = $this->settings->current();
        $title    = $settings->statusPageTitle() ?? $tenant->getName();

        return $this->render($this->pages->template('status', '@NowoUptimeMonitorBundle/status/index.html.twig'), [
            'header'         => new PageHeader($title, breadcrumbsMode: 'own'),
            'tenant'         => $tenant,
            'tenant_slug'    => $tenantSlug,
            'rows'           => $rows,
            'overall_status' => $this->resolveOverallStatus($rows),
            'show_latency'   => $settings->statusPageShowLatency(),
            'title'          => $title,
        ]);
    }

    /**
     * @param list<array{monitor: Monitor, latest: ?CheckResult}> $rows
     */
    private function resolveOverallStatus(array $rows): string
    {
        if ($rows === []) {
            return 'unknown';
        }

        $hasDown     = false;
        $hasDegraded = false;
        $hasUnknown  = false;

        foreach ($rows as $row) {
            $status = $row['latest']?->getStatus() ?? CheckStatus::Unknown;
            if ($status === CheckStatus::Down) {
                $hasDown = true;
            } elseif ($status === CheckStatus::Degraded) {
                $hasDegraded = true;
            } elseif ($status === CheckStatus::Unknown) {
                $hasUnknown = true;
            }
        }

        if ($hasDown) {
            return 'major';
        }

        if ($hasDegraded) {
            return 'degraded';
        }

        if ($hasUnknown) {
            return 'unknown';
        }

        return 'operational';
    }
}
