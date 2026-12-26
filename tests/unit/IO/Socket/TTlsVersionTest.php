<?php

namespace Prado\Test\Unit\IO\Socket;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\IO\Socket\TTlsVersion;

class TTlsVersionTest extends \PHPUnit\Framework\TestCase
{
	public function testConstants(): void
	{
		self::assertSame('1.2', TTlsVersion::DEFAULT_MINIMUM);
		self::assertSame(['1.0', '1.1', '1.2', '1.3'], TTlsVersion::VERSIONS);
		self::assertSame([TTlsVersion::TLS_1_0, TTlsVersion::TLS_1_1, TTlsVersion::TLS_1_2, TTlsVersion::TLS_1_3], TTlsVersion::VERSIONS);
	}

	public static function versionSpellings(): array
	{
		return [
			'string' => ['1.2', '1.2'],
			'float' => [1.3, '1.3'],
			'float 1.0' => [1.0, '1.0'],
			'prefixed' => ['TLSv1.2', '1.2'],
			'lower case' => ['tlsv1.3', '1.3'],
			'spaced' => [' TLS 1.1 ', '1.1'],
			'no v' => ['tls1.0', '1.0'],
		];
	}

	/**
	 * @dataProvider versionSpellings
	 */
	public function testEnsureNormalizes(mixed $value, string $expected): void
	{
		self::assertSame($expected, TTlsVersion::ensure($value));
	}

	public static function invalidVersions(): array
	{
		return [
			'empty' => [''], 'null' => [null], 'integer' => [1], 'ssl' => ['SSLv3'], 'future' => ['1.4'],
			'two' => ['2.0'], 'word' => ['latest'], 'array' => [['1.2']], 'bool' => [true], 'partial' => ['1.'],
			'float' => [9.9], 'float 1.25' => [1.25], 'float 1.15' => [1.15], 'float 1.29' => [1.29], 'float 1.04' => [1.04],
		];
	}

	/**
	 * @dataProvider invalidVersions
	 */
	public function testEnsureRejects(mixed $value): void
	{
		foreach (['ensure', 'getStreamProtocol', 'getClientCryptoMethod'] as $method) {
			try {
				TTlsVersion::$method($value);
				self::fail("$method must reject the value");
			} catch (TInvalidDataValueException $e) {
				self::assertSame('tlsversion_invalid', $e->getErrorCode());
			}
		}
	}

	public function testStreamProtocol(): void
	{
		self::assertSame(STREAM_CRYPTO_PROTO_TLSv1_0, TTlsVersion::getStreamProtocol('1.0'));
		self::assertSame(STREAM_CRYPTO_PROTO_TLSv1_1, TTlsVersion::getStreamProtocol('1.1'));
		self::assertSame(STREAM_CRYPTO_PROTO_TLSv1_2, TTlsVersion::getStreamProtocol('TLSv1.2'));
		self::assertSame(STREAM_CRYPTO_PROTO_TLSv1_3, TTlsVersion::getStreamProtocol(1.3));
	}

	public function testClientCryptoMethodIsTheMinimumAndLater(): void
	{
		$v10 = STREAM_CRYPTO_METHOD_TLSv1_0_CLIENT;
		$v11 = STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT;
		$v12 = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
		$v13 = STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;

		self::assertSame($v12 | $v13, TTlsVersion::getClientCryptoMethod());
		self::assertSame($v10 | $v11 | $v12 | $v13, TTlsVersion::getClientCryptoMethod('1.0'));
		self::assertSame($v11 | $v12 | $v13, TTlsVersion::getClientCryptoMethod('1.1'));
		self::assertSame($v12 | $v13, TTlsVersion::getClientCryptoMethod('1.2'));
		self::assertSame($v13, TTlsVersion::getClientCryptoMethod('1.3'));
		// Every client constant carries the shared client bit, so a version is absent when its own bit is.
		self::assertNotSame($v10, TTlsVersion::getClientCryptoMethod() & $v10);
		self::assertNotSame($v11, TTlsVersion::getClientCryptoMethod() & $v11);
	}
}
