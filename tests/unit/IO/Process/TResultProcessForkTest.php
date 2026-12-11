<?php

namespace Prado\Test\Unit\IO\Process;

use Prado\IO\Process\TProcessFork;
use Prado\IO\Process\TResultProcessFork;
use Prado\IO\Socket\TSocketReactor;
use Prado\IO\Socket\TSocketStream;
use Prado\Test\Unit\PradoUnit;
use Prado\Util\Helpers\TProcessHelper;

/** A result fork whose child side runs in-process: exit() records the code instead of exiting. */
class InProcessResultFork extends TResultProcessFork
{
	public ?int $exitedWith = null;

	public function exit(int $code = 0): void
	{
		$this->exitedWith = $code;
	}
}

/** A result fork whose produce() returns without a callable, exercising the subclass hook. */
class FixedResultProcessFork extends TResultProcessFork
{
	protected function produce(): mixed
	{
		return ['from' => 'produce'];
	}
}

class TResultProcessForkTest extends \PHPUnit\Framework\TestCase
{
	protected function setUp(): void
	{
		if (!TProcessHelper::isForkable()) {
			$this->markTestSkipped('pcntl forking is not available.');
		}
	}

	public function testChildResultIsReturnedToTheParent()
	{
		$fork = TResultProcessFork::fork(fn () => ['rows' => 42, 'ok' => true]);
		self::assertSame(0, $fork->wait());
		self::assertTrue($fork->getHasResult());
		self::assertSame(['rows' => 42, 'ok' => true], $fork->getResult());
	}

	public function testScalarResult()
	{
		$fork = TResultProcessFork::fork(fn () => 'done');
		$fork->wait();
		self::assertSame('done', $fork->getResult());
		self::assertTrue($fork->getHasResult());
	}

	public function testLargeResultDoesNotDeadlock()
	{
		$big = str_repeat('0123456789abcdef', 131072);   // 2 MiB, well past a pipe buffer
		$fork = TResultProcessFork::fork(fn () => $big);
		self::assertSame(0, $fork->wait(), 'A draining wait does not deadlock on a large result.');
		self::assertSame($big, $fork->getResult());
	}

	public function testProduceOverrideWithoutACallable()
	{
		$fork = FixedResultProcessFork::fork();
		$fork->wait();
		self::assertSame(['from' => 'produce'], $fork->getResult());
	}

	public function testNullResultWithSuccessIsDistinctFromFailure()
	{
		$fork = TResultProcessFork::fork(fn () => null);
		self::assertSame(0, $fork->wait());
		self::assertTrue($fork->getHasResult(), 'A successful null result still counts as received.');
		self::assertNull($fork->getResult());
	}

	public function testNestedStructureRoundTripsBySerialization()
	{
		$obj = new \stdClass();
		$obj->name = 'child';
		$fork = TResultProcessFork::fork(fn () => ['list' => [1, 2.5, 'three'], 'obj' => $obj, 'utf8' => 'héllo']);
		$fork->wait();
		$result = $fork->getResult();
		self::assertSame([1, 2.5, 'three'], $result['list']);
		self::assertSame('child', $result['obj']->name, 'An object round-trips through serialization.');
		self::assertSame('héllo', $result['utf8']);
	}

	public function testAnExceptionLeavesNoResultAndANonZeroExit()
	{
		$fork = TResultProcessFork::fork(function () {
			throw new \RuntimeException('boom');
		});
		self::assertSame(TResultProcessFork::EXIT_EXCEPTION, $fork->wait());
		self::assertFalse($fork->getHasResult());
		self::assertNull($fork->getResult());
	}

	public function testResultCollectedThroughARegisteredReactor()
	{
		$reactor = new TSocketReactor();
		$fork = TResultProcessFork::fork(fn () => [1, 2, 3]);
		$exitCode = null;
		$fork->attachEventHandler('onExit', function ($sender, $code) use (&$exitCode) {
			$exitCode = $code;
		});
		$fork->register($reactor);

		$deadline = microtime(true) + 10.0;
		while ($exitCode === null && microtime(true) < $deadline) {   // onExit follows the reap once the channel ends
			$reactor->tick(0.1);
		}
		self::assertSame([1, 2, 3], $fork->getResult());
		self::assertSame(0, $exitCode, 'onExit fires once the channel ends and the child is reaped.');
	}

	public function testWaitAfterAReapingPollCollectsTheResult()
	{
		$fork = TResultProcessFork::fork(fn () => 'late');
		$deadline = microtime(true) + 5.0;
		while ($fork->poll() === null && microtime(true) < $deadline) {
			usleep(10000);
		}
		self::assertSame(TProcessFork::STATE_EXITED, $fork->getState(), 'poll() reaped the child.');
		self::assertFalse($fork->getHasResult(), 'The result is still in the channel.');

		self::assertSame(0, $fork->wait(), 'wait() drains the channel of a reaped child.');
		self::assertTrue($fork->getHasResult());
		self::assertSame('late', $fork->getResult());
	}

	public function testOnExitDuringWaitSeesTheResult()
	{
		$fork = TResultProcessFork::fork(function () {
			usleep(50000);
			return ['done' => true];
		});
		$atExit = null;
		$fork->attachEventHandler('onExit', function ($sender) use (&$atExit) {
			$atExit = $sender->getResult();
		});
		self::assertSame(0, $fork->wait());
		self::assertSame(['done' => true], $atExit, 'The result is decoded before onExit.');
	}

	/**
	 * Makes a handle the child side of a fork in this process, with one end of a socket pair as its
	 * channel.
	 * @param TResultProcessFork $fork The handle.
	 * @param ?callable $body The child body.
	 * @return TSocketStream The parent's end of the channel.
	 */
	private static function asChild(TResultProcessFork $fork, ?callable $body = null): TSocketStream
	{
		[$parentEnd, $childEnd] = TSocketStream::pair();
		PradoUnit::setProp($fork, '_isChild', true);
		PradoUnit::setProp($fork, '_pid', getmypid());
		PradoUnit::setProp($fork, '_channel', $childEnd);
		PradoUnit::setProp($fork, '_body', $body);
		return $parentEnd;
	}

	/**
	 * Decodes the bytes a child sent the way the parent does.
	 * @param string $bytes The bytes read from the channel.
	 * @return TResultProcessFork The parent-side handle holding the decoded result.
	 */
	private static function receive(string $bytes): TResultProcessFork
	{
		$parent = new TResultProcessFork();
		PradoUnit::invoke($parent, 'consume', $bytes);
		PradoUnit::invoke($parent, 'finishChannel');
		return $parent;
	}

	public function testChildSerializesTheResultAndExitsZero()
	{
		$fork = new InProcessResultFork();
		$parentEnd = self::asChild($fork, fn () => ['rows' => 3]);
		PradoUnit::invoke($fork, 'execute');
		self::assertSame(0, $fork->exitedWith);
		$fork->getChannel()->close();

		$parent = self::receive($parentEnd->getContents());
		self::assertTrue($parent->getHasResult());
		self::assertSame(['rows' => 3], $parent->getResult());
		$parentEnd->close();
	}

	public function testChildWithoutABodyProducesNull()
	{
		$fork = new InProcessResultFork();
		$parentEnd = self::asChild($fork);
		PradoUnit::invoke($fork, 'execute');
		self::assertSame(0, $fork->exitedWith);
		$fork->getChannel()->close();

		$parent = self::receive($parentEnd->getContents());
		self::assertTrue($parent->getHasResult(), 'A null result is still a result.');
		self::assertNull($parent->getResult());
		$parentEnd->close();
	}

	public function testChildBodyExceptionSendsAFailureAndExitsWithTheSoftwareCode()
	{
		$fork = new InProcessResultFork();
		$parentEnd = self::asChild($fork, function () {
			throw new \RuntimeException('no result');
		});
		PradoUnit::invoke($fork, 'execute');
		self::assertSame(TResultProcessFork::EXIT_EXCEPTION, $fork->exitedWith);
		$fork->getChannel()->close();

		$parent = self::receive($parentEnd->getContents());
		self::assertFalse($parent->getHasResult(), 'A failed body delivers no result.');
		$parentEnd->close();
	}

	public function testChildExitsWhenTheParentIsGone()
	{
		$fork = new InProcessResultFork();
		$parentEnd = self::asChild($fork, fn () => 'undeliverable');
		$parentEnd->close();   // the parent is gone: the write fails
		PradoUnit::invoke($fork, 'execute');
		self::assertSame(0, $fork->exitedWith, 'The child still exits with the body outcome.');
		$fork->getChannel()->close();

		$failing = new InProcessResultFork();
		$parentEnd = self::asChild($failing, function () {
			throw new \RuntimeException('no result');
		});
		$parentEnd->close();
		PradoUnit::invoke($failing, 'execute');
		self::assertSame(TResultProcessFork::EXIT_EXCEPTION, $failing->exitedWith, 'A failed body with no parent exits with the software code.');
		$failing->getChannel()->close();
	}

	public function testParentIgnoresAnEmptyOrCorruptChannel()
	{
		$empty = self::receive('');
		self::assertFalse($empty->getHasResult(), 'An empty channel carries no result.');

		$corrupt = self::receive('not a serialized payload');
		self::assertFalse($corrupt->getHasResult(), 'A corrupt payload is no result.');
		self::assertSame('', PradoUnit::getProp($corrupt, '_buffer'), 'The wire buffer is released.');

		self::assertFalse(self::receive(serialize(['ok' => false, 'result' => 1]))->getHasResult(), 'A failure payload is no result.');
		self::assertFalse(self::receive(serialize(['result' => 1]))->getHasResult(), 'A payload without its status is no result.');
	}

	public function testSerializeKeepsTheResultAndDropsTheWireBuffer()
	{
		$fork = new TResultProcessFork();
		PradoUnit::setProp($fork, '_result', ['kept' => 1]);
		PradoUnit::setProp($fork, '_hasResult', true);
		PradoUnit::setProp($fork, '_buffer', 'pending');

		$copy = unserialize(serialize($fork));
		self::assertSame(['kept' => 1], $copy->getResult());
		self::assertTrue($copy->getHasResult());
		self::assertSame('', PradoUnit::getProp($copy, '_buffer'));
	}
}
