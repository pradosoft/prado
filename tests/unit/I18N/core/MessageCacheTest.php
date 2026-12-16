<?php

namespace Prado\Test\Unit\I18N\core;

use PHPUnit\Framework\TestCase;
use Prado\I18N\core\MessageCache;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;
use Prado\Test\Unit\PradoUnit;

class MessageCacheTest extends TestCase
{
	use TTempDirectoryTrait;

	protected function tearDown(): void
	{
		$this->removeTempDirectories();
	}

	/**
	 * @return string the cache file of a catalogue and culture.
	 */
	private function cacheFile(MessageCache $cache, string $catalogue, string $culture): string
	{
		$lite = PradoUnit::getProp($cache, 'cache');
		$lite->_setFileName($catalogue . ':' . $culture, $catalogue . ':' . MessageCache::class);
		return $lite->getCacheFile();
	}

	public function testSetLifeTimeAppliesToTheCache()
	{
		$cache = new MessageCache($this->makeTempDirectory('prado_msgcache_'));
		$cache->save(['a' => ['A', '1', '']], 'messages', 'fr');
		$file = $this->cacheFile($cache, 'messages', 'fr');
		touch($file, time() - 100);
		clearstatcache();
		$this->assertSame(['a' => ['A', '1', '']], $cache->get('messages', 'fr', filemtime($file)));
		$cache->setLifeTime(10);
		$this->assertFalse($cache->get('messages', 'fr', filemtime($file)));
	}
}
