<?php

namespace Prado\Test\Unit\IO\HttpClient;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\IO\Http\TRequest;
use Prado\IO\HttpClient\IHttpHandler;
use Prado\IO\HttpClient\THttpClientOption;
use Prado\IO\HttpClient\TCurlHttpHandler;
use Prado\Test\Unit\PradoUnit;

class TCurlHttpHandlerTest extends HttpHandlerConformanceTestCase
{
	protected function createHandler(): IHttpHandler
	{
		return new TCurlHttpHandler();
	}

	public function testCurlSslVersionOfEachMinimumTlsVersion(): void
	{
		$handler = new TCurlHttpHandler();
		self::assertSame(CURL_SSLVERSION_TLSv1_0, PradoUnit::invoke($handler, 'getCurlSslVersion', '1.0'));
		self::assertSame(CURL_SSLVERSION_TLSv1_1, PradoUnit::invoke($handler, 'getCurlSslVersion', '1.1'));
		self::assertSame(CURL_SSLVERSION_TLSv1_2, PradoUnit::invoke($handler, 'getCurlSslVersion', 'TLSv1.2'));
		self::assertSame(CURL_SSLVERSION_TLSv1_3, PradoUnit::invoke($handler, 'getCurlSslVersion', 1.3));
		self::assertSame('1.2', PradoUnit::invoke($handler, 'resolveOptions', [])[THttpClientOption::MIN_TLS_VERSION]);

		$this->expectException(TInvalidDataValueException::class);
		PradoUnit::invoke($handler, 'getCurlSslVersion', 'SSLv3');
	}

	public function testAnUnknownMinimumTlsVersionFailsTheRequest(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		(new TCurlHttpHandler())->handle(new TRequest('GET', 'https://127.0.0.1:9/'), [THttpClientOption::MIN_TLS_VERSION => '0.9']);
	}
}
