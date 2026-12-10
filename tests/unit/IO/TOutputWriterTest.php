<?php

namespace Prado\Test\Unit\IO;

use Prado\IO\TOutputWriter;

/**
 * Unit tests for {@see \Prado\IO\TOutputWriter}, which echoes its buffer when flushed.
 */
class TOutputWriterTest extends \PHPUnit\Framework\TestCase
{
	public function testFlushEchoesAndReturnsTheBuffer()
	{
		$writer = new TOutputWriter();
		$writer->write('some ');
		$writer->writeLine('text');
		$this->expectOutputString("some text\n");
		self::assertSame("some text\n", $writer->flush());
		self::assertSame('', $writer->flush(), 'The buffer is cleared.');
	}
}
