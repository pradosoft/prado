<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Collections\TMap;
use Prado\Web\UI\ActiveControls\TMapCollectionDiff;

/**
 * Regression tests of TMapCollectionDiff.
 */
class TMapCollectionDiffTest extends TestCase
{
	private function diff(?array $new, ?array $old): mixed
	{
		$none = new \stdClass();
		$diff = new TMapCollectionDiff($new === null ? null : new TMap($new), $old === null ? null : new TMap($old), $none);
		$result = $diff->getDifference();
		return $result === $none ? 'none' : $result;
	}

	public function testMapDiffReportsARemovedKeyAsNull()
	{
		$this->assertSame(['b' => null], $this->diff(['a' => '1'], ['a' => '1', 'b' => '2']));
		$this->assertSame(['a' => '3', 'b' => null], $this->diff(['a' => '3'], ['a' => '1', 'b' => '2']));
	}

	public function testMapDiffOfANullMapRemovesEveryOldKey()
	{
		$this->assertSame(['a' => null, 'b' => null], $this->diff(null, ['a' => '1', 'b' => '2']));
	}

	public function testMapDiffReportsNewAndChangedItems()
	{
		$this->assertSame(['b' => '2'], $this->diff(['a' => '1', 'b' => '2'], ['a' => '1']));
		$this->assertSame(['a' => '2'], $this->diff(['a' => '2'], ['a' => '1']));
		$this->assertSame(['a' => '1'], $this->diff(['a' => '1'], null));
		$this->assertSame('none', $this->diff(['a' => '1'], ['a' => '1']));
		$this->assertSame('none', $this->diff(null, null));
	}

	public function testMapDiffComparesArrayItemsByTheirElements()
	{
		$this->assertSame('none', $this->diff(['range' => [1, 2]], ['range' => [1, 2]]));
		$this->assertSame(['range' => [1, 3]], $this->diff(['range' => [1, 3]], ['range' => [1, 2]]));
		$this->assertSame(['range' => [1]], $this->diff(['range' => [1]], ['range' => '1']));
	}
}
