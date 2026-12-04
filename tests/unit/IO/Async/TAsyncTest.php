<?php

namespace Prado\Test\Unit\IO\Async;

use Prado\Exceptions\TCancelledException;
use Prado\IO\Async\IEventLoop;
use Prado\IO\Async\TAsync;
use Prado\IO\Async\TDeferred;
use Prado\IO\Async\TFuture;
use Prado\IO\Async\TRevoltEventLoop;
use Prado\IO\Socket\TSocketReactor;

class TAsyncTest extends \PHPUnit\Framework\TestCase
{
	protected function tearDown(): void
	{
		TAsync::setLoop(null);
	}

	public function testLoopDefaultsToRevoltAndAcceptsAnotherLoop(): void
	{
		TAsync::setLoop(null);
		self::assertInstanceOf(TRevoltEventLoop::class, TAsync::getLoop());
		$reactor = new TSocketReactor();
		TAsync::setLoop($reactor);
		self::assertSame($reactor, TAsync::getLoop());
	}

	public function testRunReturnsTheFutureOfTheFiber(): void
	{
		$future = TAsync::run(fn (int $a, int $b) => $a + $b, 2, 3);
		self::assertInstanceOf(TFuture::class, $future);
		self::assertTrue($future->isComplete(), 'A body that never suspends completes during run().');
		self::assertSame(5, $future->await());

		$failed = TAsync::run(fn () => throw new \RuntimeException('body'));
		self::assertTrue($failed->isRejected());
		$this->expectException(\RuntimeException::class);
		$failed->await();
	}

	public function testRunFibersInterleaveThroughSleep(): void
	{
		$order = [];
		$a = TAsync::run(function () use (&$order) {
			$order[] = 'a1';
			TAsync::sleep(0.02);
			$order[] = 'a2';
			return 'a';
		});
		$b = TAsync::run(function () use (&$order) {
			$order[] = 'b1';
			TAsync::sleep(0.01);
			$order[] = 'b2';
			return 'b';
		});
		self::assertSame(['a1', 'b1'], $order, 'Both fibers ran to their first sleep.');
		self::assertSame(['a' => 'a', 'b' => 'b'], TAsync::all(['a' => $a, 'b' => $b])->await());
		self::assertSame(['a1', 'b1', 'b2', 'a2'], $order, 'The shorter sleep resumes first.');
	}

	public function testAllRejectsWithTheFirstRejectionAndResolvesEmpty(): void
	{
		self::assertSame([], TAsync::all([])->await());
		$ok = new TDeferred();
		$bad = new TDeferred();
		$all = TAsync::all([$ok->getFuture(), $bad->getFuture()]);
		$bad->reject(new \LogicException('first'));
		self::assertTrue($all->isRejected(), 'all() rejects as soon as one input rejects.');
		$ok->resolve(1);
		$this->expectException(\LogicException::class);
		$all->await();
	}

	public function testAnyResolvesWithTheFirstValueAndRejectsWhenAllReject(): void
	{
		$slow = new TDeferred();
		$fast = new TDeferred();
		$any = TAsync::any([$slow->getFuture(), $fast->getFuture()]);
		$fast->resolve('fast');
		self::assertSame('fast', $any->await());
		$slow->resolve('slow');
		self::assertSame('fast', $any->await(), 'Later values are ignored.');

		$x = new TDeferred();
		$y = new TDeferred();
		$none = TAsync::any([$x->getFuture(), $y->getFuture()]);
		$x->reject(new \RuntimeException('x'));
		self::assertFalse($none->isComplete(), 'One rejection does not settle any().');
		$y->reject(new \RuntimeException('y'));
		self::assertTrue($none->isRejected());
		try {
			$none->await();
		} catch (\RuntimeException $e) {
			self::assertSame('y', $e->getMessage(), 'The last rejection is the result.');
		}
		self::assertTrue(TAsync::any([])->isRejected(), 'An empty any() rejects.');
	}

	public function testTimeoutRejectsWhenTheDeadlinePassesFirst(): void
	{
		$deferred = new TDeferred();
		$bounded = TAsync::timeout($deferred->getFuture(), 0.01);
		try {
			$bounded->await();
			self::fail('The deadline rejects the bounded future.');
		} catch (TCancelledException $e) {
			self::assertSame('async_timeout', $e->getErrorCode());
		}
		self::assertFalse($deferred->isComplete(), 'The input stays pending.');
	}

	public function testTimeoutPassesAResultThroughAndRemovesItsTimer(): void
	{
		$before = TAsync::getLoop()->getIdentifiers();
		$deferred = new TDeferred();
		$bounded = TAsync::timeout($deferred->getFuture(), 10);
		$deferred->resolve('in time');
		self::assertSame('in time', $bounded->await());
		self::assertSame($before, TAsync::getLoop()->getIdentifiers(), 'The timer is cancelled once the input completes.');
	}

	public function testSleepFromMainPausesAndRunsOtherCallbacks(): void
	{
		$other = false;
		TAsync::getLoop()->delay(0.005, function () use (&$other) {
			$other = true;
		});
		$start = microtime(true);
		TAsync::sleep(0.02);
		self::assertGreaterThanOrEqual(0.015, microtime(true) - $start);
		self::assertTrue($other, 'A main-fiber sleep runs the loop, so other due callbacks run.');
		TAsync::sleep(0);
		TAsync::sleep(-1);
	}

	public function testSleepOnTheReactorLoop(): void
	{
		$reactor = new TSocketReactor();
		TAsync::setLoop($reactor);
		$start = microtime(true);
		TAsync::sleep(0.01);
		self::assertGreaterThanOrEqual(0.005, microtime(true) - $start);
		self::assertSame([], $reactor->getIdentifiers(), 'The sleep leaves no timer behind.');

		$future = TAsync::run(function () {
			TAsync::sleep(0.01);
			return 'reactor';
		});
		self::assertSame('reactor', $future->await(), 'await() from main drives the reactor.');
	}

	public function testSleepInsideADestructorFallsBackToBlocking(): void
	{
		$elapsed = null;
		$object = new class ($elapsed) {
			public function __construct(private ?float &$elapsed)
			{
			}

			public function __destruct()
			{
				$start = microtime(true);
				TAsync::sleep(0.01);
				$this->elapsed = microtime(true) - $start;
			}
		};
		unset($object);
		self::assertNotNull($elapsed, 'The destructor ran.');
		self::assertGreaterThanOrEqual(0.005, $elapsed, 'A sleep where no fiber switch is possible still pauses.');
	}

	public function testSleepInsideADestructorInAWorkerFiberFallsBackToBlocking(): void
	{
		$elapsed = null;
		$future = TAsync::run(function () use (&$elapsed) {
			$object = new class ($elapsed) {
				public function __construct(private ?float &$elapsed)
				{
				}

				public function __destruct()
				{
					$start = microtime(true);
					TAsync::sleep(0.01);
					$this->elapsed = microtime(true) - $start;
				}
			};
			unset($object);
			return 'done';
		});
		self::assertSame('done', $future->await());
		self::assertGreaterThanOrEqual(0.005, $elapsed, 'The sleep pauses whether or not the fiber may switch.');
		self::assertSame([], TAsync::getLoop()->getIdentifiers(), 'No timer is left behind.');
	}

	public function testResetLoopForChildReplacesTheLoop(): void
	{
		$reactor = new TSocketReactor();
		TAsync::setLoop($reactor);
		TAsync::resetLoopForChild();
		self::assertInstanceOf(TSocketReactor::class, TAsync::getLoop());
		self::assertNotSame($reactor, TAsync::getLoop(), 'A loop of another class is replaced by a new instance.');

		$revolt = new TRevoltEventLoop();
		TAsync::setLoop($revolt);
		$id = $revolt->delay(10, fn () => null);
		TAsync::resetLoopForChild();
		self::assertSame($revolt, TAsync::getLoop(), 'A Revolt loop is kept; its driver is replaced.');
		self::assertNotContains($id, $revolt->getIdentifiers(), 'The fresh driver holds none of the old callbacks.');

		TAsync::setLoop(null);
		TAsync::resetLoopForChild();
		self::assertInstanceOf(TRevoltEventLoop::class, TAsync::getLoop(), 'No loop set stays the default.');
	}

	public function testAwaitWaitsOnTheFuture(): void
	{
		self::assertSame('value', TAsync::await(TFuture::complete('value')));
	}

	public function testAllAndAnyOfFuturesAlreadyComplete(): void
	{
		self::assertSame(['a' => 1, 'b' => 2], TAsync::all(['a' => TFuture::complete(1), 'b' => TFuture::complete(2)])->await(), 'all() of complete futures resolves at once.');
		$failure = new \RuntimeException('first');
		$all = TAsync::all([TFuture::error($failure), TFuture::error(new \RuntimeException('second'))]);
		self::assertSame($failure, $all->catch(fn ($e) => $e)->await(), 'all() keeps the first rejection.');

		self::assertSame(1, TAsync::any([TFuture::complete(1), TFuture::complete(2)])->await(), 'any() of complete futures resolves with the first.');
		$last = new \RuntimeException('last');
		$any = TAsync::any([TFuture::error(new \RuntimeException('one')), TFuture::error($last)]);
		self::assertSame($last, $any->catch(fn ($e) => $e)->await(), 'any() of rejected futures rejects with the last.');
		self::assertSame(2, TAsync::any([TFuture::error(new \RuntimeException('one')), TFuture::complete(2)])->await(), 'A rejection that is not the last does not end any().');
	}

	public function testAllAndAnyAcceptAGenerator(): void
	{
		$generate = function () {
			yield 'x' => TFuture::complete(1);
			yield 'y' => TFuture::complete(2);
		};
		self::assertSame(['x' => 1, 'y' => 2], TAsync::all($generate())->await());
		self::assertSame(1, TAsync::any($generate())->await());
	}

	public function testAllAndAnyOfOneFutureOrAnEmptyIterator(): void
	{
		$one = fn () => yield 'k' => TFuture::complete('v');
		self::assertSame([0 => 'v'], TAsync::all([TFuture::complete('v')])->await());
		self::assertSame(['k' => 'v'], TAsync::all($one())->await());
		self::assertSame([], TAsync::all(new \ArrayIterator([]))->await());
		self::assertSame('v', TAsync::any([TFuture::complete('v')])->await());
		self::assertSame('v', TAsync::any($one())->await());
		self::assertTrue(TAsync::any(new \ArrayIterator([]))->isRejected(), 'An empty iterator rejects as an empty array does.');
	}

	public function testTimeoutPassesARejectionThrough(): void
	{
		$deferred = new TDeferred();
		$bounded = TAsync::timeout($deferred->getFuture(), 10);
		$failure = new \RuntimeException('input');
		$deferred->reject($failure);
		self::assertSame($failure, $bounded->catch(fn ($e) => $e)->await(), 'A rejection before the deadline passes through.');
	}

	public function testTimeoutIgnoresAnInputCompletingAfterTheDeadline(): void
	{
		$deferred = new TDeferred();
		$bounded = TAsync::timeout($deferred->getFuture(), 0.001);
		self::assertInstanceOf(TCancelledException::class, $bounded->catch(fn ($e) => $e)->await());
		$deferred->resolve('late');
		self::assertTrue($bounded->isRejected(), 'The deadline stays the result.');
	}
}
