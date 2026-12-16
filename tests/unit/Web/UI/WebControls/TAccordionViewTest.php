<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTextWriter;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\WebControls\TAccordionView;

class TAccordionViewTest extends TestCase
{
	private function renderHeaderContent(TAccordionView $view): string
	{
		$tw = new TTextWriter();
		PradoUnit::invoke($view, 'renderHeaderContent', new THtmlWriter($tw));
		return $tw->flush();
	}

	public function testRenderHeaderContentAttributeEncodesTheNavigateUrl()
	{
		$view = new TAccordionView();
		$view->setCaption('Cap');
		$this->assertSame('Cap', $this->renderHeaderContent($view));
		$view->setNavigateUrl('/x?a=1&b="2"');
		$this->assertSame('<a href="/x?a=1&b=&quot;2&quot;">Cap</a>', $this->renderHeaderContent($view));
	}
}
