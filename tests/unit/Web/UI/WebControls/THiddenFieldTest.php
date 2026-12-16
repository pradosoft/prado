<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\WebControls\THiddenField;

class THiddenFieldTest extends TestCase
{
	public function testLoadPostDataReadsAScalarValue()
	{
		$field = new THiddenField();
		$this->assertTrue($field->loadPostData('hf', ['hf' => 'a']));
		$this->assertSame('a', $field->getValue());
		$this->assertFalse($field->loadPostData('hf', ['hf' => 'a']));
	}

	public function testLoadPostDataIgnoresAnArrayOrMissingValue()
	{
		$field = new THiddenField();
		$field->setValue('kept');
		$this->assertFalse($field->loadPostData('hf', ['hf' => ['x']]));
		$this->assertFalse($field->loadPostData('hf', []));
		$this->assertSame('kept', $field->getValue());
	}
}
