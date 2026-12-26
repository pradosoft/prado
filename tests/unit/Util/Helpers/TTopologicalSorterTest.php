<?php

/**
 * TTopologicalSorterTest class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Util\Helpers;

use Prado\Util\Helpers\TTopologicalSorter;

/**
 * Unit tests for {@see TTopologicalSorter}.
 *
 * @package System
 */
class TTopologicalSorterTest extends \PHPUnit\Framework\TestCase
{
	// -----------------------------------------------------------------------
	// sort
	// -----------------------------------------------------------------------

	public function testSort_empty_returnsEmpty(): void
	{
		$this->assertSame([], TTopologicalSorter::sort([]));
	}

	public function testSort_noDeps_preservesInsertionOrder(): void
	{
		$this->assertSame(['a', 'b', 'c'], TTopologicalSorter::sort(['a' => [], 'b' => [], 'c' => []]));
	}

	public function testSort_dependencyComesFirst(): void
	{
		// 'a' depends on 'b' → 'b' before 'a'.
		$this->assertSame(['b', 'a'], TTopologicalSorter::sort(['a' => ['b'], 'b' => []]));
	}

	public function testSort_chain(): void
	{
		// c → b → a (each depends on the next).
		$order = TTopologicalSorter::sort(['c' => ['b'], 'b' => ['a'], 'a' => []]);
		$this->assertSame(['a', 'b', 'c'], $order);
	}

	public function testSort_diamond_dependenciesBeforeDependents(): void
	{
		// d depends on b and c; b and c depend on a.
		$order = TTopologicalSorter::sort(['d' => ['b', 'c'], 'b' => ['a'], 'c' => ['a'], 'a' => []]);
		$this->assertSame('a', $order[0]);
		$this->assertSame('d', $order[3]);
		$this->assertLessThan(array_search('d', $order, true), array_search('b', $order, true));
		$this->assertLessThan(array_search('d', $order, true), array_search('c', $order, true));
	}

	public function testSort_unknownDependencyIsIgnored(): void
	{
		// 'a' depends on 'external' which is not a node — treated as satisfied.
		$this->assertSame(['a'], TTopologicalSorter::sort(['a' => ['external']]));
	}

	public function testSort_cycle_returnsNull(): void
	{
		$this->assertNull(TTopologicalSorter::sort(['a' => ['b'], 'b' => ['a']]));
	}

	public function testSort_selfDependency_returnsNull(): void
	{
		$this->assertNull(TTopologicalSorter::sort(['a' => ['a']]));
	}

	// -----------------------------------------------------------------------
	// findCycle
	// -----------------------------------------------------------------------

	public function testFindCycle_acyclic_returnsEmpty(): void
	{
		$this->assertSame([], TTopologicalSorter::findCycle(['a' => ['b'], 'b' => []]));
	}

	public function testFindCycle_directCycle_returnsClosedLoop(): void
	{
		$loop = TTopologicalSorter::findCycle(['a' => ['b'], 'b' => ['a']]);
		// Closed loop: first id repeated at the end.
		$this->assertSame($loop[0], $loop[count($loop) - 1]);
		$this->assertContains('a', $loop);
		$this->assertContains('b', $loop);
	}

	public function testFindCycle_selfDependency_returnsTwoElementLoop(): void
	{
		$this->assertSame(['a', 'a'], TTopologicalSorter::findCycle(['a' => ['a']]));
	}
}
