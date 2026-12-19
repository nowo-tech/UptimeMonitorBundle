<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Check;

use Nowo\UptimeMonitorBundle\Check\CheckLimits;
use Nowo\UptimeMonitorBundle\Check\Network\SocketConnection;
use Nowo\UptimeMonitorBundle\Check\SslCheckRunner;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Entity\Tenant;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Enum\MonitorType;
use Nowo\UptimeMonitorBundle\Event\CheckConnectionEvent;
use Nowo\UptimeMonitorBundle\Monitor\SpkiPins;
use Nowo\UptimeMonitorBundle\Tests\Support\FakeSocketConnector;
use Nowo\UptimeMonitorBundle\Tests\Support\OfflineDns;
use Nowo\UptimeMonitorBundle\Tests\Support\RecordingLogger;
use Nowo\UptimeMonitorBundle\Tests\Support\TestCertificateChain;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcher;

use function gmdate;

#[CoversClass(SslCheckRunner::class)]
final class SslCheckRunnerTest extends TestCase
{
    /**
     * @param array<string, mixed> $config
     */
    private function monitor(array $config = [], MonitorType $type = MonitorType::Ssl): Monitor
    {
        $monitor = new Monitor(new Tenant('main', 'Main'), 'SSL', $type, 'secure.example');
        $monitor->setConfig($config);

        return $monitor;
    }

    /**
     * @param-out FakeSocketConnector $connector
     */
    private function runner(SocketConnection $connection, string $now = '2126-01-01 00:00:00', ?FakeSocketConnector &$connector = null): SslCheckRunner
    {
        $connector = new FakeSocketConnector($connection);

        return new SslCheckRunner(
            OfflineDns::guard(['secure.example' => ['93.184.216.7']], ['v6.example' => ['2606:4700::7']]),
            true,
            new MockClock($now . ' UTC'),
            $connector,
        );
    }

    public function testSupportsOnlySsl(): void
    {
        $runner = new SslCheckRunner();

        self::assertTrue($runner->supports($this->monitor()));
        self::assertFalse($runner->supports($this->monitor([], MonitorType::Tcp)));
    }

    public function testValidCertificateIsUpAndPinsTheResolvedAddress(): void
    {
        $runner = $this->runner(new SocketConnection(true, peerCertificate: FakeSocketConnector::fixtureCertificate()), connector: $connector);

        $result = $runner->run($this->monitor());

        self::assertSame(CheckStatus::Up, $result->status);
        self::assertSame(274, $result->metadata['days_left'] ?? null);
        self::assertStringStartsWith('2126-10-02T19:33:06', (string) ($result->metadata['expires_at'] ?? ''));
        self::assertSame('ssl://93.184.216.7:443', $connector->calls[0]['remote']);
        self::assertSame(10.0, $connector->calls[0]['timeout']);
        self::assertSame('secure.example', $connector->calls[0]['options']['ssl']['peer_name']);
        self::assertTrue($connector->calls[0]['options']['ssl']['verify_peer']);
    }

    public function testCertificateNearExpiryIsDegraded(): void
    {
        $runner = $this->runner(new SocketConnection(true, peerCertificate: FakeSocketConnector::fixtureCertificate()), '2126-09-25 00:00:00', $connector);

        $result = $runner->run($this->monitor(['host' => 'v6.example', 'port' => 8443, 'days_before_expiry' => 10, 'timeout' => 3]));

        self::assertSame(CheckStatus::Degraded, $result->status);
        self::assertSame('Certificate expires in 7 day(s)', $result->message);
        self::assertSame('ssl://[2606:4700::7]:8443', $connector->calls[0]['remote']);
    }

    public function testExpiredCertificateIsDown(): void
    {
        $runner = $this->runner(new SocketConnection(true, peerCertificate: FakeSocketConnector::fixtureCertificate()), '2126-10-10 00:00:00');

        $result = $runner->run($this->monitor());

        self::assertSame(CheckStatus::Down, $result->status);
        self::assertSame('Certificate expired', $result->message);
    }

    public function testHandshakeFailureIsDown(): void
    {
        self::assertSame('certificate verify failed', $this->runner(new SocketConnection(false, 0, 'certificate verify failed'))->run($this->monitor())->message);
        self::assertSame('SSL handshake failed (errno 111)', $this->runner(new SocketConnection(false, 111))->run($this->monitor())->message);
    }

    public function testMissingOrUnreadableCertificateIsUnknown(): void
    {
        $missing = $this->runner(new SocketConnection(true))->run($this->monitor());
        self::assertSame(CheckStatus::Unknown, $missing->status);
        self::assertSame('Could not capture peer certificate', $missing->message);

        $garbage = $this->runner(new SocketConnection(true, peerCertificate: 'not a certificate'))->run($this->monitor());
        self::assertSame(CheckStatus::Unknown, $garbage->status);
        self::assertSame('Could not parse certificate', $garbage->message);
    }

    public function testPrivateAndUnresolvableHostsAreRejectedBeforeConnecting(): void
    {
        $runner = $this->runner(new SocketConnection(true), connector: $connector);

        $private = $runner->run($this->monitor(['host' => '[::ffff:127.0.0.1]']));
        self::assertSame(CheckStatus::Down, $private->status);
        self::assertStringContainsString('private or local', (string) $private->message);

        self::assertSame('Could not resolve host nowhere.invalid', $runner->run($this->monitor(['host' => 'nowhere.invalid']))->message);
        self::assertSame([], $connector->calls);
    }

    public function testBlockingDisabledConnectsToTheName(): void
    {
        $connector = new FakeSocketConnector(new SocketConnection(false, 0, 'refused'));
        $runner    = new SslCheckRunner(OfflineDns::guard(), false, new MockClock(), $connector);

        $runner->run($this->monitor(['host' => '127.0.0.1', 'port' => 1]));

        self::assertSame('ssl://127.0.0.1:1', $connector->calls[0]['remote']);
    }

    public function testTimeoutIsClampedToTheGlobalMaximum(): void
    {
        $connector = new FakeSocketConnector(new SocketConnection(false, 111, 'refused'));
        $runner    = new SslCheckRunner(OfflineDns::guard(), false, new MockClock(), $connector, new CheckLimits(15.0));

        $runner->run($this->monitor(['host' => '127.0.0.1', 'port' => 1, 'timeout' => 86400]));
        $runner->run($this->monitor(['host' => '127.0.0.1', 'port' => 1, 'timeout' => 0.1]));

        self::assertSame(15.0, $connector->calls[0]['timeout']);
        self::assertSame(1.0, $connector->calls[1]['timeout']);
    }

    public function testWithoutPinsTheChainIsNotRequested(): void
    {
        $runner = $this->runner(new SocketConnection(true, peerCertificate: FakeSocketConnector::fixtureCertificate()), connector: $connector);

        $result = $runner->run($this->monitor(['expected_spki_pins' => []]));

        self::assertSame(CheckStatus::Up, $result->status);
        self::assertArrayNotHasKey('capture_peer_cert_chain', $connector->calls[0]['options']['ssl']);
        self::assertArrayNotHasKey('spki_pin_matched', $result->metadata ?? []);
    }

    public function testAPinOfAnyCertificateOfTheServedChainMatches(): void
    {
        $chain = TestCertificateChain::generate();
        foreach ([$chain->leaf, $chain->intermediate, $chain->root] as $pinned) {
            $runner = $this->runner(
                new SocketConnection(true, peerCertificate: $chain->leaf, peerCertificateChain: $chain->served()),
                gmdate('Y-m-d H:i:s'),
                $connector,
            );

            $result = $runner->run($this->monitor(['expected_spki_pins' => ['sha256/AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=', (string) SpkiPins::fromCertificate($pinned)]]));

            self::assertSame(CheckStatus::Up, $result->status, (string) $result->message);
            self::assertTrue($result->metadata['spki_pin_matched'] ?? null);
            self::assertTrue($connector->calls[0]['options']['ssl']['capture_peer_cert_chain']);
        }
    }

    public function testNoMatchingPinIsDownWithTheServedPins(): void
    {
        $chain  = TestCertificateChain::generate();
        $other  = TestCertificateChain::generate();
        $runner = $this->runner(
            new SocketConnection(true, peerCertificate: $chain->leaf, peerCertificateChain: [$chain->leaf, $chain->intermediate]),
            gmdate('Y-m-d H:i:s'),
        );

        $result = $runner->run($this->monitor(['expected_spki_pins' => [(string) SpkiPins::fromCertificate($other->leaf), (string) SpkiPins::fromCertificate($chain->root)]]));

        self::assertSame(CheckStatus::Down, $result->status);
        self::assertSame('Served chain contains none of the expected SPKI pins', $result->message);
        self::assertSame(
            [SpkiPins::fromCertificate($chain->leaf), SpkiPins::fromCertificate($chain->intermediate)],
            $result->metadata['served_spki_pins'] ?? null,
            'the root was not sent, so its pin cannot match',
        );
        self::assertArrayHasKey('days_left', $result->metadata ?? []);
    }

    public function testWithoutACapturedChainTheLeafIsCompared(): void
    {
        $fixturePin = (string) SpkiPins::fromCertificate(FakeSocketConnector::fixtureCertificate());

        $match = $this->runner(new SocketConnection(true, peerCertificate: FakeSocketConnector::fixtureCertificate()))
            ->run($this->monitor(['expected_spki_pins' => [$fixturePin]]));
        self::assertSame(CheckStatus::Up, $match->status);

        $miss = $this->runner(new SocketConnection(true, peerCertificate: FakeSocketConnector::fixtureCertificate(), peerCertificateChain: ['garbage']))
            ->run($this->monitor(['expected_spki_pins' => ['sha256/AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=']]));
        self::assertSame(CheckStatus::Down, $miss->status);
        self::assertSame([$fixturePin], $miss->metadata['served_spki_pins'] ?? null);
    }

    public function testInvalidStoredPinsFailClosedWithoutConnecting(): void
    {
        $fixturePin = (string) SpkiPins::fromCertificate(FakeSocketConnector::fixtureCertificate());
        $runner     = $this->runner(new SocketConnection(true, peerCertificate: FakeSocketConnector::fixtureCertificate()), connector: $connector);

        // GA-L2 / GA-I4: a non-list value, a malformed entry next to a valid one, or a non-string all fail closed.
        foreach ([['not-a-pin'], [$fixturePin, 'not-a-pin'], $fixturePin, 7, [$fixturePin, 7]] as $stored) {
            $result = $runner->run($this->monitor(['expected_spki_pins' => $stored]));
            self::assertSame(CheckStatus::Down, $result->status);
            self::assertSame('Invalid expected_spki_pins (expected a list of 1 to 20 sha256/<base64> pins)', $result->message);
        }
        self::assertSame([], $connector->calls, 'nothing is contacted');

        self::assertSame(CheckStatus::Up, $runner->run($this->monitor(['expected_spki_pins' => null]))->status, 'null means no pins');
    }

    public function testAnAppendedCertificateThatDidNotSignTheLeafNeverMatches(): void
    {
        // GA-M1: a leaf from an unrelated CA with the pinned (public) intermediate appended must stay down.
        $pinned = TestCertificateChain::generate();
        $rogue  = TestCertificateChain::generate();
        $runner = $this->runner(
            new SocketConnection(true, peerCertificate: $rogue->leaf, peerCertificateChain: [$rogue->leaf, $rogue->intermediate, $pinned->intermediate, $pinned->root]),
            gmdate('Y-m-d H:i:s'),
        );

        $result = $runner->run($this->monitor(['expected_spki_pins' => [(string) SpkiPins::fromCertificate($pinned->intermediate), (string) SpkiPins::fromCertificate($pinned->root)]]));

        self::assertSame(CheckStatus::Down, $result->status);
        self::assertSame('Served chain contains none of the expected SPKI pins', $result->message);
        self::assertSame(
            [SpkiPins::fromCertificate($rogue->leaf), SpkiPins::fromCertificate($rogue->intermediate)],
            $result->metadata['served_spki_pins'] ?? null,
            'only the path linked to the leaf is hashed',
        );

        $unlinked = $this->runner(
            new SocketConnection(true, peerCertificate: $rogue->leaf, peerCertificateChain: [$rogue->leaf, $pinned->intermediate]),
            gmdate('Y-m-d H:i:s'),
        )->run($this->monitor(['expected_spki_pins' => [(string) SpkiPins::fromCertificate($pinned->intermediate)]]));
        self::assertSame(CheckStatus::Down, $unlinked->status);
        self::assertSame([SpkiPins::fromCertificate($rogue->leaf)], $unlinked->metadata['served_spki_pins'] ?? null);
    }

    public function testTheIssuerPathIsFoundWhateverTheServedOrder(): void
    {
        $chain  = TestCertificateChain::generate();
        $result = $this->runner(
            new SocketConnection(true, peerCertificate: $chain->leaf, peerCertificateChain: [$chain->root, 'garbage', $chain->leaf, $chain->intermediate]),
            gmdate('Y-m-d H:i:s'),
        )->run($this->monitor(['expected_spki_pins' => [(string) SpkiPins::fromCertificate($chain->root)]]));

        self::assertSame(CheckStatus::Up, $result->status, (string) $result->message);
    }

    public function testTheConnectionAttemptDispatchesAConnectionEventAndInvalidPinsDoNot(): void
    {
        /** @var list<CheckConnectionEvent> $events */
        $events     = [];
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(CheckConnectionEvent::class, static function (CheckConnectionEvent $event) use (&$events): void {
            $events[] = $event;
        });
        $runner = new SslCheckRunner(
            OfflineDns::guard(['secure.example' => ['93.184.216.7']]),
            true,
            new MockClock('2126-01-01 00:00:00 UTC'),
            new FakeSocketConnector(new SocketConnection(true, peerCertificate: FakeSocketConnector::fixtureCertificate())),
            new CheckLimits(),
            $dispatcher,
        );

        self::assertSame(CheckStatus::Up, $runner->run($this->monitor(['port' => 8443]))->status);
        self::assertSame(CheckStatus::Down, $runner->run($this->monitor(['expected_spki_pins' => ['not-a-pin']]))->status);

        self::assertCount(1, $events, 'invalid pins fail closed before any connection');
        self::assertSame([MonitorType::Ssl, 'main', 'secure.example', 8443, true], [$events[0]->type, $events[0]->tenantSlug, $events[0]->host, $events[0]->port, $events[0]->connected]);
    }

    public function testAThrowingListenerIsLoggedAndNeverChangesTheResult(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(CheckConnectionEvent::class, static function (): never {
            throw new RuntimeException('listener down');
        });
        $logger = new RecordingLogger();
        $runner = new SslCheckRunner(
            OfflineDns::guard(['secure.example' => ['93.184.216.7']]),
            true,
            new MockClock('2126-01-01 00:00:00 UTC'),
            new FakeSocketConnector(new SocketConnection(true, peerCertificate: FakeSocketConnector::fixtureCertificate())),
            new CheckLimits(),
            $dispatcher,
            $logger,
        );

        $result = $runner->run($this->monitor());

        self::assertSame(CheckStatus::Up, $result->status);
        self::assertSame(274, $result->metadata['days_left'] ?? null);
        self::assertCount(1, $logger->records);
        self::assertSame('warning', $logger->records[0]['level']);
        self::assertSame(['exception_class' => RuntimeException::class, 'monitor_id' => null, 'type' => 'ssl'], $logger->records[0]['context']);
    }
}
