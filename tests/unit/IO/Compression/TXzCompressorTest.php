<?php

namespace Prado\Test\Unit\IO\Compression;

use Prado\Exceptions\TNotSupportedException;
use Prado\IO\Compression\ICompressor;
use Prado\IO\Compression\TBuiltinCompressor;
use Prado\IO\Compression\TXzCompressor;

class TXzCompressorTest extends \PHPUnit\Framework\TestCase
{
	public function testIsABuiltinCompressorStub()
	{
		self::assertContains(ICompressor::class, class_implements(TXzCompressor::class));
		self::assertInstanceOf(TBuiltinCompressor::class, (new \ReflectionClass(TXzCompressor::class))->newInstanceWithoutConstructor());
		self::assertSame('xz', TXzCompressor::NAME);
	}

	public function testIsNeverAvailable()
	{
		self::assertFalse(TXzCompressor::isAvailable(), 'No PHP xz extension exists, so the core stub is inert.');
	}

	public function testCompressThrowsNotSupported()
	{
		$this->expectException(TNotSupportedException::class);
		TXzCompressor::compress('data');
	}

	public function testDecompressThrowsNotSupported()
	{
		$this->expectException(TNotSupportedException::class);
		TXzCompressor::decompress('data', 100);
	}

	/**
	 * The native hooks a subclass reaches through `static::encode()` and `static::decode()`
	 * throw as the public methods do.
	 * @return array<string, array{0: string, 1: array}>
	 */
	public static function nativeHookProvider(): array
	{
		return [
			'encode' => ['encode', ['data', -1]],
			'decode' => ['decode', ['data', 0]],
		];
	}

	/**
	 * @dataProvider nativeHookProvider
	 * @param string $method
	 * @param array $args
	 */
	public function testNativeHooksThrowNotSupported(string $method, array $args)
	{
		$this->expectException(TNotSupportedException::class);
		(new \ReflectionMethod(TXzCompressor::class, $method))->invoke(null, ...$args);
	}
}
