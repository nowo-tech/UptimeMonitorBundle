<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Integration\Check;

use Nowo\UptimeMonitorBundle\Check\HttpCheckRunner;
use Nowo\UptimeMonitorBundle\Check\SslCheckRunner;
use Nowo\UptimeMonitorBundle\Check\TcpCheckRunner;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Tests\Support\ChecksHttpClientKernel;
use Nowo\UptimeMonitorBundle\Tests\Support\ConnectionEventRecorder;
use Nowo\UptimeMonitorBundle\Tests\Support\RequestRecorder;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * 1.46 through a real kernel: `checks.http_client` is the client of HTTP checks, the SSRF guard and the per-request
 * safety options still apply over its loose defaults, and TCP / SSL checks dispatch `CheckConnectionEvent`.
 */
#[CoversNothing]
#[IgnoreDeprecations]
final class ChecksHttpClientKernelTest extends TestCase
{
    private ?ChecksHttpClientKernel $kernel = null;

    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
    }

    /**
     * @param array<string, mixed> $checks
     */
    private function container(array $checks): ContainerInterface
    {
        $this->kernel = new ChecksHttpClientKernel($checks);
        $this->kernel->boot();
        $container = $this->kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);

        return $container;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function monitor(MonitorType $type, string $target, array $config = []): Monitor
    {
        $monitor = new Monitor(new Tenant('main', 'Main'), 'Probe', $type, $target);
        $monitor->setConfig($config);

        return $monitor;
    }

    public function testHttpChecksUseTheHostClientWithTheBundleSafetyOptions(): void
    {
        $container = $this->container(['http_client' => 'test.checks_client', 'max_timeout_seconds' => 20.0, 'max_redirects' => 3]);
        $runner    = $container->get(HttpCheckRunner::class);
        self::assertInstanceOf(HttpCheckRunner::class, $runner);
        $recorder = $container->get('test.checks_recorder');
        self::assertInstanceOf(RequestRecorder::class, $recorder);

        $result = $runner->run($this->monitor(MonitorType::Https, 'https://93.184.216.34/', ['timeout' => 9999, 'max_redirects' => 99]));

        self::assertSame(CheckStatus::Up, $result->status);
        self::assertCount(1, $recorder->calls);
        $options = $recorder->calls[0]['options'];
        self::assertSame('https://93.184.216.34/', $recorder->calls[0]['url']);
        self::assertSame(20.0, $options['timeout'], 'the bundle cap, not the client default');
        self::assertSame(22.0, $options['max_duration']);
        // The SSRF guard follows the redirects itself (re-validating each hop) up to the cap: never more than 3.
        self::assertIsInt($options['max_redirects']);
        self::assertLessThanOrEqual(3, $options['max_redirects']);
        self::assertTrue($options['verify_peer']);
        self::assertTrue($options['verify_host']);
    }

    public function testTheSsrfGuardStillWrapsTheHostClient(): void
    {
        $container = $this->container(['http_client' => '@test.checks_client']);
        $runner    = $container->get(HttpCheckRunner::class);
        self::assertInstanceOf(HttpCheckRunner::class, $runner);
        $recorder = $container->get('test.checks_recorder');
        self::assertInstanceOf(RequestRecorder::class, $recorder);

        $result = $runner->run($this->monitor(MonitorType::Http, 'http://169.254.169.254/latest/meta-data/'));

        self::assertSame(CheckStatus::Down, $result->status);
        self::assertSame([], $recorder->calls, 'a blocked target never reaches the host client');
    }

    public function testARedirectToAPrivateAddressIsRefusedByTheSsrfGuard(): void
    {
        $container = $this->container(['http_client' => 'test.checks_client']);
        $runner    = $container->get(HttpCheckRunner::class);
        self::assertInstanceOf(HttpCheckRunner::class, $runner);
        $recorder = $container->get('test.checks_recorder');
        self::assertInstanceOf(RequestRecorder::class, $recorder);

        $result = $runner->run($this->monitor(MonitorType::Http, 'http://93.184.216.34/redirect-to-metadata', ['max_redirects' => 3]));

        self::assertSame(CheckStatus::Down, $result->status);
        self::assertSame(['http://93.184.216.34/redirect-to-metadata'], array_column($recorder->calls, 'url'), 'the private hop is never requested');
    }

    public function testTcpAndSslChecksDispatchAConnectionEvent(): void
    {
        // Private targets allowed so the attempts stay on the loopback (port 1 refuses at once, no network).
        $container = $this->container(['block_private_urls' => false]);
        $events    = $container->get('test.connection_events');
        self::assertInstanceOf(ConnectionEventRecorder::class, $events);
        $tcp = $container->get(TcpCheckRunner::class);
        $ssl = $container->get(SslCheckRunner::class);
        self::assertInstanceOf(TcpCheckRunner::class, $tcp);
        self::assertInstanceOf(SslCheckRunner::class, $ssl);

        self::assertSame(CheckStatus::Down, $tcp->run($this->monitor(MonitorType::Tcp, '127.0.0.1', ['port' => 1, 'timeout' => 1]))->status);
        self::assertSame(CheckStatus::Down, $ssl->run($this->monitor(MonitorType::Ssl, '127.0.0.1', ['port' => 1, 'timeout' => 1]))->status);

        self::assertCount(2, $events->events);
        self::assertSame([MonitorType::Tcp, MonitorType::Ssl], [$events->events[0]->type, $events->events[1]->type]);
        foreach ($events->events as $event) {
            self::assertSame('main', $event->tenantSlug);
            self::assertNull($event->monitorId);
            self::assertSame('127.0.0.1', $event->host);
            self::assertSame(1, $event->port);
            self::assertFalse($event->connected);
            self::assertGreaterThanOrEqual(0, $event->latencyMs);
        }
    }
}
