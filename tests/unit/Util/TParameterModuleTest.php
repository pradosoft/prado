<?php

namespace Prado\Test\Unit\Util;

use Prado\Prado;
use Prado\TComponent;
use Prado\Util\TParameterModule;

class TParameterModuleTestComponent extends TComponent
{
	private $_color = '';
	public $initConfig;

	public function getColor()
	{
		return $this->_color;
	}

	public function setColor($value)
	{
		$this->_color = $value;
	}

	public function dyInit($config, $chain = null)
	{
		$this->initConfig = $config;
	}
}

class TParameterModuleTest extends \PHPUnit\Framework\TestCase
{
	private const IDS = ['pmScalar', 'pmArray', 'pmComponent', 'pmNode'];

	protected function tearDown(): void
	{
		$params = Prado::getApplication()->getParameters();
		foreach (self::IDS as $id) {
			$params->remove($id);
		}
	}

	public function testInitArrayConfig()
	{
		$module = new TParameterModule();
		$module->init([
			'pmScalar' => 'scalar',
			'pmArray' => ['value' => ['a' => 1]],
			'pmNode' => ['a' => 1],
			'pmComponent' => ['class' => TParameterModuleTestComponent::class, 'properties' => ['Color' => 'red']],
		]);
		$params = Prado::getApplication()->getParameters();

		self::assertSame('scalar', $params['pmScalar']);
		self::assertSame(['a' => 1], $params['pmArray']);
		self::assertFalse($params->contains('pmNode'), 'An array without "class" or "value" is skipped, as in the application configuration.');
		self::assertInstanceOf(TParameterModuleTestComponent::class, $params['pmComponent']);
		self::assertSame('red', $params['pmComponent']->getColor());
		self::assertSame(['class' => TParameterModuleTestComponent::class, 'properties' => ['Color' => 'red']], $params['pmComponent']->initConfig);
		self::assertTrue($module->getIsInitialized());
	}
}
