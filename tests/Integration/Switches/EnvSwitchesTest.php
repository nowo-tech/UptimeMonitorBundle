<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Integration\Switches;

use Nowo\UptimeMonitorBundle\Check\DnsCheckRunner;
use Nowo\UptimeMonitorBundle\Check\HttpCheckRunner;
use Nowo\UptimeMonitorBundle\Check\PingCheckRunner;
use Nowo\UptimeMonitorBundle\Check\SslCheckRunner;
use Nowo\UptimeMonitorBundle\Check\TcpCheckRunner;
use Nowo\UptimeMonitorBundle\Security\AllowAllUptimeMonitorAccessChecker;
use Nowo\UptimeMonitorBundle\Security\ConfigurableUptimeMonitorAccessChecker;
use Nowo\UptimeMonitorBundle\Security\UptimeMonitorAccessCheckerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\EnvNotFoundException;
use Symfony\Component\Filesystem\Filesystem;

use function assert;

/**
 * Options written as `%env(...)%` on a real kernel (compiled and dumped, debug off): the value counts at run time, or the
 * build says that the option takes a literal.
 */
final class EnvSwitchesTest extends TestCase
{
    private const SWITCH = '%env(bool:NOWO_TEST_SWITCH)%';

    protected function setUp(): void
    {
        (new Filesystem())->remove(SwitchesKernel::root());
    }

    protected function tearDown(): void
    {
        self::setVariable(null);
        (new Filesystem())->remove(SwitchesKernel::root());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string|null, string}>
     */
    public static function refusals(): iterable
    {
        yield 'variable' => [['security' => ['allow_unauthenticated' => self::SWITCH]], null, 'test'];
        yield 'variable and access_checker' => [['security' => ['allow_unauthenticated' => self::SWITCH, 'access_checker' => 'app.checker']], null, 'test'];
        yield 'variable left by when@<env>' => [[], 'literal_overrides_variable', 'other'];
        yield 'variable set by when@<env>' => [[], 'variable_overrides_literal', 'variable'];
        yield 'parameter that holds a variable' => [[], 'parameter_variable', 'test'];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('refusals')]
    public function testAllowUnauthenticatedRefusesAVariable(array $config, ?string $file, string $environment): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"nowo_uptime_monitor.security.allow_unauthenticated" must be a literal true or false');
        $this->container($config, $file, $environment);
    }

    /**
     * @return iterable<string, array{string, string, class-string}>
     */
    public static function literals(): iterable
    {
        yield 'true replaces the variable' => ['literal_overrides_variable', 'on', AllowAllUptimeMonitorAccessChecker::class];
        yield 'false replaces the variable' => ['literal_overrides_variable', 'off', ConfigurableUptimeMonitorAccessChecker::class];
        yield 'other environment' => ['variable_overrides_literal', 'other', ConfigurableUptimeMonitorAccessChecker::class];
        yield 'parameter that holds false' => ['parameter_literal', 'test', ConfigurableUptimeMonitorAccessChecker::class];
        yield 'parameter that holds true' => ['parameter_literal', 'on', AllowAllUptimeMonitorAccessChecker::class];
    }

    /**
     * @param class-string $checker
     */
    #[DataProvider('literals')]
    public function testALiteralChoosesTheAccessChecker(string $file, string $environment, string $checker): void
    {
        self::assertInstanceOf($checker, $this->container([], $file, $environment)->get(UptimeMonitorAccessCheckerInterface::class));
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function runners(): iterable
    {
        yield 'http' => [HttpCheckRunner::class];
        yield 'tcp' => [TcpCheckRunner::class];
        yield 'ssl' => [SslCheckRunner::class];
        yield 'ping' => [PingCheckRunner::class];
        yield 'dns' => [DnsCheckRunner::class];
    }

    /**
     * @param class-string $runner
     */
    #[DataProvider('runners')]
    public function testBlockPrivateUrlsIsOffOnlyWhenTheVariableSaysSo(string $runner): void
    {
        foreach (['1' => true, 'true' => true, '' => true, ' ' => true, 'flase' => true, '0' => false, 'false' => false, 'Off' => false, 'no' => false] as $text => $expected) {
            self::setVariable((string) $text);
            self::assertSame($expected, $this->property(['checks' => ['block_private_urls' => self::SWITCH]], $runner, 'blockPrivateUrls'), '"' . $text . '"');
        }
        self::setVariable(null);
        $this->expectException(EnvNotFoundException::class);
        $this->property(['checks' => ['block_private_urls' => self::SWITCH]], $runner, 'blockPrivateUrls');
    }

    public function testBlockPrivateUrlsWithADefaultValue(): void
    {
        $config = ['checks' => ['block_private_urls' => '%env(bool:default::NOWO_TEST_SWITCH)%']];
        self::setVariable(null);
        self::assertTrue($this->property($config, HttpCheckRunner::class, 'blockPrivateUrls'), 'not defined');
        self::setVariable('off');
        self::assertFalse($this->property($config, HttpCheckRunner::class, 'blockPrivateUrls'));
    }

    public function testBlockPrivateUrlsWithANegatedVariable(): void
    {
        $config = ['checks' => ['block_private_urls' => '%env(not:NOWO_TEST_SWITCH)%']];
        self::setVariable('flase');
        self::assertTrue($this->property($config, HttpCheckRunner::class, 'blockPrivateUrls'));
        self::setVariable('1');
        self::assertFalse($this->property($config, HttpCheckRunner::class, 'blockPrivateUrls'));
    }

    public function testBlockPrivateUrlsAsALiteral(): void
    {
        self::assertFalse($this->property(['checks' => ['block_private_urls' => false]], HttpCheckRunner::class, 'blockPrivateUrls'));
    }

    /**
     * @param array<string, mixed> $config
     * @param class-string $service
     */
    private function property(array $config, string $service, string $property): mixed
    {
        return (new ReflectionProperty($service, $property))->getValue($this->container($config)->get($service));
    }

    /**
     * Services of a fresh kernel. The container is built once per test, then read from its dump.
     *
     * @param array<string, mixed> $config
     */
    private function container(array $config, ?string $file = null, string $environment = 'test'): ContainerInterface
    {
        $kernel = new SwitchesKernel($config, $file, $environment);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        assert($container instanceof ContainerInterface);

        return $container;
    }

    private static function setVariable(?string $value): void
    {
        $_ENV['NOWO_TEST_SWITCH'] = $value; // @phpstan-ignore frankenphp.worker.noEnvMutation
    }
}
