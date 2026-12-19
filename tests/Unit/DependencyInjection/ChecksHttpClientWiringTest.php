<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\DependencyInjection;

use Nowo\UptimeMonitorBundle\Check\HttpCheckRunner;
use Nowo\UptimeMonitorBundle\DependencyInjection\Configuration;
use Nowo\UptimeMonitorBundle\DependencyInjection\UptimeMonitorExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;

/**
 * 1.46 (Beacon spec 223 E): the `checks.http_client` option and its wiring.
 */
#[CoversClass(Configuration::class)]
#[CoversClass(UptimeMonitorExtension::class)]
final class ChecksHttpClientWiringTest extends TestCase
{
    public function testTheDefaultKeepsTheAutowiredClient(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), []);
        self::assertNull($config['checks']['http_client']);

        $arguments = $this->loaded([[]])->getDefinition(HttpCheckRunner::class)->getArguments();
        self::assertArrayNotHasKey('$httpClient', $arguments, 'left to autowiring, as before 1.46');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function serviceIds(): iterable
    {
        yield 'plain id' => ['app.uptime_http_client'];
        yield 'with @' => ['@app.uptime_http_client'];
    }

    #[DataProvider('serviceIds')]
    public function testAServiceIdIsTheClientOfHttpChecks(string $value): void
    {
        $argument = $this->loaded([['checks' => ['http_client' => $value]]])->getDefinition(HttpCheckRunner::class)->getArgument('$httpClient');

        self::assertInstanceOf(Reference::class, $argument);
        self::assertSame('app.uptime_http_client', (string) $argument);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidValues(): iterable
    {
        yield 'empty string' => [''];
        yield 'only @' => ['@'];
        yield 'blank' => ['  '];
        yield 'integer' => [3];
    }

    #[DataProvider('invalidValues')]
    public function testAnInvalidValueIsRejected(mixed $value): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('checks.http_client must be null or a service id.');

        (new Processor())->processConfiguration(new Configuration(), [['checks' => ['http_client' => $value]]]);
    }

    /**
     * @param list<array<string, mixed>> $configs
     */
    private function loaded(array $configs): ContainerBuilder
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
        $container->setParameter('kernel.bundles', ['SecurityBundle' => SecurityBundle::class]);
        (new UptimeMonitorExtension())->load($configs, $container);

        return $container;
    }
}
