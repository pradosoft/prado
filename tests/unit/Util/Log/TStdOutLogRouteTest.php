<?php

namespace Prado\Test\Unit\Util\Log;

use Prado\Util\TLogger;
use Prado\Util\TStdOutLogRoute;

class TStdOutLogRouteTest extends \PHPUnit\Framework\TestCase
{
	public function testFormatLogMessageEscapesControlCharacters()
	{
		$route = new TStdOutLogRoute();
		$this->assertSame('[Cat] text', $route->formatLogMessage(TLogEntryFactory::entry('text', TLogger::INFO, 'Cat')));
		$this->assertSame("[Cat] a\n    b\\x1B[2J", $route->formatLogMessage(TLogEntryFactory::entry("a\nb\e[2J", TLogger::INFO, 'Cat')), 'The message cannot drive the terminal.');
		$route->setEscapeControlCharacters(false);
		$this->assertSame("[Cat] a\nb\e[2J", $route->formatLogMessage(TLogEntryFactory::entry("a\nb\e[2J", TLogger::INFO, 'Cat')));
	}
}
