<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\IO\TTextWriter;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\WebControls\TTable;
use Prado\Web\UI\WebControls\TTableCaptionAlign;

class TTableTest extends TestCase
{
	public static function captionAlignProvider(): array
	{
		return [
			'not set' => [TTableCaptionAlign::NotSet, '<table><caption>Cap</caption>'],
			'top' => [TTableCaptionAlign::Top, '<table><caption style="caption-side:top;">Cap</caption>'],
			'bottom' => [TTableCaptionAlign::Bottom, '<table><caption style="caption-side:bottom;">Cap</caption>'],
			'left' => [TTableCaptionAlign::Left, '<table><caption style="caption-side:top;text-align:left;">Cap</caption>'],
			'right' => [TTableCaptionAlign::Right, '<table><caption style="caption-side:top;text-align:right;">Cap</caption>'],
		];
	}

	/**
	 * @dataProvider captionAlignProvider
	 */
	public function testCaptionAlignRendersCssThatExists(string $align, string $expected)
	{
		$table = new TTable();
		$table->setCaption('Cap');
		$table->setCaptionAlign($align);
		$tw = new TTextWriter();
		$table->renderBeginTag(new THtmlWriter($tw));
		$this->assertSame($expected, $tw->flush());
	}
}
