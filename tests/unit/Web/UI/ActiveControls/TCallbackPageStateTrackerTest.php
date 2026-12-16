<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\Harness\Web\UI\TTestCallbackPage;
use Prado\Web\UI\ActiveControls\TActivePanel;
use Prado\Web\UI\ActiveControls\TCallbackPageStateTracker;

/**
 * Regression tests of TCallbackPageStateTracker.
 */
class TCallbackPageStateTrackerTest extends TestCase
{
	public function testUpdateAttributesRemovesAnAttributeRemovedInACallback()
	{
		$page = new TTestCallbackPage();
		$panel = new TActivePanel();
		$panel->setID('Panel');
		$page->getControls()->add($panel);
		$panel->getAttributes()->add('data-keep', 'k');
		$panel->getAttributes()->add('data-old', 'o');
		$tracker = new TCallbackPageStateTracker($panel);
		$tracker->trackChanges();

		$panel->getAttributes()->remove('data-old');
		$panel->getAttributes()->add('data-new', 'n');
		$tracker->respondToChanges();

		$functions = $page->getClientFunctions();
		$json = json_encode($functions);
		$this->assertCount(2, $functions);
		$this->assertStringContainsString('{"Prado.Element.setAttribute":["Panel","data-new","n"]}', $json);
		$this->assertStringContainsString('{"Prado.Element.removeAttribute":["Panel","data-old"]}', $json);
	}
}
