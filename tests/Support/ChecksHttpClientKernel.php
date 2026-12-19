<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Support;

use Doctrine\Bundle\DoctrineBundle\DependencyInjection\Configuration as DoctrineConfiguration;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Nowo\FormKitBundle\NowoFormKitBundle;
use Nowo\UiKitBundle\NowoUiKitBundle;
use Nowo\UptimeMonitorBundle\Event\CheckConnectionEvent;
use Nowo\UptimeMonitorBundle\UptimeMonitorBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Definition\ArrayNode;
use Symfony\Component\Config\Definition\BaseNode;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpKernel\Kernel;
use Twig\Extra\TwigExtraBundle\TwigExtraBundle;

use function dirname;
use function md5;
use function serialize;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function sys_get_temp_dir;

use const PHP_VERSION_ID;

/**
 * Kernel of the `checks.http_client` and {@see CheckConnectionEvent} tests (1.46): `test.checks_client` is a
 * MockHttpClient answering through `test.checks_recorder` with loose defaults (redirects, no TLS verification, a long
 * timeout), and `test.connection_events` records every connection event.
 */
final class ChecksHttpClientKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $checks `nowo_uptime_monitor.checks` of this host
     */
    public function __construct(private readonly array $checks)
    {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new DoctrineBundle();
        yield new TwigBundle();
        yield new TwigExtraBundle();
        yield new SecurityBundle();
        yield new NowoUiKitBundle();
        yield new NowoFormKitBundle();
        yield new UptimeMonitorBundle();
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__, 2);
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/nowo-uptime-monitor-checks-http-client/' . md5(serialize($this->checks)) . '/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/nowo-uptime-monitor-checks-http-client/log';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret'               => 'checks-http-client-test',
            'test'                 => true,
            'http_method_override' => false,
            'php_errors'           => ['log' => true],
            'session'              => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            'property_info'        => ['with_constructor_extractor' => true],
            'validation'           => true,
        ]);
        $container->services()->set('logger', NullLogger::class);
        $container->extension('doctrine', [
            'dbal' => ['url' => 'sqlite:///:memory:'],
            'orm'  => ['auto_mapping' => true] + $this->nativeLazyObjects(),
        ]);
        $container->extension('security', ['firewalls' => ['main' => ['security' => false]]]);
        $services = $container->services();
        $services->set('test.checks_recorder', RequestRecorder::class)->public();
        $services->set('test.checks_client', MockHttpClient::class)
            ->args([service('test.checks_recorder')])
            ->call('withOptions', [['max_redirects' => 50, 'verify_peer' => false, 'verify_host' => false, 'timeout' => 600.0]], true);
        $services->set('test.connection_events', ConnectionEventRecorder::class)
            ->tag('kernel.event_listener', ['event' => CheckConnectionEvent::class, 'method' => '__invoke'])
            ->public();
        $container->extension('nowo_uptime_monitor', [
            'security' => ['allow_unauthenticated' => true],
            'checks'   => $this->checks,
        ]);
    }

    /**
     * Same as {@see HostRoutingKernel}: ORM 3 on PHP 8.4+ needs native lazy objects where DoctrineBundle does not
     * deprecate the option.
     *
     * @return array<string, bool>
     */
    private function nativeLazyObjects(): array
    {
        if (PHP_VERSION_ID < 80400) {
            return [];
        }

        $root = (new DoctrineConfiguration(false))->getConfigTreeBuilder()->buildTree();
        $orm  = $root instanceof ArrayNode ? ($root->getChildren()['orm'] ?? null) : null;
        $node = $orm instanceof ArrayNode ? ($orm->getChildren()['enable_native_lazy_objects'] ?? null) : null;

        return $node instanceof BaseNode && !$node->isDeprecated() ? ['enable_native_lazy_objects' => true] : [];
    }
}
