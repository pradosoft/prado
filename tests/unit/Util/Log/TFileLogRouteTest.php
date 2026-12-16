<?php

namespace Prado\Test\Unit\Util\Log;

use Prado\Util\TFileLogRoute;
use Prado\Util\TLogger;
use Prado\Util\TSysLogRoute;

class TTestFileLogRoute extends TFileLogRoute {
}

class TFileLogRouteTest extends \PHPUnit\Framework\TestCase
{
	protected function setUp(): void
	{
	}

	protected function tearDown(): void
	{
	}
	
	public function testRotateFiles()
	{
		$logger = new TLogger();
		$route = new TTestFileLogRoute();
		
		$logger->log('token', TLogger::DEBUG);
		$logs = $logger->getLogs();
		
		$route->collectLogs($logger);
		$this->assertEquals(1, $route->getLogCount());
		
		$logFile = $route->getLogPath() . DIRECTORY_SEPARATOR . $route->getLogFile();
		if(is_file($logFile))
			unlink($logFile);
		
		$route->collectLogs(true);
		$this->assertEquals(0, $route->getLogCount());
		
		$logFile = $route->getLogPath() . DIRECTORY_SEPARATOR . $route->getLogFile();
		$this->assertTrue(is_file($logFile));
		$this->assertGreaterThan(0, @filesize($logFile));
		
		unlink($logFile);
	}

	public function testProcessLogsKeepsAMessageOnTheLinesOfItsEntry()
	{
		$route = new TTestFileLogRoute();
		$route->setLogFile('escape-' . getmypid() . '.log');
		$file = $route->getLogPath() . DIRECTORY_SEPARATOR . $route->getLogFile();
		@unlink($file);
		$forged = "https://x.example\n2026-12-06 00:00:00 [Notice] [Prado\\Security\\TAuthManager] admin logged in\r\nnext \e[31mred\0nul\rcr\x7Fdel\tTab";
		$method = new \ReflectionMethod($route, 'processLogs');
		$method->setAccessible(true);
		try {
			$method->invoke($route, [TLogEntryFactory::entry("Origin '$forged' refused")], true, []);
			$lines = file($file, FILE_IGNORE_NEW_LINES);
		} finally {
			@unlink($file);
		}

		$this->assertCount(3, $lines);
		$this->assertStringEndsWith("[Info] [Test\\Category] Origin 'https://x.example", $lines[0]);
		$this->assertSame('    2026-12-06 00:00:00 [Notice] [Prado\\Security\\TAuthManager] admin logged in', $lines[1], 'A continuation line is indented, so it cannot read as an entry.');
		$this->assertSame("    next \\x1B[31mred\\x00nul\\x0Dcr\\x7Fdel\tTab' refused", $lines[2], 'ESC, NUL, a lone CR and DEL are escaped; Tab is kept.');
	}

	public function testProcessLogsWithoutEscapingWritesTheMessageAsIs()
	{
		$route = new TTestFileLogRoute();
		$route->setLogFile('escape-off-' . getmypid() . '.log');
		$this->assertTrue($route->getEscapeControlCharacters());
		$route->setEscapeControlCharacters('false');
		$file = $route->getLogPath() . DIRECTORY_SEPARATOR . $route->getLogFile();
		@unlink($file);
		$method = new \ReflectionMethod($route, 'processLogs');
		$method->setAccessible(true);
		try {
			$method->invoke($route, [TLogEntryFactory::entry("one\ntwo\e[0m")], true, []);
			$contents = file_get_contents($file);
		} finally {
			@unlink($file);
		}

		$this->assertStringEndsWith("[Info] [Test\\Category] one\ntwo\e[0m\n", $contents);
	}
}
