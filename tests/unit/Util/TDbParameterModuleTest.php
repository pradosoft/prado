<?php

namespace Prado\Test\Unit\Util;

use Prado\Data\TDbConnection;
use Prado\Data\TDbDriver;
use Prado\Prado;
use Prado\Util\Behaviors\TMapLazyLoadBehavior;
use Prado\Util\Behaviors\TMapRouteBehavior;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Test\Unit\PradoUnit;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Util\TDbParameterModule;

function dbParamTestFunction($data, $encode)
{
	if($encode)
		return serialize($data);
	else
		return unserialize($data);
}

class TDbParameterModuleTest extends \PHPUnit\Framework\TestCase
{
	protected $obj;

	protected function setUp(): void
	{
		$this->obj = new TDbParameterModule();
	}

	protected function tearDown(): void
	{
		Prado::getApplication()->getParameters()->detachBehavior(TDbParameterModule::APP_PARAMETER_SET_BEHAVIOR);
		Prado::getApplication()->getParameters()->detachBehavior(TDbParameterModule::APP_PARAMETER_LAZY_BEHAVIOR);
		Prado::getApplication()->onBeginRequest->clear();
		$key = 'testparam';
		$key2 = 'testparam2';
		$key3 = 'testparam3';
		$key4 = 'testparam4';
		$this->obj->remove($key);
		$this->obj->remove($key2);
		$this->obj->remove($key3);
		$this->obj->remove($key4);
		
		$this->obj = null;
	}

	public function testInit()
	{
		$key = 'testparam';
		$value = 'test_value';
		$key2 = 'testparam2';
		$value2 = 'test_value2';
		$key3 = 'testparam3';
		$key4 = 'testparam4';
		
		$app = Prado::getApplication();
		$params = $app->getParameters();
		
		self::assertNull($params->asa(TDbParameterModule::APP_PARAMETER_LAZY_BEHAVIOR));
		
		$this->obj->init(null);
		
		self::assertNull($this->obj->get($key, false));
		self::assertInstanceOf(TMapLazyLoadBehavior::class, $params->asa(TDbParameterModule::APP_PARAMETER_LAZY_BEHAVIOR));
		self::assertEquals(1, Prado::getApplication()->onBeginRequest->count());
		
		try {
			$this->obj->setConnectionID('db');
			self::fail("setConnectionID failed to throw TInvalidOperationException when module is already initialized.");
		} catch(TInvalidOperationException $e) {}
		
		try {
			$this->obj->setKeyField('param_key');
			self::fail("setKeyField failed to throw TInvalidOperationException when module is already initialized.");
		} catch(TInvalidOperationException $e) {}
		
		try {
			$this->obj->setValueField('param_value');
			self::fail("setValueField failed to throw TInvalidOperationException when module is already initialized.");
		} catch(TInvalidOperationException $e) {}
		
		try {
			$this->obj->setTableName('prado_params');
			self::fail("setTableName failed to throw TInvalidOperationException when module is already initialized.");
		} catch(TInvalidOperationException $e) {}
		
		try {
			$this->obj->setAutoLoadField('initload');
			self::fail("setAutoLoadField failed to throw TInvalidOperationException when module is already initialized.");
		} catch(TInvalidOperationException $e) {}
		
		try {
			$this->obj->setAutoLoadValue('\'yes\'');
			self::fail("setAutoLoadValue failed to throw TInvalidOperationException when module is already initialized.");
		} catch(TInvalidOperationException $e) {}
		
		try {
			$this->obj->setAutoLoadValueFalse('\'no\'');
			self::fail("setAutoLoadValueFalse failed to throw TInvalidOperationException when module is already initialized.");
		} catch(TInvalidOperationException $e) {}
		
		try {
			$this->obj->setSerializer(TDbParameterModule::SERIALIZE_PHP);
			self::fail("setSerializer failed to throw TInvalidOperationException when module is already initialized.");
		} catch(TInvalidOperationException $e) {}
		
		$params[$key] = $value; 
		self::assertNull($this->obj->get($key, false));
		
		self::assertNull($params->asa(TDbParameterModule::APP_PARAMETER_SET_BEHAVIOR));
		$this->obj->attachParameterStorage(null, null);
		self::assertInstanceOf(TMapRouteBehavior::class, $params->asa(TDbParameterModule::APP_PARAMETER_SET_BEHAVIOR));
		
		$params[$key] = $value;
		//makes sure the behavior is working for setting the parameter when 
		self::assertEquals($value, $this->obj->get($key, false));
		
		Prado::getApplication()->getParameters()->detachBehavior(TDbParameterModule::APP_PARAMETER_SET_BEHAVIOR);
		Prado::getApplication()->getParameters()->detachBehavior(TDbParameterModule::APP_PARAMETER_LAZY_BEHAVIOR);
		unset($params[$key]);
		
		//******   setting parameters from database
		$this->obj = new TDbParameterModule();
		self::assertNull($params[$key]);
		$this->obj->init(null);
		self::assertEquals($value, $params[$key]);
		self::assertEquals($value, $this->obj->get($key, false));
		$this->obj->remove($key);
		self::assertFalse($this->obj->exists($key));
		$this->obj->set($key2, $value2, false);
		
		$arrayValue = ['propA' => 'data1', 'propB' => 'data2'];
		$objValue = new \stdClass;
		$objValue->propA = 'data1';
		$objValue->propB = 'data2';
		$this->obj->set($key3, $arrayValue);
		$this->obj->set($key4, $objValue);
		
		Prado::getApplication()->getParameters()->detachBehavior(TDbParameterModule::APP_PARAMETER_SET_BEHAVIOR);
		Prado::getApplication()->getParameters()->detachBehavior(TDbParameterModule::APP_PARAMETER_LAZY_BEHAVIOR);
		unset($params[$key]);
		unset($params[$key2]);
		unset($params[$key3]);
		unset($params[$key4]);
		
		//******  lazy loading from database
		$this->obj = new TDbParameterModule();
		$this->obj->init(null);
		
		//Check that the key was NOT loaded, it was removed before
		self::assertNull($params[$key]);
		self::assertNull($this->obj->get($key, false));
		
		//Check lazy load key2
		self::assertFalse(isset($params[$key2]));
		self::assertTrue($this->obj->exists($key2));
		self::assertEquals($value2, $params[$key2]);
		
		$this->obj->attachParameterStorage(null, null);
		
		$params[$key2] = null;
		self::assertFalse($this->obj->exists($key2));
		self::assertTrue(isset($params[$key2]));
		self::assertNull($params[$key2]);
		
		$params[$key2] = $value2;
		self::assertTrue($this->obj->exists($key2));
		self::assertEquals($value2, $params[$key2]);
		unset($params[$key2]);
		self::assertFalse($this->obj->exists($key2));
		self::assertFalse(isset($params[$key2]));
		self::assertNull($params[$key2]);
		
		self::assertEquals($arrayValue, $this->obj->remove($key3));
		self::assertEquals($objValue, $this->obj->remove($key4));
		
		Prado::getApplication()->getParameters()->detachBehavior(TDbParameterModule::APP_PARAMETER_SET_BEHAVIOR);
		Prado::getApplication()->getParameters()->detachBehavior(TDbParameterModule::APP_PARAMETER_LAZY_BEHAVIOR);
		unset($params[$key]);
		$this->obj->remove($key2);
		unset($params[$key2]);
	}

	public function testConstruct()
	{
		self::assertInstanceOf(TDbParameterModule::class, $this->obj);
	}
	
	public function testGet()
	{
		$app = Prado::getApplication();
		
		$key = 'testparam';
		$value = 'test_value';
		$app->getParameters()[$key] = $value;
		self::assertFalse($this->obj->exists($key));
		self::assertNull($this->obj->get($key, false));
		self::assertEquals($value, $this->obj->get($key, true));
		$this->obj->set($key, $value);
		self::assertEquals($value, $this->obj->get($key, false));
		self::assertEquals($value, $this->obj->remove($key));
		self::assertFalse($this->obj->exists($key));
	}

	public function testSet()
	{
		$key = 'testparam';
		$value = 'test_value';
		self::assertFalse($this->obj->exists($key));
		self::assertNull($this->obj->get($key, false));
		self::assertEquals($value, $this->obj->get($key, true));
		$this->obj->set($key, $value);
		self::assertEquals($value, $this->obj->get($key, false));
		$this->obj->remove($key);
		self::assertFalse($this->obj->exists($key));
	}
	
	public function testSetKeyZero()
	{
		$this->obj->set('0', 'zero', true, false);
		self::assertEquals('zero', $this->obj->get('0', false));
		$this->obj->remove('0');
		self::assertFalse($this->obj->exists('0'));

		foreach (['', null] as $blank) {
			try {
				$this->obj->set($blank, 'value', true, false);
				self::fail('A blank key was set.');
			} catch (TInvalidOperationException $e) {
				self::assertEquals('dbparametermodule_set_no_blank_key', $e->getErrorCode());
			}
		}
	}

	public function testExists()
	{
		$key = 'testparam';
		$value = 'test_value';
		self::assertFalse($this->obj->exists($key));
		$this->obj->set($key, $value);
		self::assertTrue($this->obj->exists($key));
		$this->obj->remove($key);
		self::assertFalse($this->obj->exists($key));
	}
	
	public function testRemove()
	{
		$key = 'testparam';
		$value = 'test_value';
		$this->obj->set($key, $value);
		self::assertTrue($this->obj->exists($key));
		
		self::assertEquals($value, $this->obj->remove($key));
		self::assertFalse($this->obj->exists($key));
	}
	
	public function testConnectionId()
	{
		// Default is blank string
		self::assertEquals('', $this->obj->getConnectionID());
		
		$this->obj->setConnectionID('database');
		self::assertEquals('database', $this->obj->getConnectionID());
		
		$this->obj->setConnectionID('db');
		self::assertEquals('db', $this->obj->getConnectionID());
		
		//change back so not to invalidate testing reset
		$this->obj->setConnectionID('');
	}

	public function testGetDbConnection()
	{
		self::assertInstanceOf(TDbConnection::class, $this->obj->getDbConnection());
	}

	public function testKeyField()
	{
		// It is initially set by default, but to what does not matter
		self::assertTrue(is_string($this->obj->getKeyField()));
		self::assertTrue(strlen($this->obj->getKeyField()) > 0);
		
		$this->obj->setKeyField('options_key');
		self::assertEquals('options_key', $this->obj->getKeyField());
		
		$this->obj->setKeyField('param_key');
		self::assertEquals('param_key', $this->obj->getKeyField());
	}

	public function testValueField()
	{
		// It is initially set by default, but to what does not matter
		self::assertTrue(is_string($this->obj->getValueField()));
		self::assertTrue(strlen($this->obj->getValueField()) > 0);
		
		$this->obj->setValueField('options_value');
		self::assertEquals('options_value', $this->obj->getValueField());
		
		$this->obj->setValueField('param_value');
		self::assertEquals('param_value', $this->obj->getValueField());
	}

	public function testTableName()
	{
		$tableName = $this->obj->getTableName();
		// It is initially set by default, but to what does not matter
		self::assertTrue(is_string($this->obj->getTableName()));
		self::assertTrue(strlen($this->obj->getTableName()) > 0);
		
		$this->obj->setTableName('wp_options');
		self::assertEquals('wp_options', $this->obj->getTableName());
		
		$this->obj->setTableName('prado_parameters');
		self::assertEquals('prado_parameters', $this->obj->getTableName());
		$this->obj->setTableName($tableName);
	}

	public function testAutoLoadField()
	{
		// It is initially set by default, but to what does not matter
		self::assertTrue(is_string($this->obj->getAutoLoadField()));
		self::assertTrue(strlen($this->obj->getAutoLoadField()) > 0);
		
		$this->obj->setAutoLoadField('initload');
		self::assertEquals('initload', $this->obj->getAutoLoadField());
		
		$this->obj->setAutoLoadField('autoload');
		self::assertEquals('autoload', $this->obj->getAutoLoadField());
	}

	public function testAutoLoadValue()
	{
		$this->obj->setAutoLoadValue('1');
		self::assertEquals('1', $this->obj->getAutoLoadValue());
		$this->obj->setAutoLoadValue('true');
		self::assertEquals('true', $this->obj->getAutoLoadValue());
		$this->obj->setAutoLoadValue("\'true\'");
		self::assertEquals("\'true\'", $this->obj->getAutoLoadValue());
		$this->obj->setAutoLoadValue("\'yes\'");
		self::assertEquals("\'yes\'", $this->obj->getAutoLoadValue());
	}

	public function testIdentifierPropertiesRejectSql()
	{
		$tableName = $this->obj->getTableName();
		$autoLoadField = $this->obj->getAutoLoadField();
		foreach (['setKeyField', 'setValueField', 'setTableName', 'setAutoLoadField'] as $setter) {
			try {
				$this->obj->$setter('name; DROP TABLE parameters');
				self::fail("$setter accepted an SQL fragment.");
			} catch (TInvalidDataValueException $e) {
			}
		}
		$this->obj->setTableName('main.parameters');
		self::assertEquals('main.parameters', $this->obj->getTableName());
		$this->obj->setTableName('`my params`');
		self::assertEquals('`my params`', $this->obj->getTableName());
		$this->obj->setAutoLoadField('');
		self::assertEquals('', $this->obj->getAutoLoadField());
		$this->obj->setTableName($tableName);
		$this->obj->setAutoLoadField($autoLoadField);
	}

	public function testAutoLoadBindValueUnquotesSqlLiteral()
	{
		$this->obj->setAutoLoadValue("'yes'");
		$this->obj->setAutoLoadValueFalse("'it''s'");
		self::assertSame('yes', PradoUnit::invoke($this->obj, 'getAutoLoadBindValue', true));
		self::assertSame("it's", PradoUnit::invoke($this->obj, 'getAutoLoadBindValue', false));
		$this->obj->setAutoLoadValue('1');
		self::assertSame('1', PradoUnit::invoke($this->obj, 'getAutoLoadBindValue', true));
	}

	public function testAutoLoadValueIsBound()
	{
		$params = \Prado::getApplication()->getParameters();
		$this->obj->init(null);
		$this->obj->set('bindtest_on', 'on', true, false);
		$this->obj->set('bindtest_off', 'off', false, false);
		try {
			foreach (["0 OR 1=1" => false, "'1'" => true] as $autoLoadValue => $loaded) {
				$params->detachBehavior(TDbParameterModule::APP_PARAMETER_LAZY_BEHAVIOR);
				unset($params['bindtest_on'], $params['bindtest_off']);
				$module = new TDbParameterModule();
				$module->setAutoLoadValue($autoLoadValue);
				$module->init(null);
				self::assertSame($loaded, isset($params['bindtest_on']), $autoLoadValue);
				self::assertFalse(isset($params['bindtest_off']), $autoLoadValue);
			}
		} finally {
			unset($params['bindtest_on'], $params['bindtest_off']);
			$this->obj->remove('bindtest_on');
			$this->obj->remove('bindtest_off');
		}
	}

	public function testAutoLoadValueFalse()
	{
		$this->obj->setAutoLoadValueFalse('0');
		self::assertEquals('0', $this->obj->getAutoLoadValueFalse());
		$this->obj->setAutoLoadValueFalse('false');
		self::assertEquals('false', $this->obj->getAutoLoadValueFalse());
		$this->obj->setAutoLoadValueFalse("\'false\'");
		self::assertEquals("\'false\'", $this->obj->getAutoLoadValueFalse());
		$this->obj->setAutoLoadValueFalse("\'no\'");
		self::assertEquals("\'no\'", $this->obj->getAutoLoadValueFalse());
	}

	public function testAutoCreateParamTable()
	{
		self::assertTrue($this->obj->getAutoCreateParamTable());
		$this->obj->setAutoCreateParamTable(false);
		self::assertFalse($this->obj->getAutoCreateParamTable());
		$this->obj->setAutoCreateParamTable(true);
		self::assertTrue($this->obj->getAutoCreateParamTable());
		$this->obj->setAutoCreateParamTable('false');
		self::assertFalse($this->obj->getAutoCreateParamTable());
		$this->obj->setAutoCreateParamTable('true');
		self::assertTrue($this->obj->getAutoCreateParamTable());
	}
	
	public function testSerializer()
	{
		$key = 'testparam';
		$value = ['propA' => 'data1', 'propB' => 'data2'];
		$value2 = new \stdClass;
		$value2->propA = 'data1';
		$value2->propB = 'data2';
		
		self::assertEquals(TDbParameterModule::SERIALIZE_PHP, $this->obj->getSerializer());
		$this->obj->setSerializer(TDbParameterModule::SERIALIZE_JSON);
		self::assertEquals(TDbParameterModule::SERIALIZE_JSON, $this->obj->getSerializer());
		self::assertFalse($this->obj->exists($key));
		$this->obj->set($key, $value);
		self::assertTrue($this->obj->exists($key));
		self::assertEquals($value, $this->obj->get($key, false));
		$this->obj->set($key, $value2);
		self::assertEquals($value, $this->obj->get($key, false));
		
		$this->obj->setSerializer(TDbParameterModule::SERIALIZE_PHP);
		self::assertEquals(TDbParameterModule::SERIALIZE_PHP, $this->obj->getSerializer());
		$this->obj->set($key, $value);
		self::assertTrue($this->obj->exists($key));
		self::assertEquals($value, $this->obj->get($key, false));
		$this->obj->set($key, $value2);
		self::assertEquals($value2, $this->obj->get($key, false));
		
		$this->obj->setSerializer(__NAMESPACE__ . '\\dbParamTestFunction');
		self::assertEquals(__NAMESPACE__ . '\\dbParamTestFunction', $this->obj->getSerializer());
		
		$this->obj->set($key, $value);
		self::assertTrue($this->obj->exists($key));
		self::assertEquals($value, $this->obj->get($key, false));
		$this->obj->set($key, $value2);
		self::assertEquals($value2, $this->obj->get($key, false));
	
		$this->obj->remove($key);
		try {
			$this->obj->setSerializer('dbParamTestFunction_nonexistant');
			self::fail("TDbParameterModule::setSerializer should raise TInvalidDataTypeException when givin a non-existant function to Serializer\n");
		} catch(TInvalidDataTypeException $e) {
		}
	}
	

	public function testCaptureParameterChanges()
	{
		$this->obj->setCaptureParameterChanges(false);
		self::assertFalse($this->obj->getCaptureParameterChanges());
		$this->obj->setCaptureParameterChanges(true);
		self::assertTrue($this->obj->getCaptureParameterChanges());
		$this->obj->setCaptureParameterChanges('false');
		self::assertFalse($this->obj->getCaptureParameterChanges());
		$this->obj->setCaptureParameterChanges('true');
		self::assertTrue($this->obj->getCaptureParameterChanges());
	}

	// === Driver tables ===

	/** @var array<int, array{0: TDbConnection, 1: string}> tables to drop after the test. */
	private array $_driverTables = [];

	/** @var TDbParameterModule[] modules kept alive so their connections stay open. */
	private array $_driverModules = [];

	public static function driverProvider(): array
	{
		return [
			'sqlite' => [TDbDriver::DRIVER_SQLITE],
			'pgsql' => [TDbDriver::DRIVER_PGSQL],
		];
	}

	private function driverConnection(string $driver): TDbConnection
	{
		$conn = match ($driver) {
			TDbDriver::DRIVER_SQLITE => new TDbConnection('sqlite::memory:'),
			TDbDriver::DRIVER_PGSQL => PradoUnit::setupPgsqlConnection('prado_unitest'),
		};
		if (is_array($conn)) {
			PradoUnit::failFirstThenSkip($this, $conn[0], null, $conn[1]);
		} elseif ($conn instanceof \Exception) {
			throw $conn;
		}
		$conn->setActive(true);
		return $conn;
	}

	private function driverModule(TDbConnection $conn, string $table, string $autoLoadField = 'autoload'): TDbParameterModule
	{
		$conn->createCommand('DROP TABLE IF EXISTS ' . $table)->execute();
		$this->_driverTables[] = [$conn, $table];
		$module = $this->_driverModules[] = new TDbParameterModule();
		PradoUnit::setProp($module, '_conn', $conn);
		$module->setTableName($table);
		$module->setAutoLoadField($autoLoadField);
		return $module;
	}

	private function dropDriverTables(): void
	{
		foreach ($this->_driverTables as [$conn, $table]) {
			$conn->setActive(true);
			$conn->createCommand('DROP TABLE IF EXISTS ' . $table)->execute();
		}
		$this->_driverTables = [];
		$this->_driverModules = [];
	}

	/**
	 * @dataProvider driverProvider
	 */
	public function testCreateDbTable_twoTablesInOneDatabase(string $driver)
	{
		$conn = $this->driverConnection($driver);
		try {
			$first = $this->driverModule($conn, 'dbparam_test_first');
			$second = $this->driverModule($conn, 'dbparam_test_second');

			$first->set('pkey', ['a' => 1], true, false);
			$second->set('pkey', 'second', false, false);
			self::assertSame(['a' => 1], $first->get('pkey', false, false));
			self::assertSame('second', $second->get('pkey', false, false));
			self::assertTrue($second->exists('pkey'));

			$first->set('pkey', 'replaced', true, false);
			self::assertSame('replaced', $first->get('pkey', false, false));
			self::assertSame('replaced', $first->remove('pkey'));
			self::assertFalse($first->exists('pkey'));
		} finally {
			$this->dropDriverTables();
		}
	}

	/**
	 * @dataProvider driverProvider
	 */
	public function testCreateDbTable_keyIsUnique(string $driver)
	{
		$conn = $this->driverConnection($driver);
		try {
			$module = $this->driverModule($conn, 'dbparam_test_unique', '');
			$module->set('pkey', 'value', true, false);
			$this->expectException(\Prado\Exceptions\TDbException::class);
			$conn->createCommand("INSERT INTO dbparam_test_unique (param_key, param_value) VALUES ('pkey', 'other')")->execute();
		} finally {
			$this->dropDriverTables();
		}
	}

	/**
	 * @dataProvider driverProvider
	 */
	public function testInit_loadsAutoLoadParameters(string $driver)
	{
		$conn = $this->driverConnection($driver);
		$app = Prado::getApplication();
		$params = $app->getParameters();
		try {
			$module = $this->driverModule($conn, 'dbparam_test_autoload');
			$module->set('dbpAuto', 'auto', true, false);
			$module->set('dbpLazy', 'lazy', false, false);
			$module->setCaptureParameterChanges(false);
			$module->init(null);

			self::assertSame('auto', $params->itemAt('dbpAuto'));
			self::assertFalse($params->contains('dbpLazy'));
		} finally {
			if (isset($module) && $app->onAuthenticationComplete->contains([$module, 'registerShellAction'])) {
				$app->onAuthenticationComplete->remove([$module, 'registerShellAction']);
			}
			$params->detachBehavior(TDbParameterModule::APP_PARAMETER_LAZY_BEHAVIOR);
			$params->remove('dbpAuto');
			$params->remove('dbpLazy');
			$this->dropDriverTables();
		}
	}
}
