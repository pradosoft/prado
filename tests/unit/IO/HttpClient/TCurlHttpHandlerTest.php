<?php

namespace Prado\Test\Unit\IO\HttpClient;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\IO\Http\TRequest;
use Prado\IO\HttpClient\IHttpHandler;
use Prado\IO\HttpClient\THttpClientOption;
use Prado\IO\HttpClient\TCurlHttpHandler;
use Prado\IO\HttpClient\TCurlTransfer;
use Prado\IO\HttpClient\THttpNetworkException;
use Prado\IO\HttpClient\THttpRequestException;
use Prado\IO\Stream\TPumpStream;
use Prado\IO\TStream;
use Prado\Test\Unit\PradoUnit;

/**
 * A cURL handler that sends a body of more than four bytes from its stream.
 */
class TCurlHttpHandlerTestSmallFields extends TCurlHttpHandler
{
	public const POSTFIELDS_MAX = 4;
}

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

	private function createTransfer(string $method = 'GET', array $options = []): TCurlTransfer
	{
		$request = new TRequest($method, 'http://example.test/');
		$transfer = new TCurlTransfer($request, PradoUnit::invoke(new TCurlHttpHandler(), 'resolveOptions', $options), TStream::fromTemp());
		$transfer->setHandle(curl_init());
		return $transfer;
	}

	public function testSizedBodyOverPostFieldsMaxIsStreamed(): void
	{
		$body = TStream::fromString('abcdefgh');
		$body->read(3);
		$request = new TRequest('PUT', self::url('/echo'), [], $body);
		$echo = $this->echoed((new TCurlHttpHandlerTestSmallFields())->handle($request, [THttpClientOption::TIMEOUT => 5.0]));
		self::assertSame('abcdefgh', $echo['body'], 'The body is sent from its start');
		self::assertSame('8', $echo['headers']['Content-Length']);
	}

	public function testUnsizedBodyKeepsTheRequestTransferEncoding(): void
	{
		$parts = ['ab', 'cd'];
		$body = new TPumpStream(static function () use (&$parts) {
			return array_shift($parts) ?? false;
		});
		$request = new TRequest('PUT', self::url('/echo'), ['Transfer-Encoding' => 'chunked'], $body);
		$echo = $this->echoed((new TCurlHttpHandler())->handle($request, [THttpClientOption::TIMEOUT => 5.0]));
		self::assertSame('abcd', $echo['body']);
		self::assertSame('chunked', $echo['headers']['Transfer-Encoding']);
	}

	public static function provideHttpVersions(): array
	{
		return [
			'1.0' => ['1.0', CURL_HTTP_VERSION_1_0],
			'1.1' => ['1.1', CURL_HTTP_VERSION_1_1],
			'2' => ['2', CURL_HTTP_VERSION_2_0],
			'2.0' => ['2.0', CURL_HTTP_VERSION_2_0],
			'3' => ['3', CURL_HTTP_VERSION_1_1],
		];
	}

	/**
	 * @dataProvider provideHttpVersions
	 */
	public function testCurlHttpVersion(string $version, int $expected): void
	{
		self::assertSame($expected, PradoUnit::invoke(new TCurlHttpHandler(), 'getCurlHttpVersion', $version));
	}

	public function testTransferErrors(): void
	{
		$handler = new TCurlHttpHandler();
		self::assertNull(PradoUnit::invoke($handler, 'getTransferError', $this->createTransfer(), CURLE_OK));
		self::assertInstanceOf(THttpRequestException::class, PradoUnit::invoke($handler, 'getTransferError', $this->createTransfer(), CURLE_UNSUPPORTED_PROTOCOL));

		$refused = PradoUnit::invoke($handler, 'getTransferError', $this->createTransfer(), CURLE_COULDNT_CONNECT);
		self::assertInstanceOf(THttpNetworkException::class, $refused);
		self::assertStringContainsString(curl_strerror(CURLE_COULDNT_CONNECT), $refused->getMessage(), 'A handle without a message takes the code text');

		$untimed = PradoUnit::invoke($handler, 'getTransferError', $this->createTransfer(), CURLE_OPERATION_TIMEDOUT);
		self::assertStringNotContainsString('timed out after', $untimed->getMessage(), 'A timeout without the option is a transport error');
		$timed = PradoUnit::invoke($handler, 'getTransferError', $this->createTransfer('GET', [THttpClientOption::TIMEOUT => 2.0]), CURLE_OPERATION_TIMEDOUT);
		self::assertStringContainsString('timed out after 2 seconds', $timed->getMessage());
	}

	public function testPrepareDecoder(): void
	{
		if (!function_exists('inflate_init')) {
			$this->markTestSkipped('zlib is not loaded.');
		}
		$handler = new TCurlHttpHandler();
		$none = $this->createTransfer();
		PradoUnit::invoke($handler, 'prepareDecoder', $none);
		self::assertNull($none->getDecoder(), 'No status line');

		$head = $this->createTransfer('HEAD');
		$head->addHeaderLine('HTTP/1.1 200 OK');
		$head->addHeaderLine('Content-Encoding: gzip');
		PradoUnit::invoke($handler, 'prepareDecoder', $head);
		self::assertNull($head->getDecoder(), 'A HEAD response has no body');

		$plain = $this->createTransfer();
		$plain->addHeaderLine('HTTP/1.1 200 OK');
		PradoUnit::invoke($handler, 'prepareDecoder', $plain);
		self::assertNull($plain->getDecoder(), 'No coding');

		$gzip = $this->createTransfer();
		$gzip->addHeaderLine('HTTP/1.1 200 OK');
		$gzip->addHeaderLine('content-encoding: gzip');
		$gzip->addHeaderLine('X-Other: 1');
		PradoUnit::invoke($handler, 'prepareDecoder', $gzip);
		self::assertNotNull($gzip->getDecoder());
		self::assertSame('gzip', $gzip->getContentEncoding());

		$only = $this->createTransfer();
		$only->addHeaderLine('HTTP/1.1 200 OK');
		$only->addHeaderLine('Content-Encoding: deflate');
		PradoUnit::invoke($handler, 'prepareDecoder', $only);
		self::assertSame('deflate', $only->getContentEncoding());
	}

	public function testTimeoutWithoutTheTimeoutOptionKeepsTheCurlMessage(): void
	{
		$transfer = $this->createTransfer();
		curl_setopt($transfer->getHandle(), CURLOPT_URL, self::url('/slow?delay=1'));
		curl_setopt($transfer->getHandle(), CURLOPT_RETURNTRANSFER, true);
		curl_setopt($transfer->getHandle(), CURLOPT_TIMEOUT_MS, 100);
		curl_exec($transfer->getHandle());
		$error = PradoUnit::invoke(new TCurlHttpHandler(), 'getTransferError', $transfer, curl_errno($transfer->getHandle()));
		self::assertInstanceOf(THttpNetworkException::class, $error);
		self::assertStringContainsString(curl_error($transfer->getHandle()), $error->getMessage());
		self::assertStringContainsString('code ' . CURLE_OPERATION_TIMEDOUT, $error->getMessage());
	}

	public function testRequestBodyLogicErrorIsThrownAsIs(): void
	{
		$body = new TPumpStream(static function (): string {
			throw new \LogicException('body bug');
		});
		$this->expectException(\LogicException::class);
		$this->expectExceptionMessage('body bug');
		(new TCurlHttpHandler())->handle(new TRequest('PUT', self::url('/echo'), [], $body), [THttpClientOption::TIMEOUT => 5.0]);
	}
}
