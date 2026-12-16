<?php

namespace Prado\Test\Unit\Util;

use Prado\Util\TVarDumper;

class TVarDumperTest extends \PHPUnit\Framework\TestCase
{
	public function testClosedResource()
	{
		$handle = fopen('php://memory', 'r');
		self::assertSame('{resource}', TVarDumper::dump($handle));
		fclose($handle);

		self::assertSame('{resource (closed)}', TVarDumper::dump($handle));
	}

	public function testHighlight()
	{
		$dump = TVarDumper::dump(['a' => 1], 10, true);

		self::assertStringNotContainsString('&lt;?php', $dump);
		self::assertStringContainsString('array', $dump);
		self::assertStringContainsString('<code', $dump);
	}
}
