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
}
