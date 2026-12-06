<?php

namespace Prado\Test\Unit\IO\Async;

use Prado\IO\Async\TLoopSuspension;
use Prado\IO\Socket\TSocketReactor;

class TLoopSuspensionTest extends \PHPUnit\Framework\TestCase
{
	public function testIsPendingWhileSuspended(): void
	{
		$reactor = new TSocketReactor();
		$suspension = new TLoopSuspension($reactor);
		self::assertFalse($suspension->isPending());
		$pending = null;
		$reactor->defer(function () use ($suspension, &$pending) {
			$pending = $suspension->isPending();
			$suspension->resume('done');
		});
		self::assertSame('done', $suspension->suspend());
		self::assertTrue($pending, 'The suspension is pending while the main fiber waits.');
		self::assertFalse($suspension->isPending());
	}

	public function testSuspendFromAnotherFiberThrows(): void
	{
		$suspension = new TLoopSuspension(new TSocketReactor());   // belongs to the main fiber
		$fiber = new \Fiber(function () use ($suspension) {
			try {
				$suspension->suspend();
			} catch (\Error $e) {
				return $e->getMessage();
			}
			return null;
		});
		$fiber->start();
		self::assertSame('Must not call suspend() from another fiber', $fiber->getReturn());
	}

	public function testAResumeOfAFiberResumedElsewhereIsDropped(): void
	{
		$reactor = new TSocketReactor();
		$suspension = null;
		$fiber = new \Fiber(function () use ($reactor, &$suspension) {
			$suspension = new TLoopSuspension($reactor);
			return $suspension->suspend();
		});
		$fiber->start();
		$suspension->resume('from the loop');   // queued on the loop
		$fiber->resume('directly');   // the fiber ends before the loop runs
		$reactor->tick(0);   // the queued resume finds the fiber no longer suspended
		self::assertSame('directly', $fiber->getReturn());
		self::assertTrue($reactor->isEmpty());
	}

	public function testASuspendThatCannotSwitchFibersIsNotLeftPending(): void
	{
		if (PHP_VERSION_ID >= 80400) {
			self::markTestSkipped('PHP 8.4 and later switch fibers inside a destructor.');
		}
		$reactor = new TSocketReactor();
		$caught = null;
		$suspension = null;
		$fiber = new \Fiber(function () use ($reactor, &$caught, &$suspension) {
			$object = new class ($reactor, $caught, $suspension) {
				public function __construct(private TSocketReactor $reactor, private ?\Throwable &$caught, private ?TLoopSuspension &$suspension)
				{
				}

				public function __destruct()
				{
					$this->suspension = new TLoopSuspension($this->reactor);
					try {
						$this->suspension->suspend();
					} catch (\FiberError $e) {
						$this->caught = $e;
					}
				}
			};
			unset($object);
		});
		$fiber->start();
		self::assertInstanceOf(\FiberError::class, $caught, 'A destructor cannot switch fibers before PHP 8.4.');
		self::assertFalse($suspension->isPending(), 'The failed suspend leaves the suspension reusable.');
	}
}
