<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\DependencyInjection;

use Nowo\InstanceSettingsBundle\NowoInstanceSettingsBundle;
use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Nowo\UptimeMonitorBundle\Audit\MonitorChangeHistory;
use Nowo\UptimeMonitorBundle\DependencyInjection\UptimeMonitorExtension;
use Nowo\UptimeMonitorBundle\Limits\TenantLimitsInterface;
use Nowo\UptimeMonitorBundle\Settings\BoundedUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\ConfiguredUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\InstanceSettingsUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorSettingsSection;
use Nowo\UptimeMonitorBundle\Tests\Support\InMemoryInstanceSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;

use function array_keys;

/**
 * REQ-RUNTIME-004 (1.43): the settings port in the container. Default source = configuration (no BC break), opt-in
 * source = Instance Settings (only with the bundle), the bounded decorator over whatever serves the port, and the
 * consumers defined by the extension asking the port.
 */
#[CoversClass(UptimeMonitorExtension::class)]
final class RuntimeSettingsWiringTest extends TestCase
{
    public function testTheDefaultSourceIsTheConfiguration(): void
    {
        $container = $this->container();
        (new UptimeMonitorExtension())->load([['retention' => ['detail_days' => 12]]], $container);

        self::assertSame(ConfiguredUptimeMonitorConfigProvider::class, (string) $container->getAlias(UptimeMonitorConfigProviderInterface::class));
        self::assertTrue($container->getAlias(UptimeMonitorConfigProviderInterface::class)->isPublic());
        self::assertFalse($container->hasDefinition(InstanceSettingsUptimeMonitorConfigProvider::class));
        self::assertFalse($container->hasDefinition(UptimeMonitorSettingsSection::class));

        $sections = $container->getDefinition(ConfiguredUptimeMonitorConfigProvider::class)->getArgument(0);
        self::assertSame(['retention', 'audit', 'limits', 'dashboard', 'notifications', 'status_page', 'checks'], array_keys($sections));
        self::assertSame(12, $sections['retention']['detail_days']);

        $bounded = $container->getDefinition(BoundedUptimeMonitorConfigProvider::class);
        self::assertSame(UptimeMonitorConfigProviderInterface::class, $bounded->getDecoratedService()[0] ?? null);
        self::assertEquals(new Reference(ConfiguredUptimeMonitorConfigProvider::class), $bounded->getArgument(1));

        $port = new Reference(UptimeMonitorConfigProviderInterface::class);
        self::assertEquals($port, $container->getDefinition(MonitorChangeHistory::class)->getArgument('$settings'));
        self::assertEquals($port, $container->getDefinition('nowo_uptime_monitor.tenant_limits.default')->getArgument('$settings'));
    }

    public function testInstanceSettingsNeedsTheBundle(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('NowoInstanceSettingsBundle is not registered');

        (new UptimeMonitorExtension())->load([['runtime_settings' => ['source' => 'instance_settings']]], $this->container());
    }

    public function testInstanceSettingsSourceLayersTheSectionOverTheConfiguration(): void
    {
        $container = $this->container(['NowoInstanceSettingsBundle' => NowoInstanceSettingsBundle::class]);
        (new UptimeMonitorExtension())->load([['runtime_settings' => ['source' => 'instance_settings']]], $container);

        self::assertSame(InstanceSettingsUptimeMonitorConfigProvider::class, (string) $container->getAlias(UptimeMonitorConfigProviderInterface::class));
        $provider = $container->getDefinition(InstanceSettingsUptimeMonitorConfigProvider::class);
        self::assertEquals(new Reference(InstanceSettingsInterface::class), $provider->getArgument(0));
        self::assertEquals(new Reference(ConfiguredUptimeMonitorConfigProvider::class), $provider->getArgument(1));
        self::assertTrue($container->getDefinition(UptimeMonitorSettingsSection::class)->hasTag('nowo_instance_settings.section'));
    }

    public function testInstanceSettingsSourceIsAcceptedWhenOnlyTheExtensionIsLoaded(): void
    {
        $container = $this->container();
        $container->registerExtension(new class extends Extension {
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getAlias(): string
            {
                return 'nowo_instance_settings';
            }
        });
        (new UptimeMonitorExtension())->load([['runtime_settings' => ['source' => 'instance_settings']]], $container);

        self::assertSame(InstanceSettingsUptimeMonitorConfigProvider::class, (string) $container->getAlias(UptimeMonitorConfigProviderInterface::class));
    }

    /**
     * Worker-mode style: one compiled container, one provider and one limits service instance; a value saved in the
     * store applies to the next call without a rebuild, and the env-only floor still holds.
     */
    public function testACompiledContainerServesStoreChangesWithoutRebuild(): void
    {
        $source = $this->container(['NowoInstanceSettingsBundle' => NowoInstanceSettingsBundle::class]);
        (new UptimeMonitorExtension())->load([[
            'runtime_settings' => ['source' => 'instance_settings'],
            'limits'           => ['max_monitors' => 10, 'min_interval_seconds' => 60],
        ]], $source);

        $container = new ContainerBuilder();
        foreach ([ConfiguredUptimeMonitorConfigProvider::class, InstanceSettingsUptimeMonitorConfigProvider::class, BoundedUptimeMonitorConfigProvider::class, 'nowo_uptime_monitor.tenant_limits.default'] as $id) {
            $container->setDefinition($id, $source->getDefinition($id));
        }
        $container->setAlias(UptimeMonitorConfigProviderInterface::class, (string) $source->getAlias(UptimeMonitorConfigProviderInterface::class))->setPublic(true);
        $container->setAlias(TenantLimitsInterface::class, 'nowo_uptime_monitor.tenant_limits.default')->setPublic(true);
        $container->setDefinition(InstanceSettingsInterface::class, (new Definition(InMemoryInstanceSettings::class))->setPublic(true));
        $container->compile();

        /** @var InMemoryInstanceSettings $store */
        $store  = $container->get(InstanceSettingsInterface::class);
        $limits = $container->get(TenantLimitsInterface::class);
        self::assertInstanceOf(TenantLimitsInterface::class, $limits);
        self::assertInstanceOf(BoundedUptimeMonitorConfigProvider::class, $container->get(UptimeMonitorConfigProviderInterface::class));

        self::assertSame(10, $limits->maxMonitors('main'));
        self::assertSame(60, $limits->minIntervalSeconds('main'));

        $store->values = ['uptime_monitor.limits_max_monitors' => 4, 'uptime_monitor.limits_min_interval_seconds' => 5];
        self::assertSame(4, $limits->maxMonitors('main'), 'same service instance, new value');
        self::assertSame(60, $limits->minIntervalSeconds('main'), 'a store cannot go below the env-only floor');

        $store->values = ['uptime_monitor.limits_max_monitors' => 25];
        self::assertSame(10, $limits->maxMonitors('main'), 'a store cannot lift the configured quota');

        $store->values = ['uptime_monitor.limits_min_interval_seconds' => 600];
        self::assertSame(10, $limits->maxMonitors('main'));
        self::assertSame(600, $limits->minIntervalSeconds('main'));
    }

    /**
     * @param array<string, class-string> $bundles
     */
    private function container(array $bundles = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new class extends Extension {
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getAlias(): string
            {
                return 'security';
            }
        });
        $container->setParameter('kernel.bundles', ['SecurityBundle' => SecurityBundle::class] + $bundles);

        return $container;
    }
}
