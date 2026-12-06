<?php

namespace Prado\Test\Unit\IO\Async;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\IO\Async\IEventLoop;
use Prado\IO\Async\TRevoltEventLoop;
use Revolt\EventLoop;
use Revolt\EventLoop\Driver\StreamSelectDriver;
use Revolt\EventLoop\Driver\TracingDriver;

/**
 * Runs the IEventLoop conformance suite against TRevoltEventLoop, plus the adapter's own seams.
 */
class TRevoltEventLoopTest extends EventLoopConformanceTestCase
{
	protected function createLoop(): IEventLoop
	{
		return new TRevoltEventLoop();
	}

	protected function createChildLoop(): IEventLoop
	{
		TRevoltEventLoop::installFreshDriver();
		return new TRevoltEventLoop();
	}

	public function testInstancesShareTheProcessWideDriver(): void
	{
		$other = new TRevoltEventLoop();
		$id = $other->delay(10, fn () => null);
		self::assertContains($id, $this->loop->getIdentifiers(), 'Every instance addresses the same Revolt driver.');
		self::assertContains($id, EventLoop::getIdentifiers());
		$this->loop->cancel($id);
		self::assertNotContains($id, $other->getIdentifiers());
	}

	public function testCancellingTheLastSignalCallbackFromItsOwnCallbackRestoresThePriorHandler(): void
	{
		if (!function_exists('pcntl_signal') || !function_exists('posix_kill')) {
			self::markTestSkipped('pcntl and posix are required to raise a signal.');
		}
		$original = pcntl_signal_get_handler(SIGUSR1);
		$prior = static function (int $signal): void {
		};
		pcntl_signal(SIGUSR1, $prior);
		try {
			$ran = 0;
			$this->loop->onSignal(SIGUSR1, function (string $id) use (&$ran): void {
				$ran++;
				$this->loop->cancel($id);
			});
			$this->loop->delay(0, fn () => posix_kill(posix_getpid(), SIGUSR1));
			$this->loop->run();
			self::assertSame(1, $ran, 'The signal callback ran once.');
			self::assertSame($prior, pcntl_signal_get_handler(SIGUSR1), 'The prior handler returns when the callback cancels itself.');
		} finally {
			pcntl_signal(SIGUSR1, $original);
		}
	}

	public function testErrorHandlerIsTheRevoltErrorHandler(): void
	{
		$handler = fn (\Throwable $e) => null;
		$this->loop->setErrorHandler($handler);
		self::assertNotNull(EventLoop::getErrorHandler(), 'The handler is installed on the driver.');
		self::assertNotNull($this->loop->getErrorHandler());
		$this->loop->setErrorHandler(null);
		self::assertNull(EventLoop::getErrorHandler());
	}

	public function testCancellingTheLastSignalCallbackRestoresThePriorHandler(): void
	{
		if (!function_exists('pcntl_signal')) {
			self::markTestSkipped('pcntl is required for signal callbacks.');
		}
		$original = pcntl_signal_get_handler(SIGUSR1);
		$prior = static function (int $signal): void {
		};
		pcntl_signal(SIGUSR1, $prior);
		try {
			$id = $this->loop->onSignal(SIGUSR1, fn () => null);
			$this->loop->delay(0, fn () => $this->loop->stop());   // a lone signal callback keeps run() alive
			$this->loop->run();   // the driver installs its handler as the loop activates the callback
			self::assertNotSame($prior, pcntl_signal_get_handler(SIGUSR1), 'The driver holds the signal while a callback is registered.');
			$this->loop->cancel($id);
			self::assertSame($prior, pcntl_signal_get_handler(SIGUSR1), 'The prior handler returns once the last callback is cancelled.');
		} finally {
			pcntl_signal(SIGUSR1, $original);
		}
	}

	public function testRunFromAWorkerFiberThrows(): void
	{
		$fiber = new \Fiber(function (): ?string {
			try {
				$this->loop->run();
				return null;
			} catch (\Error $e) {
				return $e->getMessage();
			}
		});
		$fiber->start();
		self::assertNotNull($fiber->getReturn(), 'Revolt refuses run() inside a fiber.');
	}

	public function testRepeatRejectsANegativeInterval(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		$this->loop->repeat(-1, fn () => null);
	}

	public function testOnReadableWatchesARawResource(): void
	{
		[$a, $b] = stream_socket_pair(PHP_OS_FAMILY === 'Windows' ? STREAM_PF_INET : STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
		$seen = null;
		$this->loop->onReadable($a, function (string $id, $stream) use (&$seen) {
			$seen = $stream;
			$this->loop->cancel($id);
		});
		fwrite($b, 'x');
		$this->loop->run();
		self::assertSame($a, $seen, 'A raw resource is passed back as registered.');
		fclose($a);
		fclose($b);
	}

	public function testCancellingOneOfSeveralSignalsKeepsTheOthers(): void
	{
		if (!function_exists('pcntl_signal') || !function_exists('posix_kill')) {
			self::markTestSkipped('pcntl and posix are required to raise a signal.');
		}
		$originals = [SIGUSR1 => pcntl_signal_get_handler(SIGUSR1), SIGUSR2 => pcntl_signal_get_handler(SIGUSR2)];
		try {
			$ran = 0;
			$this->loop->onSignal(SIGUSR1, function (string $id) use (&$ran): void {
				$ran++;
				$this->loop->cancel($id);
			});
			$second = $this->loop->onSignal(SIGUSR2, fn () => null);
			$this->loop->delay(0, fn () => $this->loop->stop());
			$this->loop->run();   // the driver installs its handlers

			posix_kill(posix_getpid(), SIGUSR1);
			pcntl_signal_dispatch();   // caught outside the loop: the driver queues it
			$this->loop->cancel($second);   // the queued SIGUSR1 still has a callback and stays queued
			$this->loop->delay(0.05, fn () => null);
			$this->loop->run();
			self::assertSame(1, $ran, 'The queued signal is delivered after another signal is cancelled.');
		} finally {
			foreach ($originals as $signal => $handler) {
				pcntl_signal($signal, $handler);
			}
		}
	}

	public function testInstallFreshDriverReplacesAnIdleDriver(): void
	{
		$before = EventLoop::getDriver();
		$id = $this->loop->delay(10, fn () => null);
		TRevoltEventLoop::installFreshDriver();
		self::assertNotSame($before, EventLoop::getDriver(), 'An idle driver is replaced.');
		self::assertNotContains($id, $this->loop->getIdentifiers());
	}

	public function testInstallFreshDriverInsideACallbackEmptiesTheRunningDriver(): void
	{
		$before = EventLoop::getDriver();
		$timer = $this->loop->delay(10, fn () => null);
		$handler = fn (\Throwable $e) => null;
		$this->loop->setErrorHandler($handler);
		$this->loop->defer(fn () => TRevoltEventLoop::installFreshDriver());
		$this->loop->run();
		self::assertSame($before, EventLoop::getDriver(), 'A driver running its callbacks cannot be replaced.');
		self::assertNotContains($timer, $this->loop->getIdentifiers(), 'Its callbacks are cancelled.');
		self::assertNull($this->loop->getErrorHandler(), 'Its error handler is unset.');
	}

	public function testInstallFreshDriverInsideTheOnlyCallback(): void
	{
		$before = EventLoop::getDriver();
		$this->loop->defer(fn () => TRevoltEventLoop::installFreshDriver());
		$this->loop->run();
		self::assertSame($before, EventLoop::getDriver(), 'A driver with no other callback is kept inside a callback.');
	}

	public function testCancellingASignalCallbackBeforeTheLoopRunsLeavesTheHandler(): void
	{
		if (!function_exists('pcntl_signal')) {
			self::markTestSkipped('pcntl is required for signal callbacks.');
		}
		$original = pcntl_signal_get_handler(SIGUSR1);
		$prior = static function (int $signal): void {
		};
		pcntl_signal(SIGUSR1, $prior);
		try {
			$id = $this->loop->onSignal(SIGUSR1, fn () => null);
			$this->loop->cancel($id);   // the driver never installed its handler
			self::assertSame($prior, pcntl_signal_get_handler(SIGUSR1));
		} finally {
			pcntl_signal(SIGUSR1, $original);
		}
	}

	public function testCancellingOneOfTwoCallbacksOfASignalKeepsTheOther(): void
	{
		if (!function_exists('pcntl_signal')) {
			self::markTestSkipped('pcntl is required for signal callbacks.');
		}
		$original = pcntl_signal_get_handler(SIGUSR1);
		try {
			$first = $this->loop->onSignal(SIGUSR1, fn () => null);
			$second = $this->loop->onSignal(SIGUSR1, fn () => null);
			$timer = $this->loop->delay(10, fn () => null);
			$this->loop->disable($timer);   // a callback that is not a signal callback
			$this->loop->cancel($first);
			self::assertSame([$second, $timer], array_values(array_intersect($this->loop->getIdentifiers(), [$first, $second, $timer])));
			$this->loop->cancel($second);
			$this->loop->cancel($timer);
		} finally {
			pcntl_signal(SIGUSR1, $original);
		}
	}

	public function testInstallFreshDriverUnwindsAnInterruptedDriver(): void
	{
		$before = EventLoop::getDriver();
		$suspension = $this->loop->suspension();
		$this->loop->defer(fn () => $suspension->resume());
		$this->loop->delay(10, fn () => null);
		$suspension->suspend();   // the main fiber is resumed from inside the loop
		self::assertTrue($before->isRunning(), 'The interrupted driver still runs.');
		TRevoltEventLoop::installFreshDriver();
		self::assertFalse($before->isRunning(), 'The interrupted driver is unwound.');
		self::assertNotSame($before, EventLoop::getDriver(), 'Then it is replaced.');
	}

	public function testADriverOfAnotherClassIsReadThroughItsOwnState(): void
	{
		if (!function_exists('pcntl_signal')) {
			self::markTestSkipped('pcntl is required for signal callbacks.');
		}
		$original = EventLoop::getDriver();
		$prior = pcntl_signal_get_handler(SIGUSR1);
		EventLoop::setDriver(new TracingDriver(new StreamSelectDriver()));
		try {
			$fiber = new \Fiber(fn () => $this->loop->isRunning());
			$fiber->start();
			self::assertFalse($fiber->getReturn(), 'A fiber outside a driver of another class is not in the loop.');

			$id = $this->loop->onSignal(SIGUSR1, fn () => null);
			$this->loop->cancel($id);   // the queued signals of another driver class are left alone
			self::assertNotContains($id, $this->loop->getIdentifiers());
		} finally {
			EventLoop::setDriver($original);
			pcntl_signal(SIGUSR1, $prior);
		}
	}
}
