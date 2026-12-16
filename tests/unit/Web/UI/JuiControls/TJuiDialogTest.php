<?php

namespace Prado\Test\Unit\Web\UI\JuiControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\JuiControls\TJuiDialog;

/**
 * Regression tests of TJuiDialog events.
 */
class TJuiDialogTest extends TestCase
{
	public static function eventProvider(): array
	{
		$events = [];
		foreach ((new TJuiDialog())->getValidEvents() as $event) {
			$events[$event] = [$event];
		}
		return $events;
	}

	/**
	 * @dataProvider eventProvider
	 */
	public function testEachValidEventIsRaisable(string $event)
	{
		$dialog = new TJuiDialog();
		$raised = 0;
		$dialog->attachEventHandler('On' . $event, function () use (&$raised) {
			$raised++;
		});

		$dialog->{'on' . $event}(new \stdClass());

		$this->assertSame(1, $raised);
	}
}
