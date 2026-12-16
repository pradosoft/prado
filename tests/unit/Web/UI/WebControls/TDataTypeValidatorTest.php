<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use Prado\Web\UI\WebControls\TDataTypeValidator;
use Prado\Web\UI\WebControls\TValidationDataType;

class TDataTypeValidatorTest extends \PHPUnit\Framework\TestCase
{
	private function check(TDataTypeValidator $validator, string $value): bool
	{
		$method = new \ReflectionMethod($validator, 'evaluateDataTypeCheck');
		$method->setAccessible(true);
		return (bool) $method->invoke($validator, $value);
	}

	/**
	 * A Date without a DateFormat is checked with strtotime(), which returns a negative
	 * timestamp for a date before 1970 and false for text that is not a date.
	 */
	public function testDateWithoutAFormatAcceptsADateBefore1970()
	{
		$validator = new TDataTypeValidator();
		$validator->setDataType(TValidationDataType::Date);

		$this->assertTrue($this->check($validator, '1950-06-15'), 'A birth date before 1970 is a date.');
		$this->assertTrue($this->check($validator, '1970-01-01 00:00:00 UTC'), 'The epoch is a date.');
		$this->assertTrue($this->check($validator, '2024-02-29'));
		$this->assertFalse($this->check($validator, 'not a date'));
	}
}
