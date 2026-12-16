<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTextWriter;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\WebControls\TTabView;

class TTabViewTest extends TestCase
{
	private function renderTabContent(TTabView $view): string
	{
		$tw = new TTextWriter();
		PradoUnit::invoke($view, 'renderTabContent', new THtmlWriter($tw));
		return $tw->flush();
	}

	public function testRenderTabContentAttributeEncodesTheNavigateUrl()
	{
		$view = new TTabView();
		$view->setCaption('Cap');
		$this->assertSame('<a href="javascript://">Cap</a>', $this->renderTabContent($view));
		$view->setNavigateUrl('/x?a=1&b="2"');
		$this->assertSame('<a href="/x?a=1&b=&quot;2&quot;">Cap</a>', $this->renderTabContent($view));
	}
}
