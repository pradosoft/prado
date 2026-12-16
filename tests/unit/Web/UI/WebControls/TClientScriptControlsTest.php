<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\TEventParameter;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\TClientScriptManager;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TJavascriptLogger;
use Prado\Web\UI\WebControls\TStyleSheet;

class TClientScriptControlsTest extends TestCase
{
	private function createPage(): TPage
	{
		$page = new TPage();
		$cs = $this->getMockBuilder(TClientScriptManager::class)->setConstructorArgs([$page])
			->onlyMethods(['registerBeginScript', 'registerPradoScript', 'registerPradoStyle', 'registerStyleSheetFile'])->getMock();
		PradoUnit::setProp($page, '_clientScript', $cs);
		return $page;
	}

	public function testStyleSheetRaisesOnPreRender()
	{
		$page = $this->createPage();
		$sheet = new TStyleSheet();
		$page->getControls()->add($sheet);
		$raised = 0;
		$sheet->attachEventHandler('OnPreRender', function () use (&$raised) {
			$raised++;
		});
		$sheet->onPreRender(new TEventParameter());
		$this->assertSame(1, $raised);
	}

	public function testJavascriptLoggerRaisesOnPreRender()
	{
		$page = $this->createPage();
		$logger = new TJavascriptLogger();
		$logger->setID('log');
		$page->getControls()->add($logger);
		$raised = 0;
		$logger->attachEventHandler('OnPreRender', function () use (&$raised) {
			$raised++;
		});
		$logger->onPreRender(new TEventParameter());
		$this->assertSame(1, $raised);
	}
}
