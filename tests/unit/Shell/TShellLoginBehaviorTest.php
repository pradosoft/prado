<?php

namespace Prado\Test\Unit\Shell;

use PHPUnit\Framework\TestCase;
use Prado\Shell\TShellLoginBehavior;

/**
 * Reads scripted lines and records terminal echo changes.
 */
class TShellLoginBehaviorTestBehavior extends TShellLoginBehavior
{
	public array $lines = [];
	public array $echoes = [];
	public bool $echoChanges = true;

	protected function readLine(): string
	{
		return array_shift($this->lines) ?? '';
	}

	protected function setTerminalEcho(bool $echo): bool
	{
		$this->echoes[] = $echo;
		return $this->echoChanges;
	}

	public function callReadPassword(bool $hide = true): string
	{
		return $this->readPassword($hide);
	}
}

/**
 * Tests for {@see TShellLoginBehavior}.
 */
class TShellLoginBehaviorTest extends TestCase
{
	private TShellLoginBehaviorTestBehavior $_behavior;

	protected function setUp(): void
	{
		$this->_behavior = new TShellLoginBehaviorTestBehavior();
	}

	public function testReadPasswordTurnsEchoOffAndPrintsTheNewline(): void
	{
		$this->_behavior->lines = ['secret'];

		$this->expectOutputString("\n");
		$this->assertSame('secret', $this->_behavior->callReadPassword());
		$this->assertSame([false, true], $this->_behavior->echoes);
	}

	public function testReadPasswordWithoutATerminalReadsTheLine(): void
	{
		$this->_behavior->lines = ['secret'];
		$this->_behavior->echoChanges = false;

		$this->expectOutputString('');
		$this->assertSame('secret', $this->_behavior->callReadPassword());
		$this->assertSame([false], $this->_behavior->echoes);
	}

	public function testReadPasswordKeepsSurroundingSpaces(): void
	{
		$this->_behavior->lines = [' pass word '];
		$this->_behavior->echoChanges = false;

		$this->assertSame(' pass word ', $this->_behavior->callReadPassword());
	}

	public function testReadPasswordShownLeavesEchoAlone(): void
	{
		$this->_behavior->lines = ['visible'];

		$this->expectOutputString('');
		$this->assertSame('visible', $this->_behavior->callReadPassword(false));
		$this->assertSame([], $this->_behavior->echoes);
	}
}
