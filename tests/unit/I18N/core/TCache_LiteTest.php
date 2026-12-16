<?php

namespace Prado\Test\Unit\I18N\core;

use PHPUnit\Framework\TestCase;
use Prado\I18N\core\TCache_Lite;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;
use Prado\Test\Unit\PradoUnit;

class TCache_LiteTest extends TestCase
{
	use TTempDirectoryTrait;

	protected function tearDown(): void
	{
		$this->removeTempDirectories();
	}

	/**
	 * @param array $options the TCache_Lite options, cacheDir excluded.
	 * @return TCache_Lite a cache in a new temp directory.
	 */
	private function createCache(array $options = []): TCache_Lite
	{
		return new TCache_Lite(['cacheDir' => $this->makeTempDirectory('prado_cachelite_') . '/'] + $options);
	}

	public function testSaveAndGetAnEmptyString()
	{
		foreach ([true, false] as $readControl) {
			$cache = $this->createCache(['readControl' => $readControl]);
			$this->assertTrue($cache->save('', 'id'));
			$this->assertSame('', $cache->get('id', 'default', true));
		}
	}

	public function testGetOfAFileShorterThanTheHashIsFalse()
	{
		$cache = $this->createCache();
		$cache->save('data', 'id');
		file_put_contents($cache->getCacheFile(), 'short');
		$this->assertFalse($cache->get('id', 'default', true));
		$this->assertTrue($cache->save('again', 'id'));
		$this->assertSame('again', $cache->get('id'));
	}

	public function testCleanOfAMissingDirectoryThrows()
	{
		$cache = new TCache_Lite(['cacheDir' => $this->makeTempDirectory('prado_cachelite_') . '/missing/']);
		$this->expectException(\Exception::class);
		$this->expectExceptionMessage('TCache_Lite: Unable to open cache directory');
		$cache->clean();
	}

	public function testCleanRemovesAFileNamedLikeZero()
	{
		$dir = $this->makeTempDirectory('prado_cachelite_') . '/';
		$cache = new TCache_Lite(['cacheDir' => $dir, 'fileNameProtection' => false]);
		touch($dir . '0');
		$cache->save('data', 'id', 'g');
		$this->assertTrue($cache->clean('g'));
		$this->assertFileDoesNotExist($dir . 'cache_g_id');
		$this->assertFileExists($dir . '0');
	}

	public function testCleanRemovesAMemoryKeyAtTheStart()
	{
		$cache = new TCache_Lite(['cacheDir' => '', 'fileNameProtection' => false, 'memoryCaching' => true, 'onlyMemoryCaching' => true]);
		$cache->save('data', 'id', 'g');
		$this->assertSame(['cache_g_id' => 'data'], PradoUnit::getProp($cache, '_memoryCachingArray'));
		$this->assertTrue($cache->clean('g'));
		$this->assertSame([], PradoUnit::getProp($cache, '_memoryCachingArray'));
	}

	public function testMemoryCachingOverwriteKeepsTheCount()
	{
		$cache = $this->createCache(['memoryCaching' => true, 'onlyMemoryCaching' => true, 'memoryCachingLimit' => 2]);
		$cache->save('a1', 'a');
		$cache->save('a2', 'a');
		$cache->save('b', 'b');
		$this->assertSame('a2', $cache->get('a'));
		$this->assertSame('b', $cache->get('b'));
		$this->assertSame(2, PradoUnit::getProp($cache, '_memoryCachingCounter'));
	}
}
