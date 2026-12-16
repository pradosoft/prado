<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\Harness\Web\UI\TTestCallbackPage;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\ActiveControls\TActiveHyperLink;
use Prado\Web\UI\TControl;
use Prado\Web\UI\WebControls\TPanel;

/**
 * The callback update of Text is encoded, as the THyperLink render is.
 */
class TActiveHyperLinkTest extends TestCase
{
	public function testSetTextUpdatesTheClientEncoded()
	{
		$page = new TTestCallbackPage();
		$link = new TActiveHyperLink();
		$link->setID('Target');
		$page->getControls()->add($link);
		PradoUnit::invoke($link, 'setControlStage', TControl::CS_LOADED);

		$link->setText('<b>a & b</b>');

		$functions = json_encode($page->getClientFunctions());
		$this->assertStringContainsString(json_encode('&lt;b&gt;a & b&lt;/b&gt;'), $functions);
		$this->assertStringNotContainsString(json_encode('<b>a & b</b>'), $functions);
		$this->assertSame('<b>a & b</b>', $link->getText());
	}

	protected function createLink(TTestCallbackPage $page, ?TControl $parent = null): TActiveHyperLink
	{
		$link = new TActiveHyperLink();
		$link->setID('Target');
		$link->setNavigateUrl('/path?a=1&amp;b=2');
		($parent ?? $page)->getControls()->add($link);
		PradoUnit::invoke($link, 'setControlStage', TControl::CS_LOADED);
		return $link;
	}

	public function testDisableRemovesTheHrefAndEnableRestoresIt()
	{
		$page = new TTestCallbackPage();
		$link = $this->createLink($page);
		$link->setEnabled(false);
		$link->setEnabled(true);

		$functions = $page->getClientFunctions();
		$this->assertCount(2, $functions);
		$this->assertStringContainsString('Prado.Element.removeAttribute', json_encode($functions[0]));
		$this->assertStringContainsString('Prado.Element.setAttribute', json_encode($functions[1]));
		$this->assertStringContainsString(json_encode('/path?a=1&b=2'), json_encode($functions[1]));
	}

	public function testEnableInADisabledParentKeepsTheHrefRemoved()
	{
		$page = new TTestCallbackPage();
		$panel = new TPanel();
		$panel->setID('Panel');
		$page->getControls()->add($panel);
		$panel->setEnabled(false);
		$link = $this->createLink($page, $panel);
		$link->setEnabled(false);
		$link->setEnabled(true);

		$functions = $page->getClientFunctions();
		$this->assertCount(2, $functions);
		$this->assertStringContainsString('Prado.Element.removeAttribute', json_encode($functions[1]));
	}

	public function testSetEnabledOutsideACallbackUpdatesNothing()
	{
		$page = new TTestCallbackPage();
		$page->callback = false;
		$link = $this->createLink($page);

		$link->setEnabled(false);

		$this->assertFalse($link->getEnabled());
		$this->assertSame([], $page->getClientFunctions());
	}
}
