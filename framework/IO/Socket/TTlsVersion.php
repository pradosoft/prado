<?php

/**
 * TTlsVersion class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Socket;

use Prado\Exceptions\TInvalidDataValueException;

/**
 * TTlsVersion class.
 *
 * TTlsVersion names the TLS protocol versions and maps a version to the PHP stream
 * constants. The framework's TLS clients take a minimum version and refuse a server that
 * negotiates a lower one: {@see \Prado\IO\HttpClient\THttpClient::setMinTlsVersion()},
 * {@see \Prado\IO\HttpClient\THttpClientOption::MIN_TLS_VERSION},
 * {@see TSocketStream::enableCryptoAsync()}, and
 * {@see \Prado\Util\Cron\Wake\TCronWakeRedis::setMinTlsVersion()}.
 *
 * | Version | Status |
 * |---|---|
 * | {@see TLS_1_0}, {@see TLS_1_1} | deprecated by RFC 8996; for a server that offers nothing newer |
 * | {@see TLS_1_2} | {@see DEFAULT_MINIMUM} |
 * | {@see TLS_1_3} | required by a client that sets it as the minimum |
 *
 * The key exchange and signature algorithms of a handshake belong to OpenSSL and its
 * configuration. A TLS 1.3 handshake on OpenSSL 3.5 or later offers the post-quantum hybrid
 * group `X25519MLKEM768` by default.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TTlsVersion
{
	public const TLS_1_0 = '1.0';
	public const TLS_1_1 = '1.1';
	public const TLS_1_2 = '1.2';
	public const TLS_1_3 = '1.3';

	/** The minimum version of the framework's TLS clients unless one is set. */
	public const DEFAULT_MINIMUM = self::TLS_1_2;

	/** The versions in ascending order. */
	public const VERSIONS = [self::TLS_1_0, self::TLS_1_1, self::TLS_1_2, self::TLS_1_3];

	/**
	 * Normalizes a TLS version. `1.2`, `'1.2'`, `'TLSv1.2'` and `'tls 1.2'` are {@see TLS_1_2}.
	 * A float with more than one decimal, such as `1.25`, is not a version.
	 * @param mixed $value The version.
	 * @throws TInvalidDataValueException if the value is not a TLS version.
	 * @return '1.0'|'1.1'|'1.2'|'1.3' One of {@see VERSIONS}.
	 */
	public static function ensure(mixed $value): string
	{
		if (is_float($value)) {
			$version = $value === round($value, 1) ? number_format($value, 1, '.', '') : '';
		} else {
			$version = is_scalar($value) ? (string) $value : '';
		}
		$version = preg_replace('/^tls\s*v?\s*/i', '', trim($version));
		if (!in_array($version, self::VERSIONS, true)) {
			throw new TInvalidDataValueException('tlsversion_invalid', is_scalar($value) ? (string) $value : get_debug_type($value));
		}
		return $version;
	}

	/**
	 * Returns the `STREAM_CRYPTO_PROTO_*` constant of a version, the value of the
	 * `min_proto_version` and `max_proto_version` options of an `ssl` stream context.
	 * @param mixed $version The version.
	 * @throws TInvalidDataValueException if the value is not a TLS version.
	 * @return int The `STREAM_CRYPTO_PROTO_TLSv1_*` constant.
	 */
	public static function getStreamProtocol(mixed $version): int
	{
		return match (self::ensure($version)) {
			self::TLS_1_0 => STREAM_CRYPTO_PROTO_TLSv1_0,
			self::TLS_1_1 => STREAM_CRYPTO_PROTO_TLSv1_1,
			self::TLS_1_2 => STREAM_CRYPTO_PROTO_TLSv1_2,
			self::TLS_1_3 => STREAM_CRYPTO_PROTO_TLSv1_3,
		};
	}

	/**
	 * Returns the `STREAM_CRYPTO_METHOD_*_CLIENT` bits of a minimum version and every later
	 * version, the `$method` of {@see stream_socket_enable_crypto()} for a client.
	 * @param mixed $minimum The minimum version.
	 * @throws TInvalidDataValueException if the value is not a TLS version.
	 * @return int The combined `STREAM_CRYPTO_METHOD_TLSv1_*_CLIENT` constants.
	 */
	public static function getClientCryptoMethod(mixed $minimum = self::DEFAULT_MINIMUM): int
	{
		$methods = [
			self::TLS_1_0 => STREAM_CRYPTO_METHOD_TLSv1_0_CLIENT,
			self::TLS_1_1 => STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT,
			self::TLS_1_2 => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT,
			self::TLS_1_3 => STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT,
		];
		$minimum = self::ensure($minimum);
		$method = 0;
		foreach ($methods as $version => $bit) {
			if (version_compare((string) $version, $minimum, '>=')) {
				$method |= $bit;
			}
		}
		return $method;
	}
}
