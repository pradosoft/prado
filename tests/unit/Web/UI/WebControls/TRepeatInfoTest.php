<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTextWriter;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\WebControls\IRepeatInfoUser;
use Prado\Web\UI\WebControls\TListItemType;
use Prado\Web\UI\WebControls\TRepeatDirection;
use Prado\Web\UI\WebControls\TRepeatInfo;
use Prado\Web\UI\WebControls\TRepeatLayout;
use Prado\Web\UI\WebControls\TStyle;
use Prado\Web\UI\WebControls\TWebControl;

/**
 * Repeat info user that renders "{type}{index}" for each item.
 */
class TRepeatInfoTestUser extends TWebControl implements IRepeatInfoUser
{
	public bool $hasHeader = false;
	public bool $hasFooter = false;
	public bool $hasSeparators = false;
	public int $itemCount = 2;
	public array $styles = [];

	public function getHasFooter()
	{
		return $this->hasFooter;
	}

	public function getHasHeader()
	{
		return $this->hasHeader;
	}

	public function getHasSeparators()
	{
		return $this->hasSeparators;
	}

	public function getItemCount()
	{
		return $this->itemCount;
	}

	public function generateItemStyle($itemType, $index)
	{
		return $this->styles[$itemType . $index] ?? null;
	}

	public function renderItem($writer, $repeatInfo, $itemType, $index)
	{
		$writer->write($itemType . $index);
	}
}

class TRepeatInfoTest extends TestCase
{
	private function render(TRepeatInfo $info, TRepeatInfoTestUser $user): string
	{
		$tw = new TTextWriter();
		$info->renderRepeater(new THtmlWriter($tw), $user);
		return $tw->flush();
	}

	private function createUser(): TRepeatInfoTestUser
	{
		$user = new TRepeatInfoTestUser();
		$user->setID('List');
		return $user;
	}

	private function createInfo(string $layout, string $direction = TRepeatDirection::Vertical, int $columns = 0): TRepeatInfo
	{
		$info = new TRepeatInfo();
		$info->setRepeatLayout($layout);
		$info->setRepeatDirection($direction);
		$info->setRepeatColumns($columns);
		return $info;
	}

	private function createItemsUser(int $count, bool $header = false, bool $footer = false, bool $separators = false): TRepeatInfoTestUser
	{
		$user = $this->createUser();
		$user->itemCount = $count;
		$user->hasHeader = $header;
		$user->hasFooter = $footer;
		$user->hasSeparators = $separators;
		return $user;
	}

	private function style(string $class): TStyle
	{
		$style = new TStyle();
		$style->setCssClass($class);
		return $style;
	}

	public function testVerticalTableRendersASeparatorAfterEachItemButTheLast()
	{
		$this->assertSame(
			"<table id=\"List\">\n<tbody><tr><td>Item0</td>\n</tr><tr><td>Separator0</td>\n</tr>\n"
			. "<tr><td>Item1</td>\n</tr><tr><td>Separator1</td>\n</tr>\n<tr><td>Item2</td>\n</tr>\n</tbody></table>",
			$this->render($this->createInfo(TRepeatLayout::Table), $this->createItemsUser(3, false, false, true))
		);
	}

	public function testVerticalTableColumnsRenderASeparatorAfterEachItemButTheLast()
	{
		$info = $this->createInfo(TRepeatLayout::Table, TRepeatDirection::Vertical, 2);
		$this->assertSame(
			"<table id=\"List\">\n<tbody><tr><td>Item0</td>\n<td>Separator0</td>\n<td>Item2</td>\n<td>Separator2</td>\n</tr>\n"
			. "<tr><td>Item1</td>\n<td>Separator1</td>\n<td>Item3</td>\n<td></td>\n</tr>\n</tbody></table>",
			$this->render($info, $this->createItemsUser(4, false, false, true))
		);
		$this->assertSame(
			"<table id=\"List\">\n<tbody><tr><td>Item0</td>\n<td>Separator0</td>\n<td>Item2</td>\n<td></td>\n</tr>\n"
			. "<tr><td>Item1</td>\n<td>Separator1</td>\n<td></td>\n<td></td>\n</tr>\n</tbody></table>",
			$this->render($info, $this->createItemsUser(3, false, false, true)),
			'the separator of the last item is never requested'
		);
	}

	public function testVerticalTableAppliesTheSeparatorStyle()
	{
		$user = $this->createItemsUser(2, false, false, true);
		$user->styles = [TListItemType::Separator . '0' => $this->style('s')];
		$this->assertStringContainsString('<td class="s">Separator0</td>', $this->render($this->createInfo(TRepeatLayout::Table), $user));
	}

	public function testVerticalFlowRendersASeparatorAfterEachItemButTheLast()
	{
		$this->assertSame(
			"<span id=\"List\">\nItem0\n<br/>Separator0\n<br/>Item1\n<br/>Separator1\n<br/>Item2\n\n</span>",
			$this->render($this->createInfo(TRepeatLayout::Flow), $this->createItemsUser(3, false, false, true))
		);
		$this->assertSame(
			"<span id=\"List\">\nItem0\nSeparator0\nItem2\n\n<br/>Item1\nSeparator1\n</span>",
			$this->render($this->createInfo(TRepeatLayout::Flow, TRepeatDirection::Vertical, 2), $this->createItemsUser(3, false, false, true))
		);
	}
}
