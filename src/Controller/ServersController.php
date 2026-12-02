<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Controller;

use Nowo\UiKitBundle\Listing\SortRequest;
use Nowo\UiKitBundle\View\Action;
use Nowo\UiKitBundle\View\Column;
use Nowo\UiKitBundle\View\EmptyState;
use Nowo\UiKitBundle\View\ListPage;
use Nowo\UiKitBundle\View\PageHeader;
use Nowo\UiKitBundle\View\Pagination;
use Nowo\UptimeMonitorBundle\Event\UptimePageEvent;
use Nowo\UptimeMonitorBundle\Form\ServersFilterFormType;
use Nowo\UptimeMonitorBundle\Servers\ServerRow;
use Nowo\UptimeMonitorBundle\Servers\ServersBreach;
use Nowo\UptimeMonitorBundle\Servers\ServersCriteria;
use Nowo\UptimeMonitorBundle\Servers\ServersOverview;
use Nowo\UptimeMonitorBundle\Servers\ServersSort;
use Nowo\UptimeMonitorBundle\Servers\ServerStatus;
use Nowo\UptimeMonitorBundle\Ui\UptimePages;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

use function array_slice;
use function count;
use function is_int;
use function is_string;

/**
 * The servers overview (since 1.41): one row per server health (push) monitor of the viewer's tenants with status, last
 * push and its metrics against the monitor's thresholds; filters and sort server-side and whitelisted. The scope and
 * the access decision belong to {@see ServersOverview}; the page itself is allowed by the access checker's
 * `canAccessDashboard`. The route is `web_ui.servers` (enabled by default, path `<dashboard.path>/tenants/servers`,
 * not served under a `{tenantSlug}` dashboard path unless `web_ui.servers.path` is set).
 */
final class ServersController extends AbstractController
{
    /** Route name (`web_ui.servers.route_name` adds an alias). */
    public const ROUTE = 'nowo_uptime_servers';

    /** Sortable columns: key => direction of the first click; the keys are the {@see ServersSort} values. */
    private const SORTABLE = ['name' => 'asc', 'status' => 'asc', 'last_push' => 'desc', 'cpu' => 'desc', 'memory' => 'desc', 'load' => 'desc', 'disk' => 'desc'];

    /**
     * @param array<string, mixed> $webUi Processed `web_ui` config (`servers.per_page`, `per_page`)
     * @param EventDispatcherInterface|null $eventDispatcher Dispatches {@see UptimePageEvent} (page `servers`)
     */
    public function __construct(
        private readonly ServersOverview $overview,
        private readonly UptimePages $pages = new UptimePages(),
        #[Autowire('%nowo_uptime_monitor.web_ui%')]
        private readonly array $webUi = [],
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        private readonly ClockInterface $clock = new NativeClock(),
    ) {
    }

    /**
     * Renders the servers of the viewer's tenants: filtered by name, status and threshold breached, sorted by one
     * whitelisted key, one page of `web_ui.servers.per_page` (else `web_ui.per_page`).
     */
    #[Route(path: '/tenants/servers', name: self::ROUTE, methods: ['GET'], priority: 1)]
    public function index(Request $request): Response
    {
        $form = $this->createForm(ServersFilterFormType::class);
        $form->handleRequest($request);
        $sort     = SortRequest::fromRequest($request, self::SORTABLE);
        $criteria = new ServersCriteria(
            ...($form->isSubmitted() && $form->isValid() ? $this->filters($form->get('status')->getData(), $form->get('breach')->getData(), $form->get('q')->getData()) : []),
            sort: ServersSort::tryFrom((string) $sort->field) ?? ServersSort::Problem,
            descending: $sort->direction === SortRequest::DESC,
        );

        $result  = $this->overview->overview($criteria);
        $servers = $result->rows;
        $perPage = $this->perPage();
        $pager   = Pagination::fromTotal(count($servers), $request->query->getInt('page', 1), $perPage, [$perPage], variant: Pagination::VARIANT_COMPACT);

        $pageEvent = new UptimePageEvent('servers', '', null, $this->clock->now());
        $this->eventDispatcher?->dispatch($pageEvent);

        $page = new ListPage(
            new PageHeader(UptimePages::label('servers.title'), UptimePages::label('servers.intro'), $pageEvent->getActions()),
            $this->columns(),
            array_slice($servers, ($pager->page - 1) * $perPage, $perPage),
            $form->createView(),
            fn (ServerRow $row): array => [Action::view($this->generateUrl('nowo_uptime_monitor_show', ['tenantSlug' => $row->tenantSlug, 'id' => $row->id]), UptimePages::label('servers.open'))],
            $pager,
            new EmptyState(UptimePages::label('servers.empty.title'), UptimePages::label('servers.empty.message')),
            $this->generateUrl(self::ROUTE),
            bundle: UptimePages::BUNDLE,
            layout: $this->pages->layout(),
            attributes: ['data-testid' => 'uptime-servers'],
            sorting: $sort,
        );

        $response = $this->render($this->pages->template('servers', '@NowoUptimeMonitorBundle/servers/index.html.twig'), $this->pages->context([
            'page'              => $page,
            'servers_now'       => $this->clock->now()->getTimestamp(),
            'servers_total'     => count($servers),
            'servers_truncated' => $result->truncated,
            'servers_max'       => ServersOverview::MAX_SERVERS,
            'page_sections'     => ['before' => $pageEvent->getSections('before'), 'after' => $pageEvent->getSections('after')],
        ]));
        // Per-viewer data: never cached by a shared cache.
        // @igor-ignore - HTTP handler delegates to services; no controller worker state.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * The filters of a valid submission, through the enums: a value the whitelist does not know filters nothing.
     *
     * @return array{status: ServerStatus|null, breach: ServersBreach|null, name: string}
     */
    private function filters(mixed $status, mixed $breach, mixed $name): array
    {
        return [
            'status' => is_string($status) ? ServerStatus::tryFrom($status) : null,
            'breach' => is_string($breach) ? ServersBreach::tryFrom($breach) : null,
            'name'   => is_string($name) ? $name : '',
        ];
    }

    /**
     * @return list<Column>
     */
    private function columns(): array
    {
        return [
            new Column('name', UptimePages::label('servers.col.name'), sortable: true, required: true, phone: 'primary'),
            new Column('status', UptimePages::label('servers.col.status'), sortable: true, required: true),
            new Column('last_push', UptimePages::label('servers.col.last_push'), sortable: true, priority: 2),
            new Column('cpu', UptimePages::label('servers.col.cpu'), sortable: true, align: 'end'),
            new Column('memory', UptimePages::label('servers.col.memory'), sortable: true, align: 'end'),
            new Column('swap', UptimePages::label('servers.col.swap'), align: 'end', priority: 3),
            new Column('load', UptimePages::label('servers.col.load'), sortable: true, align: 'end', priority: 2),
            new Column('disk', UptimePages::label('servers.col.disk'), sortable: true, align: 'end'),
        ];
    }

    private function perPage(): int
    {
        $own = $this->webUi['servers']['per_page'] ?? null;
        $all = $this->webUi['per_page'] ?? null;

        return is_int($own) ? $own : (is_int($all) ? $all : 20);
    }
}
