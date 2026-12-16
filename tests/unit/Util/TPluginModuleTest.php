<?php

namespace Prado\Test\Unit\Util;

use Prado\Prado;
use Prado\Util\TPluginModule;

class TPluginModuleTest extends \PHPUnit\Framework\TestCase
{
	private string $_dir;
	private int $_beginRequestCount;

	protected function setUp(): void
	{
		$this->_dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'TPluginModuleTest' . uniqid();
		mkdir($this->_dir);
		$this->_beginRequestCount = Prado::getApplication()->onBeginRequest->getCount();
	}

	protected function tearDown(): void
	{
		$app = Prado::getApplication();
		while ($app->onBeginRequest->getCount() > $this->_beginRequestCount) {
			$app->onBeginRequest->removeAt($app->onBeginRequest->getCount() - 1);
		}
		foreach (['Pages', 'pages'] as $sub) {
			if (is_dir($this->_dir . DIRECTORY_SEPARATOR . $sub)) {
				rmdir($this->_dir . DIRECTORY_SEPARATOR . $sub);
			}
		}
		rmdir($this->_dir);
	}

	public function testPluginPagesPathIsFalseWithoutPages()
	{
		$module = new TPluginModule();
		$module->setPluginPath($this->_dir);

		self::assertFalse($module->getPluginPagesPath());
	}

	public function testInitWithoutPagesAttachesNoPageHandler()
	{
		$module = new TPluginModule();
		$module->setPluginPath($this->_dir);
		$module->init(null);

		self::assertSame($this->_beginRequestCount, Prado::getApplication()->onBeginRequest->getCount());
	}

	public function testInitWithPagesAttachesThePageHandler()
	{
		mkdir($this->_dir . DIRECTORY_SEPARATOR . 'Pages');
		$module = new TPluginModule();
		$module->setPluginPath($this->_dir);
		$module->init(null);

		self::assertTrue(Prado::getApplication()->onBeginRequest->contains([$module, 'attachPageServiceBehavior']));
	}
}
