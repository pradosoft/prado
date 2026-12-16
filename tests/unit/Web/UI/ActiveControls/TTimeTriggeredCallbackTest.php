<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\Harness\Web\UI\TTestCallbackPage;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\ActiveControls\TTimeTriggeredCallback;
use Prado\Web\UI\TControl;

/**
 * Regression tests of TTimeTriggeredCallback.
 */
class TTimeTriggeredCallbackTest extends TestCase
{
	protected function createTimer(TTestCallbackPage $page): TTimeTriggeredCallback
	{
		$timer = new TTimeTriggeredCallback();
		$timer->setID('Timer');
		$page->getControls()->add($timer);
		PradoUnit::invoke($timer, 'setControlStage', TControl::CS_LOADED);
		return $timer;
	}

	public function testIntervalChangeInACallbackUpdatesTheClientTimer()
	{
		$page = new TTestCallbackPage();
		$timer = $this->createTimer($page);

		$timer->setInterval('2.5');

		$this->assertStringContainsString('setTimerInterval', json_encode($page->getClientFunctions()));
		$this->assertSame(2.5, $timer->getInterval());
	}

	public function testUnchangedIntervalSendsNothing()
	{
		$page = new TTestCallbackPage();
		$timer = $this->createTimer($page);

		$timer->setInterval('1');
		$this->assertCount(0, $page->getClientFunctions());

		$timer->setInterval(2);
		$this->assertCount(1, $page->getClientFunctions());

		$timer->setInterval('2');
		$timer->setInterval(2.0);
		$this->assertCount(1, $page->getClientFunctions());
	}
}
