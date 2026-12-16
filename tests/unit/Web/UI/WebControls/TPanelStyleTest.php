<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTextWriter;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\WebControls\TContentDirection;
use Prado\Web\UI\WebControls\THorizontalAlign;
use Prado\Web\UI\WebControls\TPanelStyle;
use Prado\Web\UI\WebControls\TScrollBars;
use Prado\Web\UI\WebControls\TStyle;

class TPanelStyleTest extends TestCase
{
	/**
	 * Renders a div carrying the style's attributes.
	 */
	private function renderStyle(TStyle $style): string
	{
		$tw = new TTextWriter();
		$writer = new THtmlWriter($tw);
		$style->addAttributesToRender($writer);
		$writer->renderBeginTag('div');
		$writer->renderEndTag();
		return $tw->flush();
	}

	private function createFullStyle(): TPanelStyle
	{
		$style = new TPanelStyle();
		$style->setBackImageUrl('bg.png');
		$style->setDirection(TContentDirection::RightToLeft);
		$style->setHorizontalAlign(THorizontalAlign::Center);
		$style->setScrollBars(TScrollBars::Both);
		$style->setWrap(false);
		$style->setBoxShadow('1px 1px 2px #000');
		return $style;
	}

	public function testRenderLeavesTheStyleFieldsUnchanged()
	{
		$style = $this->createFullStyle();
		$style->setStyleField('color', 'red');
		$fields = $style->getStyleFields();

		$first = $this->renderStyle($style);
		$this->assertStringContainsString('background-image:url(bg.png)', $first);
		$this->assertStringContainsString('box-shadow:1px 1px 2px #000', $first);
		$this->assertSame($fields, $style->getStyleFields());
		$this->assertSame($first, $this->renderStyle($style));
	}

	public function testSecondRenderDropsCssOfPropertiesUnsetSinceTheFirst()
	{
		$style = new TPanelStyle();
		$style->setWrap(false);
		$style->setHorizontalAlign(THorizontalAlign::Center);
		$this->assertStringContainsString('text-align:center;white-space:nowrap', $this->renderStyle($style));

		$style->setWrap(true);
		$style->setHorizontalAlign(THorizontalAlign::NotSet);
		$this->assertSame('<div></div>', $this->renderStyle($style));
	}

	public function testDerivedCssReplacesAFieldOfTheSameNameInPlace()
	{
		$style = new TPanelStyle();
		$style->setStyleField('text-align', 'left');
		$style->setStyleField('color', 'red');
		$style->setHorizontalAlign(THorizontalAlign::Right);

		$this->assertStringContainsString('style="text-align:right;color:red;"', $this->renderStyle($style));
		$this->assertSame('left', $style->getStyleField('text-align'));
	}
}
