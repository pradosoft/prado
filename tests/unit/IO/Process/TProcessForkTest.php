<?php

namespace Prado\Test\Unit\IO\Process;

use Prado\IO\Async\TAsync;
use Prado\IO\Process\TProcessFork;
use Prado\Test\Unit\PradoUnit;
use Prado\IO\Socket\TSocketReactor;
use Prado\IO\Socket\TSocketStream;
use Prado\Util\Helpers\TProcessHelper;
use Prado\Util\TBehavior;
use Prado\Util\TSignalsDispatcher;

/** A worker subclass whose run() returns a fixed code, exercising the run() seam without a callable. */
class FixedCodeForkWorker extends TProcessFork
{
	protected function run(): int
	{
		return 5;
	}
}

/** A worker that reaps asynchronously by default, exercising the DEFAULT_ASYNC constant. */
class AsyncByDefaultProcessFork extends TProcessFork
{
	protected const DEFAULT_ASYNC = true;
}

/**
 * A fork handle whose child side runs in-process: exit() records the code instead of ending the
 * process, so the child-side code is measured.
 */
class InProcessChildFork extends TProcessFork
{
	public ?int $exitedWith = null;

	public function exit(int $code = 0): void
	{
		$this->exitedWith = $code;
	}
}

/** A stream behavior that reports every write as zero bytes, as a full non-blocking channel does. */
class ZeroWriteBehavior extends TBehavior
{
	public function dyWrite($written, $string, $callchain)
	{
		return 0;
	}
}

/** A signal parameter stand-in that carries the child status the dispatcher reaped. */
class ReapedStatusParameter
{
	public function __construct(private mixed $_info)
	{
	}

	public function getParameter(): mixed
	{
		return $this->_info;
	}
}

class TProcessForkTest extends \PHPUnit\Framework\TestCase
{
	protected function setUp(): void
	{
		if (!TProcessHelper::isForkable()) {
			$this->markTestSkipped('pcntl forking is not available.');
		}
	}

	public function testForkRunsBodyAndExitsZero(): void
	{
		$fork = TProcessFork::fork(fn () => 0);
		self::assertTrue($fork->getIsParent(), 'The parent holds the handle.');
		self::assertFalse($fork->getIsChild());
		self::assertGreaterThan(0, $fork->getProcessId());
		self::assertSame(TProcessFork::STATE_RUNNING, $fork->getState());
		self::assertNull($fork->getChannel(), 'No channel is opened unless asked for.');
		$fork->exit(9);   // a no-op on the parent; the wait below proves the parent survived it
		self::assertSame(0, $fork->wait());
		self::assertSame(TProcessFork::STATE_EXITED, $fork->getState());
		self::assertFalse($fork->getIsRunning());
	}

	public function testForkBodyExitCodePropagates(): void
	{
		self::assertSame(3, TProcessFork::fork(fn () => 3)->wait());
	}

	public function testForkBodyExceptionExitsWithSoftwareCode(): void
	{
		$fork = TProcessFork::fork(function () {
			throw new \RuntimeException('boom');
		});
		self::assertSame(TProcessFork::EXIT_EXCEPTION, $fork->wait(), 'An uncaught child exception becomes a non-zero exit.');
	}

	public function testWorkerSubclassRunIsInvoked(): void
	{
		self::assertSame(5, FixedCodeForkWorker::fork()->wait(), 'An overridden run() defines the worker body.');
	}

	public function testChannelRoundTripsFromChildToParent(): void
	{
		$fork = TProcessFork::fork(function (TProcessFork $self) {
			$self->getChannel()->write('pong');
			return 0;
		}, channel: true);

		self::assertNotNull($fork->getChannel(), 'The parent holds its end of the channel.');
		$fork->getChannel()->setBlocking(false);
		$message = '';
		$deadline = microtime(true) + 3.0;
		while ($message !== 'pong' && microtime(true) < $deadline) {
			$chunk = (string) $fork->getChannel()->read(16);
			$message .= $chunk;
			if ($chunk === '') {
				usleep(10000);
			}
		}
		self::assertSame('pong', $message, 'The child wrote through the channel to the parent.');
		$fork->wait();
	}

	public function testStartContainerModeChildExitsExplicitly(): void
	{
		$fork = TProcessFork::start();
		if ($fork->getIsChild()) {
			// Container mode: the child controls its own exit and must never return into PHPUnit.
			try {
				$fork->exit(7);
			} catch (\Throwable $e) {
				exit(1);
			}
		}
		self::assertTrue($fork->getIsParent());
		self::assertSame(7, $fork->wait());
	}

	public function testPollIsNullWhileRunningThenReturnsTheExitCode(): void
	{
		$fork = TProcessFork::fork(function () {
			usleep(200000);   // 200ms, so the parent observes it running first
			return 0;
		});
		self::assertNull($fork->poll(), 'poll() does not block and reports null while the child runs.');
		self::assertTrue($fork->getIsRunning());
		self::assertSame(0, $fork->wait());
		self::assertSame(0, $fork->poll(), 'poll() returns the recorded code after exit.');
	}

	public function testOnExitFiresOnceWithTheExitCode(): void
	{
		$fork = TProcessFork::fork(fn () => 2);
		$observed = [];
		$fork->attachEventHandler('onExit', function ($sender, $code) use (&$observed) {
			$observed[] = $code;
		});
		$fork->wait();
		$fork->poll();   // a second reap must not raise onExit again
		self::assertSame([2], $observed, 'onExit fires once, carrying the exit code.');
	}

	public function testKillStopsALongRunningChild(): void
	{
		$fork = TProcessFork::fork(function () {
			while (true) {
				usleep(50000);
			}
		});
		self::assertTrue($fork->getIsRunning());
		self::assertTrue($fork->kill());
		$fork->wait();
		self::assertSame(TProcessFork::STATE_EXITED, $fork->getState());
		self::assertFalse($fork->getIsRunning());
	}

	public function testSignalsAreNoOpOnAReapedChild(): void
	{
		$fork = TProcessFork::fork(fn () => 0);
		$fork->wait();
		self::assertFalse($fork->terminate(), 'A reaped child cannot be signaled.');
		self::assertFalse($fork->kill());
	}

	public function testAsyncIsOffByDefault(): void
	{
		$fork = TProcessFork::fork(fn () => 0);
		self::assertFalse($fork->getAsync());
		$fork->wait();
	}

	public function testChannelAwareWaitDrainsAndDoesNotDeadlock(): void
	{
		// A channel-backed fork must drain the channel while waiting; a non-draining wait would
		// deadlock when the child writes more than a pipe buffer holds.
		$fork = TProcessFork::fork(function (TProcessFork $self) {
			$self->getChannel()->write(str_repeat('x', 512 * 1024));   // 512 KiB > pipe buffer
			return 0;
		}, channel: true);
		self::assertSame(0, $fork->wait());
		self::assertSame(TProcessFork::STATE_EXITED, $fork->getState());
	}

	public function testEarlyChannelCloseDoesNotBlockAnExternalReactor(): void
	{
		$reactor = new TSocketReactor();
		$fork = TProcessFork::start(channel: true);
		if ($fork->getIsChild()) {
			// The child always exits; a throw (e.g. a signal converted to an exception during the
			// sleep) must never return into PHPUnit.
			try {
				$fork->getChannel()->close();   // close the channel early, then keep working
				usleep(800000);
				exit(6);
			} catch (\Throwable $e) {
				exit(1);
			}
		}
		$fork->register($reactor);

		// Drain to the end of stream: the channel closes, but the child still works.
		$deadline = microtime(true) + 3.0;
		while ($fork->getChannel()->isOpen() && microtime(true) < $deadline) {
			$reactor->tick(0.05);
		}
		self::assertNull($fork->getExitCode(), 'The end of stream does not block on the still-working child.');
		self::assertTrue($fork->getIsRunning(), 'The child keeps working after closing its channel.');
		self::assertNotSame([], $reactor->getIdentifiers(), 'The exit watch stays on the loop.');

		// The exit watch captures the exit without any blocking waitpid in the loop.
		$deadline = microtime(true) + 5.0;
		while ($fork->getState() !== TProcessFork::STATE_EXITED && microtime(true) < $deadline) {
			$reactor->tick(0.05);
		}
		self::assertSame(6, $fork->getExitCode(), 'The loop poll reaps the exit after the early close.');
		$reactor->tick(0);   // the exit watch is removed on the iteration after the reap
		self::assertSame([], $reactor->getIdentifiers(), 'The exit watch is removed once the child is reaped.');
	}

	public function testWaitInAWorkerFiberLetsOtherFibersRun(): void
	{
		$fork = TProcessFork::fork(function () {
			usleep(150000);
			return 4;
		});
		$waiting = TAsync::run(fn () => $fork->wait());
		$other = TAsync::run(function () {
			TAsync::sleep(0.01);
			return 'ran';
		});
		self::assertSame('ran', $other->await(), 'Another fiber runs while wait() is suspended.');
		self::assertFalse($waiting->isComplete(), 'The child is still running.');
		self::assertSame(4, $waiting->await());
		self::assertSame([], TAsync::getLoop()->getIdentifiers(), 'The wait leaves no callback on the loop.');
	}

	public function testRegisterOnTheDefaultLoopReapsWhenTheLoopRuns(): void
	{
		$fork = TProcessFork::fork(function (TProcessFork $self) {
			$self->getChannel()->write('bye');
			return 2;
		}, channel: true);
		$fork->register(TAsync::getLoop());
		TAsync::getLoop()->run();   // returns once the channel drains and the exit watch is removed
		self::assertSame(TProcessFork::STATE_EXITED, $fork->getState());
		self::assertSame(2, $fork->getExitCode());
	}

	public function testSynchronousReapWhileAsyncDetachesTheDispatcherHandler(): void
	{
		$created = TSignalsDispatcher::singleton(false) === null;
		$dispatcher = TSignalsDispatcher::singleton();
		$priorAsync = TSignalsDispatcher::setAsyncSignals(false);   // off, so wait() reaps deterministically
		try {
			$fork = TProcessFork::fork(fn () => 0);
			$fork->setAsync(true);
			$pid = $fork->getProcessId();
			self::assertTrue($dispatcher->hasPidHandler($pid), 'Async registers a PID handler.');

			self::assertSame(0, $fork->wait(), 'A synchronous reap while async is on.');

			self::assertFalse($dispatcher->hasPidHandler($pid), 'captureExit detaches the handler however the child is reaped.');
			self::assertFalse($fork->getAsync(), 'Async is cleared once the child is reaped.');
		} finally {
			$created ? $dispatcher->detach() : TSignalsDispatcher::setAsyncSignals($priorAsync);
		}
	}

	public function testDefaultAsyncConstantEnablesAsyncOnFork(): void
	{
		$created = TSignalsDispatcher::singleton(false) === null;
		$dispatcher = TSignalsDispatcher::singleton();
		$priorAsync = TSignalsDispatcher::setAsyncSignals(false);
		try {
			$fork = AsyncByDefaultProcessFork::fork(fn () => 0);
			self::assertTrue($fork->getAsync(), 'DEFAULT_ASYNC enables async reaping on the parent after fork.');
			self::assertTrue($dispatcher->hasPidHandler($fork->getProcessId()), 'A PID handler is registered on fork.');

			$fork->wait();
			self::assertFalse($fork->getAsync());
			self::assertFalse($dispatcher->hasPidHandler($fork->getProcessId()));
		} finally {
			$created ? $dispatcher->detach() : TSignalsDispatcher::setAsyncSignals($priorAsync);
		}
	}

	public function testSerializeExcludesAClosureBody()
	{
		$fork = new TProcessFork();
		PradoUnit::setProp($fork, '_body', fn () => 1);

		$payload = serialize($fork);

		self::assertStringNotContainsString('_body', $payload);
		self::assertNull(PradoUnit::getProp(unserialize($payload), '_body'));
	}

	/**
	 * Makes a handle the child side of a fork in this process, with one end of a socket pair as its
	 * channel.
	 * @param TProcessFork $fork The handle.
	 * @param ?callable $body The child body.
	 * @return TSocketStream The parent's end of the channel.
	 */
	private static function asChild(TProcessFork $fork, ?callable $body = null): TSocketStream
	{
		[$parentEnd, $childEnd] = TSocketStream::pair();
		PradoUnit::setProp($fork, '_isChild', true);
		PradoUnit::setProp($fork, '_pid', getmypid());
		PradoUnit::setProp($fork, '_channel', $childEnd);
		PradoUnit::setProp($fork, '_body', $body);
		return $parentEnd;
	}

	public function testExecuteExitsWithTheBodyCode(): void
	{
		$fork = new InProcessChildFork();
		$parentEnd = self::asChild($fork, fn () => 9);
		PradoUnit::invoke($fork, 'execute');
		self::assertSame(9, $fork->exitedWith, 'The child exits with the code the body returns.');
		$parentEnd->close();

		$fork = new InProcessChildFork();
		$parentEnd = self::asChild($fork, fn () => 'not an int');
		PradoUnit::invoke($fork, 'execute');
		self::assertSame(0, $fork->exitedWith, 'A body that returns no int exits with 0.');
		$parentEnd->close();

		$fork = new InProcessChildFork();
		$parentEnd = self::asChild($fork);
		PradoUnit::invoke($fork, 'execute');
		self::assertSame(0, $fork->exitedWith, 'No body exits with 0.');
		$parentEnd->close();
	}

	public function testExecuteExitsWithTheSoftwareCodeWhenTheBodyThrows(): void
	{
		$fork = new InProcessChildFork();
		$parentEnd = self::asChild($fork, function () {
			throw new \RuntimeException('child failure');
		});
		PradoUnit::invoke($fork, 'execute');
		self::assertSame(TProcessFork::EXIT_EXCEPTION, $fork->exitedWith, 'An uncaught exception exits with EX_SOFTWARE.');
		$parentEnd->close();
	}

	public function testWriteChannelWritesAcrossShortWritesAndStopsWhenNothingIsWritten(): void
	{
		$fork = new InProcessChildFork();
		$parentEnd = self::asChild($fork);
		$channel = $fork->getChannel();
		$payload = str_repeat('x', 1 << 20);
		$channel->setBlocking(false);
		$parentEnd->setBlocking(false);

		$channel->attachBehavior('zero', new ZeroWriteBehavior());
		PradoUnit::invoke($fork, 'writeChannel', 'zero');   // returns at the first write reported as zero bytes
		$channel->detachBehavior('zero');
		self::assertSame('zero', $parentEnd->read(16), 'The write reported as zero bytes is not retried.');

		PradoUnit::invoke($fork, 'writeChannel', $payload);   // a short write, then a full buffer
		$received = '';
		while (($chunk = $parentEnd->read(65536)) !== '') {
			$received .= $chunk;
		}
		self::assertGreaterThan(0, strlen($received), 'The bytes that fit the socket buffer are sent.');
		self::assertLessThan(strlen($payload), strlen($received), 'A full non-blocking channel ends the write.');
		$parentEnd->close();
		$channel->close();

		$bare = new InProcessChildFork();
		PradoUnit::invoke($bare, 'writeChannel', 'ignored');   // no channel: a no-op
		self::assertNull($bare->getChannel());
	}

	public function testChildSideHandleGuards(): void
	{
		$fork = new InProcessChildFork();
		$parentEnd = self::asChild($fork);
		self::assertTrue($fork->getIsChild());
		self::assertFalse($fork->getIsParent());
		self::assertTrue($fork->getIsRunning(), 'The child reports itself running.');
		self::assertNull($fork->wait(), 'A child has no child to wait on.');
		self::assertNull($fork->poll());
		self::assertFalse($fork->terminate());
		self::assertFalse($fork->kill());
		$reactor = new TSocketReactor();
		$fork->register($reactor);
		self::assertSame([], $reactor->getIdentifiers(), 'A child does not drain its own channel.');
		$fork->setAsync(true);
		self::assertFalse((bool) TSignalsDispatcher::singleton(false)?->hasPidHandler(getmypid()), 'A child registers no PID handler.');
		$fork->setAsync(false);
		$parentEnd->close();
		$fork->getChannel()->close();
	}

	public function testHandleWithoutAChildGuards(): void
	{
		$fork = new TProcessFork();
		self::assertFalse($fork->getIsChild());
		self::assertFalse($fork->getIsParent(), 'A handle with no PID is not a parent.');
		self::assertFalse($fork->getIsRunning());
		self::assertNull($fork->wait());
		self::assertNull($fork->poll());
		self::assertFalse($fork->terminate());
		self::assertFalse($fork->kill());
		$fork->exit(3);   // a no-op outside the child
		$reactor = new TSocketReactor();
		$fork->register($reactor);
		self::assertSame([], $reactor->getIdentifiers(), 'A fork without a channel registers nothing.');
		self::assertTrue($fork->setAsync(true)->getAsync(), 'Async is recorded without a child to register.');
		$fork->setAsync(false);
	}

	public function testExitedHandleGuards(): void
	{
		$fork = TProcessFork::fork(fn () => 3);
		self::assertSame(3, $fork->wait());
		self::assertSame(3, $fork->wait(), 'A second wait returns the recorded code.');
		self::assertSame(3, $fork->poll());
		self::assertFalse($fork->getIsRunning());
		self::assertFalse($fork->terminate());
		self::assertFalse($fork->kill());
		PradoUnit::invoke($fork, 'watchExit');   // exited: a no-op
		self::assertSame([], PradoUnit::getProp($fork, '_exitCallbackIds'));
		$exits = 0;
		$fork->attachEventHandler('onExit', function () use (&$exits) {
			$exits++;
		});
		PradoUnit::invoke($fork, 'captureExit', 99);
		self::assertSame(3, $fork->getExitCode(), 'A second capture keeps the first exit code.');
		self::assertSame(0, $exits, 'A second capture raises no onExit.');
	}

	public function testTerminateSignalsARunningChild(): void
	{
		$fork = TProcessFork::fork(function () {
			while (true) {
				usleep(20000);
			}
		});
		self::assertTrue($fork->terminate(), 'The running child is signaled.');
		$fork->wait();
		self::assertSame(128 + SIGTERM, $fork->getExitCode(), 'The child ends on SIGTERM.');
	}

	public function testSetAsyncOffDetachesThePidHandler(): void
	{
		$created = TSignalsDispatcher::singleton(false) === null;
		$dispatcher = TSignalsDispatcher::singleton();
		$priorAsync = TSignalsDispatcher::setAsyncSignals(false);
		try {
			$fork = TProcessFork::fork(function () {
				usleep(100000);
				return 0;
			});
			$fork->setAsync(true);
			self::assertTrue($dispatcher->hasPidHandler($fork->getProcessId()));
			$fork->setAsync(false);
			self::assertFalse($dispatcher->hasPidHandler($fork->getProcessId()), 'Async off detaches the PID handler.');
			self::assertSame(0, $fork->wait());
		} finally {
			$created ? $dispatcher->detach() : TSignalsDispatcher::setAsyncSignals($priorAsync);
		}
	}

	public function testReapFromSignalReadsTheReapedStatus(): void
	{
		$withStatus = new TProcessFork();
		$withStatus->reapFromSignal(null, new ReapedStatusParameter(['status' => 2 << 8]));
		self::assertSame(2, $withStatus->getExitCode(), 'The exit code comes from the reaped status.');
		self::assertSame(TProcessFork::STATE_EXITED, $withStatus->getState());

		$noStatus = new TProcessFork();
		$noStatus->reapFromSignal(null, new ReapedStatusParameter(['pid' => 1]));
		self::assertSame(0, $noStatus->getExitCode(), 'A parameter without a status reads as a zero exit.');

		$scalar = new TProcessFork();
		$scalar->reapFromSignal(null, new ReapedStatusParameter('status'));
		self::assertSame(0, $scalar->getExitCode(), 'A parameter that is not an array reads as a zero exit.');

		$noParameter = new TProcessFork();
		$noParameter->reapFromSignal(null, null);
		self::assertSame(0, $noParameter->getExitCode(), 'No parameter reads as a zero exit.');

		$plain = new TProcessFork();
		$plain->reapFromSignal(null, new \stdClass());
		self::assertSame(0, $plain->getExitCode(), 'A parameter without getParameter() reads as a zero exit.');
	}

	public function testDrainTreatsAFailedReadAsTheChildClosing(): void
	{
		$fork = new TProcessFork();
		[$parentEnd, $childEnd] = TSocketStream::pair();
		$parentEnd->close();   // a read of the closed channel throws
		PradoUnit::setProp($fork, '_channel', $parentEnd);
		PradoUnit::invoke($fork, 'drainChannel');
		self::assertSame(TProcessFork::STATE_RUNNING, $fork->getState(), 'No child was reaped.');
		self::assertSame([], PradoUnit::getProp($fork, '_exitCallbackIds'), 'Without a loop there is no exit watch.');
		$childEnd->close();
	}

	public function testWriteChannelOfNothingOrOfWhatFitsWritesOnce(): void
	{
		$fork = new InProcessChildFork();
		$parentEnd = self::asChild($fork);
		PradoUnit::invoke($fork, 'writeChannel', '');   // nothing to write
		PradoUnit::invoke($fork, 'writeChannel', 'abc');   // fits the buffer in one write
		$fork->getChannel()->close();
		self::assertSame('abc', $parentEnd->getContents());
		$parentEnd->close();
	}

	public function testCompletedExitIsRaisedOnce(): void
	{
		$fork = new TProcessFork();
		PradoUnit::setProp($fork, '_state', TProcessFork::STATE_EXITED);
		PradoUnit::setProp($fork, '_exitRaised', true);
		$exits = 0;
		$fork->attachEventHandler('onExit', function () use (&$exits) {
			$exits++;
		});
		PradoUnit::invoke($fork, 'completeExit');
		self::assertSame(0, $exits, 'An exit already raised is not raised again.');
	}

	public function testRegisterTwiceWatchesTheChannelOnce(): void
	{
		$reactor = new TSocketReactor();
		$fork = TProcessFork::fork(fn () => 0, channel: true);
		$fork->register($reactor);
		$fork->register($reactor);
		self::assertCount(1, $reactor->getIdentifiers(), 'A registered fork is not registered again.');
		self::assertSame(0, $fork->wait());
	}

	public function testSetAsyncToItsCurrentValueChangesNothing(): void
	{
		$fork = TProcessFork::fork(fn () => 0);
		$fork->setAsync(false);
		self::assertFalse($fork->getAsync());
		if (TSignalsDispatcher::singleton(false) === null) {
			PradoUnit::setProp($fork, '_async', true);   // async without a dispatcher to detach from
			$fork->setAsync(false);
			self::assertNull(TSignalsDispatcher::singleton(false), 'Turning async off creates no dispatcher.');
		}
		self::assertSame(0, $fork->wait());
	}

	public function testGetIsRunningReapsAChildThatExited(): void
	{
		$fork = TProcessFork::fork(fn () => 6);
		$deadline = microtime(true) + 5.0;
		while ($fork->getIsRunning() && microtime(true) < $deadline) {
			usleep(10000);
		}
		self::assertSame(TProcessFork::STATE_EXITED, $fork->getState(), 'getIsRunning() reaps the exited child.');
		self::assertSame(6, $fork->getExitCode());
	}

	public function testSeveralFibersWaitOnOneFork(): void
	{
		$fork = TProcessFork::fork(function () {
			usleep(100000);
			return 8;
		});
		$first = TAsync::run(fn () => $fork->wait());
		$second = TAsync::run(fn () => $fork->wait());
		self::assertSame(8, $first->await(), 'The first waiter is released.');
		self::assertSame(8, $second->await(), 'Every waiter is released.');
	}

	public function testForkOfAChannelSubclassThatReapsAsynchronously(): void
	{
		$created = TSignalsDispatcher::singleton(false) === null;
		$dispatcher = TSignalsDispatcher::singleton();
		$priorAsync = TSignalsDispatcher::setAsyncSignals(false);
		try {
			$withChannel = AsyncByDefaultProcessFork::fork(function (TProcessFork $self) {
				$self->getChannel()->write('hi');
				return 0;
			}, channel: true);
			$required = AsyncByDefaultResultFork::fork(fn () => 'async result');
			self::assertTrue($withChannel->getAsync());
			self::assertTrue($required->getAsync(), 'A subclass that requires a channel also reaps asynchronously.');
			self::assertSame(0, $withChannel->wait());
			self::assertSame(0, $required->wait());
			self::assertSame('async result', $required->getResult());
		} finally {
			$created ? $dispatcher->detach() : TSignalsDispatcher::setAsyncSignals($priorAsync);
		}
	}

	public function testAsyncReapWhileTheChannelDrainsWaitsForTheEndOfStream(): void
	{
		$created = TSignalsDispatcher::singleton(false) === null;
		$dispatcher = TSignalsDispatcher::singleton();
		$priorAsync = TSignalsDispatcher::setAsyncSignals(false);
		try {
			$reactor = new TSocketReactor();
			$fork = TProcessFork::fork(function (TProcessFork $self) {
				$self->getChannel()->write('last words');
				return 0;
			}, channel: true);
			$fork->setAsync(true);
			$fork->register($reactor);
			$exits = 0;
			$fork->attachEventHandler('onExit', function () use (&$exits) {
				$exits++;
			});
			$deadline = microtime(true) + 5.0;
			while ($fork->poll() === null && microtime(true) < $deadline) {
				usleep(10000);   // reap without running the loop, so the channel is still registered
			}
			self::assertSame(TProcessFork::STATE_EXITED, $fork->getState());
			self::assertFalse($fork->getAsync(), 'The reap detaches the asynchronous handler.');
			self::assertSame(0, $exits, 'onExit waits for the channel to end.');

			$deadline = microtime(true) + 5.0;
			while ($exits === 0 && microtime(true) < $deadline) {
				$reactor->tick(0.05);
			}
			self::assertSame(1, $exits, 'The end of stream raises onExit.');
		} finally {
			$created ? $dispatcher->detach() : TSignalsDispatcher::setAsyncSignals($priorAsync);
		}
	}

	/**
	 * The states the channel can end in.
	 * @return array<string, array{0: bool, 1: bool, 2: string}> Whether the read fails, whether
	 *   the channel is registered on a loop, and the child's state at the end of stream.
	 */
	public static function channelEndProvider(): array
	{
		$cases = [];
		foreach ([false, true] as $readFails) {
			foreach ([false, true] as $registered) {
				foreach (['recorded', 'running', 'exited'] as $child) {
					$cases[($readFails ? 'failed read' : 'end of stream') . ', ' . ($registered ? 'registered' : 'unregistered') . ', ' . $child] = [$readFails, $registered, $child];
				}
			}
		}
		return $cases;
	}

	/**
	 * @dataProvider channelEndProvider
	 * @param bool $readFails Whether the read of the channel throws.
	 * @param bool $registered Whether the channel is registered on a loop.
	 * @param string $child 'recorded' (exit recorded), 'running' (no child to reap), or 'exited'
	 *   (an exited child the end of stream reaps).
	 */
	public function testChannelEnd(bool $readFails, bool $registered, string $child): void
	{
		$fork = $child === 'exited' ? TProcessFork::fork(fn () => 0) : new TProcessFork();
		[$parentEnd, $childEnd] = TSocketStream::pair();
		$childEnd->close();   // the child's end is closed: the parent reads the end of stream
		PradoUnit::setProp($fork, '_channel', $parentEnd);
		$reactor = new TSocketReactor();
		if ($registered) {
			$fork->register($reactor);
		}
		if ($child === 'recorded') {
			PradoUnit::setProp($fork, '_state', TProcessFork::STATE_EXITED);
			PradoUnit::setProp($fork, '_exitCode', 0);
		} elseif ($child === 'exited') {
			self::awaitExitUnreaped(PradoUnit::getProp($fork, '_pid'));
		}
		if ($readFails) {
			$parentEnd->getResource() !== null && fclose($parentEnd->getResource());
		}
		$exits = 0;
		$fork->attachEventHandler('onExit', function () use (&$exits) {
			$exits++;
		});

		PradoUnit::invoke($fork, 'drainChannel');

		self::assertNull(PradoUnit::getProp($fork, '_channelCallbackId'), 'The channel is no longer drained.');
		if ($child === 'running') {
			self::assertSame(TProcessFork::STATE_RUNNING, $fork->getState());
			self::assertSame($registered, PradoUnit::getProp($fork, '_exitCallbackIds') !== [], 'A loop watches for the exit.');
		} else {
			self::assertSame(TProcessFork::STATE_EXITED, $fork->getState());
			self::assertSame(1, $exits, 'The exit completes at the end of stream.');
		}
		foreach ($reactor->getIdentifiers() as $id) {
			$reactor->cancel($id);
		}
		PradoUnit::invoke($fork, 'unwatchExit');
	}

	/**
	 * Waits until a child has exited and is not yet reaped, without reaping it, or until the timeout.
	 * Linux reads the state from `/proc`; other systems ask `ps`.  A child no longer listed counts as exited.
	 * @param int $pid The child's process id.
	 * @param float $timeout The seconds to wait at most.
	 */
	private static function awaitExitUnreaped(int $pid, float $timeout = 10.0): void
	{
		$deadline = microtime(true) + $timeout;
		do {
			if (is_readable("/proc/{$pid}/stat")) {
				$stat = (string) @file_get_contents("/proc/{$pid}/stat");
				$state = $stat === '' ? '' : substr($stat, strrpos($stat, ')') + 2, 1);
			} else {
				$state = substr(trim((string) shell_exec('ps -o stat= -p ' . $pid)), 0, 1);
			}
			if ($state === 'Z' || $state === '') {
				return;
			}
			usleep(10000);
		} while (microtime(true) < $deadline);
	}
}

/** A result fork that reaps asynchronously by default. */
class AsyncByDefaultResultFork extends \Prado\IO\Process\TResultProcessFork
{
	protected const DEFAULT_ASYNC = true;
}
