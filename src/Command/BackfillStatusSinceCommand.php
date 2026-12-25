<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Command;

use Nowo\UptimeMonitorBundle\Service\StatusSinceBackfillService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

use function is_string;
use function sprintf;

/**
 * Console command `nowo:uptime:backfill-status-since` (since 1.47): fills, once, the time of the last status change of
 * the monitors stored before 1.47 from their kept check results (see {@see StatusSinceBackfillService}). Idempotent:
 * only null times are written; run it after the schema change, any time.
 */
#[AsCommand(
    name: 'nowo:uptime:backfill-status-since',
    description: 'Fill the last status change time of existing monitors from their kept check results (once, after 1.47)',
)]
final class BackfillStatusSinceCommand extends Command
{
    /**
     * Creates the command.
     *
     * @param StatusSinceBackfillService $backfill The backfill of the change times
     */
    public function __construct(
        private readonly StatusSinceBackfillService $backfill,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('tenant', null, InputOption::VALUE_REQUIRED, 'Only the monitors of this tenant slug');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io     = new SymfonyStyle($input, $output);
        $tenant = $input->getOption('tenant');
        if ($tenant !== null && (!is_string($tenant) || $tenant === '')) {
            $io->error('--tenant needs a tenant slug.');

            return Command::INVALID;
        }
        if (is_string($tenant) && !$this->backfill->tenantExists($tenant)) {
            $io->error(sprintf('Tenant "%s" not found.', $tenant));

            return Command::FAILURE;
        }

        $result = $this->backfill->backfill($tenant);
        $io->success(sprintf('Filled the status change time of %d of %d monitor(s); the others show no "since" until their next status change.', $result['filled'], $result['scanned']));

        return Command::SUCCESS;
    }
}
