<?php

namespace Prado\Test\Unit\Web\UI\JuiControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\JuiControls\TJuiControlOptions;
use Prado\Web\UI\JuiControls\TJuiDraggable;
use Prado\Web\UI\JuiControls\TJuiDroppable;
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

	/**
	 * The client names the event, so an event the widget does not list, such as a
	 * control life-cycle event with a handler, is not raised.
	 */
	public function testRaiseCallbackEventIgnoresAnEventNotValid(): void
	{
		$control = new TJuiDraggable();
		$received = [];
		foreach (['OnLoad', 'OnDataBinding', 'OnStop'] as $event) {
			$control->attachEventHandler($event, function () use (&$received, $event) {
				$received[] = $event;
			});
		}
		$options = new TJuiControlOptions($control);
		foreach (['load', 'dataBinding', 'Stop', ['stop'], 5] as $event) {
			$options->raiseCallbackEvent((object) ['CallbackParameter' => (object) ['event' => $event]]);
		}
		$this->assertSame([], $received);
	}

	/**
	 * `callback` is not a droppable event, so a callback naming it does not raise OnCallback.
	 */
	public function testCallbackEventIsNotADroppableEvent(): void
	{
		$control = new TJuiDroppable();
		$received = [];
		$control->attachEventHandler('OnCallback', function () use (&$received) {
			$received[] = 'callback';
		});
		$control->raiseCallbackEvent((object) ['CallbackParameter' => (object) ['event' => 'callback']]);
		$this->assertSame([], $received);
	}
}
