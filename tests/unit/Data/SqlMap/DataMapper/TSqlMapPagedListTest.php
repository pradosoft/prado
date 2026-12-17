<?php

namespace Prado\Test\Unit\Data\SqlMap\DataMapper;

use Prado\Data\SqlMap\DataMapper\TSqlMapPagedList;
use Prado\Test\Unit\PradoUnit;

class TSqlMapPagedListTest extends \PHPUnit\Framework\TestCase
{
	private function pagedList(?array $prev, ?array $next): TSqlMapPagedList
	{
		$list = (new \ReflectionClass(TSqlMapPagedList::class))->newInstanceWithoutConstructor();
		PradoUnit::setProp($list, '_prevPageList', $prev);
		PradoUnit::setProp($list, '_nextPageList', $next);
		return $list;
	}

	public function testIsLastPageWithANextPage()
	{
		$list = $this->pagedList(null, [['id' => 3]]);
		$this->assertFalse($list->getIsLastPage());
		$this->assertTrue($list->getIsNextPageAvailable());
	}

	public function testIsLastPageWithAnEmptyOrNoNextPage()
	{
		$this->assertTrue($this->pagedList(null, [])->getIsLastPage());
		$this->assertTrue($this->pagedList(null, null)->getIsLastPage());
	}
}
