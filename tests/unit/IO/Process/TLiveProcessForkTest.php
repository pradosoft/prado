<?php

namespace Prado\Test\Unit\IO\Process;

use Prado\Exceptions\TInvalidOperationException;
use Prado\IO\Process\TLiveProcessFork;
use Prado\IO\Socket\TSocketStream;
use Prado\Test\Unit\PradoUnit;
use Prado\Util\Helpers\TProcessHelper;

class TLiveProcessForkTest extends \PHPUnit\Framework\TestCase
{
	protected function setUp(): void
	{
		if (!TProcessHelper::isForkable()) {
			$this->markTestSkipped('pcntl forking is not available.');
		}
	}

	public function testLiveUpdatesStreamToTheParent()
	{
		$fork = TLiveProcessFork::fork(function (TLiveProcessFork $self) {
			$self['a'] = 1;
			$self['b'] = ['nested' => true];
			$self['a'] = 2;        // overwrite
			unset($self['b']);     // remove
			return 0;
		});
		$fork->wait();   // pumps every update, then reaps

		self::assertSame(['a' => 2], $fork->getData());
		self::assertSame(2, $fork['a']);
		self::assertFalse(isset($fork['b']), 'An unset is streamed too.');
	}

	public function testOnDataFiresPerUpdate()
	{
		$ops = [];
		$fork = TLiveProcessFork::fork(function (TLiveProcessFork $self) {
			$self['x'] = 10;
			$self['y'] = 20;
			return 0;
		});
		$fork->attachEventHandler('onData', function ($sender, $op) use (&$ops) {
			$ops[] = $op;
		});
		$fork->wait();

		self::assertSame([['set', 'x', 10], ['set', 'y', 20]], $ops, 'Each mutation arrives as its own update.');
		self::assertSame(['x' => 10, 'y' => 20], $fork->getData());
	}

	public function testWaitDeliversEveryUpdateToASlowHandler()
	{
		$fork = TLiveProcessFork::fork(function (TLiveProcessFork $self) {
			for ($i = 0; $i < 300; $i++) {
				$self['i'] = $i;
			}
			return 0;
		});
		$seen = 0;
		$seenAtExit = null;
		$fork->attachEventHandler('onData', function () use (&$seen) {
			$seen++;
			usleep(2000);   // slower than the exit poll, so the child exits with updates unread
		});
		$fork->attachEventHandler('onExit', function () use (&$seen, &$seenAtExit) {
			$seenAtExit = $seen;
		});

		self::assertSame(0, $fork->wait());
		self::assertSame(300, $seen, 'wait() returns once every update has reached the handler.');
		self::assertSame(299, $fork['i'], 'The last update is applied.');
		self::assertSame(300, $seenAtExit, 'onExit follows the last update.');
	}

	public function testManyUpdatesDoNotDeadlock()
	{
		$fork = TLiveProcessFork::fork(function (TLiveProcessFork $self) {
			for ($i = 0; $i < 5000; $i++) {
				$self['i'] = $i;   // far more writes than a pipe buffer holds
			}
			return 0;
		});
		$fork->wait();
		self::assertSame(4999, $fork['i'], 'The last streamed value wins after draining.');
	}

	public function testAppendSyntaxStreamsWithMatchingKeys()
	{
		$fork = TLiveProcessFork::fork(function (TLiveProcessFork $self) {
			$self[] = 'first';
			$self[] = 'second';
			$self[5] = 'five';
			$self[] = 'six';
			return 0;
		});
		$fork->wait();
		self::assertSame(['first', 'second', 5 => 'five', 6 => 'six'], $fork->getData(), 'An append streams the key the child assigned.');
	}

	public function testWritingOnTheParentReceiverThrows()
	{
		$fork = TLiveProcessFork::fork(function (TLiveProcessFork $self) {
			$self['ok'] = 1;   // the child (sender) may write
			return 0;
		});

		// The returned handle is the parent (the receiver): a write is rejected, not silently mirrored.
		$threw = false;
		try {
			$fork['x'] = 1;
		} catch (TInvalidOperationException $e) {
			$threw = true;
		}
		$fork->wait();

		self::assertTrue($threw, 'A write on the parent receiver throws.');
		self::assertSame(['ok' => 1], $fork->getData(), 'The child write streamed; the rejected write left no trace.');
	}

	public function testUnsetOnTheParentReceiverThrows()
	{
		$fork = TLiveProcessFork::fork(fn () => 0);

		$threw = false;
		try {
			unset($fork['anything']);
		} catch (TInvalidOperationException $e) {
			$threw = true;
		}
		$fork->wait();

		self::assertTrue($threw, 'An unset on the parent receiver throws.');
	}

	public function testChildMutationsFrameToTheParentMirror()
	{
		[$parentEnd, $childEnd] = TSocketStream::pair();
		$child = new TLiveProcessFork();
		PradoUnit::setProp($child, '_isChild', true);
		PradoUnit::setProp($child, '_channel', $childEnd);

		$child['a'] = 1;
		$child[] = 'appended';
		$child['b'] = 2;
		unset($child['a']);
		self::assertSame([0 => 'appended', 'b' => 2], $child->getData(), 'The child keeps its working copy.');
		self::assertTrue(isset($child['b']));
		$childEnd->close();
		$bytes = $parentEnd->getContents();
		$parentEnd->close();

		$parent = new TLiveProcessFork();
		$ops = [];
		$parent->attachEventHandler('onData', function ($sender, $op) use (&$ops) {
			$ops[] = $op;
		});
		PradoUnit::invoke($parent, 'consume', substr($bytes, 0, 3));   // less than a length prefix
		PradoUnit::invoke($parent, 'consume', substr($bytes, 3, 5));   // a prefix without its frame
		self::assertSame([], $ops, 'A partial frame waits for the rest.');
		PradoUnit::invoke($parent, 'consume', substr($bytes, 8));
		self::assertSame([['set', 'a', 1], ['set', 0, 'appended'], ['set', 'b', 2], ['unset', 'a', null]], $ops);
		self::assertSame([0 => 'appended', 'b' => 2], $parent->getData(), 'The parent mirror matches the child.');
	}

	public function testParentSkipsAFrameThatIsNotAnOperation()
	{
		$parent = new TLiveProcessFork();
		$raised = false;
		$parent->attachEventHandler('onData', function () use (&$raised) {
			$raised = true;
		});
		$frame = 'not serialized';
		$op = serialize(['other', 'key', 'value']);
		PradoUnit::invoke($parent, 'consume', pack('N', strlen($frame)) . $frame . pack('N', strlen($op)) . $op);
		self::assertSame([], $parent->getData(), 'An unknown operation changes nothing.');
		self::assertTrue($raised, 'An unknown operation is still raised through onData.');
		self::assertSame('', PradoUnit::getProp($parent, '_buffer'), 'Both frames are consumed.');

		$raised = false;
		PradoUnit::invoke($parent, 'consume', pack('N', strlen($frame)) . $frame);
		self::assertFalse($raised, 'A lone frame that is not an operation raises nothing.');
	}

	public function testSerializeKeepsTheDataAndDropsTheFrameBuffer()
	{
		$fork = new TLiveProcessFork();
		PradoUnit::setProp($fork, '_data', ['kept' => 1]);
		PradoUnit::setProp($fork, '_buffer', 'partial');
		$copy = unserialize(serialize($fork));
		self::assertSame(['kept' => 1], $copy->getData());
		self::assertSame('', PradoUnit::getProp($copy, '_buffer'));
	}
}
