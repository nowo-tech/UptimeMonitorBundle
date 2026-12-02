<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Command;

use Nowo\UptimeMonitorBundle\Service\DashboardSyncDispatcher;
use Nowo\UptimeMonitorBundle\Service\DemoSeedService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

use function sprintf;

/**
 * Console command `nowo:uptime:seed-demo`: creates (or, with --fresh, recreates) the demo monitor tree.
 */
#[AsCommand(
    name: 'nowo:uptime:seed-demo',
    description: 'Seed demo tenant with one project group and local HTTP probe monitors',
)]
final class SeedDemoCommand extends Command
{
    /**
     * Creates the command.
     *
     * @param DemoSeedService $demoSeedService Creates the demo tenant and monitors
     * @param DashboardSyncDispatcher $dashboardSyncDispatcher Notifies open dashboards afterwards
     * @param string $environment `kernel.environment`: the command refuses `prod` without `--force-prod` (since 1.41)
     */
    public function __construct(
        private readonly DemoSeedService $demoSeedService,
        private readonly DashboardSyncDispatcher $dashboardSyncDispatcher,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment = 'dev',
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('tenant', 't', InputOption::VALUE_REQUIRED, 'Tenant slug', 'main')
            ->addOption('name', null, InputOption::VALUE_REQUIRED, 'Tenant display name', 'Main')
            ->addOption('fresh', 'f', InputOption::VALUE_NONE, 'Remove all monitors for the tenant before seeding')
            ->addOption('force-prod', null, InputOption::VALUE_NONE, 'Allow seeding demo data when kernel.environment is prod')
            ->addOption('servers', null, InputOption::VALUE_NONE, 'Also seed two server health (push) monitors with a synthetic history (the servers overview)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($this->environment === 'prod' && !(bool) $input->getOption('force-prod')) {
            $io->error('Refusing to seed demo data in the prod environment (it creates demo monitors and, with --fresh, removes the tenant\'s monitors). Pass --force-prod to do it anyway.');

            return Command::FAILURE;
        }
        $slug  = (string) $input->getOption('tenant');
        $name  = (string) $input->getOption('name');
        $fresh = (bool) $input->getOption('fresh');

        if ($fresh) {
            $result = $this->demoSeedService->freshSeed($slug, $name);
            $io->success(sprintf(
                'Tenant "%s" reset. Removed %d monitor(s), created %d (1 group + demo_uptime_ok + demo_uptime_flaky).',
                $result['tenant']->getSlug(),
                $result['monitors_removed'],
                $result['monitors_created'],
            ));
        } else {
            $result = $this->demoSeedService->seed($slug, $name);
            $io->success(sprintf(
                'Tenant "%s" ready. Created %d new monitor(s). Use --fresh to replace the full demo tree.',
                $result['tenant']->getSlug(),
                $result['monitors_created'],
            ));
        }

        if ((bool) $input->getOption('servers')) {
            $servers = $this->demoSeedService->seedServers($slug, $name);
            $io->success(sprintf('Server health monitors of "%s" ready (%d new): demo_server_web, demo_server_db.', $servers['tenant']->getSlug(), $servers['monitors_created']));
        }

        $this->dashboardSyncDispatcher->dispatchTenantRefresh($slug);
        $io->note('Dashboard clients notified. Reload /uptime if the monitor list still looks stale.');

        return Command::SUCCESS;
    }
}
