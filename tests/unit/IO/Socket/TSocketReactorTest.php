<?php

namespace Prado\Test\Unit\IO\Socket;

use Prado\Exceptions\TSocketException;
use Prado\IO\IResource;
use Prado\IO\Socket\TSocketReactor;
use Prado\IO\Socket\TSocketServer;
use Prado\IO\Socket\TSocketStream;
use Prado\Test\Unit\Harness\Traits\THighDescriptorTrait;
use Prado\Test\Unit\Harness\Util\Clock\TTestMonotonicClock;
use Prado\Test\Unit\PradoUnit;
use Prado\Util\Clock\TMonotonicClock;

/** A reactor whose select() refuses, as stream_select() does past FD_SETSIZE, a set holding a stream its predicate names. */
class RefusingSocketReactor extends TSocketReactor
{
	/** @var ?\Closure Called as `(resource $resource): bool`; true refuses the call. */
	public ?\Closure $refuse = null;

	protected function select(?array &$read, ?array &$write, ?array &$except, ?int $seconds, int $microseconds = 0): false|int
	{
		foreach ([$read, $write, $except] as $set) {
			foreach ($set ?? [] as $stream) {
				$resource = ($stream instanceof IResource) ? $stream->getResource() : $stream;
				if ($this->refuse !== null && is_resource($resource) && ($this->refuse)($resource)) {
					throw new TSocketException(0, 'socketserver_select_failed', 'refused');
				}
			}
		}
		return parent::select($read, $write, $except, $seconds, $microseconds);
	}
}

/**
 * Tests the reactor's source API, monotonic clock, and tick mechanics.  The IEventLoop contract is
 * covered by the conformance suite in tests/unit/IO/Async.
 */
class TSocketReactorTest extends \PHPUnit\Framework\TestCase
{
	use THighDescriptorTrait;

	protected function tearDown(): void
	{
		$this->releaseDescriptors();
	}

	public function testListenerReadableDispatchesAccept()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$server->setBlocking(false);
		$reactor = new TSocketReactor();
		$accepted = [];
		$reactor->register($server, onReadable: function (string $id, $src) use (&$accepted) {
			$conn = $src->accept(0.0);
			if ($conn !== null) {
				$accepted[] = $conn;
			}
		});

		$client = TSocketStream::connect('tcp://127.0.0.1:' . $server->getPort(), 1.0);
		$reactor->tick(1.0);

		self::assertCount(1, $accepted, 'A readable listener dispatches an accept.');
		$client->close();
		$accepted[0]->close();
		$server->close();
	}

	public function testRegisterServerAcceptsAndRegistersConnections()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$reactor = new TSocketReactor();
		$messages = [];
		$reactor->registerServer($server, function (string $id, $conn) use (&$messages) {
			$data = $conn->read(1024);
			if ($data !== '') {
				$messages[] = $data;
			}
		});
		self::assertSame(1, $reactor->getSourceCount(), 'Only the listener is registered up front.');

		$client = TSocketStream::connect('tcp://127.0.0.1:' . $server->getPort(), 1.0);
		$reactor->tick(1.0);                 // listener readable -> accept -> register the connection
		self::assertSame(2, $reactor->getSourceCount(), 'The accepted connection joins the loop.');

		$client->write('hello');
		$reactor->tick(1.0);                 // connection readable -> $onData
		self::assertSame(['hello'], $messages, 'registerServer() wires accept and per-connection reads in one call.');

		$client->close();
		$server->close();
	}

	public function testUnregisterServerStopsAccepting()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$reactor = new TSocketReactor();
		$reactor->registerServer($server, fn () => null);
		self::assertSame(1, $reactor->getSourceCount());

		$reactor->unregister($server);
		self::assertFalse($reactor->isRegistered($server), 'The listener leaves the loop.');
		self::assertSame(0, $reactor->getSourceCount());
		self::assertSame([], $reactor->getIdentifiers(), 'Unregistering cancels the listener callback.');

		// The listener is no longer watched, so a connecting client is not accepted into the loop.
		$client = TSocketStream::connect('tcp://127.0.0.1:' . $server->getPort(), 1.0);
		$reactor->tick(0.1);
		self::assertSame(0, $reactor->getSourceCount(), 'After unregister, nothing is accepted into the loop.');

		$client->close();
		$server->close();
	}

	public function testReadableConnectionDispatchesData()
	{
		[$a, $b] = TSocketStream::pair();
		$a->setBlocking(false);
		$reactor = new TSocketReactor();
		$got = null;
		$reactor->register($a, onReadable: function (string $id, $src) use (&$got) {
			$got = $src->read(1024);
		});

		$b->write('ping');
		$reactor->tick(1.0);

		self::assertSame('ping', $got, 'A readable connection dispatches its bytes.');
		$a->close();
		$b->close();
	}

	public function testWantWriteGatesWritableDispatch()
	{
		[$a, $b] = TSocketStream::pair();
		$reactor = new TSocketReactor();
		$writes = 0;
		$reactor->register($a, onWritable: function () use (&$writes) {
			$writes++;
		});

		$reactor->tick(0.05);
		self::assertSame(0, $writes, 'A disarmed source is not watched for writability.');

		$reactor->wantWrite($a, true);
		$reactor->tick(0.5);
		self::assertSame(1, $writes, 'An armed, writable source dispatches.');

		$reactor->wantWrite($a, false);
		$reactor->tick(0.05);
		self::assertSame(1, $writes, 'Disarming stops write dispatch.');

		$a->close();
		$b->close();
	}

	public function testReRegisteringASourceReplacesItsCallbacks()
	{
		[$a, $b] = TSocketStream::pair();
		$a->setBlocking(false);
		$reactor = new TSocketReactor();
		$first = $second = 0;
		$reactor->register($a, onReadable: function ($id, $src) use (&$first) {
			$first++;
			$src->read(1024);
		});
		$reactor->register($a, onReadable: function ($id, $src) use (&$second) {
			$second++;
			$src->read(1024);
		});
		self::assertCount(1, $reactor->getIdentifiers(), 'Re-registering leaves one callback.');

		$b->write('x');
		$reactor->tick(1.0);
		self::assertSame([0, 1], [$first, $second], 'The replacement callback runs.');
		$a->close();
		$b->close();
	}

	public function testTimersFireAndRepeatOnASetClock()
	{
		// A set monotonic clock makes timer firing deterministic on any platform; advance() moves it.
		$reactor = new TSocketReactor();
		$clock = new TTestMonotonicClock(1_000_000_000_000);
		$reactor->setMonotonicClock($clock);

		$fired = 0;
		$reactor->delay(2.0, function () use (&$fired) {
			$fired++;
		});
		$clock->advance(2.0);                // reach the one-shot's deadline
		$reactor->tick(0);
		self::assertSame(1, $fired, 'A one-shot timer fires once.');

		$ticks = 0;
		$id = $reactor->repeat(1.0, function () use (&$ticks) {
			$ticks++;
		});
		$clock->advance(1.0);                // each interval boundary fires the repeating timer once
		$reactor->tick(0);
		$clock->advance(1.0);
		$reactor->tick(0);
		self::assertSame(2, $ticks, 'A repeating timer fires each interval.');

		$reactor->cancel($id);
		$clock->advance(1.0);
		$reactor->tick(0);
		self::assertSame(2, $ticks, 'A cancelled timer stops firing.');
	}

	public function testRegisterUnregisterAndPruneOnClose()
	{
		[$a, $b] = TSocketStream::pair();
		$reactor = new TSocketReactor();
		$reactor->register($a, onReadable: fn () => null);
		self::assertTrue($reactor->isRegistered($a));
		self::assertSame(1, $reactor->getSourceCount());

		$reactor->unregister($a);
		self::assertFalse($reactor->isRegistered($a));
		self::assertSame(0, $reactor->getSourceCount());

		$reactor->register($a, onReadable: fn () => null);
		$a->close();
		$reactor->tick(0.01);                // pruneClosed drops the dead source
		self::assertSame(0, $reactor->getSourceCount(), 'A closed source is pruned on the next tick.');
		self::assertSame([], $reactor->getIdentifiers(), 'Its callback is cancelled.');
		$b->close();
	}

	public function testSetClockDrivesTimers()
	{
		$clock = new TTestMonotonicClock(1_000_000_000_000);
		$reactor = new TSocketReactor();
		self::assertSame($reactor, $reactor->setMonotonicClock($clock));
		self::assertSame($clock, $reactor->getMonotonicClock());

		$fired = 0;
		$reactor->delay(1.0, function () use (&$fired) {
			$fired++;
		});
		$reactor->tick(0);
		self::assertSame(0, $fired, 'The timer has not reached its deadline.');

		$clock->advance(1.0);           // advance the set clock to the deadline
		$reactor->tick(0);
		self::assertSame(1, $fired, 'Advancing the set clock fires the timer.');
	}

	public function testTimersFollowOnlyTheMonotonicClock()
	{
		// The reactor reads no wall clock, so a wall-clock step cannot move a timer.
		$clock = new TTestMonotonicClock(1_000_000_000_000);
		$reactor = new TSocketReactor();
		$reactor->setMonotonicClock($clock);
		$fired = 0;
		$reactor->delay(0.05, function () use (&$fired) {
			$fired++;
		});

		$start = hrtime(true);
		$reactor->tick(0.2);            // select() waits the timer's 0.05 s of real time
		self::assertGreaterThanOrEqual(0.04, (hrtime(true) - $start) / 1e9);
		self::assertSame(0, $fired, 'Real time passing does not fire a timer whose clock stands still.');

		$clock->advance(0.05);
		$reactor->tick(0);
		self::assertSame(1, $fired, 'The timer fires when its clock reaches the deadline.');
	}

	public function testSetClockRebasesPendingTimers()
	{
		$reactor = new TSocketReactor();
		$fired = 0;
		$reactor->delay(5.0, function () use (&$fired) {
			$fired++;
		});
		$clock = new TTestMonotonicClock(1_000_000_000_000);
		$reactor->setMonotonicClock($clock);  // the timer keeps its remaining 5 s on the new clock

		$clock->advance(4.0);
		$reactor->tick(0);
		self::assertSame(0, $fired, 'The re-based timer is not yet due.');
		$clock->advance(1.0);
		$reactor->tick(0);
		self::assertSame(1, $fired, 'The re-based timer fires at its remaining delay.');
	}

	public function testDefaultTimeBaseIsTheSystemTimer()
	{
		$reactor = new TSocketReactor();
		$before = hrtime(true) / 1e9;
		$now = $reactor->now();
		self::assertEqualsWithDelta($before, $now, 1.0, 'Without a set clock, now() reads hrtime().');
		self::assertInstanceOf(TMonotonicClock::class, $reactor->getMonotonicClock());

		$reactor->setMonotonicClock(new TTestMonotonicClock(5_000_000_000));
		self::assertSame(5.0, $reactor->now(), 'With a set clock, now() reads the clock.');

		$reactor->setMonotonicClock(null);
		self::assertEqualsWithDelta(hrtime(true) / 1e9, $reactor->now(), 1.0, 'Null returns now() to hrtime().');
	}

	public function testEmptyTickReturnsAtOnceAndFiniteTimeoutWaits()
	{
		$reactor = new TSocketReactor();
		$start = microtime(true);
		self::assertSame(0, $reactor->tick(null), 'An empty loop does not wait on a null timeout.');
		self::assertLessThan(0.5, microtime(true) - $start);

		$start = microtime(true);
		$reactor->tick(0.05);
		self::assertGreaterThanOrEqual(0.04, microtime(true) - $start, 'A finite timeout is honored on an empty loop.');
	}

	public function testRunLoopsUntilStopped()
	{
		$reactor = new TSocketReactor();
		$ran = 0;
		$reactor->repeat(0.01, function () use (&$ran, $reactor) {
			$ran++;
			if ($ran >= 3) {
				$reactor->stop();
			}
		});

		$reactor->run();

		self::assertSame(3, $ran, 'run() ticks until stop() is called.');
		self::assertFalse($reactor->isRunning());
	}

	public function testNestedRunStopsOnlyTheInnerLoop()
	{
		$reactor = new TSocketReactor();
		$outer = 0;
		$inner = 0;
		$reactor->delay(0, function () use ($reactor, &$inner, &$outer) {
			$reactor->repeat(0.001, function () use ($reactor, &$inner) {
				if (++$inner >= 2) {
					$reactor->stop();   // stops the nested run only
				}
			});
			$reactor->run();
			$outer = $inner;
			$reactor->delay(0.01, fn () => $reactor->stop());   // stops the outer run
		});
		$reactor->run();

		self::assertSame(2, $outer, 'The inner run returned after its stop().');
		self::assertGreaterThan(2, $inner, 'The outer run kept the repeating timer going.');
	}

	public function testOnExceptDispatchesOutOfBandData()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$client = TSocketStream::connect('tcp://127.0.0.1:' . $server->getPort(), 1.0);
		$conn = $server->accept(1.0);
		$reactor = new TSocketReactor();
		$urgent = null;
		$reactor->register($conn, onExcept: function (string $id, $source) use (&$urgent) {
			$urgent = $source->recvOOB(1);
		});
		$client->sendOOB('!');
		$reactor->tick(1.0);
		self::assertSame('!', $urgent, 'Out-of-band data dispatches the except callback.');
		$reactor->unregister($conn);
		$client->close();
		$conn->close();
		$server->close();
	}

	public function testSignalCallbacksShareOneHandlerAndTheDestructorRestoresIt()
	{
		if (!function_exists('pcntl_signal')) {
			self::markTestSkipped('pcntl is required for signal callbacks.');
		}
		$original = pcntl_signal_get_handler(SIGUSR2);
		$prior = static function (int $signal): void {
		};
		pcntl_signal(SIGUSR2, $prior);
		try {
			$reactor = new TSocketReactor();
			$reactor->onSignal(SIGUSR2, fn () => null);
			$handler = pcntl_signal_get_handler(SIGUSR2);
			$reactor->onSignal(SIGUSR2, fn () => null);
			self::assertSame($handler, pcntl_signal_get_handler(SIGUSR2), 'A second callback keeps the installed handler.');
			unset($reactor);
			self::assertSame($prior, pcntl_signal_get_handler(SIGUSR2), 'The destructor restores the prior handler.');
		} finally {
			pcntl_signal(SIGUSR2, $original);
		}
	}

	/**
	 * The orders two reactors watching one signal release it in.
	 * @return array<string, array{0: bool, 1: bool}> Whether the first-created reactor releases first, and whether by cancel.
	 */
	public static function signalReleaseOrderProvider(): array
	{
		return [
			'destroyed in creation order' => [true, false],
			'destroyed in reverse creation order' => [false, false],
			'cancelled in creation order' => [true, true],
			'cancelled in reverse creation order' => [false, true],
		];
	}

	/**
	 * @dataProvider signalReleaseOrderProvider
	 * @param bool $firstReleasesFirst Whether the first-created reactor releases the signal first.
	 * @param bool $byCancel Whether a reactor releases by cancelling its callback instead of being destroyed.
	 */
	public function testTwoReactorsWatchingOneSignalRestoreTheHandlersInAnyOrder(bool $firstReleasesFirst, bool $byCancel)
	{
		if (!function_exists('pcntl_signal') || !function_exists('posix_kill')) {
			self::markTestSkipped('pcntl and posix are required to raise a signal.');
		}
		$original = pcntl_signal_get_handler(SIGUSR2);
		$priorAsync = pcntl_async_signals(false);
		$prior = static function (int $signal): void {
		};
		pcntl_signal(SIGUSR2, $prior);
		try {
			$reactors = [new TSocketReactor(), new TSocketReactor()];
			$caught = [0, 0];
			$ids = [];
			$handlers = [];
			foreach ($reactors as $i => $reactor) {
				$ids[$i] = $reactor->onSignal(SIGUSR2, function () use (&$caught, $i): void {
					$caught[$i]++;
				});
				$handlers[$i] = pcntl_signal_get_handler(SIGUSR2);
			}
			unset($reactor);
			[$released, $kept] = $firstReleasesFirst ? [0, 1] : [1, 0];
			if ($byCancel) {
				$reactors[$released]->cancel($ids[$released]);
			} else {
				unset($reactors[$released]);
			}
			self::assertSame($handlers[$kept], pcntl_signal_get_handler(SIGUSR2), 'The handler of the reactor still watching is in place.');

			posix_kill(posix_getpid(), SIGUSR2);
			$reactors[$kept]->tick(0.0);
			self::assertSame(1, $caught[$kept], 'The reactor still watching receives the signal.');

			if ($byCancel) {
				$reactors[$kept]->cancel($ids[$kept]);
			} else {
				unset($reactors[$kept]);
			}
			self::assertSame($prior, pcntl_signal_get_handler(SIGUSR2), 'The handler in place before both reactors is restored.');
		} finally {
			pcntl_async_signals($priorAsync);
			pcntl_signal(SIGUSR2, $original);
		}
	}

	public function testADestroyedCloneLeavesTheOriginalsSignalHandler()
	{
		if (!function_exists('pcntl_signal')) {
			self::markTestSkipped('pcntl is required for signal callbacks.');
		}
		$original = pcntl_signal_get_handler(SIGUSR2);
		$prior = static function (int $signal): void {
		};
		pcntl_signal(SIGUSR2, $prior);
		try {
			$reactor = new TSocketReactor();
			$reactor->onSignal(SIGUSR2, fn () => null);
			$handler = pcntl_signal_get_handler(SIGUSR2);
			$clone = clone $reactor;
			unset($clone);
			self::assertSame($handler, pcntl_signal_get_handler(SIGUSR2), 'The clone installed no handler, so it restores none.');
			unset($reactor);
			self::assertSame($prior, pcntl_signal_get_handler(SIGUSR2), 'The original restores the prior handler.');
		} finally {
			pcntl_signal(SIGUSR2, $original);
		}
	}

	public static function signalModeProvider(): array
	{
		return [
			'sync signals' => [false],
			'async signals' => [true],
		];
	}

	/**
	 * @dataProvider signalModeProvider
	 * @param bool $async Whether PHP runs signal handlers asynchronously.
	 */
	public function testASignalDuringTheWaitEndsItAndRunsTheCallback(bool $async)
	{
		if (!function_exists('pcntl_alarm')) {
			self::markTestSkipped('pcntl is required to raise a signal during the wait.');
		}
		$original = pcntl_signal_get_handler(SIGALRM);
		$priorAsync = pcntl_async_signals($async);
		$reactor = new TSocketReactor();
		$caught = 0;
		$id = $reactor->onSignal(SIGALRM, function () use (&$caught) {
			$caught++;
		});
		try {
			pcntl_alarm(1);
			$start = microtime(true);
			$reactor->tick(5.0);
			self::assertLessThan(4.0, microtime(true) - $start, 'The signal ended the wait.');
			self::assertSame(1, $caught, 'The signal callback ran in the interrupted tick.');
			self::assertSame(0, $reactor->tick(0.0), 'The next tick drains any wake and finds nothing ready.');
		} finally {
			pcntl_alarm(0);
			$reactor->cancel($id);
			pcntl_async_signals($priorAsync);
			pcntl_signal(SIGALRM, $original);
		}
	}

	public function testErrorHandlerReceivesTimerAndRepeatExceptions()
	{
		$reactor = new TSocketReactor();
		self::assertNull($reactor->getErrorHandler());
		$errors = [];
		$reactor->setErrorHandler(function (\Throwable $e) use (&$errors) {
			$errors[] = $e->getMessage();
		});
		self::assertNotNull($reactor->getErrorHandler());
		$reactor->delay(0, fn () => throw new \RuntimeException('delay'));
		$repeat = $reactor->repeat(0, fn () => throw new \RuntimeException('repeat'));
		$reactor->tick(0.0);
		$reactor->cancel($repeat);
		self::assertSame(['delay', 'repeat'], $errors, 'A throwing timer is routed to the handler.');
	}

	public function testATimerExceptionWithoutAHandlerLeavesTheTick()
	{
		$reactor = new TSocketReactor();
		$reactor->delay(0, fn () => throw new \RuntimeException('delay'));
		try {
			$reactor->tick(0.0);
			self::fail('The exception leaves the tick.');
		} catch (\RuntimeException $e) {
			self::assertSame('delay', $e->getMessage());
		}
		$repeat = $reactor->repeat(0, fn () => throw new \RuntimeException('repeat'));
		try {
			$reactor->tick(0.0);
			self::fail('The exception leaves the tick.');
		} catch (\RuntimeException $e) {
			self::assertSame('repeat', $e->getMessage());
			self::assertContains($repeat, $reactor->getIdentifiers(), 'The repeating timer stays scheduled.');
		}
		$reactor->cancel($repeat);
	}

	public function testADueTimerCancelledByAnEarlierOneDoesNotRun()
	{
		$clock = new TTestMonotonicClock();
		$reactor = new TSocketReactor();
		$reactor->setMonotonicClock($clock);
		$ran = [];
		$second = null;
		$reactor->delay(1, function () use (&$ran, &$second, $reactor) {
			$ran[] = 'first';
			$reactor->cancel($second);
		});
		$second = $reactor->delay(2, function () use (&$ran) {
			$ran[] = 'second';
		});
		$clock->advance(3);
		$reactor->tick(0.0);
		self::assertSame(['first'], $ran, 'A timer cancelled in the same pass does not run.');
	}

	public function testARawStreamIsPrunedOnceClosed()
	{
		[$a, $b] = stream_socket_pair(PHP_OS_FAMILY === 'Windows' ? STREAM_PF_INET : STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
		$reactor = new TSocketReactor();
		$id = $reactor->onReadable($a, fn () => null);
		fclose($a);
		$reactor->tick(0.0);
		self::assertNotContains($id, $reactor->getIdentifiers(), 'A closed raw stream is dropped before the wait.');
		fclose($b);
	}

	public function testSetClockRebasesARepeatingTimer()
	{
		$reactor = new TSocketReactor();
		$ran = 0;
		$id = $reactor->repeat(5, function () use (&$ran) {
			$ran++;
		});
		$clock = new TTestMonotonicClock();
		$reactor->setMonotonicClock($clock);
		$clock->advance(4.9);
		$reactor->tick(0.0);
		self::assertSame(0, $ran, 'The repeating timer keeps its remaining delay on the new clock.');
		$clock->advance(0.2);
		$reactor->tick(0.0);
		self::assertSame(1, $ran);
		$reactor->cancel($id);
	}

	public function testSplitDelayCarriesRoundedMicrosecondsIntoSeconds()
	{
		self::assertSame([1, 0], PradoUnit::invoke(new TSocketReactor(), 'splitDelay', 0.9999999));
		self::assertSame([2, 500000], PradoUnit::invoke(new TSocketReactor(), 'splitDelay', 2.5));
		self::assertSame([null, 0], PradoUnit::invoke(new TSocketReactor(), 'splitDelay', null));
	}

	public function testAWakeOrDrainThatFailsIsIgnored()
	{
		$reactor = new TSocketReactor();
		$reader = PradoUnit::invoke($reactor, 'getWakeReader');
		$writer = PradoUnit::getProp($reactor, '_wakeWriter');
		PradoUnit::setProp($reactor, '_selecting', true);
		PradoUnit::invoke($reactor, 'wake');
		self::assertSame("\0", $reader->read(16), 'A wake during the wait writes to the self-pipe.');
		$reader->close();   // the write end now fails
		PradoUnit::invoke($reactor, 'wake');
		PradoUnit::invoke($reactor, 'drainWake');
		PradoUnit::setProp($reactor, '_selecting', false);
		self::assertFalse($reader->isOpen(), 'A failed wake and drain leave the reactor usable.');
		$writer->close();
	}

	public static function registerProvider(): array
	{
		$cases = [];
		foreach ([false, true] as $readable) {
			foreach ([false, true] as $writable) {
				foreach ([false, true] as $except) {
					$cases[sprintf('r%d w%d e%d', $readable, $writable, $except)] = [$readable, $writable, $except];
				}
			}
		}
		return $cases;
	}

	/**
	 * @dataProvider registerProvider
	 */
	public function testRegisterWatchesTheGivenCallbacks(bool $readable, bool $writable, bool $except)
	{
		[$a, $b] = TSocketStream::pair();
		$reactor = new TSocketReactor();
		$callback = fn () => null;
		$reactor->register($a, $readable ? $callback : null, $writable ? $callback : null, $except ? $callback : null);
		self::assertCount((int) $readable + (int) $writable + (int) $except, $reactor->getIdentifiers());
		self::assertSame($readable || $except, !$reactor->isEmpty(), 'The writable callback starts disarmed.');
		$reactor->unregister($a);
		self::assertSame([], $reactor->getIdentifiers());
		$a->close();
		$b->close();
	}

	public function testWantWriteSkipsCallbacksThatAreNotArmableWrites()
	{
		[$a, $b] = TSocketStream::pair();
		$reactor = new TSocketReactor();
		$reactor->register($a, fn () => null);
		$reactor->wantWrite($a);   // a readable callback is left as it is
		self::assertCount(1, $reactor->getIdentifiers());

		$reactor->register($a, null, fn () => null);
		[$writeId] = $reactor->getIdentifiers();
		$reactor->cancel($writeId);
		$reactor->wantWrite($a);   // a cancelled callback of the source is skipped
		self::assertSame([], $reactor->getIdentifiers());
		$reactor->unregister($a);
		$a->close();
		$b->close();
	}

	public function testACallbackDisabledOrCancelledEarlierInTheDispatchDoesNotRun()
	{
		[$a, $b] = TSocketStream::pair();
		[$c, $d] = TSocketStream::pair();
		[$e, $f] = TSocketStream::pair();
		$reactor = new TSocketReactor();
		$ran = [];
		$ids = [];
		$ids['first'] = $reactor->onReadable($a, function () use (&$ran, &$ids, $reactor) {
			$ran[] = 'first';
			$reactor->disable($ids['second']);
			$reactor->cancel($ids['third']);
		});
		$ids['second'] = $reactor->onReadable($c, function () use (&$ran) {
			$ran[] = 'second';
		});
		$ids['third'] = $reactor->onReadable($e, function () use (&$ran) {
			$ran[] = 'third';
		});
		$b->write('x');
		$d->write('x');
		$f->write('x');
		$reactor->tick(0.0);
		self::assertSame(['first'], $ran, 'Callbacks removed during the dispatch are skipped.');
		foreach ([$a, $b, $c, $d, $e, $f] as $stream) {
			$stream->close();
		}
	}

	public function testADeferredCallbackCancelledByAnEarlierOneDoesNotRun()
	{
		$reactor = new TSocketReactor();
		$ran = [];
		$second = null;
		$reactor->defer(function () use (&$ran, &$second, $reactor) {
			$ran[] = 'first';
			$reactor->cancel($second);
		});
		$second = $reactor->defer(function () use (&$ran) {
			$ran[] = 'second';
		});
		$reactor->tick(0.0);
		self::assertSame(['first'], $ran);
	}

	public function testSetClockWithACallbackThatIsNotATimer()
	{
		[$a, $b] = TSocketStream::pair();
		$reactor = new TSocketReactor();
		$id = $reactor->onReadable($a, fn () => null);
		$reactor->setMonotonicClock(new TTestMonotonicClock());
		self::assertContains($id, $reactor->getIdentifiers(), 'A stream callback has no deadline to rebase.');
		$reactor->cancel($id);
		$delay = $reactor->delay(5, fn () => null);
		$reactor->setMonotonicClock(null);
		self::assertContains($delay, $reactor->getIdentifiers());
		$reactor->cancel($delay);
		$a->close();
		$b->close();
	}

	public function testCancellingOneOfTwoSignalCallbacksKeepsTheHandler()
	{
		if (!function_exists('pcntl_signal')) {
			self::markTestSkipped('pcntl is required for signal callbacks.');
		}
		$original = pcntl_signal_get_handler(SIGUSR2);
		try {
			$reactor = new TSocketReactor();
			$first = $reactor->onSignal(SIGUSR2, fn () => null);
			$second = $reactor->onSignal(SIGUSR2, fn () => null);
			$handler = pcntl_signal_get_handler(SIGUSR2);
			$reactor->cancel($first);
			self::assertSame($handler, pcntl_signal_get_handler(SIGUSR2), 'Another callback still watches the signal.');
			$reactor->cancel($second);
			self::assertSame($original, pcntl_signal_get_handler(SIGUSR2));
		} finally {
			pcntl_signal(SIGUSR2, $original);
		}
	}

	public function testASignalWhoseCallbacksAnEarlierCallbackCancelsIsSkipped()
	{
		if (!function_exists('pcntl_signal') || !function_exists('posix_kill')) {
			self::markTestSkipped('pcntl and posix are required to raise a signal.');
		}
		$originals = [SIGUSR1 => pcntl_signal_get_handler(SIGUSR1), SIGUSR2 => pcntl_signal_get_handler(SIGUSR2)];
		$priorAsync = pcntl_async_signals(false);
		try {
			$reactor = new TSocketReactor();
			$ran = [];
			$second = null;
			$reactor->onSignal(SIGUSR1, function (string $id) use (&$ran, &$second, $reactor) {
				$ran[] = 'usr1';
				$reactor->cancel($second);
				$reactor->cancel($id);
			});
			$second = $reactor->onSignal(SIGUSR2, function () use (&$ran) {
				$ran[] = 'usr2';
			});
			posix_kill(posix_getpid(), SIGUSR1);
			posix_kill(posix_getpid(), SIGUSR2);
			$reactor->tick(0.0);
			self::assertSame(['usr1'], $ran, 'A caught signal whose callbacks are gone runs nothing.');
		} finally {
			pcntl_async_signals($priorAsync);
			foreach ($originals as $signal => $handler) {
				pcntl_signal($signal, $handler);
			}
		}
	}

	public function testAStreamAboveFdSetSizeIsRefusedAndTheOthersAreServed()
	{
		[$lowA, $lowB] = TSocketStream::pair();
		$reactor = new TSocketReactor();
		$fired = [];
		$reactor->register($lowA, onReadable: function () use (&$fired, $lowA) {
			$fired[] = $lowA->read(100);
		});
		$reactor->tick(0.0);                 // opens the self-pipe below the ceiling
		$this->padDescriptors();
		[$highA, $highB] = TSocketStream::pair();

		try {
			$reactor->register($highA, onReadable: fn () => null);
			self::fail('register() refuses a stream above FD_SETSIZE.');
		} catch (TSocketException $e) {
			self::assertStringContainsString('FD_SETSIZE', $e->getMessage());
		}
		self::assertFalse($reactor->isRegistered($highA), 'The refused stream is not registered.');
		foreach (['onReadable', 'onWritable', 'onExcept'] as $method) {
			try {
				$reactor->$method($highA->getResource(), fn () => null);
				self::fail("$method() refuses a stream above FD_SETSIZE.");
			} catch (TSocketException $e) {
			}
		}
		self::assertCount(1, $reactor->getIdentifiers(), 'Only the stream registered before the refusal is watched.');

		$lowB->write('again');
		self::assertSame(1, $reactor->tick(1.0));
		self::assertSame(['again'], $fired, 'The stream registered before the refusal is dispatched.');

		$start = hrtime(true);
		self::assertSame(0, $reactor->tick(0.2));
		self::assertGreaterThanOrEqual(0.15, (hrtime(true) - $start) / 1e9, 'tick() waits its timeout.');
		$highA->close();
		$highB->close();
		$lowA->close();
		$lowB->close();
	}

	public function testRegisterServerClosesAConnectionAboveFdSetSizeAndKeepsAccepting()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$reactor = new TSocketReactor();
		$errors = [];
		$reactor->setErrorHandler(function (\Throwable $e) use (&$errors) {
			$errors[] = $e;
		});
		$reactor->registerServer($server, fn () => null);
		$reactor->tick(0.0);                 // opens the self-pipe below the ceiling
		$this->padDescriptors();

		$refused = TSocketStream::connect('tcp://127.0.0.1:' . $server->getPort(), 1.0);
		$reactor->tick(1.0);
		self::assertCount(1, $errors, 'The refused connection is reported.');
		self::assertInstanceOf(TSocketException::class, $errors[0]);
		self::assertSame(1, $reactor->getSourceCount(), 'The refused connection is not registered.');
		self::assertSame(0, $server->getConnectionCount(), 'The refused connection is closed.');

		$this->releaseDescriptors();
		$accepted = TSocketStream::connect('tcp://127.0.0.1:' . $server->getPort(), 1.0);
		$reactor->tick(1.0);
		self::assertSame(2, $reactor->getSourceCount(), 'The server keeps accepting.');
		self::assertCount(1, $errors);
		$refused->close();
		$accepted->close();
		$server->close();
	}

	public function testTheProbeRefusesAStream()
	{
		[$a, $b] = TSocketStream::pair();
		$reactor = new RefusingSocketReactor();
		$reactor->refuse = fn ($resource) => $resource === $a->getResource();
		try {
			$reactor->onReadable($a, fn () => null);
			self::fail('onReadable() throws for a stream select() refuses.');
		} catch (TSocketException $e) {
			self::assertSame('socketserver_select_failed', $e->getErrorCode());
		}
		self::assertSame([], $reactor->getIdentifiers(), 'The refused stream is not watched.');
		$a->close();
		$b->close();
	}

	public function testAClosedOrUnrepresentableStreamPassesTheProbe()
	{
		$reactor = new TSocketReactor();
		$memory = fopen('php://memory', 'r+');
		[$closed] = TSocketStream::pair();
		$closed->close();
		$reactor->onReadable($memory, fn () => null);
		$reactor->onReadable($closed, fn () => null);
		self::assertCount(2, $reactor->getIdentifiers(), 'select() skips such a stream, so the probe passes it.');
		fclose($memory);
	}

	public function testARefusedTickDisablesTheRefusedStreamAndServesTheOthers()
	{
		[$a, $aPeer] = TSocketStream::pair();
		[$b, $bPeer] = TSocketStream::pair();
		$reactor = new RefusingSocketReactor();
		$errors = [];
		$reactor->setErrorHandler(function (\Throwable $e) use (&$errors) {
			$errors[] = $e;
		});
		$fired = [];
		$reactor->onReadable($a, function () use (&$fired, $a) {
			$fired[] = $a->read(100);
		});
		$reactor->onReadable($b, fn () => null);
		$timer = false;
		$reactor->delay(0.0, function () use (&$timer) {
			$timer = true;
		});
		$reactor->refuse = fn ($resource) => $resource === $b->getResource();
		$aPeer->write('x');

		self::assertSame(0, $reactor->tick(0.0), 'A refused wait finds no stream ready.');
		self::assertCount(1, $errors, 'The refused wait is reported.');
		self::assertInstanceOf(TSocketException::class, $errors[0]);
		self::assertTrue($timer, 'The due timers run on a refused wait.');
		self::assertSame([], $fired);

		self::assertSame(1, $reactor->tick(0.0));
		self::assertSame(['x'], $fired, 'The next tick serves the stream select() accepts.');
		self::assertCount(1, $errors);
		$a->close();
		$aPeer->close();
		$b->close();
		$bPeer->close();
	}

	public function testARefusedTickThrowsWithoutAnErrorHandler()
	{
		[$a, $aPeer] = TSocketStream::pair();
		$reactor = new RefusingSocketReactor();
		$reactor->onReadable($a, fn () => null);
		$reactor->refuse = fn ($resource) => $resource === $a->getResource();
		try {
			$reactor->tick(0.0);
			self::fail('A refused wait leaves tick() without an error handler.');
		} catch (TSocketException $e) {
		}
		self::assertSame(0, $reactor->tick(0.0), 'The refused stream is disabled, so the next wait succeeds.');
		$a->close();
		$aPeer->close();
	}

	public function testRegisterServerClosesARefusedConnection()
	{
		$server = TSocketServer::bind('tcp://127.0.0.1:0');
		$reactor = new RefusingSocketReactor();
		$errors = [];
		$reactor->setErrorHandler(function (\Throwable $e) use (&$errors) {
			$errors[] = $e;
		});
		$reactor->registerServer($server, fn () => null);
		$reactor->refuse = fn ($resource) => is_string($peer = @stream_socket_get_name($resource, true)) && str_starts_with($peer, '127.0.0.1:');

		$client = TSocketStream::connect('tcp://127.0.0.1:' . $server->getPort(), 1.0);
		$reactor->tick(1.0);
		self::assertCount(1, $errors, 'The refused connection is reported.');
		self::assertSame(1, $reactor->getSourceCount(), 'The refused connection is not registered.');
		self::assertSame(0, $server->getConnectionCount(), 'The refused connection is closed.');
		$client->close();
		$server->close();
	}
}
