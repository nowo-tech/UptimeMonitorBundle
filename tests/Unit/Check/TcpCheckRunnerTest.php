<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Check;

use Nowo\UptimeMonitorBundle\Check\CheckLimits;
use Nowo\UptimeMonitorBundle\Check\Network\SocketConnection;
use Nowo\UptimeMonitorBundle\Check\TcpCheckRunner;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Event\CheckConnectionEvent;
use Nowo\UptimeMonitorBundle\Tests\Support\FakeSocketConnector;
use Nowo\UptimeMonitorBundle\Tests\Support\OfflineDns;
use Nowo\UptimeMonitorBundle\Tests\Support\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\EventDispatcher\EventDispatcher;

#[CoversClass(TcpCheckRunner::class)]
#[CoversClass(CheckConnectionEvent::class)]
final class TcpCheckRunnerTest extends TestCase
{
    /**
     * @param array<string, mixed> $config
     */
    private function monitor(array $config, MonitorType $type = MonitorType::Tcp): Monitor
    {
        $monitor = new Monitor(new Tenant('main', 'Main'), 'TCP', $type, 'db.example:5432');
        $monitor->setConfig($config);

        return $monitor;
    }

    public function testSupportsOnlyTcp(): void
    {
        $runner = new TcpCheckRunner();

        self::assertTrue($runner->supports($this->monitor([])));
        self::assertFalse($runner->supports($this->monitor([], MonitorType::Http)));
    }

    public function testUpConnectsToTheResolvedAddressWithDefaults(): void
    {
        $connector = new FakeSocketConnector(new SocketConnection(true));
        $runner    = new TcpCheckRunner(OfflineDns::guard(['db.example:5432' => ['93.184.216.5']]), true, $connector);

        $result = $runner->run($this->monitor([]));

        self::assertSame(CheckStatus::Up, $result->status);
        self::assertSame('tcp://93.184.216.5:443', $connector->calls[0]['remote']);
        self::assertSame(10.0, $connector->calls[0]['timeout']);
    }

    public function testIpv6AddressIsBracketed(): void
    {
        $connector = new FakeSocketConnector(new SocketConnection(true));
        $runner    = new TcpCheckRunner(OfflineDns::guard([], ['db.example' => ['2606:4700::5']]), true, $connector);

        $runner->run($this->monitor(['host' => 'db.example', 'port' => 5432, 'timeout' => 2]));

        self::assertSame('tcp://[2606:4700::5]:5432', $connector->calls[0]['remote']);
        self::assertSame(2.0, $connector->calls[0]['timeout']);
    }

    public function testDownReportsTheConnectionError(): void
    {
        $runner = new TcpCheckRunner(OfflineDns::guard(), false, new FakeSocketConnector(new SocketConnection(false, 111, 'Connection refused')));

        $result = $runner->run($this->monitor(['host' => '127.0.0.1', 'port' => 1]));

        self::assertSame(CheckStatus::Down, $result->status);
        self::assertSame('Connection refused', $result->message);
    }

    public function testDownWithoutErrorMessageReportsErrno(): void
    {
        $runner = new TcpCheckRunner(OfflineDns::guard(), false, new FakeSocketConnector(new SocketConnection(false, 110)));

        self::assertSame('TCP connection failed (errno 110)', $runner->run($this->monitor(['host' => '127.0.0.1']))->message);
    }

    public function testPrivateTargetsAreBlocked(): void
    {
        $connector = new FakeSocketConnector(new SocketConnection(true));
        $runner    = new TcpCheckRunner(OfflineDns::guard(), true, $connector);

        foreach (['127.0.0.1', '[::ffff:127.0.0.1]', 'localhost'] as $host) {
            $result = $runner->run($this->monitor(['host' => $host, 'port' => 6379]));
            self::assertSame(CheckStatus::Down, $result->status);
            self::assertStringContainsString('private or local', (string) $result->message);
        }

        self::assertSame([], $connector->calls);
    }

    public function testUnresolvableHostIsDown(): void
    {
        $runner = new TcpCheckRunner(OfflineDns::guard(), true, new FakeSocketConnector(new SocketConnection(true)));

        $result = $runner->run($this->monitor(['host' => 'does-not-exist.invalid']));

        self::assertSame(CheckStatus::Down, $result->status);
        self::assertSame('Could not resolve host does-not-exist.invalid', $result->message);
    }

    public function testPrivateTargetsAreAllowedWhenBlockingIsDisabled(): void
    {
        $connector = new FakeSocketConnector(new SocketConnection(true));
        $runner    = new TcpCheckRunner(OfflineDns::guard(), false, $connector);

        self::assertSame(CheckStatus::Up, $runner->run($this->monitor(['host' => 'localhost', 'port' => 6379]))->status);
        self::assertSame('tcp://localhost:6379', $connector->calls[0]['remote']);
    }

    public function testTimeoutIsClampedToTheGlobalMaximum(): void
    {
        $connector = new FakeSocketConnector(new SocketConnection(false, 111, 'refused'));
        $runner    = new TcpCheckRunner(OfflineDns::guard(), false, $connector, new CheckLimits(15.0));

        $runner->run($this->monitor(['host' => '127.0.0.1', 'port' => 1, 'timeout' => 86400]));
        $runner->run($this->monitor(['host' => '127.0.0.1', 'port' => 1, 'timeout' => 0.1]));

        self::assertSame(15.0, $connector->calls[0]['timeout']);
        self::assertSame(1.0, $connector->calls[1]['timeout']);
    }

    public function testEveryConnectionAttemptDispatchesAConnectionEvent(): void
    {
        /** @var list<CheckConnectionEvent> $events */
        $events     = [];
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(CheckConnectionEvent::class, static function (CheckConnectionEvent $event) use (&$events): void {
            $events[] = $event;
        });
        $up   = new TcpCheckRunner(OfflineDns::guard(['db.example' => ['93.184.216.5']]), true, new FakeSocketConnector(new SocketConnection(true)), new CheckLimits(), $dispatcher);
        $down = new TcpCheckRunner(OfflineDns::guard(), false, new FakeSocketConnector(new SocketConnection(false, 111, 'Connection refused')), new CheckLimits(), $dispatcher);

        $up->run($this->monitor(['host' => 'db.example', 'port' => 5432]));
        $down->run($this->monitor(['host' => '127.0.0.1', 'port' => 1]));

        self::assertCount(2, $events);
        self::assertSame([MonitorType::Tcp, 'main', null, 'db.example', 5432, true], [$events[0]->type, $events[0]->tenantSlug, $events[0]->monitorId, $events[0]->host, $events[0]->port, $events[0]->connected]);
        self::assertSame(['127.0.0.1', 1, false], [$events[1]->host, $events[1]->port, $events[1]->connected]);
        self::assertGreaterThanOrEqual(0, $events[1]->latencyMs);
    }

    public function testARefusedTargetDispatchesNothing(): void
    {
        $dispatched = 0;
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(CheckConnectionEvent::class, static function () use (&$dispatched): void {
            ++$dispatched;
        });
        $connector = new FakeSocketConnector(new SocketConnection(true));
        $runner    = new TcpCheckRunner(OfflineDns::guard(['db.example' => ['10.0.0.5']]), true, $connector, new CheckLimits(), $dispatcher);

        self::assertSame(CheckStatus::Down, $runner->run($this->monitor(['host' => 'db.example']))->status);
        self::assertSame(CheckStatus::Down, $runner->run($this->monitor(['host' => 'unknown.example']))->status);
        self::assertSame([], $connector->calls);
        self::assertSame(0, $dispatched);
    }

    public function testAThrowingListenerIsLoggedAndNeverChangesTheResult(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(CheckConnectionEvent::class, static function (): never {
            throw new RuntimeException('listener down for tcp://secret-host:5432');
        });
        $logger = new RecordingLogger();
        $up     = new TcpCheckRunner(OfflineDns::guard(), false, new FakeSocketConnector(new SocketConnection(true)), new CheckLimits(), $dispatcher, $logger);
        $down   = new TcpCheckRunner(OfflineDns::guard(), false, new FakeSocketConnector(new SocketConnection(false, 111, 'Connection refused')), new CheckLimits(), $dispatcher);

        self::assertSame(CheckStatus::Up, $up->run($this->monitor(['host' => '127.0.0.1', 'port' => 1]))->status);
        self::assertSame('Connection refused', $down->run($this->monitor(['host' => '127.0.0.1', 'port' => 1]))->message, 'without a logger too');

        self::assertCount(1, $logger->records);
        self::assertSame('warning', $logger->records[0]['level']);
        self::assertSame(['exception_class' => RuntimeException::class, 'monitor_id' => null, 'type' => 'tcp'], $logger->records[0]['context']);
        self::assertStringNotContainsString('secret-host', $logger->records[0]['message']);
    }

    public function testAnAnonymousListenerExceptionIsLoggedWithoutTheDefiningPath(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(CheckConnectionEvent::class, static function (): never {
            throw new class('down') extends RuntimeException {
            };
        });
        $logger = new RecordingLogger();
        $runner = new TcpCheckRunner(OfflineDns::guard(), false, new FakeSocketConnector(new SocketConnection(true)), new CheckLimits(), $dispatcher, $logger);

        self::assertSame(CheckStatus::Up, $runner->run($this->monitor(['host' => '127.0.0.1', 'port' => 1]))->status);

        self::assertSame('RuntimeException@anonymous', $logger->records[0]['context']['exception_class']);
    }
}
