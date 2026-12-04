<?php

namespace Prado\Test\Unit\IO\Compression;

use Prado\Exceptions\TIOException;
use Prado\IO\Compression\ICompressor;

/** A trivial codec (byte-reversal) that only exists to exercise the ICompressor contract. */
class ReverseCompressor implements ICompressor
{
	public static function compress(string $data): string
	{
		return strrev($data);
	}

	public static function decompress(string $data, int $maxLength = 0): string
	{
		if ($maxLength > 0 && strlen($data) > $maxLength) {
			throw new TIOException('compression_output_too_large', 'reverse', $maxLength);
		}
		return strrev($data);
	}
}

class ICompressorTest extends \PHPUnit\Framework\TestCase
{
	public function testImplementationSatisfiesTheContract()
	{
		self::assertContains(ICompressor::class, class_implements(ReverseCompressor::class));
	}

	public function testCompressAndDecompressRoundTrip()
	{
		$data = 'PRADO framework';
		$encoded = ReverseCompressor::compress($data);
		self::assertNotSame($data, $encoded);
		self::assertSame($data, ReverseCompressor::decompress($encoded));
	}

	public function testEmptyStringRoundTrips()
	{
		self::assertSame('', ReverseCompressor::decompress(ReverseCompressor::compress('')));
	}

	public function testDecompressTakesAnOptionalMaxLength()
	{
		$parameter = (new \ReflectionMethod(ICompressor::class, 'decompress'))->getParameters()[1];
		self::assertSame('maxLength', $parameter->getName());
		self::assertSame(0, $parameter->getDefaultValue(), 'The default is no limit.');
		self::assertSame('olleh', ReverseCompressor::decompress('hello', 5));
		$this->expectException(TIOException::class);
		ReverseCompressor::decompress('hello', 4);
	}

	public function testMethodsAreStatic()
	{
		$ref = new \ReflectionClass(ICompressor::class);
		self::assertTrue($ref->getMethod('compress')->isStatic());
		self::assertTrue($ref->getMethod('decompress')->isStatic());
	}
}
