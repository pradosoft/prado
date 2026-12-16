<?php

namespace Prado\Test\Unit\IO\HttpClient;

use Prado\IO\Http\TResponse;
use Prado\IO\HttpClient\THttpHandler;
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

	public function testReasonPhraseWithAControlCharacterTakesTheStandardPhrase(): void
	{
		[$version, $status, $reason, $headers] = $this->call('parseHeaderLines', ["HTTP/1.1 404 Not\x01Found", 'X-A: 1']);
		self::assertSame(['1.1', 404, '', ['X-A' => ['1']]], [$version, $status, $reason, $headers]);
		self::assertSame('Not Found', $this->call('createResponse', $version, $status, $reason, $headers, TStream::fromString(''))->getReasonPhrase());
		self::assertSame("Fine \t d\xC3\xA9j\xC3\xA0", $this->call('parseHeaderLines', ["HTTP/1.1 200 Fine \t d\xC3\xA9j\xC3\xA0"])[2]);
	}
}
