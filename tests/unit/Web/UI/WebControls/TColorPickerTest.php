<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\WebControls\TColorPicker;

class TColorPickerTest extends TestCase
{
	public static function colorProvider(): array
	{
		return [
			'short hex' => ['#f00', true],
			'hex with alpha' => ['#ff000080', true],
			'rgb' => ['rgb(1, 2, 3)', true],
			'hsl with alpha' => ['hsl(120 50% 50% / 0.5)', true],
			'name' => ['red', true],
			'empty' => ['', false],
			'five hex digits' => ['#12345', false],
			'added declaration' => ['red;background-image:url(//host/x)', false],
			'function then declaration' => ['rgb(1);x:y', false],
			'other function' => ['expression(alert(1))', false],
			'trailing newline' => ["red\n", false],
		];
	}

	/**
	 * @dataProvider colorProvider
	 */
	public function testButtonShowsTheTextAsItsBackgroundOnlyForACssColor(string $color, bool $shown)
	{
		$picker = new TColorPicker();
		$picker->setText($color);
		$this->assertSame($shown, PradoUnit::invoke($picker, 'isCssColor', $color));
	}
}
