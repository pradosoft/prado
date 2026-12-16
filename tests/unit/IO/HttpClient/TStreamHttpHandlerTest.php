<?php

namespace Prado\Test\Unit\IO\HttpClient;

use Prado\IO\HttpClient\IHttpHandler;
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
}
