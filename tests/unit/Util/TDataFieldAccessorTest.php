<?php

namespace Prado\Test\Unit\Util;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\Util\TDataFieldAccessor;

class TDataFieldAccessorTestObject
{
	private $_secret = 'secret';
}

class TDataFieldAccessorTest extends \PHPUnit\Framework\TestCase
{
	public function testPrivatePropertyIsAnInvalidDataField()
	{
		try {
			TDataFieldAccessor::getDataFieldValue(new TDataFieldAccessorTestObject(), '_secret');
			self::fail('A private property is not a data field.');
		} catch (TInvalidDataValueException $e) {
			self::assertSame('datafieldaccessor_datafield_invalid', $e->getErrorCode());
		}
	}

	public function testObjectUsedAsAnArrayIsAnInvalidDataField()
	{
		try {
			TDataFieldAccessor::getDataFieldValue(['a' => new \stdClass()], 'a.b');
			self::fail('An object is not an array.');
		} catch (TInvalidDataValueException $e) {
			self::assertSame('datafieldaccessor_datafield_invalid', $e->getErrorCode());
		}
	}
}
