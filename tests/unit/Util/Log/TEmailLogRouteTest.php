<?php

namespace Prado\Test\Unit\Util\Log;

use Prado\Util\TEmailLogRoute;

class TEmailLogRouteTest extends \PHPUnit\Framework\TestCase
{
	public function testSubjectDefaultsToDefaultSubject()
	{
		$route = new TEmailLogRoute();
		$this->assertSame(TEmailLogRoute::DEFAULT_SUBJECT, $route->getSubject());

		$route->setSubject('Custom');
		$this->assertSame('Custom', $route->getSubject());

		$route->setSubject(null);
		$this->assertSame(TEmailLogRoute::DEFAULT_SUBJECT, $route->getSubject());
	}
}
