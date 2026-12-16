<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTextWriter;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TCheckBox;

class TCheckBoxTest extends TestCase
{
	private function createCheckBox(): TCheckBox
	{
		$page = new TPage();
		$checkBox = new TCheckBox();
		$checkBox->setID('cb');
		$page->getControls()->add($checkBox);
		return $checkBox;
	}

	private function renderControl(TCheckBox $checkBox): string
	{
		PradoUnit::setProp($checkBox->getPage(), '_inFormRender', true);
		$tw = new TTextWriter();
		$checkBox->render(new THtmlWriter($tw));
		return $tw->flush();
	}

	public function testRenderMovesOnClickToTheInputAndKeepsIt()
	{
		$checkBox = $this->createCheckBox();
		$checkBox->setAttribute('onclick', 'go()');
		$expected = '<input id="cb" type="checkbox" onclick="go()" name="cb" />';
		$this->assertSame($expected, $this->renderControl($checkBox));
		$this->assertSame('go()', $checkBox->getAttribute('onclick'));
		$this->assertSame($expected, $this->renderControl($checkBox));
	}
}
