<?php

namespace Prado\Test\Unit\Web\UI\JuiControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\JuiControls\TJuiControlOptions;
use Prado\Web\UI\JuiControls\TJuiSortable;

/**
 * Regression tests of TJuiControlOptions.
 */
class TJuiControlOptionsTest extends TestCase
{
	public static function nonStringProvider(): array
	{
		return [
			'array' => [[1, 2]],
			'null' => [null],
			'integer' => [5],
			'float' => [1.5],
			'true' => [true],
			'false' => [false],
		];
	}

	/**
	 * @dataProvider nonStringProvider
	 */
	public function testSetKeepsANonStringValue(mixed $value)
	{
		$options = new TJuiControlOptions(new TJuiSortable());

		$options->delay = $value;

		$this->assertSame($value, $options->toArray()['delay']);
	}

	public static function stringProvider(): array
	{
		return [
			'null' => ['NULL', null],
			'true' => ['True', true],
			'false' => ['false', false],
			'integer' => ['5', 5],
			'float' => ['1.5', 1.5],
			'text' => ['x', 'x'],
		];
	}

	/**
	 * @dataProvider stringProvider
	 */
	public function testSetConvertsAStringValue(string $text, mixed $expected)
	{
		$options = new TJuiControlOptions(new TJuiSortable());

		$options->axis = $text;

		$this->assertSame($expected, $options->toArray()['axis']);
	}
}
