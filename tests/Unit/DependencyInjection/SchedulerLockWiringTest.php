<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\DependencyInjection;

use Nowo\UptimeMonitorBundle\DependencyInjection\Configuration;
use Nowo\UptimeMonitorBundle\DependencyInjection\UptimeMonitorExtension;
use Nowo\UptimeMonitorBundle\Schedule\UptimeMonitorScheduleProvider;
use Nowo\UptimeMonitorBundle\Service\DueChecksRunner;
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
 * 1.45 (Beacon spec 298 FR-008): the `scheduler.lock` option and its wiring.
 */
#[CoversClass(Configuration::class)]
#[CoversClass(UptimeMonitorExtension::class)]
final class SchedulerLockWiringTest extends TestCase
{
    public function testTheLockIsOffByDefault(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        self::assertNull($config['scheduler']['lock']);

        $container = $this->loaded([[]]);
        foreach ([UptimeMonitorScheduleProvider::class, DueChecksRunner::class] as $id) {
            self::assertNull($container->getDefinition($id)->getArgument('$lockFactory'), $id);
        }
    }

    /**
     * @return iterable<string, array{mixed, string|null}>
     */
    public static function lockValues(): iterable
    {
        yield 'true is lock.factory' => [true, 'lock.factory'];
        yield 'a service id' => ['app.lock.redis', 'app.lock.redis'];
        yield 'false is off' => [false, null];
        yield 'null is off' => [null, null];
    }

    #[DataProvider('lockValues')]
    public function testTheLockFactoryIsWiredIntoTheScheduleAndTheRunner(mixed $value, ?string $expected): void
    {
        $container = $this->loaded([['scheduler' => ['lock' => $value]]]);

        foreach ([UptimeMonitorScheduleProvider::class, DueChecksRunner::class] as $id) {
            $argument = $container->getDefinition($id)->getArgument('$lockFactory');
            if ($expected === null) {
                self::assertNull($argument, $id);
            } else {
                self::assertInstanceOf(Reference::class, $argument, $id);
                self::assertSame($expected, (string) $argument);
            }
        }
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidLockValues(): iterable
    {
        yield 'empty string' => [''];
        yield 'integer' => [3];
        yield 'array' => [['lock.factory']];
    }

    #[DataProvider('invalidLockValues')]
    public function testAnInvalidLockValueIsRejected(mixed $value): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new Processor())->processConfiguration(new Configuration(), [['scheduler' => ['lock' => $value]]]);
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
