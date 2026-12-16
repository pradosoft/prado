<?php

namespace Prado\Test\Unit\Util\Traits;

use Prado\Util\Traits\TConstantReflectionTrait;

/**
 * Consumer with constants that share prefixes, suffixes, and values.
 */
class TConstantReflectionTraitConsumer
{
	use TConstantReflectionTrait;

	public const RedApple = 'red';
	public const GreenApple = 'green';
	public const RedCherry = 'cherry';
	public const Banana = 'Yellow';
	public const Item0 = 'zero';
}

/**
 * Unit tests for {@see \Prado\Util\Traits\TConstantReflectionTrait}.
 */
class TConstantReflectionTraitTest extends \PHPUnit\Framework\TestCase
{
	public function testAffixZeroFilters()
	{
		$this->assertFalse(TConstantReflectionTraitConsumer::hasConstant('RedApple', '0'));
		$this->assertFalse(TConstantReflectionTraitConsumer::hasConstant('RedApple', '*0'));
		$this->assertTrue(TConstantReflectionTraitConsumer::hasConstant('Item0', '*0'));
		$this->assertFalse(TConstantReflectionTraitConsumer::hasConstantValue('red', '*0'));
		$this->assertTrue(TConstantReflectionTraitConsumer::hasConstantValue('zero', '*0'));
		$this->assertNull(TConstantReflectionTraitConsumer::valueOfConstant('RedApple', '*0'));
		$this->assertSame('zero', TConstantReflectionTraitConsumer::valueOfConstant('Item0', '*0'));
		$this->assertNull(TConstantReflectionTraitConsumer::constantOfValue('red', '*0'));
		$this->assertSame('Item0', TConstantReflectionTraitConsumer::constantOfValue('zero', '*0'));
	}
}
