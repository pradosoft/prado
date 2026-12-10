<?php

namespace Prado\Test\Unit\IO\HttpClient;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\IO\Http\TRequest;
use Prado\IO\HttpClient\IHttpHandler;
use Prado\IO\HttpClient\THttpClientOption;
use Prado\IO\HttpClient\TStreamHttpHandler;
use Prado\Test\Unit\PradoUnit;

class TStreamHttpHandlerTest extends HttpHandlerConformanceTestCase
{
	protected function createHandler(): IHttpHandler
	{
		return new TStreamHttpHandler();
	}

	protected function decodesContent(): bool
	{
		return false;
	}

	public function testSendsNoAcceptEncoding(): void
	{
		$echo = $this->echoed($this->send('GET', '/echo'));
		self::assertArrayNotHasKey('Accept-Encoding', $echo['headers']);
	}

	public function testAFailureAClockTickBeforeTheDeadlineIsATimeout(): void
	{
		$handler = new TStreamHttpHandler();
		self::assertFalse(PradoUnit::invoke($handler, 'isNearDeadline', null), 'No timeout');
		self::assertTrue(PradoUnit::invoke($handler, 'isNearDeadline', hrtime(true) + 16_000_000), 'The wrapper timer can expire one Windows clock tick early');
		self::assertFalse(PradoUnit::invoke($handler, 'isNearDeadline', hrtime(true) + 1_000_000_000), 'A failure well before the deadline is not a timeout');
	}

	public function testContextCarriesTheMinimumTlsVersion(): void
	{
		$handler = new TStreamHttpHandler();
		$options = PradoUnit::invoke($handler, 'resolveOptions', []);
		$context = PradoUnit::invoke($handler, 'createContext', new TRequest('GET', 'https://a.test/'), $options);
		self::assertSame(STREAM_CRYPTO_PROTO_TLSv1_2, stream_context_get_options($context)['ssl']['min_proto_version']);

		$options = PradoUnit::invoke($handler, 'resolveOptions', [THttpClientOption::MIN_TLS_VERSION => 'TLSv1.3']);
		$context = PradoUnit::invoke($handler, 'createContext', new TRequest('GET', 'https://a.test/'), $options);
		self::assertSame(STREAM_CRYPTO_PROTO_TLSv1_3, stream_context_get_options($context)['ssl']['min_proto_version']);

		$this->expectException(TInvalidDataValueException::class);
		PradoUnit::invoke($handler, 'createContext', new TRequest('GET', 'https://a.test/'), [THttpClientOption::MIN_TLS_VERSION => 'SSLv3'] + $options);
	}
}
