<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\WebControls\THorizontalAlign;
use Prado\Web\UI\WebControls\TTableItemStyle;
use Prado\Web\UI\WebControls\TVerticalAlign;

class TTableItemStyleTest extends TestCase
{
	private function createStyle(string $horizontal, string $vertical, bool $wrap): TTableItemStyle
	{
		$style = new TTableItemStyle();
		$style->setHorizontalAlign($horizontal);
		$style->setVerticalAlign($vertical);
		$style->setWrap($wrap);
		return $style;
	}

	public function testCopyFromLetsTheSourceWin()
	{
		$target = $this->createStyle(THorizontalAlign::Left, TVerticalAlign::Top, true);
		$target->copyFrom($this->createStyle(THorizontalAlign::Right, TVerticalAlign::Bottom, false));
		$this->assertSame(THorizontalAlign::Right, $target->getHorizontalAlign());
		$this->assertSame(TVerticalAlign::Bottom, $target->getVerticalAlign());
		$this->assertFalse($target->getWrap());
	}

	public function testCopyFromKeepsTheFieldsTheSourceDoesNotSet()
	{
		$target = $this->createStyle(THorizontalAlign::Left, TVerticalAlign::Top, false);
		$target->copyFrom(new TTableItemStyle());
		$this->assertSame(THorizontalAlign::Left, $target->getHorizontalAlign());
		$this->assertSame(TVerticalAlign::Top, $target->getVerticalAlign());
		$this->assertFalse($target->getWrap());
	}

	public function testMergeWithLetsTheTargetWin()
	{
		$target = $this->createStyle(THorizontalAlign::Left, TVerticalAlign::Top, true);
		$target->mergeWith($this->createStyle(THorizontalAlign::Right, TVerticalAlign::Bottom, false));
		$this->assertSame(THorizontalAlign::Left, $target->getHorizontalAlign());
		$this->assertSame(TVerticalAlign::Top, $target->getVerticalAlign());
		$this->assertTrue($target->getWrap());
	}

	public function testMergeWithFillsTheFieldsTheTargetDoesNotSet()
	{
		$target = new TTableItemStyle();
		$target->mergeWith($this->createStyle(THorizontalAlign::Right, TVerticalAlign::Bottom, false));
		$this->assertSame(THorizontalAlign::Right, $target->getHorizontalAlign());
		$this->assertSame(TVerticalAlign::Bottom, $target->getVerticalAlign());
		$this->assertFalse($target->getWrap());
	}

	public function testASelectedItemStyleKeepsItsAlignmentWhenItMergesTheItemStyle()
	{
		$selected = new TTableItemStyle();
		$selected->setHorizontalAlign(THorizontalAlign::Center);
		$item = new TTableItemStyle();
		$item->setHorizontalAlign(THorizontalAlign::Left);
		$item->setVerticalAlign(TVerticalAlign::Top);
		$selected->mergeWith($item);
		$this->assertSame(THorizontalAlign::Center, $selected->getHorizontalAlign());
		$this->assertSame(TVerticalAlign::Top, $selected->getVerticalAlign());
	}
}
