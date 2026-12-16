<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Collections\TMap;
use Prado\IO\TTextWriter;
use Prado\Test\Unit\PradoUnit;
use Prado\TEventParameter;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TTabPanel;
use Prado\Web\UI\WebControls\TTabView;

class TTabPanelTest extends TestCase
{
	/**
	 * Creates a tab panel on a page with a view per ID.
	 */
	private function createPanel(array $ids = ['a', 'b', 'c']): TTabPanel
	{
		$page = new TPage();
		PradoUnit::setProp($page, '_clientScript', new TViewSwitcherTestClientScript($page));
		$panel = new TTabPanel();
		$panel->setID('tp');
		foreach ($ids as $id) {
			$view = new TTabView();
			$view->setID($id);
			$view->setCaption(strtoupper($id));
			$panel->addParsedObject($view);
		}
		$page->getControls()->add($panel);
		return $panel;
	}

	private function clientScript(TTabPanel $panel): TViewSwitcherTestClientScript
	{
		return $panel->getPage()->getClientScript();
	}

	private function render(TTabPanel $panel): string
	{
		$tw = new TTextWriter();
		$panel->render(new THtmlWriter($tw));
		return $tw->flush();
	}

	public function testEmptyCssUrlRegistersNoStyleSheet()
	{
		$panel = $this->createPanel();
		// a template sets attributes with tracking off, so a value equal to the default is dropped
		$panel->trackViewState(false);
		$panel->setCssUrl('');
		$this->assertSame('', $panel->getCssUrl());
		$panel->onPreRender(new TEventParameter());
		$this->assertSame([], $this->clientScript($panel)->styleSheets);

		$panel->setCssUrl('default');
		$this->assertSame('default', $panel->getCssUrl());
	}

	public function testLoadPostDataIgnoresAMissingOrOutOfRangeIndex()
	{
		$panel = $this->createPanel();
		$key = $panel->getClientID() . '_1';
		$this->assertFalse($panel->loadPostData($key, new TMap()));
		$this->assertFalse($panel->loadPostData($key, new TMap([$key => '3'])));
		$this->assertFalse($panel->loadPostData($key, new TMap([$key => '-1'])));
		$this->assertFalse($panel->loadPostData($key, new TMap([$key => 'x'])));
		$this->assertSame(0, $panel->getActiveViewIndex());
		$this->assertFalse($panel->getDataChanged());
		$this->assertTrue($panel->loadPostData($key, new TMap([$key => '2'])));
		$this->assertSame(2, $panel->getActiveViewIndex());
	}

	public function testActiveViewWithoutViewsIsNull()
	{
		$panel = $this->createPanel([]);
		$this->assertNull($panel->getActiveView());
	}

	public function testRenderWithoutViews()
	{
		$panel = $this->createPanel([]);
		$panel->setCssUrl('/my.css');
		$panel->onPreRender(new TEventParameter());
		$this->render($panel);
		$this->assertSame(['tp_1' => 0], $this->clientScript($panel)->hiddenFields);
	}

	public function testRenderWithoutAnActiveView()
	{
		$panel = $this->createPanel();
		$panel->setCssUrl('/my.css');
		$panel->setActiveViewIndex(-1);
		$panel->onPreRender(new TEventParameter());
		$this->render($panel);
		$this->assertSame(['tp_1' => 0], $this->clientScript($panel)->hiddenFields);
	}

	/**
	 * The panel records both the ID and the index of the active view, so an index set
	 * later from code must clear the ID to take effect, as in TAccordion.
	 */
	public function testSetActiveViewIndexClearsActiveViewID()
	{
		$panel = $this->createPanel();
		$panel->setActiveViewID('b');
		$this->assertSame('b', $panel->getActiveView()->getID(false));

		$panel->setActiveViewIndex(2);
		$this->assertSame('', $panel->getActiveViewID());
		$this->assertSame('c', $panel->getActiveView()->getID(false));
	}
}
