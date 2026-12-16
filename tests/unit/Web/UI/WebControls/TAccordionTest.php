<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Collections\TMap;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\IO\TTextWriter;
use Prado\Test\Unit\PradoUnit;
use Prado\TEventParameter;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TAccordion;
use Prado\Web\UI\WebControls\TAccordionView;
use Prado\Web\UI\WebControls\TLiteral;

class TAccordionTest extends TestCase
{
	/**
	 * Creates an accordion on a page with a view per ID.
	 */
	private function createAccordion(array $ids = ['a', 'b', 'c']): TAccordion
	{
		$page = new TPage();
		PradoUnit::setProp($page, '_clientScript', new TViewSwitcherTestClientScript($page));
		$accordion = new TAccordion();
		$accordion->setID('acc');
		foreach ($ids as $id) {
			$view = new TAccordionView();
			$view->setID($id);
			$view->setCaption(strtoupper($id));
			$accordion->addParsedObject($view);
		}
		$page->getControls()->add($accordion);
		return $accordion;
	}

	private function clientScript(TAccordion $accordion): TViewSwitcherTestClientScript
	{
		return $accordion->getPage()->getClientScript();
	}

	private function render(TAccordion $accordion): string
	{
		$tw = new TTextWriter();
		$accordion->render(new THtmlWriter($tw));
		return $tw->flush();
	}

	public function testEmptyCssUrlRegistersNoStyleSheet()
	{
		$accordion = $this->createAccordion();
		// a template sets attributes with tracking off, so a value equal to the default is dropped
		$accordion->trackViewState(false);
		$accordion->setCssUrl('');
		$this->assertSame('', $accordion->getCssUrl());
		$accordion->onPreRender(new TEventParameter());
		$this->assertSame([], $this->clientScript($accordion)->styleSheets);

		$accordion->setCssUrl('default');
		$this->assertSame('default', $accordion->getCssUrl());
	}

	public function testLoadPostDataIgnoresAMissingOrOutOfRangeIndex()
	{
		$accordion = $this->createAccordion();
		$key = $accordion->getClientID() . '_1';
		$this->assertFalse($accordion->loadPostData($key, new TMap()));
		$this->assertFalse($accordion->loadPostData($key, new TMap([$key => '3'])));
		$this->assertFalse($accordion->loadPostData($key, new TMap([$key => '-1'])));
		$this->assertFalse($accordion->loadPostData($key, new TMap([$key => 'x'])));
		$this->assertSame(0, $accordion->getActiveViewIndex());
		$this->assertFalse($accordion->getDataChanged());
		$this->assertTrue($accordion->loadPostData($key, new TMap([$key => '2'])));
		$this->assertSame(2, $accordion->getActiveViewIndex());
	}

	public function testActiveViewWithoutViewsIsNull()
	{
		$accordion = $this->createAccordion([]);
		$this->assertNull($accordion->getActiveView());
	}

	public function testRenderWithoutViews()
	{
		$accordion = $this->createAccordion([]);
		$accordion->setCssUrl('/my.css');
		$accordion->onPreRender(new TEventParameter());
		$this->render($accordion);
		$this->assertSame(['acc_1' => 0], $this->clientScript($accordion)->hiddenFields);
	}

	public function testRenderWithoutAnActiveView()
	{
		$accordion = $this->createAccordion();
		$accordion->setCssUrl('/my.css');
		$accordion->setActiveViewIndex(-1);
		$accordion->onPreRender(new TEventParameter());
		$this->render($accordion);
		$this->assertSame(['acc_1' => 0], $this->clientScript($accordion)->hiddenFields);
	}

	public function testViewCollectionAcceptsOnlyAccordionViews()
	{
		$views = $this->createAccordion([])->getViews();
		$views->add(new TAccordionView());
		$this->assertCount(1, $views);
		$this->expectException(TInvalidDataTypeException::class);
		$this->expectExceptionMessage('TAccordion can only accept TAccordionView as child.');
		$views->add(new TLiteral());
	}
}
