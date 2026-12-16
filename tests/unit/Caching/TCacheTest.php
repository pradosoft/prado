<?php

namespace Prado\Test\Unit\Caching;

use Prado\Caching\TCache;

/**
 * Keeps the cached items in an array.
 */
class TCacheTestArrayCache extends TCache
{
	public array $items = [];

	protected function getValue($key)
	{
		return $this->items[$key] ?? false;
	}

	protected function setValue($key, $value, $expire)
	{
		$this->items[$key] = $value;
		return true;
	}

	protected function addValue($key, $value, $expire)
	{
		if (isset($this->items[$key])) {
			return false;
		}
		$this->items[$key] = $value;
		return true;
	}

	protected function deleteValue($key)
	{
		unset($this->items[$key]);
		return true;
	}

	public function flush()
	{
		$this->items = [];
		return true;
	}
}

class TCacheTest extends \PHPUnit\Framework\TestCase
{
	public function testNanIsStoredAsAValue(): void
	{
		$cache = new TCacheTestArrayCache();
		$cache->setKeyPrefix('test');
		$this->assertTrue($cache->set('set', NAN));
		$this->assertNan($cache->get('set'));
		$this->assertTrue($cache->add('add', NAN));
		$this->assertNan($cache->get('add'));
	}
}
