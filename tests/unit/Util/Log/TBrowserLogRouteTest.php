<?php

namespace Prado\Test\Unit\Util\Log;

use Prado\Test\Unit\PradoUnit;
use Prado\Util\TBrowserLogRoute;
use Prado\Util\TLogger;

class TBrowserLogRouteTest extends \PHPUnit\Framework\TestCase
{
	private function renderMessage(TBrowserLogRoute $route, array $log): string
	{
		$log['even'] = true;
		return PradoUnit::invoke($route, 'renderMessage', $log, ['maxdelta' => 1.0, 'total' => 2.0]);
	}

	public function testRenderMessageRendersANonStringMessage()
	{
		$route = new TBrowserLogRoute();
		$output = $this->renderMessage($route, TLogEntryFactory::entry(['key' => 'value']));
		$this->assertStringContainsString("<td>array\n(\n    'key' =&gt; 'value'\n)</td>", $output);

		$route->setAddPrefix(true);
		$output = $this->renderMessage($route, TLogEntryFactory::entry(['key' => 'value']));
		$this->assertStringContainsString("array\n    (\n        'key' =&gt; 'value'\n    )</td>", $output, 'formatLogMessage() indents the continuation lines.');
	}

	public function testRenderMessageEncodesTheCategory()
	{
		$route = new TBrowserLogRoute();
		$output = $this->renderMessage($route, TLogEntryFactory::entry('m', TLogger::INFO, '<i>Cat</i>'));
		$this->assertStringContainsString('<td>&lt;i&gt;Cat&lt;/i&gt;</td>', $output);

		$route->setCssClass('applog');
		$output = $this->renderMessage($route, TLogEntryFactory::entry('m', TLogger::INFO, '<i>Cat</i>'));
		$this->assertStringContainsString('<td class="category">&lt;i&gt;Cat&lt;/i&gt;</td>', $output);
	}
}
