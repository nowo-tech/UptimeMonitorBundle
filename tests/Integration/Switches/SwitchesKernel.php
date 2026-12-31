<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Integration\Switches;

use Composer\InstalledVersions;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Nowo\FormKitBundle\NowoFormKitBundle;
use Nowo\UiKitBundle\NowoUiKitBundle;
use Nowo\UptimeMonitorBundle\UptimeMonitorBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Twig\Extra\TwigExtraBundle\TwigExtraBundle;

use function str_starts_with;
use function sys_get_temp_dir;

use const PHP_VERSION_ID;

/**
 * Application kernel with debug off, configured by an array or by a YAML file with `when@<env>` blocks: every compiler
 * pass runs and the container is dumped, as in an application.
 */
final class SwitchesKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(private readonly array $config, private readonly ?string $file, string $environment)
    {
        parent::__construct($environment, false);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new TwigExtraBundle();
        yield new SecurityBundle();
        yield new DoctrineBundle();
        yield new NowoFormKitBundle();
        yield new NowoUiKitBundle();
        yield new UptimeMonitorBundle();
    }

    public function getProjectDir(): string
    {
        return self::root();
    }

    public function getCacheDir(): string
    {
        return self::root() . '/cache';
    }

    public function getLogDir(): string
    {
        return self::root() . '/log';
    }

    public static function root(): string
    {
        return sys_get_temp_dir() . '/nowo-uptime-monitor-switches';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret'                => 'switches-test',
            'test'                  => true,
            'http_method_override'  => false,
            'handle_all_throwables' => true,
            'router'                => ['utf8' => true],
            'session'               => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            'form'                  => ['enabled' => true],
            'csrf_protection'       => ['enabled' => true],
            'php_errors'            => ['log' => true],
            'property_info'         => ['with_constructor_extractor' => true],
        ]);
        // ORM 3 with symfony/var-exporter 8 needs native lazy objects, off by default in DoctrineBundle 2.
        $native = PHP_VERSION_ID >= 80400 && str_starts_with((string) InstalledVersions::getVersion('doctrine/doctrine-bundle'), '2.');
        $container->extension('doctrine', ['dbal' => ['url' => 'sqlite:///:memory:'], 'orm' => $native ? ['enable_native_lazy_objects' => true] : []]);
        $container->extension('nowo_ui_kit', ['css_framework' => 'bootstrap']);
        $container->extension('security', [
            'providers' => ['users' => ['memory' => null]],
            'firewalls' => ['main' => ['lazy' => true, 'provider' => 'users']],
        ]);
        $container->extension('nowo_uptime_monitor', $this->config);
        if ($this->file !== null) {
            $container->import(__DIR__ . '/config/' . $this->file . '.yaml');
        }
        $container->services()->set('logger', NullLogger::class);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
    }
}
