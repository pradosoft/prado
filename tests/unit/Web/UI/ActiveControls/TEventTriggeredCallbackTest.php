<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\ActiveControls\TEventTriggeredCallback;

/**
 * Regression tests of TEventTriggeredCallback.
 */
class TEventTriggeredCallbackTest extends TestCase
{
	protected function getOptions(string $eventName): array
	{
		$trigger = new TEventTriggeredCallback();
		$trigger->setID('Trigger');
		$trigger->setControlID('Other');
		if ($eventName !== '') {
			$trigger->setEventName($eventName);
		}
		return PradoUnit::invoke($trigger, 'getTriggerOptions');
	}

	public function testEventTriggerWithoutAnEventNameLeavesTheEventToTheClient()
	{
		$this->assertArrayNotHasKey('EventName', $this->getOptions(''));
	}

	public static function eventNameProvider(): array
	{
		return [
			'plain' => ['click', 'click'],
			'on prefix' => ['onclick', 'click'],
			'mixed case on prefix' => ['OnKeyUp', 'keyup'],
			'online event' => ['online', 'online'],
			'Online event' => ['Online', 'online'],
			'onOnline' => ['ononline', 'online'],
		];
	}

	/**
	 * @dataProvider eventNameProvider
	 */
	public function testEventTriggerStripsAnOnPrefixButNotOfOnline(string $name, string $expected)
	{
		$this->assertSame($expected, $this->getOptions($name)['EventName']);
	}
}
