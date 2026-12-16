<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\THttpResponse;
use Prado\Web\UI\ActiveControls\TCallbackEventParameter;
use Prado\Web\UI\ActiveControls\TInPlaceTextBox;

class TInPlaceTextBoxTest extends TestCase
{
	public function testPostBackOptionsCarryMaxLengthInEveryTextMode()
	{
		$control = new TInPlaceTextBox();
		$options = PradoUnit::invoke($control, 'getPostBackOptions');
		$this->assertSame('', $options['MaxLength']);
		$control->setMaxLength(20);
		$options = PradoUnit::invoke($control, 'getPostBackOptions');
		$this->assertSame(20, $options['MaxLength']);
		$control->setTextMode('MultiLine');
		$options = PradoUnit::invoke($control, 'getPostBackOptions');
		$this->assertSame(20, $options['MaxLength']);
	}

	public static function loadActionProvider(): array
	{
		return [
			'with a value' => [['__InlineEditor_loadExternalText__', 'v'], true, 'v'],
			'without a value' => [['__InlineEditor_loadExternalText__'], true, null],
			'empty array' => [[], false, null],
			'other action' => [['other', 'v'], false, null],
			'not an array' => ['text', false, null],
		];
	}

	/**
	 * @dataProvider loadActionProvider
	 */
	public function testOnCallbackLoadsTheExternalText(mixed $action, bool $loads, mixed $value)
	{
		$control = new class() extends TInPlaceTextBox {
			public function getResponse()
			{
				return new THttpResponse();
			}
		};
		$loaded = [];
		$callbacks = 0;
		$control->attachEventHandler('OnLoadingText', function ($sender, $param) use (&$loaded) {
			$loaded[] = $param->getCallbackParameter();
		});
		$control->attachEventHandler('OnCallback', function () use (&$callbacks) {
			$callbacks++;
		});

		$control->onCallback(new TCallbackEventParameter(null, $action));

		$this->assertSame($loads ? [$value] : [], $loaded);
		$this->assertSame(1, $callbacks);
	}
}
