<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\DependencyInjection;

use LogicException;
use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Nowo\TransactionDoctrine\Symfony\Conflict\ConflictResponsePolicy;
use Nowo\TransactionDoctrine\WriteUnit\CommitLedger;
use Nowo\TransactionDoctrine\WriteUnit\ResetBetweenAttemptsInterface;
use Nowo\UptimeMonitorBundle\Audit\MonitorChangeHistory;
use Nowo\UptimeMonitorBundle\Audit\MonitorChangeOutbox;
use Nowo\UptimeMonitorBundle\Audit\MonitorChangeOutboxListener;
use Nowo\UptimeMonitorBundle\Audit\MonitorChangeRecorder;
use Nowo\UptimeMonitorBundle\Audit\TokenStorageActorResolver;
use Nowo\UptimeMonitorBundle\Check\HttpCheckRunner;
use Nowo\UptimeMonitorBundle\DependencyInjection\Compiler\EntityManagerOptionPass;
use Nowo\UptimeMonitorBundle\Doctrine\ExactUserIdentifierCollationListener;
use Nowo\UptimeMonitorBundle\Doctrine\KeysetBatchDelete;
use Nowo\UptimeMonitorBundle\Doctrine\TablePrefixListener;
use Nowo\UptimeMonitorBundle\Doctrine\UnitOfWorkBoundaries;
use Nowo\UptimeMonitorBundle\Doctrine\UptimeEntityManager;
use Nowo\UptimeMonitorBundle\Doctrine\UptimeManagerRegistry;
use Nowo\UptimeMonitorBundle\EventSubscriber\StorageFailureSubscriber;
use Nowo\UptimeMonitorBundle\EventSubscriber\TenantProvisioningSubscriber;
use Nowo\UptimeMonitorBundle\EventSubscriber\WorkerBoundaryResetListener;
use Nowo\UptimeMonitorBundle\Limits\ConfigurableTenantLimits;
use Nowo\UptimeMonitorBundle\Limits\TenantLimitsInterface;
use Nowo\UptimeMonitorBundle\Schedule\UptimeMonitorScheduleProvider;
use Nowo\UptimeMonitorBundle\Search\MonitorSearchTenants;
use Nowo\UptimeMonitorBundle\Search\MonitorSearchVisibility;
use Nowo\UptimeMonitorBundle\Search\RequestMonitorSearchTenantResolver;
use Nowo\UptimeMonitorBundle\Search\SearchKit\MonitorSearchDefinition;
use Nowo\UptimeMonitorBundle\Security\AllowAllUptimeMonitorAccessChecker;
use Nowo\UptimeMonitorBundle\Security\ConfigurableUptimeMonitorAccessChecker;
use Nowo\UptimeMonitorBundle\Security\UptimeMonitorAccessCheckerInterface;
use Nowo\UptimeMonitorBundle\Servers\ServersOverview;
use Nowo\UptimeMonitorBundle\Service\DueChecksRunner;
use Nowo\UptimeMonitorBundle\Settings\BoundedUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\ConfiguredUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\InstanceSettingsUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorSettingsSection;
use Nowo\UptimeMonitorBundle\Share\DenyAllMonitorSharePolicy;
use Nowo\UptimeMonitorBundle\Share\MonitorSharePolicyInterface;
use Nowo\UptimeMonitorBundle\Share\MonitorShares;
use Nowo\UptimeMonitorBundle\Share\MonitorSharesInterface;
use Nowo\UptimeMonitorBundle\Transaction\UptimeTransactionRunner;
use Nowo\UptimeMonitorBundle\Ui\SettingsSections;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\KernelEvents;

use function array_key_exists;
use function class_exists;
use function dirname;
use function in_array;
use function is_array;
use function is_bool;
use function is_string;
use function ltrim;
use function rtrim;
use function sprintf;

/**
 * Loads bundle configuration and registers services.
 */
final class UptimeMonitorExtension extends Extension implements PrependExtensionInterface
{
    /** SearchKit's definition base class (optional, PHP 8.3+): by name, so the bundle loads without it. */
    private const SEARCH_KIT_DEFINITION = 'Nowo\\SearchKitBundle\\Provider\\Entity\\EntitySearchDefinition';

    /** Tag SearchKit collects entity search definitions by (`EntitySearchDefinition::TAG`). */
    private const SEARCH_KIT_TAG = 'nowo_search_kit.entity_definition';

    /** Since 1.35: the Doctrine mapping name of the opt-in monitor shares. */
    public const SHARE_MAPPING = 'UptimeMonitorBundleShares';

    /**
     * Prepends FormKit, framework, Twig and UiKit defaults the bundle relies on.
     */
    public function prepend(ContainerBuilder $container): void
    {
        $this->prependFormKitDefaults($container);
        if ($container->hasExtension('framework')) {
            $container->prependExtensionConfig('framework', [
                'assets' => [
                    'packages' => [
                        'nowo_uptime_monitor' => [
                            'base_path' => '/bundles/uptimemonitor',
                        ],
                    ],
                ],
                // No translator / default_locale / enabled_locales: prepended values merge into the host's
                // and would override its translator enablement, fallback order and locale setup. The bundle
                // catalogue (src/Resources/translations: en, es, de, fr, it, nl, pt) is auto-discovered.
            ]);
        }

        if ($container->hasExtension('doctrine')) {
            [$registerMapping, $mappingType, $shares] = $this->rawMappingOptions($container);
            if ($registerMapping) {
                $mappings = [
                    'UptimeMonitorBundle' => [
                        'type'      => $mappingType,
                        'is_bundle' => true,
                    ],
                ];
                // Since 1.35: the opt-in monitor shares, mapped only when enabled (no new table otherwise).
                if ($shares) {
                    $mappings[self::SHARE_MAPPING] = [
                        'type'      => $mappingType,
                        'is_bundle' => false,
                        'dir'       => dirname(__DIR__) . ($mappingType === 'xml' ? '/Resources/config/doctrine-share' : '/Share/Entity'),
                        'prefix'    => 'Nowo\\UptimeMonitorBundle\\Share\\Entity',
                    ];
                }
                $container->prependExtensionConfig('doctrine', [
                    'orm' => [
                        'mappings' => $mappings,
                    ],
                ]);
            }
        }

        $this->prependUiKitDefaults($container);
    }

    /**
     * `doctrine.register_mapping`, `doctrine.mapping_type` and (since 1.35) `shares.enabled` from the raw configuration
     * (prepend() runs before the configuration is processed; the last file that sets a key wins, invalid values are
     * rejected later by load()).
     *
     * @return array{0: bool, 1: string, 2: bool}
     */
    private function rawMappingOptions(ContainerBuilder $container): array
    {
        $register = true;
        $type     = 'attribute';
        $shares   = false;
        foreach ($container->getExtensionConfig(Configuration::ALIAS) as $config) {
            $doctrine = is_array($config['doctrine'] ?? null) ? $config['doctrine'] : [];
            if (is_bool($doctrine['register_mapping'] ?? null)) {
                $register = $doctrine['register_mapping'];
            }
            if (in_array($doctrine['mapping_type'] ?? null, ['attribute', 'xml'], true)) {
                $type = $doctrine['mapping_type'];
            }
            $section = is_array($config['shares'] ?? null) ? $config['shares'] : [];
            if (is_bool($section['enabled'] ?? null)) {
                $shares = $section['enabled'];
            }
        }

        return [$register, $type, $shares];
    }

    /**
     * When FormKit is installed, register the uptime_monitor profile. Forms select it via #[FormKitConfig].
     */
    private function prependFormKitDefaults(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('nowo_form_kit')) {
            return;
        }

        $hostHasCssFramework = false;
        $hostHasProfile      = false;
        foreach ($container->getExtensionConfig('nowo_form_kit') as $cfg) {
            /** @var array<string, mixed> $cfg */
            if (array_key_exists('css_framework', $cfg)) {
                $hostHasCssFramework = true;
            }
            $profiles = $cfg['profiles'] ?? null;
            if (is_array($profiles) && array_key_exists('uptime_monitor', $profiles)) {
                $hostHasProfile = true;
            }
        }

        $seed = [];

        if (!$hostHasCssFramework) {
            $seed['css_framework'] = 'bootstrap';
        }

        if (!$hostHasProfile) {
            // REQ-UI-003: no framework classes in the bundle forms (the UiKit form theme of web_ui.form_themes
            // applies the theme slots); convention help / placeholder keys only when the catalogue has them.
            $seed['profiles'] = [
                'uptime_monitor' => [
                    'alias'                           => 'uptime_monitor',
                    'translation_domain'              => 'NowoUptimeMonitorBundle',
                    'convention_requires_translation' => true,
                    'defaults'                        => [
                        'attr'     => [],
                        'row_attr' => [],
                    ],
                ],
            ];
        }

        if ($seed !== []) {
            $container->prependExtensionConfig('nowo_form_kit', $seed);
        }
    }

    private function prependUiKitDefaults(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('nowo_ui_kit')) {
            return;
        }

        $hostHasCssFramework = false;
        foreach ($container->getExtensionConfig('nowo_ui_kit') as $cfg) {
            if (array_key_exists('css_framework', $cfg)) {
                $hostHasCssFramework = true;
                break;
            }
        }

        if ($hostHasCssFramework) {
            return;
        }

        $config = $this->processConfiguration(new Configuration(), $container->getExtensionConfig(Configuration::ALIAS));
        $ui     = is_array($config['ui'] ?? null) ? $config['ui'] : [];
        $fw     = (string) ($ui['framework'] ?? 'tabler');
        if ($fw === 'bootstrap') {
            $fw = 'bootstrap5';
        }

        $container->prependExtensionConfig('nowo_ui_kit', [
            'css_framework' => $fw,
        ]);
    }

    /**
     * Loads the bundle services and exposes the processed configuration as `nowo_uptime_monitor.*` parameters.
     *
     * @param array<int, array<string, mixed>> $configs Raw configuration from every config file
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        $config = $this->resolveCanonicalKeys($this->processConfiguration(new Configuration(), $configs));
        self::assertLiteralBoolean('security.allow_unauthenticated', $config['security']['allow_unauthenticated']);

        if (
            $config['dashboard']['enabled']
            && $config['security']['allow_unauthenticated'] !== true
            && !$this->isSecurityBundleAvailable($container)
        ) {
            throw new LogicException('NowoUptimeMonitorBundle dashboard UI requires symfony/security-bundle when security.allow_unauthenticated is false.');
        }

        $container->setParameter(Configuration::ALIAS . '.enabled', $config['enabled']);
        $container->setParameter(Configuration::ALIAS . '.environments', $config['environments']);
        $container->setParameter(Configuration::ALIAS . '.connection', $config['connection']);
        $container->setParameter(Configuration::ALIAS . '.doctrine.table_prefix', $config['doctrine']['table_prefix']);
        $container->setParameter(Configuration::ALIAS . '.doctrine.entity_manager', $config['doctrine']['entity_manager']);
        $container->setParameter(Configuration::ALIAS . '.doctrine.connection', $config['doctrine']['connection']);
        $container->setParameter(Configuration::ALIAS . '.doctrine.flush_listener_changes', $config['doctrine']['flush_listener_changes']);
        // enabled: false pauses monitoring: no scheduled checks, and DueChecksRunner is a no-op.
        $container->setParameter(Configuration::ALIAS . '.scheduler', $config['enabled'] ? $config['scheduler'] : ['enabled' => false] + $config['scheduler']);
        // 1.45 (Beacon spec 298): scheduler.lock = the lock factory of the schedule and of the due-check scan (null = none).
        $lockFactory = $config['scheduler']['lock'] ?? null;
        $lockRef     = $lockFactory === null || $lockFactory === false ? null : new Reference($lockFactory === true ? 'lock.factory' : $lockFactory);
        foreach ([UptimeMonitorScheduleProvider::class, DueChecksRunner::class] as $lockUser) {
            $container->getDefinition($lockUser)->setArgument('$lockFactory', $lockRef);
        }
        // 1.46 (Beacon spec 223 E): checks.http_client = the client of HTTP checks (null = the autowired one, as before).
        $checksClient = $config['checks']['http_client'] ?? null;
        if (is_string($checksClient)) {
            $container->getDefinition(HttpCheckRunner::class)->setArgument('$httpClient', new Reference(ltrim($checksClient, '@')));
        }
        $container->setParameter(Configuration::ALIAS . '.checks', $config['checks']);
        $container->setParameter(Configuration::ALIAS . '.checks.block_private_urls', OnUnlessFalseEnvVarProcessor::protect($container, $config['checks']['block_private_urls']));
        foreach (['max_timeout_seconds', 'max_body_bytes', 'max_redirects', 'max_scan_seconds'] as $limit) {
            $container->setParameter(Configuration::ALIAS . '.checks.' . $limit, $config['checks'][$limit]);
        }
        $container->setParameter(Configuration::ALIAS . '.retention', $config['retention']);
        $container->setParameter(Configuration::ALIAS . '.aggregates', $config['aggregates']);
        $container->setParameter(Configuration::ALIAS . '.multi_tenant', $config['multi_tenant']);
        $container->setParameter(Configuration::ALIAS . '.tenants', $config['tenants']);
        $container->setParameter(Configuration::ALIAS . '.templates', $config['templates']);
        $container->setParameter(Configuration::ALIAS . '.web_ui', $config['web_ui']);
        $container->setParameter(Configuration::ALIAS . '.web_ui.enabled', (bool) $config['web_ui']['enabled']);
        $container->setParameter(Configuration::ALIAS . '.ui', $config['ui']);
        $container->setParameter(Configuration::ALIAS . '.dashboard', $config['dashboard']);
        $container->setParameter(Configuration::ALIAS . '.dashboard.path', $config['dashboard']['path']);
        $container->setParameter(Configuration::ALIAS . '.dashboard.tenant_paths', $config['dashboard']['tenant_paths']);
        $container->setParameter(Configuration::ALIAS . '.form.hidden_fields', $config['form']['hidden_fields']);
        $container->setParameter(Configuration::ALIAS . '.status_page', $config['status_page']);
        $container->setParameter(Configuration::ALIAS . '.push', $config['push']);
        $container->setParameter(Configuration::ALIAS . '.push.path', rtrim((string) $config['push']['path'], '/'));
        $container->setParameter(Configuration::ALIAS . '.status_page.path', $config['status_page']['path']);
        $container->setParameter(Configuration::ALIAS . '.notifications', $config['notifications']);
        $container->setParameter(Configuration::ALIAS . '.security', $config['security']);
        $container->setParameter(
            Configuration::ALIAS . '.security.allow_unauthenticated',
            $config['security']['allow_unauthenticated'],
        );
        $container->setParameter(
            Configuration::ALIAS . '.security.denied_tenant_status',
            $config['security']['denied_tenant_status'],
        );

        $this->registerConfigProvider($container, $config);
        $this->registerAccessChecker($container, $config['security'], (bool) $config['web_ui']['enabled']);
        $this->registerTenantLimits($container, $config['limits']);
        $this->registerHostHooks($container, $config['multi_tenant']['provisioner'], $config['web_ui']['settings']['sections_resolver']);
        $this->registerSearchKit($container, $config['search_kit'], (bool) $config['web_ui']['enabled']);
        $this->registerServers($container, $config['web_ui']['servers'], $config['search_kit']['tenant_resolver']);
        $this->registerTablePrefixListener($container);
        $this->registerBundleEntityManager($container);
        $this->registerConflictResponsePolicy($container, $config['conflict_response']);
        $this->registerAudit($container, $config['audit'], $config['retention']);
        $this->registerShares($container, $config['shares']);
    }

    /**
     * Since 1.35: the opt-in monitor shares. With `shares.enabled` the service, the host policy (deny by default) and
     * the exact-collation listener of the share table; without it nothing is defined and the entity is not mapped.
     *
     * @param array{enabled: mixed, policy: ?string} $shares
     *
     * @throws LogicException When `shares.enabled` is not a literal boolean
     */
    private function registerShares(ContainerBuilder $container, array $shares): void
    {
        if (!is_bool($shares['enabled'])) {
            throw new LogicException('nowo_uptime_monitor.shares.enabled must be a literal boolean (it decides the Doctrine mapping at compile time): an env placeholder is not supported.');
        }
        $container->setParameter(EntityManagerOptionPass::SHARES_PARAMETER, $shares['enabled']);
        if (!$shares['enabled']) {
            return;
        }

        $policyId = $shares['policy'];
        if (!is_string($policyId) || $policyId === '') {
            $policyId = DenyAllMonitorSharePolicy::class;
            $container->setDefinition($policyId, (new Definition(DenyAllMonitorSharePolicy::class))->setPublic(false));
        }
        $container->setAlias(MonitorSharePolicyInterface::class, $policyId)->setPublic(false);

        $container->setDefinition(MonitorShares::class, (new Definition(MonitorShares::class))
            ->setAutowired(true)
            ->setArgument('$entityManager', new Reference(UptimeEntityManager::class))
            ->setArgument('$policy', new Reference(MonitorSharePolicyInterface::class))
            ->setArgument('$transactionRunner', new Reference(UptimeTransactionRunner::SERVICE_ID))
            ->setPublic(false));
        $container->setAlias(MonitorSharesInterface::class, MonitorShares::class)->setPublic(false);

        $container->setDefinition(ExactUserIdentifierCollationListener::class, (new Definition(ExactUserIdentifierCollationListener::class, [
            new Reference(UptimeEntityManager::class),
        ]))->addTag('doctrine.event_listener', ['event' => 'postGenerateSchemaTable'])->setPublic(false));
    }

    /**
     * Since 1.33: the audit trail of monitor changes. The recorder is always defined (the runner and the history read
     * whether it is on); the outbox, its listener and the actor resolver only with `audit.enabled`.
     *
     * @param array{enabled: bool, actor_resolver: ?string, history: array{enabled: bool, retention_days: int, display_limit: int}} $audit
     * @param array<string, mixed> $retention
     */
    private function registerAudit(ContainerBuilder $container, array $audit, array $retention): void
    {
        $container->setParameter(Configuration::ALIAS . '.audit', $audit);
        $enabled  = $audit['enabled'];
        $recorder = (new Definition(MonitorChangeRecorder::class))
            ->setAutowired(true)
            ->setArgument('$enabled', $enabled)
            ->setArgument('$historyEnabled', $audit['history']['enabled'])
            ->setArgument('$actorResolver', null)
            ->setArgument('$eventDispatcher', null)
            ->setArgument('$outbox', null)
            ->addTag('monolog.logger', ['channel' => 'nowo_uptime_monitor'])
            ->setPublic(false);

        if ($enabled) {
            $resolverId = $audit['actor_resolver'];
            if (!is_string($resolverId) || $resolverId === '') {
                $resolverId = TokenStorageActorResolver::class;
                $container->setDefinition($resolverId, (new Definition(TokenStorageActorResolver::class, [
                    new Reference('security.token_storage', ContainerInterface::NULL_ON_INVALID_REFERENCE),
                ]))->setPublic(false));
            }
            $container->setDefinition(MonitorChangeOutbox::class, (new Definition(MonitorChangeOutbox::class))
                ->setAutowired(true)
                ->setArgument('$ledger', new Reference(CommitLedger::class, ContainerInterface::NULL_ON_INVALID_REFERENCE))
                ->addTag('kernel.reset', ['method' => 'reset'])
                ->addTag(ResetBetweenAttemptsInterface::TAG)
                ->addTag('monolog.logger', ['channel' => 'nowo_uptime_monitor'])
                ->setPublic(false));
            $listener = (new Definition(MonitorChangeOutboxListener::class, [new Reference(MonitorChangeRecorder::class)]))->setPublic(false);
            foreach (MonitorChangeOutboxListener::METHODS as $event => $method) {
                $listener->addTag('kernel.event_listener', ['event' => $event, 'method' => $method]);
            }
            $container->setDefinition(MonitorChangeOutboxListener::class, $listener);
            $recorder
                ->setArgument('$actorResolver', new Reference($resolverId))
                ->setArgument('$eventDispatcher', new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE))
                ->setArgument('$outbox', new Reference(MonitorChangeOutbox::class));
        }
        $container->setDefinition(MonitorChangeRecorder::class, $recorder);

        $container->setDefinition(MonitorChangeHistory::class, (new Definition(MonitorChangeHistory::class))
            ->setAutowired(true)
            ->setArgument('$entityManager', new Reference(UptimeEntityManager::class))
            ->setArgument('$recorder', new Reference(MonitorChangeRecorder::class))
            ->setArgument('$retentionDays', $audit['history']['retention_days'])
            ->setArgument('$displayLimit', $audit['history']['display_limit'])
            ->setArgument('$batchSize', KeysetBatchDelete::batchSizeFrom($retention))
            ->setArgument('$transactionRunner', new Reference(UptimeTransactionRunner::SERVICE_ID))
            ->setArgument('$settings', new Reference(UptimeMonitorConfigProviderInterface::class))
            ->setPublic(false));
    }

    /**
     * 1.27.0 (REQ-ARCH-001 rules 6 and 8): the bundle's private entity manager, the bundle's view of the registry and
     * the worker-boundary listener that drops the private manager (REQ-RUNTIME-002). services.yaml binds
     * EntityManagerInterface, ManagerRegistry and the bundle repositories of every bundle service to them.
     */
    private function registerBundleEntityManager(ContainerBuilder $container): void
    {
        $container->setDefinition(UptimeEntityManager::class, (new Definition(UptimeEntityManager::class, [
            new Reference('doctrine'),
            '%' . Configuration::ALIAS . '.doctrine.entity_manager%',
            '%' . Configuration::ALIAS . '.doctrine.connection%',
            new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
        ]))->addTag('kernel.reset', ['method' => 'reset'])->addTag('monolog.logger', ['channel' => 'nowo_uptime_monitor'])->setPublic(false));

        $container->setDefinition(UptimeManagerRegistry::class, (new Definition(UptimeManagerRegistry::class, [
            new Reference('doctrine'),
            new Reference(UptimeEntityManager::class),
        ]))->setPublic(false));

        // 1.29 (Beacon spec 239): the runner of every bundle write, on the private manager (bound in services.yaml).
        $container->setDefinition(UptimeTransactionRunner::SERVICE_ID, (new Definition(UptimeTransactionRunner::class, [
            new Reference(UptimeEntityManager::class),
            new Reference(UptimeManagerRegistry::class),
            null,
            // Since 1.33: the audit trail of monitor changes (records nothing unless audit.enabled).
            new Reference(MonitorChangeRecorder::class),
        ]))->setFactory([UptimeTransactionRunner::class, 'forBundle'])->setPublic(false));
        $container->setAlias(UptimeTransactionRunner::class, UptimeTransactionRunner::SERVICE_ID)->setPublic(false);

        // Tracks the running units at the extreme priorities, so the private manager is dropped only at the outermost
        // boundaries (1.28.0). Process-lifetime state, never reset by kernel.reset.
        $container->setDefinition(UnitOfWorkBoundaries::class, (new Definition(UnitOfWorkBoundaries::class, [
            new Reference('request_stack', ContainerInterface::IGNORE_ON_INVALID_REFERENCE),
        ]))
            ->addTag('kernel.event_subscriber')
            ->setPublic(false));

        $boundary = (new Definition(WorkerBoundaryResetListener::class, [
            new Reference(UptimeEntityManager::class, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE),
            new Reference(UnitOfWorkBoundaries::class),
        ]))->addTag('kernel.event_listener', ['event' => KernelEvents::REQUEST, 'method' => 'onKernelRequest', 'priority' => WorkerBoundaryResetListener::START_PRIORITY]);
        foreach (WorkerBoundaryResetListener::START_EVENTS as $event) {
            $boundary->addTag('kernel.event_listener', ['event' => $event, 'method' => WorkerBoundaryResetListener::METHODS[$event], 'priority' => WorkerBoundaryResetListener::START_PRIORITY]);
        }
        foreach (WorkerBoundaryResetListener::END_EVENTS as $event) {
            $boundary->addTag('kernel.event_listener', ['event' => $event, 'method' => WorkerBoundaryResetListener::METHODS[$event], 'priority' => WorkerBoundaryResetListener::END_PRIORITY]);
        }
        $container->setDefinition(WorkerBoundaryResetListener::class, $boundary);
    }

    /**
     * 1.43 (REQ-RUNTIME-004): the runtime settings port. The configured provider reads the processed configuration (env
     * placeholders resolved when the service is built, at runtime); with `runtime_settings.source: instance_settings`
     * the `uptime_monitor` Instance Settings section is layered over it. A host aliases
     * {@see UptimeMonitorConfigProviderInterface} to its own provider. Whatever serves the port,
     * {@see BoundedUptimeMonitorConfigProvider} keeps the env-only guards (delivery timeout, shortest check interval).
     *
     * @param array<string, mixed> $config processed configuration
     *
     * @throws InvalidConfigurationException when instance_settings is selected without NowoInstanceSettingsBundle
     */
    private function registerConfigProvider(ContainerBuilder $container, array $config): void
    {
        $sections = [];
        foreach (['retention', 'audit', 'limits', 'dashboard', 'notifications', 'status_page', 'checks'] as $section) {
            $sections[$section] = $config[$section];
        }
        $container->setDefinition(ConfiguredUptimeMonitorConfigProvider::class, (new Definition(ConfiguredUptimeMonitorConfigProvider::class, [
            $sections,
            new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
        ]))->addTag('monolog.logger', ['channel' => 'nowo_uptime_monitor'])->setPublic(false));

        $default = ConfiguredUptimeMonitorConfigProvider::class;
        if (($config['runtime_settings']['source'] ?? 'config') === 'instance_settings') {
            if (!$this->isBundleRegistered($container, 'NowoInstanceSettingsBundle') && !$container->hasExtension('nowo_instance_settings')) {
                throw new InvalidConfigurationException('nowo_uptime_monitor.runtime_settings.source is "instance_settings", but NowoInstanceSettingsBundle is not registered. Install nowo-tech/instance-settings-bundle and enable it, or use source "config".');
            }
            $container->setDefinition(InstanceSettingsUptimeMonitorConfigProvider::class, (new Definition(InstanceSettingsUptimeMonitorConfigProvider::class, [
                new Reference(InstanceSettingsInterface::class),
                new Reference(ConfiguredUptimeMonitorConfigProvider::class),
                new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]))->addTag('monolog.logger', ['channel' => 'nowo_uptime_monitor'])->setPublic(false));
            $container->setDefinition(UptimeMonitorSettingsSection::class, (new Definition(UptimeMonitorSettingsSection::class))
                ->addTag('nowo_instance_settings.section')
                ->setPublic(false));
            $default = InstanceSettingsUptimeMonitorConfigProvider::class;
        }
        $container->setAlias(UptimeMonitorConfigProviderInterface::class, $default)->setPublic(true);

        $container->register(BoundedUptimeMonitorConfigProvider::class, BoundedUptimeMonitorConfigProvider::class)
            ->setDecoratedService(UptimeMonitorConfigProviderInterface::class)
            ->setArguments([new Reference(BoundedUptimeMonitorConfigProvider::class . '.inner'), new Reference(ConfiguredUptimeMonitorConfigProvider::class)])
            ->setPublic(false);
    }

    /**
     * Aliases {@see TenantLimitsInterface} to `limits.provider`, else to the configured {@see ConfigurableTenantLimits}.
     *
     * @param array{provider: ?string, max_monitors: int, min_interval_seconds: int} $limits
     */
    private function registerTenantLimits(ContainerBuilder $container, array $limits): void
    {
        $providerId = $limits['provider'];
        if (!is_string($providerId) || $providerId === '') {
            $providerId = 'nowo_uptime_monitor.tenant_limits.default';
            $container->setDefinition($providerId, (new Definition(ConfigurableTenantLimits::class))
                ->setArgument('$maxMonitors', $limits['max_monitors'])
                ->setArgument('$minIntervalSeconds', $limits['min_interval_seconds'])
                ->setArgument('$settings', new Reference(UptimeMonitorConfigProviderInterface::class))
                ->setPublic(false));
        }

        $container->setAlias(TenantLimitsInterface::class, $providerId);
    }

    /**
     * Since 1.32: registers the SearchKit definition of monitors (SearchKit builds the provider from the tag) when
     * SearchKit ^1.9 is installed, `search_kit.enabled` is on and the admin pages (the result links) exist.
     *
     * @param array<string, mixed> $search `search_kit` configuration
     */
    private function registerSearchKit(ContainerBuilder $container, array $search, bool $webUi): void
    {
        if (!$webUi || !(bool) $search['enabled'] || !class_exists(self::SEARCH_KIT_DEFINITION)) {
            return;
        }

        $resolver = is_string($search['tenant_resolver']) && $search['tenant_resolver'] !== '' ? new Reference($search['tenant_resolver']) : new Reference(RequestMonitorSearchTenantResolver::class);
        // Since 1.34: the tenants of a search (a list resolver or a 1.32 single-tenant one, the scope event, the search
        // permission per tenant).
        $container->register(MonitorSearchTenants::class, MonitorSearchTenants::class)
            ->setArgument('$resolver', $resolver)
            ->setArgument('$visibility', new Reference(MonitorSearchVisibility::class))
            ->setArgument('$eventDispatcher', new Reference('event_dispatcher', ContainerInterface::NULL_ON_INVALID_REFERENCE));
        $container->register(MonitorSearchDefinition::class, MonitorSearchDefinition::class)
            ->setAutowired(true)
            ->setArgument('$monitors', new Reference('nowo_uptime_monitor.repository.monitor'))
            ->setArgument('$tenants', $resolver)
            ->setArgument('$translator', new Reference('translator', ContainerInterface::NULL_ON_INVALID_REFERENCE))
            ->setArgument('$maxCandidates', (int) $search['max_candidates'])
            ->setArgument('$scope', new Reference(MonitorSearchTenants::class))
            ->addTag(self::SEARCH_KIT_TAG, ['priority' => 0]);
    }

    /**
     * Since 1.41: wires the tenant resolver of the servers overview: `web_ui.servers.tenant_resolver`, else
     * `search_kit.tenant_resolver`, else the request's tenant (never autowired from an interface, so only the configured
     * service is called).
     *
     * @param array<string, mixed> $servers `web_ui.servers` configuration
     */
    private function registerServers(ContainerBuilder $container, array $servers, mixed $searchResolver): void
    {
        $id = $servers['tenant_resolver'] ?? $searchResolver;
        $container->getDefinition(ServersOverview::class)
            ->setArgument('$resolver', new Reference(is_string($id) && $id !== '' ? $id : RequestMonitorSearchTenantResolver::class));
    }

    /**
     * Since 1.21: wires the host hooks `multi_tenant.provisioner` and `web_ui.settings.sections_resolver` (null = off;
     * never autowired from the interface, so only the configured service is called).
     */
    private function registerHostHooks(ContainerBuilder $container, ?string $provisioner, ?string $sectionsResolver): void
    {
        $container->getDefinition(TenantProvisioningSubscriber::class)
            ->setArgument('$provisioner', is_string($provisioner) && $provisioner !== '' ? new Reference($provisioner) : null);
        $container->getDefinition(SettingsSections::class)
            ->setArgument('$resolver', is_string($sectionsResolver) && $sectionsResolver !== '' ? new Reference($sectionsResolver) : null);
    }

    /**
     * Maps the REQ-UI-003 canonical keys (web_ui.enabled, web_ui.path_prefix, web_ui.tenant_paths, security.roles.<action>) and their
     * deprecated 1.x names onto one resolved config: a canonical key wins, else the deprecated key (or its default).
     *
     * @param array<string, mixed> $config processed configuration
     *
     * @return array<string, mixed>
     */
    private function resolveCanonicalKeys(array $config): array
    {
        $config['web_ui']['enabled'] ??= (bool) $config['dashboard']['enabled'];
        $config['web_ui']['path_prefix'] ??= (string) $config['dashboard']['path'];
        $config['dashboard']['enabled'] = $config['web_ui']['enabled'];
        $config['dashboard']['path']    = $config['web_ui']['path_prefix'];
        if ($config['web_ui']['tenant_paths'] === []) {
            $config['web_ui']['tenant_paths'] = $config['dashboard']['tenant_paths'];
        }
        $config['dashboard']['tenant_paths'] = $config['web_ui']['tenant_paths'];

        foreach (['dashboard', 'manage', 'settings'] as $action) {
            $config['security']['roles'][$action] ??= $config['security'][$action . '_roles'];
            $config['security'][$action . '_roles'] = $config['security']['roles'][$action];
        }

        return $config;
    }

    /**
     * Returns the configuration alias (`nowo_uptime_monitor`).
     */
    public function getAlias(): string
    {
        return Configuration::ALIAS;
    }

    /**
     * Applies doctrine.table_prefix to the bundle entity metadata (REQ-ORM-002); no-op while the prefix is empty.
     */
    private function registerTablePrefixListener(ContainerBuilder $container): void
    {
        $container->setDefinition(TablePrefixListener::class, (new Definition(TablePrefixListener::class))
            ->setArgument('$tablePrefix', '%' . Configuration::ALIAS . '.doctrine.table_prefix%')
            ->addTag('doctrine.event_listener', ['event' => 'loadClassMetadata'])
            ->setPublic(false));
    }

    /**
     * Options that decide what the container holds: an environment variable is a placeholder string here, so its value is
     * not known.
     */
    private static function assertLiteralBoolean(string $path, mixed $value): void
    {
        if (!is_bool($value)) {
            throw new InvalidConfigurationException(sprintf('"%s.%s" must be a literal true or false (or a %%parameter%% that holds one): it is read while the container is built, so an environment variable such as "%%env(bool:NAME)%%" cannot change it. To set it per environment, use when@<env> or config/packages/<env>/.', Configuration::ALIAS, $path));
        }
    }

    /**
     * Registers the access checker. The built-in role checker denies an area when access_roles and the area roles are
     * both empty, so a web UI whose every role list is empty would refuse everyone: that configuration fails here.
     *
     * @param array<string, mixed> $security
     */
    private function registerAccessChecker(ContainerBuilder $container, array $security, bool $webUiEnabled): void
    {
        $accessCheckerId = $security['access_checker'] ?? null;
        if (!is_string($accessCheckerId) || $accessCheckerId === '') {
            $accessCheckerId = 'nowo_uptime_monitor.access_checker.default';
            if ($security['allow_unauthenticated'] === true) {
                $container->setDefinition(
                    $accessCheckerId,
                    (new Definition(AllowAllUptimeMonitorAccessChecker::class))->setPublic(false),
                );
            } else {
                if (
                    $webUiEnabled
                    && $security['access_roles'] === []
                    && $security['dashboard_roles'] === []
                    && $security['manage_roles'] === []
                    && $security['settings_roles'] === []
                ) {
                    throw new LogicException('NowoUptimeMonitorBundle: security.access_roles and every security.roles.<action> list are empty, so the built-in access checker would deny everyone (empty lists never mean "everyone"). Set at least one role (e.g. access_roles: [ROLE_ADMIN]), set security.access_checker, or disable web_ui.');
                }
                $container->setDefinition($accessCheckerId, (new Definition(ConfigurableUptimeMonitorAccessChecker::class))
                    ->setAutowired(true)
                    ->setArgument('$accessRoles', $security['access_roles'])
                    ->setArgument('$dashboardRoles', $security['dashboard_roles'])
                    ->setArgument('$manageRoles', $security['manage_roles'])
                    ->setArgument('$settingsRoles', $security['settings_roles']));
            }
        }

        $container->setAlias(UptimeMonitorAccessCheckerInterface::class, $accessCheckerId);
    }

    /**
     * 1.31 (REQ-RUNTIME-003 rule 6): the policy of the bundle's conflict answer ({@see StorageFailureSubscriber}).
     * With no option set and NowoTransactionDoctrineBundle registered, the shared policy, so the whole application
     * answers the same; otherwise the bundle's own (409 and 1 s unless configured).
     *
     * @param array{status: int|null, retry_after: int|null} $config
     */
    private function registerConflictResponsePolicy(ContainerBuilder $container, array $config): void
    {
        $id = Configuration::ALIAS . '.conflict_response_policy';
        if ($config['status'] === null && $config['retry_after'] === null && $this->isBundleRegistered($container, 'NowoTransactionDoctrineBundle')) {
            $container->setAlias($id, ConflictResponsePolicy::class)->setPublic(false);
        } else {
            $container->setDefinition($id, (new Definition(ConflictResponsePolicy::class, [
                $config['status'] ?? ConflictResponsePolicy::STATUS_CONFLICT,
                $config['retry_after'] ?? ConflictResponsePolicy::DEFAULT_RETRY_AFTER,
            ]))->setPublic(false));
        }
        $container->getDefinition(StorageFailureSubscriber::class)->setArgument('$policy', new Reference($id));
    }

    /**
     * Prefer kernel.bundles: ContainerBuilder::hasExtension() can be false while SecurityBundle
     * is already registered (e.g. during early Flex cache:clear boots).
     */
    private function isSecurityBundleAvailable(ContainerBuilder $container): bool
    {
        if ($container->hasExtension('security')) {
            return true;
        }

        return $this->isBundleRegistered($container, 'SecurityBundle');
    }

    private function isBundleRegistered(ContainerBuilder $container, string $name): bool
    {
        if (!$container->hasParameter('kernel.bundles')) {
            return false;
        }

        /** @var array<string, class-string> $bundles */
        $bundles = $container->getParameter('kernel.bundles');

        return isset($bundles[$name]);
    }
}
