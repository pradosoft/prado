<?php

namespace Prado\Test\Unit\IO\HttpClient;

use Prado\IO\Http\TRequest;
use Prado\IO\Http\TResponse;
use Prado\IO\HttpClient\THttpClientOption;
use Prado\IO\HttpClient\THttpHandler;
use Prado\IO\HttpClient\THttpNetworkException;
use Prado\IO\HttpClient\THttpRequestException;
use Prado\IO\Stream\TNoSeekStream;
use Prado\IO\TResourceUri;
use Prado\IO\TStream;
use Prado\Test\Unit\PradoUnit;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * A handler that answers every request with a 200, for the shared THttpHandler parts.
 */
class THttpHandlerTestHandler extends THttpHandler
{
	public function handle(RequestInterface $request, array $options = []): ResponseInterface
	{
		return new TResponse();
	}
}

class THttpHandlerTest extends \PHPUnit\Framework\TestCase
{
	private THttpHandlerTestHandler $handler;

	protected function setUp(): void
	{
		$this->handler = new THttpHandlerTestHandler();
	}

	private function call(string $method, mixed ...$args): mixed
	{
		return PradoUnit::invoke($this->handler, $method, ...$args);
	}

	public function testBaseIsAvailable(): void
	{
		self::assertTrue(THttpHandler::getIsAvailable());
	}

	public function testResolveOptionsFillsDefaultsAndKeepsGivenOnes(): void
	{
		$options = $this->call('resolveOptions', [THttpClientOption::TIMEOUT => 2.0]);
		self::assertSame(2.0, $options[THttpClientOption::TIMEOUT]);
		self::assertSame(0.0, $options[THttpClientOption::CONNECT_TIMEOUT]);
		self::assertTrue($options[THttpClientOption::VERIFY]);
		self::assertTrue($options[THttpClientOption::DECODE_CONTENT]);
		self::assertNull($options[THttpClientOption::SINK]);
	}

	public function testAssertSendableRefusesAMissingHost(): void
	{
		$request = new TRequest('GET', (new TResourceUri('http://h/x'))->withHost(''));
		$this->expectException(THttpRequestException::class);
		$this->call('assertSendable', $request);
	}

	public function testAssertSendableAcceptsHttpAndHttps(): void
	{
		$this->call('assertSendable', new TRequest('GET', 'HTTP://h/'));
		$this->call('assertSendable', new TRequest('GET', 'https://h/'));
		$this->addToAssertionCount(1);
	}

	public function testFormatHeaderLines(): void
	{
		$request = new TRequest('GET', 'http://h/', ['Cookie' => ['a=1', 'b=2'], 'X-Multi' => ['x', 'y'], 'Connection' => 'keep-alive']);
		self::assertSame(['Host: h', 'Cookie: a=1; b=2', 'X-Multi: x, y'], $this->call('formatHeaderLines', $request, ['connection']));
		self::assertSame([], $this->call('formatHeaderLines', new TRequest('GET', '/'), []));
		$only = fn (string $name, string $value) => (new TRequest('GET', '/'))->withHeader($name, $value);
		self::assertSame([], $this->call('formatHeaderLines', $only('Expect', '100-continue'), ['expect']));
		self::assertSame(['Cookie: a=1'], $this->call('formatHeaderLines', $only('Cookie', 'a=1'), []));
		self::assertSame(['X-A: 1'], $this->call('formatHeaderLines', $only('X-A', '1'), []));
	}

	public function testGetBodyContentsReadsFromTheStart(): void
	{
		$body = TStream::fromString('payload');
		$body->read(3);
		self::assertSame('payload', $this->call('getBodyContents', new TRequest('POST', 'http://h/', [], $body)));
		$unseekable = new TNoSeekStream(TStream::fromString('once'));
		self::assertSame('once', $this->call('getBodyContents', new TRequest('POST', 'http://h/', [], $unseekable)));
	}

	public function testCreateSink(): void
	{
		$request = new TRequest('GET', 'http://h/');
		$stream = TStream::fromTemp();
		self::assertSame($stream, $this->call('createSink', $request, [THttpClientOption::SINK => $stream]));
		self::assertTrue($this->call('createSink', $request, [])->isWritable());
		$resource = fopen('php://temp', 'w+b');
		$this->call('createSink', $request, [THttpClientOption::SINK => $resource])->write('x');
		rewind($resource);
		self::assertSame('x', stream_get_contents($resource));
		fclose($resource);
	}

	public function testCreateSinkOpensAFilePath(): void
	{
		$path = tempnam(sys_get_temp_dir(), 'prado-sink-');
		try {
			$sink = $this->call('createSink', new TRequest('GET', 'http://h/'), [THttpClientOption::SINK => $path]);
			$sink->write('file');
			$sink->close();
			self::assertSame('file', file_get_contents($path));
		} finally {
			unlink($path);
		}
	}

	public function testCreateSinkRefusesAnEmptyPath(): void
	{
		$this->expectException(THttpRequestException::class);
		$this->call('createSink', new TRequest('GET', 'http://h/'), [THttpClientOption::SINK => '']);
	}

	public function testParseHeaderLines(): void
	{
		self::assertSame(['1.1', 200, 'OK', ['X-A' => ['1', '2'], 'X-B' => ['']]], $this->call('parseHeaderLines', [
			"HTTP/1.1 200 OK\r\n",
			'X-A: 1',
			'no colon',
			': empty name',
			'Bad Name: skipped',
			"X-Bad-Value: a\x01b",
			'X-A: 2',
			'X-B:',
		]));
		self::assertSame(['2', 204, '', []], $this->call('parseHeaderLines', ['HTTP/2 204']));
	}

	public function testParseHeaderLinesKeepsTheLastBlock(): void
	{
		self::assertSame(['1.1', 201, 'Created', ['X-Final' => ['f']]], $this->call('parseHeaderLines', ['HTTP/1.1 100 Continue', 'X-Interim: i', 'HTTP/1.1 201 Created', 'X-Final: f']));
	}

	public static function provideInvalidHeaderBlocks(): array
	{
		return [
			'empty' => [[]],
			'no status line' => [['X-A: 1']],
			'malformed status line' => [['HTTP/1.1 OK']],
			'status below 100' => [['HTTP/1.1 099 Low']],
			'status above 599' => [['HTTP/1.1 600 High']],
		];
	}

	/**
	 * @dataProvider provideInvalidHeaderBlocks
	 */
	public function testParseHeaderLinesRefusesAnInvalidBlock(array $lines): void
	{
		self::assertNull($this->call('parseHeaderLines', $lines));
	}

	public function testCreateResponse(): void
	{
		$body = TStream::fromString('abc');
		$body->read(2);
		$response = $this->call('createResponse', '1.0', 404, '', ['X-A' => ['a']], $body);
		self::assertSame('Not Found', $response->getReasonPhrase());
		self::assertSame('1.0', $response->getProtocolVersion());
		self::assertSame('abc', $response->getBody()->getContents(), 'A seekable body is rewound');
		$custom = $this->call('createResponse', '1.1', 200, 'Fine', [], new TNoSeekStream(TStream::fromString('x')));
		self::assertSame('Fine', $custom->getReasonPhrase());
		self::assertSame('OK', $this->call('createResponse', '1.1', 200, '', [], new TNoSeekStream(TStream::fromString('x')))->getReasonPhrase());
	}

	public static function provideResponseBodies(): array
	{
		return [
			'GET 200' => ['GET', 200, true],
			'GET 299' => ['GET', 299, true],
			'head' => ['head', 200, false],
			'1xx' => ['GET', 199, false],
			'204' => ['GET', 204, false],
			'304' => ['GET', 304, false],
			'404' => ['GET', 404, true],
		];
	}

	/**
	 * @dataProvider provideResponseBodies
	 */
	public function testHasResponseBody(string $method, int $status, bool $expected): void
	{
		self::assertSame($expected, $this->call('hasResponseBody', new TRequest($method, 'http://h/'), $status));
	}

	public static function provideEncodings(): array
	{
		return [
			'gzip' => ['gzip', true],
			'x-gzip' => [' X-GZIP ', true],
			'deflate' => ['Deflate', true],
			'br' => ['br', false],
			'none' => ['', false],
		];
	}

	/**
	 * @dataProvider provideEncodings
	 */
	public function testCreateDecoder(string $encoding, bool $decoded): void
	{
		if (!function_exists('inflate_init')) {
			$this->markTestSkipped('zlib is not loaded.');
		}
		self::assertSame($decoded, $this->call('createDecoder', [THttpClientOption::DECODE_CONTENT => true], $encoding) !== null);
		self::assertNull($this->call('createDecoder', [THttpClientOption::DECODE_CONTENT => false], $encoding));
	}

	public function testDecodeContentAndCompletion(): void
	{
		if (!function_exists('inflate_init')) {
			$this->markTestSkipped('zlib is not loaded.');
		}
		$request = new TRequest('GET', 'http://h/');
		$data = gzencode('decoded text');
		$decoder = $this->call('createDecoder', [THttpClientOption::DECODE_CONTENT => true], 'gzip');
		self::assertSame('decoded text', $this->call('decodeContent', $request, $decoder, $data, 'gzip'));
		$this->call('assertDecodingComplete', $request, $decoder);

		$empty = $this->call('createDecoder', [THttpClientOption::DECODE_CONTENT => true], 'gzip');
		$this->call('assertDecodingComplete', $request, $empty);

		$cut = $this->call('createDecoder', [THttpClientOption::DECODE_CONTENT => true], 'gzip');
		$this->call('decodeContent', $request, $cut, substr($data, 0, 10), 'gzip');
		$this->expectException(THttpNetworkException::class);
		$this->call('assertDecodingComplete', $request, $cut);
	}

	public function testDecodeContentRefusesInvalidData(): void
	{
		if (!function_exists('inflate_init')) {
			$this->markTestSkipped('zlib is not loaded.');
		}
		$decoder = $this->call('createDecoder', [THttpClientOption::DECODE_CONTENT => true], 'deflate');
		$this->expectException(THttpNetworkException::class);
		$this->call('decodeContent', new TRequest('GET', 'http://h/'), $decoder, 'not deflate', 'deflate');
	}

	public function testRenameEncodedHeaders(): void
	{
		self::assertSame(
			['Content-Type' => ['text/plain'], 'X-Encoded-content-encoding' => ['gzip'], 'X-Encoded-Content-Length' => ['9']],
			$this->call('renameEncodedHeaders', ['Content-Type' => ['text/plain'], 'content-encoding' => ['gzip'], 'Content-Length' => ['9']])
		);
		self::assertSame([], $this->call('renameEncodedHeaders', []));
		self::assertSame(['X-Encoded-Content-Length' => ['1']], $this->call('renameEncodedHeaders', ['Content-Length' => ['1']]));
		self::assertSame(['X-Encoded-Content-Encoding' => ['gzip']], $this->call('renameEncodedHeaders', ['Content-Encoding' => ['gzip']]));
		self::assertSame(['X-A' => ['1']], $this->call('renameEncodedHeaders', ['X-A' => ['1']]));
	}

	public function testReportProgressAndToken(): void
	{
		$calls = [];
		$this->call('reportProgress', [THttpClientOption::PROGRESS => function (...$args) use (&$calls): void {
			$calls[] = $args;
		}], 10, 5, 2, 1);
		$this->call('reportProgress', [], 1, 1, 1, 1);
		self::assertSame([[10, 5, 2, 1]], $calls);
		self::assertNull($this->call('getToken', [THttpClientOption::TOKEN => 'not a token']));
		self::assertNull($this->call('getToken', []));
	}

	public function testCreateTimeoutException(): void
	{
		$e = $this->call('createTimeoutException', new TRequest('GET', 'http://h/p#frag'), 1.5);
		self::assertInstanceOf(THttpNetworkException::class, $e);
		self::assertStringContainsString('http://h/p', $e->getMessage());
		self::assertStringNotContainsString('frag', $e->getMessage());
	}
}
