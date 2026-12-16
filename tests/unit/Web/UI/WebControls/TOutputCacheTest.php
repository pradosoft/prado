<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Prado;
use Prado\Test\Unit\Harness\Caching\TTestArrayCache;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TOutputCache;

class TOutputCacheTest extends TestCase
{
	private mixed $_savedCache;
	private TTestArrayCache $_cache;

	protected function setUp(): void
	{
		parent::setUp();
		$app = Prado::getApplication();
		$this->_savedCache = PradoUnit::getProp($app, '_cache');
		$this->_cache = new TTestArrayCache();
		PradoUnit::setProp($app, '_cache', $this->_cache);
	}

	protected function tearDown(): void
	{
		PradoUnit::setProp(Prado::getApplication(), '_cache', $this->_savedCache);
		parent::tearDown();
	}

	public function testAnEntryWithoutACacheTimeIsAHit()
	{
		$page = new TPage();
		$page->setPagePath('Home');
		$cache = new TOutputCache();
		$cache->setID('oc');
		$page->getControls()->add($cache);
		$this->_cache->values[$cache->getCacheKey()] = ['cached', null, []];
		$this->assertFalse($cache->getAllowChildControls());
		$this->assertTrue($cache->getContentCached());
		$this->assertSame(0, $cache->getCacheTime());
	}
}
