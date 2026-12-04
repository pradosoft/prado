<?php

namespace Prado\Test\Unit\IO\Filter;

use Prado\IO\Filter\TStreamCodecFilter;
use Prado\IO\TStream;
use Prado\IO\TStreamResourceWrapper;
use Prado\Test\Unit\Harness\IO\TTestPsrStream;
use Prado\Test\Unit\PradoUnit;

class TStreamCodecFilterTest extends \PHPUnit\Framework\TestCase
{
	public function testProcessTransformsEachChunk()
	{
		$s = TStream::fromMemory();
		$s->write('hello world');
		$s->seek(0);
		$s->appendFilter(TUpcaseCodecTestFilter::class, STREAM_FILTER_READ);
		self::assertSame('HELLO WORLD', $s->getContents(), 'process() runs incrementally on each chunk.');
		$s->close();
	}

	public function testFinishEmitsTrailingOutput()
	{
		$s = TStream::fromMemory();
		$s->write('abc');
		$s->seek(0);
		$s->appendFilter(TCountCodecTestFilter::class, STREAM_FILTER_READ);
		self::assertSame('abc[3]', $s->getContents(), 'finish() emits its trailing bytes at close.');
		$s->close();
	}

	public function testFinishRunsWithEmptyInput()
	{
		$s = TStream::fromMemory();
		$s->seek(0);
		$s->appendFilter(TCountCodecTestFilter::class, STREAM_FILTER_READ);
		self::assertSame('[0]', $s->getContents(), 'finish() runs at close even when no input arrived.');
		$s->close();
	}

	public function testStateCarriesAcrossBuckets()
	{
		$size = 20000;   // forces more than one bucket
		$s = TStream::fromMemory();
		$s->write(str_repeat('x', $size));
		$s->seek(0);
		$s->appendFilter(TCountCodecTestFilter::class, STREAM_FILTER_READ);
		self::assertSame(str_repeat('x', $size) . "[$size]", $s->getContents(), 'process() state accumulates across buckets.');
		$s->close();
	}

	public function testAProcessThatHoldsItsInputEmitsAtFinish()
	{
		$size = 20000;   // forces more than one bucket before the close
		$s = TStream::fromMemory();
		$s->write(str_repeat('ab', $size));
		$s->seek(0);
		$s->appendFilter(THoldCodecTestFilter::class, STREAM_FILTER_READ);
		self::assertSame(str_repeat('ba', $size), $s->getContents(), 'process() returns nothing; finish() emits everything.');
		$s->close();
	}

	public function testAWriteFilterRunsOnEachWriteAndAtRemoval()
	{
		$s = TStream::fromMemory();
		$handle = $s->appendFilter(THoldCodecTestFilter::class, STREAM_FILTER_WRITE);
		$s->write('abc');
		$s->write('def');
		self::assertSame('', (string) $s, 'No output until the filter closes.');
		$handle->remove();
		self::assertSame('fedcba', (string) $s, 'Removing the filter emits finish().');
		$s->close();
	}

	/**
	 * A user stream reports its end with the last bytes, so the filter receives them in the
	 * closing call.
	 * @dataProvider provideClosingFilters
	 * @param class-string<TStreamCodecFilter> $class
	 * @param string $expected
	 */
	public function testTheClosingCallCarriesTheLastBytes(string $class, string $expected)
	{
		$class::registerOnce();
		$resource = TStreamResourceWrapper::getResource(new TTestPsrStream('abc'));
		try {
			self::assertIsResource($class::attach($resource, $class::getFilterName(), STREAM_FILTER_READ));
			self::assertSame($expected, stream_get_contents($resource));
		} finally {
			fclose($resource);
		}
	}

	public static function provideClosingFilters(): array
	{
		return [
			'process and finish emit' => [TCountCodecTestFilter::class, 'abc[3]'],
			'process emits' => [TUpcaseCodecTestFilter::class, 'ABC'],
			'finish emits' => [THoldCodecTestFilter::class, 'cba'],
			'neither emits' => [TDropCodecTestFilter::class, ''],
		];
	}

	public function testConvertPassesOn()
	{
		$filter = new TUpcaseCodecTestFilter();
		self::assertSame(PSFS_PASS_ON, PradoUnit::invoke($filter, 'convert', (object) ['data' => 'x', 'datalen' => 1], false));
	}
}

/**
 * Codec that holds all input and emits it reversed when the stream closes.
 */
class THoldCodecTestFilter extends TStreamCodecFilter
{
	private string $_held = '';

	public static function getFilterName(): string
	{
		return 'prado.test.codec.hold';
	}

	protected function process(string $data): string
	{
		$this->_held .= $data;
		return '';
	}

	protected function finish(): string
	{
		return strrev($this->_held);
	}
}

class TUpcaseCodecTestFilter extends TStreamCodecFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.codec.upcase';
	}

	protected function process(string $data): string
	{
		return strtoupper($data);
	}

	protected function finish(): string
	{
		return '';
	}
}

class TCountCodecTestFilter extends TStreamCodecFilter
{
	private int $_count = 0;

	public static function getFilterName(): string
	{
		return 'prado.test.codec.count';
	}

	protected function process(string $data): string
	{
		$this->_count += strlen($data);
		return $data;
	}

	protected function finish(): string
	{
		return '[' . $this->_count . ']';
	}
}

/**
 * Codec that drops all input.
 */
class TDropCodecTestFilter extends TStreamCodecFilter
{
	public static function getFilterName(): string
	{
		return 'prado.test.codec.drop';
	}

	protected function process(string $data): string
	{
		return '';
	}

	protected function finish(): string
	{
		return '';
	}
}
