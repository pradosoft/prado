<?php

namespace Prado\Test\Unit\IO;

use Prado\IO\TStdOutWriter;
use Prado\Test\Unit\PradoUnit;

/**
 * Unit tests for {@see \Prado\IO\TStdOutWriter}, which writes its buffer to STDOUT when
 * flushed.  The tests write an empty buffer to the real STDOUT, or replace the handle
 * with a memory stream to read what is written.
 */
class TStdOutWriterTest extends \PHPUnit\Framework\TestCase
{
	public function testFlushUsesStdOut()
	{
		$writer = new TStdOutWriter();
		self::assertSame('', $writer->flush());
		self::assertSame(STDOUT, PradoUnit::getProp($writer, '_stdout'));
		$writer->__destruct();
		self::assertTrue(is_resource(STDOUT), 'STDOUT stays open.');
	}

	public function testFlushWritesTheBufferToTheHandle()
	{
		$writer = new TStdOutWriter();
		$memory = fopen('php://memory', 'w+b');
		PradoUnit::setProp($writer, '_stdout', $memory);
		$writer->write('some text');
		self::assertSame('some text', $writer->flush());
		self::assertSame('', $writer->flush());
		rewind($memory);
		self::assertSame('some text', stream_get_contents($memory));
		fclose($memory);
	}

	public function testDestructWithoutAHandle()
	{
		$writer = new TStdOutWriter();
		$writer->__destruct();
		self::assertNull(PradoUnit::getProp($writer, '_stdout'));
	}
}
