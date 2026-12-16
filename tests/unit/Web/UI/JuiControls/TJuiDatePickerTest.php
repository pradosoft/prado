<?php

namespace Prado\Test\Unit\Web\UI\JuiControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\JuiControls\TJuiDatePicker;

/**
 * Regression tests of TJuiDatePicker.
 */
class TJuiDatePickerTest extends TestCase
{
	protected string $_timeZone;

	protected function setUp(): void
	{
		$this->_timeZone = date_default_timezone_get();
		date_default_timezone_set('UTC');
	}

	protected function tearDown(): void
	{
		date_default_timezone_set($this->_timeZone);
	}

	public function testValidationPropertyValueOfTheTimestampZero()
	{
		$picker = new TJuiDatePicker();
		$picker->setText('01-01-1970');

		$this->assertSame(0, $picker->getValidationPropertyValue());
	}

	public function testValidationPropertyValueOfAnUnparsableTextIsTheText()
	{
		$picker = new TJuiDatePicker();
		$picker->setText('not a date');
		$this->assertSame('not a date', $picker->getValidationPropertyValue());

		$picker->setText('');
		$this->assertSame('', $picker->getValidationPropertyValue());
	}

	public function testValidationPropertyValueOfADateIsItsTimestamp()
	{
		$picker = new TJuiDatePicker();
		$picker->setText('02-01-1970');

		$this->assertSame(86400, $picker->getValidationPropertyValue());
	}
}
