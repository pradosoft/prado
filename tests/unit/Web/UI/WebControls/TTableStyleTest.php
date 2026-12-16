<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\WebControls\THorizontalAlign;
use Prado\Web\UI\WebControls\TTableStyle;

class TTableStyleTest extends TestCase
{
	public function testHorizontalAlignIsAnEnumeratedValue()
	{
		$style = new TTableStyle();
		$style->setHorizontalAlign(THorizontalAlign::Right);
		$this->assertSame(THorizontalAlign::Right, $style->getHorizontalAlign());
		$this->expectException(\Prado\Exceptions\TInvalidDataValueException::class);
		$style->setHorizontalAlign('Diagonal');
	}

	public function testResetClearsTheBaseStyle()
	{
		$style = new TTableStyle();
		$style->setBackImageUrl('back.png');
		$style->setCellPadding(4);
		$style->setWidth('10px');
		$style->setCssClass('grid');
		$style->setCustomStyle('color:red');
		$style->getFont()->setBold(true);
		$style->reset();
		$this->assertSame('', $style->getBackImageUrl());
		$this->assertSame(-1, $style->getCellPadding());
		$this->assertFalse($style->getHasStyleFields());
		$this->assertFalse($style->getHasCssClass());
		$this->assertFalse($style->getHasCustomStyle());
		$this->assertFalse($style->getHasFont());
	}
}
