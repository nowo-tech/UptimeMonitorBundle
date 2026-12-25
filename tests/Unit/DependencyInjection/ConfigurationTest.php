<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\DependencyInjection;

use Nowo\UptimeMonitorBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\ArrayNode;
use Symfony\Component\Config\Definition\BaseNode;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

#[CoversClass(Configuration::class)]
final class ConfigurationTest extends TestCase
{
    public function testConfigTreeBuilderUsesAliasAsRoot(): void
    {
        $treeBuilder = (new Configuration())->getConfigTreeBuilder();
        $root        = $treeBuilder->buildTree();

        self::assertSame(Configuration::ALIAS, $root->getName());
    }

    public function testDefaults(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        self::assertTrue($config['enabled']);
        self::assertSame('default', $config['connection']);
        self::assertSame(30, $config['retention']['detail_days']);
        self::assertSame(1000, $config['retention']['purge_batch_size']);
        self::assertTrue($config['aggregates']['keep_forever']);
        self::assertSame('polling', $config['dashboard']['sync']);
        self::assertSame('scheduler', $config['scheduler']['mode']);
        self::assertSame(0, $config['checks']['min_latency_ms']);
        self::assertSame('@NowoUptimeMonitorBundle/layout.html.twig', $config['templates']['layout']);
        self::assertSame('tabler', $config['ui']['framework']);
        self::assertFalse($config['ui']['tabler']['skip_cdn']);
        self::assertTrue($config['tenants']['list_enabled']);
        self::assertFalse($config['tenants']['redirect_when_single']);
        self::assertSame(['ROLE_ADMIN'], $config['security']['access_roles']);
        self::assertFalse($config['security']['allow_unauthenticated']);
        self::assertNull($config['security']['access_checker']);
        self::assertSame(['ROLE_ADMIN'], $config['security']['dashboard_roles']);
        self::assertSame(['ROLE_ADMIN'], $config['security']['manage_roles']);
        self::assertSame(['ROLE_ADMIN'], $config['security']['settings_roles']);
    }

    public function testDoctrineDefaultsAreZeroConfig(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        self::assertNull($config['doctrine']['connection']);
        self::assertTrue($config['doctrine']['register_mapping']);
        self::assertSame('attribute', $config['doctrine']['mapping_type']);
        self::assertTrue($config['doctrine']['flush_listener_changes']);
    }

    public function testAnEmptyDoctrineConnectionIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('must be a connection name or null');

        (new Processor())->processConfiguration(new Configuration(), [['doctrine' => ['connection' => '']]]);
    }

    #[IgnoreDeprecations]
    public function testTheTopLevelConnectionIsDeprecated(): void
    {
        $this->expectUserDeprecationMessageMatches('#"nowo_uptime_monitor\.connection" option is deprecated#');

        $config = (new Processor())->processConfiguration(new Configuration(), [['connection' => 'default']]);

        self::assertSame('default', $config['connection']);
    }

    #[IgnoreDeprecations]
    public function testLayoutTemplateAliasMapsToLayout(): void
    {
        $this->expectUserDeprecationMessageMatches('#"nowo_uptime_monitor\.templates\.layout" option is deprecated#');
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'templates' => [
                'layout_template' => 'base.html.twig',
            ],
        ]]);

        self::assertSame('base.html.twig', $config['templates']['layout']);
        self::assertArrayNotHasKey('layout_template', $config['templates']);
    }

    #[IgnoreDeprecations]
    public function testCssFrameworkAliasMapsToFramework(): void
    {
        $this->expectUserDeprecationMessageMatches('#"nowo_uptime_monitor\.ui\.framework" option is deprecated#');
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'ui' => [
                'css_framework' => 'bootstrap',
            ],
        ]]);

        self::assertSame('bootstrap', $config['ui']['framework']);
        self::assertArrayNotHasKey('css_framework', $config['ui']);
    }

    #[IgnoreDeprecations]
    public function testCanonicalKeysWinOverAliases(): void
    {
        $this->expectUserDeprecationMessageMatches('#"nowo_uptime_monitor\.templates\.layout" option is deprecated#');
        $this->expectUserDeprecationMessageMatches('#"nowo_uptime_monitor\.ui\.framework" option is deprecated#');
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'templates' => [
                'layout'          => 'canonical-layout.html.twig',
                'layout_template' => 'ignored-alias.html.twig',
            ],
            'ui' => [
                'framework'     => 'tailwind',
                'css_framework' => 'bootstrap',
            ],
        ]]);

        self::assertSame('canonical-layout.html.twig', $config['templates']['layout']);
        self::assertSame('tailwind', $config['ui']['framework']);
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function deadKeyProvider(): iterable
    {
        yield 'environments' => [['environments']];
        yield 'table_prefix' => [['table_prefix']];
        yield 'aggregates.keep_forever' => [['aggregates', 'keep_forever']];
        yield 'multi_tenant.enabled' => [['multi_tenant', 'enabled']];
        yield 'multi_tenant.header' => [['multi_tenant', 'header']];
        yield 'dashboard.prefix' => [['dashboard', 'prefix']];
        yield 'dashboard.roles' => [['dashboard', 'roles']];
    }

    /**
     * @param list<string> $path
     */
    #[DataProvider('deadKeyProvider')]
    public function testUnusedKeysAreDeprecated(array $path): void
    {
        $node = (new Configuration())->getConfigTreeBuilder()->buildTree();
        foreach ($path as $segment) {
            self::assertInstanceOf(ArrayNode::class, $node);
            $node = $node->getChildren()[$segment];
        }

        self::assertInstanceOf(BaseNode::class, $node);
        self::assertTrue($node->isDeprecated());
        $deprecation = $node->getDeprecation($node->getName(), 'nowo_uptime_monitor');
        self::assertSame('nowo-tech/uptime-monitor-bundle', $deprecation['package']);
        self::assertSame('1.5', $deprecation['version']);
        self::assertStringContainsString('is deprecated and has no effect', $deprecation['message']);
    }

    public function testLiveKeysAreNotDeprecated(): void
    {
        $root = (new Configuration())->getConfigTreeBuilder()->buildTree();
        self::assertInstanceOf(ArrayNode::class, $root);
        $enabled = $root->getChildren()['enabled'];
        self::assertInstanceOf(BaseNode::class, $enabled);
        self::assertFalse($enabled->isDeprecated());
    }

    public function testWebUiDefaults(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        self::assertNull($config['web_ui']['enabled']);
        self::assertNull($config['web_ui']['path_prefix']);
        self::assertNull($config['web_ui']['layout_template']);
        self::assertSame([], $config['web_ui']['templates']);
        self::assertSame([Configuration::DEFAULT_FORM_THEME], $config['web_ui']['form_themes']);
        self::assertSame(['dashboard' => null, 'manage' => null, 'settings' => null], $config['security']['roles']);
        // 1.21 host hooks: off by default.
        self::assertSame([
            'charts' => 'bundle',
            'slots'  => ['figures' => null, 'charts' => null, 'details' => null, 'history' => null, 'log' => null],
            'order'  => [],
            // 1.30: log and header options, off by default (the 1.29 page).
            'log' => ['sortable' => false, 'align_numbers' => false, 'time_format' => 'Y-m-d H:i:s', 'time_title_format' => null, 'per_page' => null],
            // 1.47: header meta and status since, off by default (the 1.46 page).
            'header' => ['actions_layout' => 'toolbar', 'status' => false, 'meta' => false, 'status_since' => false, 'since_time_format' => 'H:i', 'since_date_format' => 'Y-m-d H:i', 'icons' => []],
        ], $config['web_ui']['monitor_show']);
        self::assertNull($config['web_ui']['settings']['sections_resolver']);
        self::assertFalse($config['web_ui']['strict_tenant_paths']);
        self::assertNull($config['multi_tenant']['provisioner']);
    }

    public function testMonitorShowAcceptsTheChartModesOnly(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [['web_ui' => ['monitor_show' => ['charts' => 'host', 'slots' => ['charts' => 'host/_charts.html.twig']]]]]);
        self::assertSame('host', $config['web_ui']['monitor_show']['charts']);
        self::assertSame('host/_charts.html.twig', $config['web_ui']['monitor_show']['slots']['charts']);

        $this->expectException(InvalidConfigurationException::class);
        (new Processor())->processConfiguration(new Configuration(), [['web_ui' => ['monitor_show' => ['charts' => 'mine']]]]);
    }

    public function testMonitorShowAcceptsTheRegionOrderLogAndHeaderOptions(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [['web_ui' => ['monitor_show' => [
            'order'  => ['figures', 'history', 'details'],
            'slots'  => ['history' => 'host/_history.html.twig', 'log' => 'host/_log.html.twig'],
            'log'    => ['sortable' => true, 'align_numbers' => true, 'time_format' => 'H:i', 'time_title_format' => 'Y-m-d H:i:s', 'per_page' => 50],
            'header' => ['actions_layout' => 'split', 'status' => true, 'icons' => ['edit' => 'tabler:pencil', 'resume' => 'tabler:player-play']],
        ]]]])['web_ui']['monitor_show'];

        self::assertSame(['figures', 'history', 'details'], $config['order']);
        self::assertSame('host/_log.html.twig', $config['slots']['log']);
        self::assertSame(50, $config['log']['per_page']);
        self::assertSame(['edit' => 'tabler:pencil', 'resume' => 'tabler:player-play'], $config['header']['icons']);
        // Path-like names stay valid as long as no segment is empty or "..".
        $icons = (new Processor())->processConfiguration(new Configuration(), [['web_ui' => ['monitor_show' => ['header' => ['icons' => ['edit' => 'icons/ui.v2/edit_pen-1']]]]]])['web_ui']['monitor_show']['header']['icons'];
        self::assertSame(['edit' => 'icons/ui.v2/edit_pen-1'], $icons);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidMonitorShow(): iterable
    {
        yield 'repeated region' => [['order' => ['log', 'log']]];
        yield 'unknown region' => [['order' => ['sidebar']]];
        yield 'unknown action' => [['header' => ['icons' => ['share' => 'tabler:share']]]];
        yield 'unsafe icon' => [['header' => ['icons' => ['edit' => '"><script>']]]];
        yield 'icon with a .. segment' => [['header' => ['icons' => ['edit' => 'icons/../secret']]]];
        yield 'icon with doubled separators' => [['header' => ['icons' => ['edit' => 'tabler::pencil']]]];
        yield 'icon ending with a separator' => [['header' => ['icons' => ['edit' => 'tabler:']]]];
        yield 'icon over 100 characters' => [['header' => ['icons' => ['edit' => str_repeat('a', 101)]]]];
        yield 'unknown layout' => [['header' => ['actions_layout' => 'grid']]];
        yield 'empty time format' => [['log' => ['time_format' => '']]];
        yield 'per page too small' => [['log' => ['per_page' => 1]]];
        yield 'empty since time format (1.47)' => [['header' => ['since_time_format' => '']]];
        yield 'empty since date format (1.47)' => [['header' => ['since_date_format' => '']]];
        yield 'meta not a boolean (1.47)' => [['header' => ['meta' => 'yes']]];
    }

    /**
     * @param array<string, mixed> $monitorShow
     */
    #[DataProvider('invalidMonitorShow')]
    public function testMonitorShowRefusesInvalidOptions(array $monitorShow): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new Processor())->processConfiguration(new Configuration(), [['web_ui' => ['monitor_show' => $monitorShow]]]);
    }

    public function testDeniedTenantStatusDefaultsTo403AndAccepts404Only(): void
    {
        self::assertSame(403, (new Processor())->processConfiguration(new Configuration(), [])['security']['denied_tenant_status']);
        self::assertSame(404, (new Processor())->processConfiguration(new Configuration(), [['security' => ['denied_tenant_status' => 404]]])['security']['denied_tenant_status']);

        $this->expectException(InvalidConfigurationException::class);
        (new Processor())->processConfiguration(new Configuration(), [['security' => ['denied_tenant_status' => 401]]]);
    }

    public function testWebUiAcceptsPageOverridesAndRoles(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'web_ui'   => ['layout_template' => 'layouts/admin.html.twig', 'templates' => ['dashboard' => 'uptime/dashboard.html.twig'], 'form_themes' => []],
            'security' => ['roles' => ['manage' => ['ROLE_OPS']]],
        ]]);

        self::assertSame('layouts/admin.html.twig', $config['web_ui']['layout_template']);
        self::assertSame(['dashboard' => 'uptime/dashboard.html.twig'], $config['web_ui']['templates']);
        self::assertSame([], $config['web_ui']['form_themes']);
        self::assertSame(['ROLE_OPS'], $config['security']['roles']['manage']);
    }

    public function testTheServersOverviewDefaultsAndOptions(): void
    {
        $default = (new Processor())->processConfiguration(new Configuration(), [[]])['web_ui']['servers'];
        self::assertSame(['enabled' => true, 'path' => null, 'route_name' => 'nowo_uptime_servers', 'tenant_resolver' => null, 'per_page' => null], $default);

        $set = (new Processor())->processConfiguration(new Configuration(), [['web_ui' => ['servers' => ['enabled' => false, 'path' => '/dashboard/uptime/servers', 'route_name' => 'app.servers', 'tenant_resolver' => 'app.tenants', 'per_page' => 25], 'templates' => ['servers' => 'uptime/servers.html.twig']]]])['web_ui'];
        self::assertSame(['enabled' => false, 'path' => '/dashboard/uptime/servers', 'route_name' => 'app.servers', 'tenant_resolver' => 'app.tenants', 'per_page' => 25], $set['servers']);
        self::assertSame(['servers' => 'uptime/servers.html.twig'], $set['templates']);
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function invalidServersOptions(): iterable
    {
        yield 'path without a slash' => ['path', 'servers'];
        yield 'path with a placeholder' => ['path', '/projects/{tenantSlug}/servers'];
        yield 'path with a space' => ['path', '/a b'];
        yield 'route name with a dash' => ['route_name', 'a-b'];
        yield 'empty route name' => ['route_name', ''];
        yield 'per page too small' => ['per_page', 4];
        yield 'per page too large' => ['per_page', 201];
    }

    #[DataProvider('invalidServersOptions')]
    public function testTheServersOverviewRefusesBadOptions(string $key, mixed $value): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new Processor())->processConfiguration(new Configuration(), [['web_ui' => ['servers' => [$key => $value]]]]);
    }

    public function testWebUiRejectsUnknownPages(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Unknown nowo_uptime_monitor.web_ui.templates page(s) "nope"');

        (new Processor())->processConfiguration(new Configuration(), [['web_ui' => ['templates' => ['nope' => 'x.html.twig']]]]);
    }

    public function testRolesMustBeAListOfRoleNames(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new Processor())->processConfiguration(new Configuration(), [['security' => ['roles' => ['dashboard' => 'ROLE_ADMIN']]]]);
    }

    /**
     * @return iterable<string, array{0: list<string>}>
     */
    public static function uiContractDeprecatedKeyProvider(): iterable
    {
        yield 'templates.layout' => [['templates', 'layout']];
        yield 'ui.framework' => [['ui', 'framework']];
        yield 'ui.tabler.skip_cdn' => [['ui', 'tabler', 'skip_cdn']];
        yield 'ui.bootstrap.css_url' => [['ui', 'bootstrap', 'css_url']];
        yield 'ui.tailwind.cdn_script' => [['ui', 'tailwind', 'cdn_script']];
        yield 'dashboard.enabled' => [['dashboard', 'enabled']];
        yield 'dashboard.path' => [['dashboard', 'path']];
        yield 'dashboard.tenant_paths' => [['dashboard', 'tenant_paths']];
        yield 'security.dashboard_roles' => [['security', 'dashboard_roles']];
        yield 'security.manage_roles' => [['security', 'manage_roles']];
        yield 'security.settings_roles' => [['security', 'settings_roles']];
    }

    /**
     * REQ-UI-003 configuration vocabulary: the 1.x names stay for one minor version, deprecated.
     *
     * @param list<string> $path
     */
    #[DataProvider('uiContractDeprecatedKeyProvider')]
    public function testUiContractReplacedKeysAreDeprecated(array $path): void
    {
        $node = (new Configuration())->getConfigTreeBuilder()->buildTree();
        foreach ($path as $segment) {
            self::assertInstanceOf(ArrayNode::class, $node);
            $node = $node->getChildren()[$segment];
        }

        self::assertInstanceOf(BaseNode::class, $node);
        self::assertTrue($node->isDeprecated());
        self::assertSame('1.11', $node->getDeprecation($node->getName(), 'nowo_uptime_monitor')['version']);
    }

    public function testRoleListsRejectEmptyOrNonStringRoles(): void
    {
        foreach ([['ROLE_A', ''], ['ROLE_A', 3]] as $roles) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [['security' => ['roles' => ['manage' => $roles]]]]);
                self::fail('Expected an invalid role list.');
            } catch (InvalidConfigurationException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
