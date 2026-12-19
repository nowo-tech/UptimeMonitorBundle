<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Nowo\UptimeMonitorBundle\Doctrine\KeysetBatchDelete;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Monitor\TenantSettings;
use Nowo\UptimeMonitorBundle\Repository\TenantRepository;
use Nowo\UptimeMonitorBundle\Settings\ConfiguredUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface;
use Nowo\UptimeMonitorBundle\Support\ExceptionClass;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

use function sprintf;

/**
 * Removes detailed check rows older than {@see Configuration} retention.detail_days.
 *
 * Rows are deleted in keyset batches of retention.purge_batch_size (see {@see KeysetBatchDelete}) so a large
 * check-detail table is never locked by one unbounded DELETE.
 *
 * Since 1.43 the retention, the purge switch and the batch size are asked from the settings port on every run
 * (REQ-RUNTIME-004). A global retention configured as null reads as 0, no global purge, so the per-tenant overrides
 * still apply (as in 1.42); only an invalid retention or purge switch deletes nothing at all (fail closed).
 */
final readonly class DetailRetentionService
{
    private UptimeMonitorConfigProviderInterface $settings;

    /**
     * @param array<string, mixed> $retentionConfig
     * @param LoggerInterface $logger Logs start, success (deleted rows) and failure (exception class) — REQ-OBS-001
     * @param UptimeMonitorConfigProviderInterface|null $settings 1.43: the runtime settings port; null = $retentionConfig
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TenantRepository $tenantRepository,
        #[Autowire('%nowo_uptime_monitor.retention%')]
        array $retentionConfig,
        private ClockInterface $clock = new NativeClock(),
        private LoggerInterface $logger = new NullLogger(),
        ?UptimeMonitorConfigProviderInterface $settings = null,
    ) {
        $this->settings = $settings ?? new ConfiguredUptimeMonitorConfigProvider(['retention' => $retentionConfig]);
    }

    /**
     * Deletes the expired check details of every tenant.
     *
     * @return int Number of deleted rows
     */
    public function purgeExpiredDetail(): int
    {
        if (!$this->settings->current()->detailPurgeEnabled()) {
            return 0;
        }

        $total = 0;
        foreach ($this->tenantRepository->findAll() as $tenant) {
            $total += $this->purgeExpiredDetailForTenant($tenant->getSlug());
        }

        return $total;
    }

    /**
     * Deletes the check details of a tenant older than its retention (tenant override or global days).
     *
     * @return int Number of deleted rows
     */
    public function purgeExpiredDetailForTenant(string $tenantSlug): int
    {
        $settings = $this->settings->current();
        if (!$settings->detailPurgeEnabled()) {
            return 0;
        }

        $days = $this->resolveDetailDays($tenantSlug, $settings->detailRetentionDays());
        if ($days === null || $days < 1) {
            return 0;
        }

        $cutoff  = $this->clock->now()->modify(sprintf('-%d days', $days));
        $context = ['bundle' => 'NowoUptimeMonitorBundle', 'tenant' => $tenantSlug, 'days' => $days];
        $this->logger->info('Uptime detail purge started for tenant {tenant}', $context);

        try {
            $deleted = $this->deleteBefore($cutoff, $tenantSlug, $settings->purgeBatchSize());
        } catch (Throwable $e) {
            $this->logger->error('Uptime detail purge failed for tenant {tenant}: {error}', $context + ['error' => ExceptionClass::of($e)]);

            throw $e;
        }

        $this->logger->info('Uptime detail purge deleted {deleted} row(s) for tenant {tenant}', $context + ['deleted' => $deleted]);

        return $deleted;
    }

    private function deleteBefore(mixed $cutoff, string $tenantSlug, int $batchSize): int
    {
        return KeysetBatchDelete::run(
            $this->entityManager,
            CheckResult::class,
            static function (QueryBuilder $qb, string $alias) use ($cutoff, $tenantSlug): void {
                $qb
                    ->andWhere($alias . '.checkedAt < :cutoff')
                    ->andWhere(sprintf('%s.monitor IN (SELECT m FROM %s m JOIN m.tenant t WHERE t.slug = :slug)', $alias, Monitor::class))
                    ->setParameter('cutoff', $cutoff)
                    ->setParameter('slug', $tenantSlug);
            },
            $batchSize,
        );
    }

    private function resolveDetailDays(string $tenantSlug, ?int $globalDays): ?int
    {
        $tenant = $this->tenantRepository->findOneBySlug($tenantSlug);
        if ($tenant instanceof Tenant) {
            $override = TenantSettings::from($tenant)->getDetailRetentionDays();
            if ($override !== null) {
                return $override;
            }
        }

        return $globalDays;
    }
}
