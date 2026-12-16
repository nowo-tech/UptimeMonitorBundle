<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Schedule;

use Nowo\UptimeMonitorBundle\Message\RunDueChecksMessage;
use Nowo\UptimeMonitorBundle\Schedule\UptimeMonitorScheduleProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\Scheduler\Generator\MessageGenerator;

#[CoversClass(UptimeMonitorScheduleProvider::class)]
final class UptimeMonitorScheduleProviderTest extends TestCase
{
    public function testGetScheduleDoesNotThrow(): void
    {
        $provider = new UptimeMonitorScheduleProvider([
            'enabled' => true,
            'mode'    => 'scheduler',
            'tick'    => '1 minute',
        ]);

        $provider->getSchedule();
        $this->addToAssertionCount(1);
    }

    public function testGetScheduleWhenDisabled(): void
    {
        $provider = new UptimeMonitorScheduleProvider(['enabled' => false]);
        $provider->getSchedule();
        $this->addToAssertionCount(1);
    }

    public function testGetScheduleWhenModeIsNotScheduler(): void
    {
        $provider = new UptimeMonitorScheduleProvider([
            'enabled' => true,
            'mode'    => 'cron',
        ]);
        $provider->getSchedule();
        $this->addToAssertionCount(1);
    }

    public function testTheScheduleIsUnlockedByDefault(): void
    {
        $schedule = (new UptimeMonitorScheduleProvider(['enabled' => true, 'mode' => 'scheduler']))->getSchedule();

        self::assertNull($schedule->getLock());
    }

    public function testTheScheduleIsLockedWhenAFactoryIsConfigured(): void
    {
        $provider = new UptimeMonitorScheduleProvider(['enabled' => true, 'mode' => 'scheduler'], new LockFactory(new InMemoryStore()));

        self::assertInstanceOf(LockInterface::class, $provider->getSchedule()->getLock());
        // A new lock per call: no state is kept between schedules (worker mode).
        self::assertNotSame($provider->getSchedule()->getLock(), $provider->getSchedule()->getLock());
    }

    public function testTheScheduleLockOutlivesALongScan(): void
    {
        $config = ['enabled' => true, 'mode' => 'scheduler'];

        // 300 + 60 + 60 = 420 is above the 300 floor.
        $default = (new UptimeMonitorScheduleProvider($config, new LockFactory(new InMemoryStore())))->getSchedule()->getLock();
        self::assertSame(420.0, $this->ttl($default));

        $short = (new UptimeMonitorScheduleProvider($config, new LockFactory(new InMemoryStore()), 10, 5.0))->getSchedule()->getLock();
        self::assertSame(300.0, $this->ttl($short));
    }

    private function ttl(?LockInterface $lock): float
    {
        self::assertInstanceOf(LockInterface::class, $lock);

        return (float) (new ReflectionProperty($lock, 'ttl'))->getValue($lock);
    }

    public function testAnEmptyScheduleIsNotLocked(): void
    {
        $factory = new LockFactory(new InMemoryStore());

        self::assertNull((new UptimeMonitorScheduleProvider(['enabled' => false], $factory))->getSchedule()->getLock());
        self::assertNull((new UptimeMonitorScheduleProvider(['enabled' => true, 'mode' => 'cron'], $factory))->getSchedule()->getLock());
    }

    public function testTwoSchedulersSharingALockStoreDispatchTheTickOnce(): void
    {
        $factory = new LockFactory(new InMemoryStore());
        $clock   = new MockClock('2026-12-16 10:00:00');
        $config  = ['enabled' => true, 'mode' => 'scheduler', 'tick' => '1 minute'];

        $first  = new MessageGenerator(new UptimeMonitorScheduleProvider($config, $factory), 'uptime_monitor', $clock);
        $second = new MessageGenerator(new UptimeMonitorScheduleProvider($config, $factory), 'uptime_monitor', $clock);
        // First pass: each scheduler starts its checkpoint (nothing is due yet).
        self::assertSame([], iterator_to_array($first->getMessages(), false));
        self::assertSame([], iterator_to_array($second->getMessages(), false));
        $clock->sleep(61);

        $firstMessages = $first->getMessages();
        $firstMessages->current();
        // The first scheduler is dispatching the tick: the second one takes nothing.
        self::assertSame([], iterator_to_array($second->getMessages(), false));
        self::assertInstanceOf(RunDueChecksMessage::class, $firstMessages->current());
        $firstMessages->next();
        self::assertFalse($firstMessages->valid());

        // The Scheduler keeps the lock while its worker lives: the next tick goes to the same scheduler, not to the second.
        $clock->sleep(61);
        self::assertSame([], iterator_to_array($second->getMessages(), false));
        self::assertFalse($factory->createLock(UptimeMonitorScheduleProvider::LOCK_KEY)->acquire());
    }

    public function testTwoUnlockedSchedulersBothDispatch(): void
    {
        $clock  = new MockClock('2026-12-16 10:00:00');
        $config = ['enabled' => true, 'mode' => 'scheduler', 'tick' => '1 minute'];
        $first  = new MessageGenerator(new UptimeMonitorScheduleProvider($config), 'uptime_monitor', $clock);
        $second = new MessageGenerator(new UptimeMonitorScheduleProvider($config), 'uptime_monitor', $clock);
        iterator_to_array($first->getMessages(), false);
        iterator_to_array($second->getMessages(), false);
        $clock->sleep(61);

        self::assertCount(1, iterator_to_array($first->getMessages(), false));
        self::assertCount(1, iterator_to_array($second->getMessages(), false));
    }
}
