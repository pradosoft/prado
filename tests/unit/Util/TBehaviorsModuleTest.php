<?php

namespace Prado\Test\Unit\Util;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Prado;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\Services\TPageService;
use Prado\TApplicationMode;
use Prado\Util\TBehaviorsModule;
use Prado\Util\TBehavior;
use Prado\Web\UI\TPage;
use Prado\Util\TClassBehavior;
use Prado\Xml\TXmlDocument;

class TestModuleBehavior1 extends TBehavior
{
	private $_propertyA = 'default';
	private $_initConfig = 'init_not_called/no_init_data';

	public function init($config)
	{
		$this->_initConfig = $config;
	}
	public function getBehaviorInitConfig()
	{
		return $this->_initConfig;
	}

	public function getPropertyA()
	{
		return $this->_propertyA;
	}
	public function setPropertyA($value)
	{
		$this->_propertyA = $value;
	}
}
class TestModuleClassBehavior1 extends TClassBehavior
{
	private $_propertyA = 'default';
	public function getPropertyA()
	{
		return $this->_propertyA;
	}
	public function setPropertyA($value)
	{
		$this->_propertyA = $value;
	}
}
class TestModuleBehavior2 extends TestModuleBehavior1
{
}
class TestModuleBehavior3 extends TestModuleBehavior2
{
}
class TestModuleBehavior4 extends TestModuleBehavior3
{
}
class TestModuleBehavior5 extends TestModuleBehavior4
{
}

class TestModuleBMService extends \Prado\TService
{
	public function run()
	{
	}
}

class TBehaviorsModuleTest extends \PHPUnit\Framework\TestCase
{
	protected $tearDownScripts = [];

	protected $obj;

	private array $_appSnapshot;

	protected function setUp(): void
	{
		$this->obj = new TBehaviorsModule();
		$this->_appSnapshot = PradoUnit::snapshot(Prado::getApplication(), ['_service', '_behaviorCollections']);
	}

	protected function tearDown(): void
	{
		//Closure may do something with the component.
		foreach ($this->tearDownScripts as $closure) {
			$closure();
		}
		$this->tearDownScripts = [];
		Prado::getApplication()->onBeginRequest->clear();
		Prado::getApplication()->onInitComplete->clear();
		PradoUnit::restore(Prado::getApplication(), $this->_appSnapshot);
	}

	private function assertInitErrorCode(string $code, array $behaviors): void
	{
		try {
			$this->obj->init(['behaviors' => $behaviors]);
			self::fail("init() did not throw '$code'.");
		} catch (TConfigurationException $e) {
			self::assertSame($code, $e->getErrorCode());
		}
	}

	public function testConstruct()
	{
		$this->assertInstanceOf(TBehaviorsModule::class, $this->obj);
	}

	public function testInit()
	{
		try {
			$this->obj->init(null);
		} catch (\Exception $e) {
			$this->fail($e::class .' should not have been raised on init(null)');
		}
		$behaviors = '<module id="bmod">
		<behavior name="testBehavior5" class="Prado\Test\Unit\Util\TestModuleBehavior5" attachto="Application@testBehavior1" Priority="19" PropertyA="value5"/>
		<behavior name="testBehavior6" class="Prado\Test\Unit\Util\TestModuleBehavior5" attachto="module:logger@testClassBehavior3" Priority="19" PropertyA="value6"/>
		<behavior name="testBehavior1" class="Prado\Test\Unit\Util\TestModuleBehavior1" attachto="Application" Priority="1" PropertyA="value1"/>
		<behavior name="testBehavior2" class="Prado\Test\Unit\Util\TestModuleBehavior2" attachto="Page" Priority="2" PropertyA="value2"/>
		<behavior name="testClassBehavior3" class="Prado\Test\Unit\Util\TestModuleClassBehavior1" attachtoclass="Prado\Test\Unit\Util\TestModuleBM2" Priority="3" PropertyA="value3"/>
		<behavior name="testBehavior4" class="Prado\Test\Unit\Util\TestModuleBehavior4" attachto="module:modB" Priority="4" PropertyA="value4"/>
			</module>';
		$xmldoc = new TXmlDocument('1.0', 'utf-8');
		$xmldoc->loadFromString($behaviors);
		
		$app = \Prado::getApplication();
		$log = new TestModuleBM2();
		$log->init(null);
		$app->setModule('logger', $log);
		$modB = new TestModuleBM();
		$modB->init(null);
		$app->setModule('modB', $modB);

		{ // XML
			$this->assertNull($app->asa('testBehavior1'));
			$this->assertNull($log->asa('testClassBehavior3'));
			$this->assertNull($modB->asa('testBehavior4'));
			$this->assertEquals(0, count($app->onBeginRequest));

			$this->obj->init($xmldoc);

			//Check was App behavior installed
			$this->assertInstanceOf(TestModuleBehavior1::class, $b1 = $app->asa('testBehavior1'));
			$this->assertEquals('value1', $app->asa('testBehavior1')->propertyA);
			$this->assertInstanceOf('\Prado\Xml\TXmlElement', $b1->getBehaviorInitConfig());
			$this->assertEquals('behavior', $b1->getBehaviorInitConfig()->getTagName());
			
			$this->assertInstanceOf(TestModuleBehavior5::class, $b5 = $b1->asa('testBehavior5'));
			$this->assertEquals('value5', $b1->asa('testBehavior5')->propertyA);


			// Page behavior accumulates in the #page collection; applying the
			// collection to a page attaches it (TPageService does this per page).
			$pageProbe = new TPage();
			$app->applyBehaviorCollection('page', $pageProbe);
			$this->assertInstanceOf(TestModuleBehavior2::class, $pageProbe->asa('testBehavior2'));
			$this->assertEquals('value2', $pageProbe->asa('testBehavior2')->propertyA);

			//This behavior is added via class behaviors for already instanced objects.
			$this->assertInstanceOf(TestModuleClassBehavior1::class, $b3 = $log->asa('testClassBehavior3'));
			$this->assertEquals('value3', $log->asa('testClassBehavior3')->propertyA);
			$this->assertEquals('value6', $b3->asa('testBehavior6')->propertyA);
			
			$this->assertInstanceOf(TestModuleBehavior4::class, $modB->asa('testBehavior4'));
			$this->assertEquals('value4', $modB->asa('testBehavior4')->propertyA);
			$app->detachBehavior('testBehavior1');
			$log->detachClassBehavior('testClassBehavior3');
			$modB->detachBehavior('testBehavior4');
			$this->assertNull($app->asa('testBehavior1'));
			$this->assertNull($log->asa('testClassBehavior3'));
			$this->assertNull($modB->asa('testBehavior4'));
		}
		$phpconfig = ['class' => 'TBehaviorsModule', 'properties' => [], 'behaviors' => [
			['name' => 'testBehavior1', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application', 'priority' => 1, 'propertya' => 'value1'],
			['class' => TestModuleBehavior1::class, 'properties' => ['name' => 'propBehaviorName', 'attachto' => 'Application', 'priority' => 8, 'propertya' => 'abc'], 
					'complexProp' => 'complexValue'
				],
			['name' => 'testBehavior2', 'class' => TestModuleBehavior2::class, 'attachto' => 'Page', 'priority' => '2', 'propertya' => 'value2'],
			['name' => 'testClassBehavior3', 'class' => TestModuleBehavior3::class, 'attachtoclass' => TestModuleBM2::class, 'priority' => 3.0, 'propertya' => 'value3'],
			['name' => 'testBehavior4', 'class' => TestModuleBehavior4::class, 'attachto' => 'module:modB', 'priority' => 4, 'propertya' => 'value4'],
			['name' => '', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application', 'priority' => 11, 'propertya' => 'blankname'],
			['name' => '11', 'class' => TestModuleBehavior2::class, 'attachto' => 'Application', 'priority' => 12, 'propertya' => 'numericname'],
			['class' => TestModuleBehavior3::class, 'attachto' => 'Application', 'priority' => 13, 'propertya' => 'noName'],
		]];
		$this->tearDownScripts[] = function () use ($log) {
			$log->detachClassBehavior('testClassBehavior3');
		};

		{ // PHP
			$this->obj->init($phpconfig);
			$this->assertInstanceOf(TestModuleBehavior1::class, $app->asa('testBehavior1'));
			$this->assertEquals('value1', $app->asa('testBehavior1')->propertyA);
			$this->assertEquals(['propertya' => 'value1'], $app->testBehavior1->getBehaviorInitConfig());
			$this->assertEquals(['complexProp' => 'complexValue'], $app->propBehaviorName->getBehaviorInitConfig());
			$this->assertEquals(['propertya' => 'blankname'], $app->asa(0)->getBehaviorInitConfig());
			$this->assertEquals(['propertya' => 'numericname'], $app->asa(1)->getBehaviorInitConfig());
			$this->assertEquals(['propertya' => 'noName'], $app->asa(2)->getBehaviorInitConfig());
			// Page behavior accumulated in the #page collection; applying it attaches it.
			$pageProbe = new TPage();
			$app->applyBehaviorCollection('page', $pageProbe);
			$this->assertInstanceOf(TestModuleBehavior2::class, $pageProbe->asa('testBehavior2'));

			//This behavior is added via class behaviors for already instanced objects.
			$this->assertInstanceOf(TestModuleBehavior3::class, $log->asa('testClassBehavior3'));
			$this->assertEquals('value3', $log->asa('testClassBehavior3')->propertyA);
			
			$this->assertInstanceOf(TestModuleBehavior4::class, $modB->asa('testBehavior4'));
			$this->assertEquals('value4', $modB->asa('testBehavior4')->propertyA);
			$app->detachBehavior('testBehavior1');
			$app->detachBehavior('propBehaviorName');
			$log->detachClassBehavior('testClassBehavior3');
			$modB->detachBehavior('testBehavior4');
			$this->assertNull($app->asa('testBehavior1'));
			$this->assertNull($app->asa('propBehaviorName'));
			$this->assertNull($log->asa('testClassBehavior3'));
			$this->assertNull($modB->asa('testBehavior4'));
		}
		{ // Additional Behaviors
			$this->obj->setAdditionalBehaviors($phpconfig['behaviors']);
			$this->obj->init(null);
			$this->assertInstanceOf(TestModuleBehavior1::class, $app->asa('testBehavior1'));
			$this->assertEquals('value1', $app->asa('testBehavior1')->propertyA);
			// Page behavior accumulated in the #page collection; applying it attaches it.
			$pageProbe = new TPage();
			$app->applyBehaviorCollection('page', $pageProbe);
			$this->assertInstanceOf(TestModuleBehavior2::class, $pageProbe->asa('testBehavior2'));

			//This behavior is added via class behaviors for already instanced objects.
			$this->assertInstanceOf(TestModuleBehavior3::class, $log->asa('testClassBehavior3'));
			$this->assertEquals('value3', $log->asa('testClassBehavior3')->propertyA);
			
			$this->assertInstanceOf(TestModuleBehavior4::class, $modB->asa('testBehavior4'));
			$this->assertEquals('value4', $modB->asa('testBehavior4')->propertyA);
			$app->detachBehavior('testBehavior1');
			array_pop($this->tearDownScripts);
			$log->detachClassBehavior('testClassBehavior3');
			$modB->detachBehavior('testBehavior4');
			$this->assertNull($app->asa('testBehavior1'));
			$this->assertNull($log->asa('testClassBehavior3'));
			$this->assertNull($modB->asa('testBehavior4'));
			$this->obj->setAdditionalBehaviors(null);
		}

	}

	public function testPageBehaviorAccumulatesInCollection()
	{
		// `page`/`#page` accumulate in the application's #page collection; the
		// producer (TPageService) replays the collection onto each TPage.
		$this->obj->init(['behaviors' => [['name' => 'testBehavior', 'class' => TestModuleBehavior1::class, 'attachto' => 'page', 'priority' => 12, 'propertya' => 'value']]]);
		$page = new TPage();
		Prado::getApplication()->applyBehaviorCollection('page', $page);

		$this->assertInstanceOf(TestModuleBehavior1::class, $page->asa('testBehavior'));
		$this->assertEquals('value', $page->asa('testBehavior')->PropertyA);
	}

	public function testNestedBehaviorPhp()
	{
		$app = Prado::getApplication();
		$this->obj->init(['behaviors' => [[
			'name' => 'parentB', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application',
			'behaviors' => [
				['name' => 'childB', 'class' => TestModuleBehavior2::class],
			],
		]]]);
		$parent = $app->asa('parentB');
		$this->assertInstanceOf(TestModuleBehavior1::class, $parent);
		$this->assertInstanceOf(TestModuleBehavior2::class, $parent->asa('childB'));
		$app->detachBehavior('parentB');
	}

	public function testWrapperAttachToDefaultXml()
	{
		$app = Prado::getApplication();
		$xml = '<module id="bmod">
			<behaviors AttachTo="Application">
				<behavior name="wdef" class="Prado\Test\Unit\Util\TestModuleBehavior1"/>
			</behaviors>
		</module>';
		$xmldoc = new TXmlDocument('1.0', 'utf-8');
		$xmldoc->loadFromString($xml);
		$this->obj->init($xmldoc);
		$this->assertInstanceOf(TestModuleBehavior1::class, $app->asa('wdef'));
		$app->detachBehavior('wdef');
	}

	public function testNestedBehaviorXml()
	{
		$app = Prado::getApplication();
		$xml = '<module id="bmod">
			<behavior name="parentX" class="Prado\Test\Unit\Util\TestModuleBehavior1" attachto="Application">
				<behavior name="childX" class="Prado\Test\Unit\Util\TestModuleBehavior2"/>
			</behavior>
		</module>';
		$xmldoc = new TXmlDocument('1.0', 'utf-8');
		$xmldoc->loadFromString($xml);
		$this->obj->init($xmldoc);
		$parent = $app->asa('parentX');
		$this->assertInstanceOf(TestModuleBehavior1::class, $parent);
		$this->assertInstanceOf(TestModuleBehavior2::class, $parent->asa('childX'));
		$app->detachBehavior('parentX');
	}

	public function testAdditionalBehaviors()
	{
		//is zero array
		$this->assertEquals([], $this->obj->getAdditionalBehaviors());

		//null is still zero array
		$this->obj->setAdditionalBehaviors(null);
		$this->assertEquals([], $this->obj->getAdditionalBehaviors());

		//invalid has an error
		try {
			$this->obj->setAdditionalBehaviors(99);
			self::fail('TInvalidDataTypeException not raised when setting an invalid value');
		} catch (TInvalidDataTypeException $e) {
		}

		// zero array is a zero array
		$this->obj->setAdditionalBehaviors([]);
		$this->assertEquals([], $this->obj->getAdditionalBehaviors());

		//Behavior becomes array of behaviors.
		$behaviors = ['name' => 'testBehavior', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application', 'priority' => 12, 'propertya' => 'value'];
		$this->obj->setAdditionalBehaviors($behaviors);
		$this->assertEquals([$behaviors], $this->obj->getAdditionalBehaviors());

		$behaviors = [$behaviors];

		// array of behaviors is an array of behaviors
		$this->obj->setAdditionalBehaviors($behaviors);
		$this->assertEquals($behaviors, $this->obj->getAdditionalBehaviors());

		// serialized array of behaviors is an array of behaviors
		$this->obj->setAdditionalBehaviors(serialize($behaviors));
		$this->assertEquals($behaviors, $this->obj->getAdditionalBehaviors());

		// serialized array of behaviors is an array of behaviors
		$this->obj->setAdditionalBehaviors(json_encode($behaviors));
		$this->assertEquals($behaviors, $this->obj->getAdditionalBehaviors());

		// serialized array of behaviors is an array of behaviors
		$this->obj->setAdditionalBehaviors('<module id="bmod"><behavior name="testBehavior" class="Prado\Test\Unit\Util\TestModuleBehavior1" attachto="Application" Priority="12" PropertyA="value2"/></module>');
		$this->assertInstanceOf(\Prado\Xml\TXmlDocument::class, $this->obj->getAdditionalBehaviors());

	}

	// -----------------------------------------------------------------------
	// Module-level Attach gate (4.4.0)
	// -----------------------------------------------------------------------

	public function testModuleAttach_defaultsToTrue(): void
	{
		$this->assertTrue($this->obj->getAttach());
	}

	public function testModuleAttach_setterNormalizesDebugToNull(): void
	{
		$this->obj->setAttach('Debug');
		$this->assertNull($this->obj->getAttach());
		$this->obj->setAttach('false');
		$this->assertFalse($this->obj->getAttach());
		$this->obj->setAttach('true');
		$this->assertTrue($this->obj->getAttach());
	}

	public function testModuleAttach_false_skipsAllBehaviors(): void
	{
		$this->obj->setAttach(false);
		$this->obj->init(['behaviors' => [
			['name' => 'b', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application'],
		]]);
		$this->assertNull(Prado::getApplication()->asa('b'));
	}

	public function testModuleAttach_debug_inPerformanceMode_skipsAllBehaviors(): void
	{
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		try {
			$this->obj->setAttach('Debug');
			$this->obj->init(['behaviors' => [
				['name' => 'b', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application'],
			]]);
			$this->assertNull(Prado::getApplication()->asa('b'));
		} finally {
			Prado::getApplication()->setMode($prev);
		}
	}

	public function testModuleAttach_debug_inDebugMode_loadsBehaviors(): void
	{
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Debug);
		try {
			$this->obj->setAttach('Debug');
			$this->obj->init(['behaviors' => [
				['name' => 'b', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application'],
			]]);
			$this->assertInstanceOf(TestModuleBehavior1::class, Prado::getApplication()->asa('b'));
		} finally {
			Prado::getApplication()->detachBehavior('b');
			Prado::getApplication()->setMode($prev);
		}
	}

	public function testModuleAttach_false_overridesPerBehaviorAttachTrue(): void
	{
		// Module gate is the outer switch: a behavior with attach=true still
		// does not install when the module itself is off.
		$this->obj->setAttach(false);
		$this->obj->init(['behaviors' => [
			['name' => 'b', 'class' => TestModuleBehavior1::class,
				'attachto' => 'Application', 'attach' => true],
		]]);
		$this->assertNull(Prado::getApplication()->asa('b'));
	}

	public function testModuleAttach_debug_demotesPerBehaviorAttachTrue(): void
	{
		// The module `Attach` is the outermost cap: a Debug module demotes a
		// behavior's own attach=true to Debug, so in Performance mode it is
		// skipped (not attached as a bare true would be).
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		try {
			$this->obj->setAttach('Debug');
			$this->obj->init(['behaviors' => [
				['name' => 'b', 'class' => TestModuleBehavior1::class,
					'attachto' => 'Application', 'attach' => true],
			]]);
			$this->assertNull(Prado::getApplication()->asa('b'));
		} finally {
			Prado::getApplication()->setMode($prev);
		}
	}

	public function testModuleAttach_debug_demotedBehavior_attachesInDebugMode(): void
	{
		// The same Debug module: in Debug mode the demoted behavior attaches.
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Debug);
		try {
			$this->obj->setAttach('Debug');
			$this->obj->init(['behaviors' => [
				['name' => 'b', 'class' => TestModuleBehavior1::class,
					'attachto' => 'Application', 'attach' => true],
			]]);
			$this->assertInstanceOf(TestModuleBehavior1::class, Prado::getApplication()->asa('b'));
		} finally {
			Prado::getApplication()->detachBehavior('b');
			Prado::getApplication()->setMode($prev);
		}
	}

	// -----------------------------------------------------------------------
	// Bundled-behavior short-name discovery (4.4.0)
	// -----------------------------------------------------------------------

	public function testInit_bundledBehaviorByShortName_resolvesWithoutUsing(): void
	{
		// A bundled Prado behavior referenced by its short class name resolves
		// because init() registers `Prado\Util\Behaviors\*` when behaviors are
		// present — no <using> needed in the application config.
		$this->obj->init(['behaviors' => [
			['name' => 'evlog', 'class' => 'TEventLoggingBehavior', 'attachto' => 'Application'],
		]]);
		$this->assertInstanceOf(
			\Prado\Util\Behaviors\TEventLoggingBehavior::class,
			Prado::getApplication()->asa('evlog'),
		);
		Prado::getApplication()->detachBehavior('evlog');
	}

	// -----------------------------------------------------------------------
	// Attach tri-state gating (4.4.0)
	// -----------------------------------------------------------------------

	public function testAttach_true_attaches(): void
	{
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		$this->obj->init(['behaviors' => [
			['name' => 'b', 'class' => TestModuleBehavior1::class,
				'attachto' => 'Application', 'attach' => true],
		]]);
		$this->assertInstanceOf(TestModuleBehavior1::class, Prado::getApplication()->asa('b'));
		Prado::getApplication()->detachBehavior('b');
	}

	public function testAttach_false_skips(): void
	{
		Prado::getApplication()->setMode(TApplicationMode::Debug);
		$this->obj->init(['behaviors' => [
			['name' => 'b', 'class' => TestModuleBehavior1::class,
				'attachto' => 'Application', 'attach' => false],
		]]);
		$this->assertNull(Prado::getApplication()->asa('b'));
	}

	public function testAttach_debug_inDebugMode_attaches(): void
	{
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Debug);
		try {
			$this->obj->init(['behaviors' => [
				['name' => 'b', 'class' => TestModuleBehavior1::class,
					'attachto' => 'Application', 'attach' => 'Debug'],
			]]);
			$this->assertInstanceOf(TestModuleBehavior1::class, Prado::getApplication()->asa('b'));
		} finally {
			Prado::getApplication()->detachBehavior('b');
			Prado::getApplication()->setMode($prev);
		}
	}

	public function testAttach_debug_inPerformanceMode_skips(): void
	{
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		try {
			$this->obj->init(['behaviors' => [
				['name' => 'b', 'class' => TestModuleBehavior1::class,
					'attachto' => 'Application', 'attach' => 'Debug'],
			]]);
			$this->assertNull(Prado::getApplication()->asa('b'));
		} finally {
			Prado::getApplication()->setMode($prev);
		}
	}

	// -----------------------------------------------------------------------
	// PHP group form (4.4.0)
	// -----------------------------------------------------------------------

	public function testPhpGroup_debugGroupDemotesContainedEntries(): void
	{
		// A `Debug` group caps its children: even `attach => true` demotes to
		// Debug, so in Performance mode neither attaches.
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		try {
			$this->obj->init(['behaviors' => [
				['attach' => 'Debug', 'behaviors' => [
					['name' => 'b1', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application'],
					['name' => 'b2', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application', 'attach' => true],
				]],
			]]);
			$this->assertNull(Prado::getApplication()->asa('b1'));
			$this->assertNull(Prado::getApplication()->asa('b2'));
		} finally {
			Prado::getApplication()->setMode($prev);
		}
	}

	public function testPhpGroup_debugGroup_attachesInDebugMode(): void
	{
		// The same Debug group: in Debug mode the demoted children attach.
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Debug);
		try {
			$this->obj->init(['behaviors' => [
				['attach' => 'Debug', 'behaviors' => [
					['name' => 'b1', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application'],
				]],
			]]);
			$this->assertInstanceOf(TestModuleBehavior1::class, Prado::getApplication()->asa('b1'));
		} finally {
			Prado::getApplication()->detachBehavior('b1');
			Prado::getApplication()->setMode($prev);
		}
	}

	// -----------------------------------------------------------------------
	// XML group form + bare/wrapped intermix (4.4.0)
	// -----------------------------------------------------------------------

	public function testXmlGroup_debugGroupDemotesContainedEntries(): void
	{
		// A `Debug` wrapper caps its children: even Attach="true" demotes to
		// Debug, so in Performance mode neither attaches.
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		try {
			$dom = new \Prado\Xml\TXmlDocument('1.0', 'utf-8');
			$dom->loadFromString(
				'<module>
					<behaviors Attach="Debug">
						<behavior Name="b1" Class="Prado\Test\Unit\Util\TestModuleBehavior1" AttachTo="Application"/>
						<behavior Name="b2" Class="Prado\Test\Unit\Util\TestModuleBehavior1" AttachTo="Application" Attach="true"/>
					</behaviors>
				</module>',
			);
			$this->obj->init($dom);
			$this->assertNull(Prado::getApplication()->asa('b1'));
			$this->assertNull(Prado::getApplication()->asa('b2'));
		} finally {
			Prado::getApplication()->setMode($prev);
		}
	}

	public function testXml_bareAndWrappedBehaviors_intermix(): void
	{
		$dom = new \Prado\Xml\TXmlDocument('1.0', 'utf-8');
		$dom->loadFromString(
			'<module>
				<behavior Name="first" Class="Prado\Test\Unit\Util\TestModuleBehavior1" AttachTo="Application"/>
				<behaviors>
					<behavior Name="second" Class="Prado\Test\Unit\Util\TestModuleBehavior1" AttachTo="Application"/>
				</behaviors>
				<behavior Name="third" Class="Prado\Test\Unit\Util\TestModuleBehavior1" AttachTo="Application"/>
			</module>',
		);
		$this->obj->init($dom);

		foreach (['first', 'second', 'third'] as $name) {
			$this->assertInstanceOf(
				TestModuleBehavior1::class,
				Prado::getApplication()->asa($name),
				"behavior '{$name}' must be attached",
			);
			Prado::getApplication()->detachBehavior($name);
		}
	}

	// -----------------------------------------------------------------------
	// PHP `properties` sub-key variant (4.4.0 — reserved-key hoist)
	// -----------------------------------------------------------------------

	public function testPhpPropertiesSubKey_hoistsAllReservedKeys(): void
	{
		$this->obj->init(['behaviors' => [
			[
				'name' => 'b',
				'class' => TestModuleBehavior1::class,
				'attachto' => 'Application',
				'priority' => 7,
				'properties' => ['PropertyA' => 'hoisted'],
			],
		]]);
		$attached = Prado::getApplication()->asa('b');
		$this->assertInstanceOf(TestModuleBehavior1::class, $attached);
		$this->assertSame('hoisted', $attached->getPropertyA());
		Prado::getApplication()->detachBehavior('b');
	}

	// -----------------------------------------------------------------------
	// collectBehaviors* return shape (4.4.0)
	// -----------------------------------------------------------------------

	public function testCollectBehaviorsXml_returnsFourTuples(): void
	{
		$dom = new \Prado\Xml\TXmlDocument('1.0', 'utf-8');
		$dom->loadFromString(
			'<module>
				<behavior Name="bare" Class="Prado\Test\Unit\Util\TestModuleBehavior1" AttachTo="Application"/>
				<behaviors Attach="Debug">
					<behavior Name="grouped" Class="Prado\Test\Unit\Util\TestModuleBehavior1" AttachTo="Application"/>
				</behaviors>
			</module>',
		);
		$list = PradoUnit::invoke($this->obj, 'collectBehaviorsXml', $dom);
		$this->assertCount(2, $list);
		$this->assertCount(4, $list[0]);
		$this->assertFalse($list[0][1]);
		$this->assertNull($list[0][2]);
		$this->assertNull($list[0][3]); // no wrapper AttachTo default
		$this->assertCount(4, $list[1]);
		$this->assertTrue($list[1][1]);
		$this->assertNull($list[1][2]);
		$this->assertNull($list[1][3]);
	}

	public function testCollectBehaviorsXml_wrapperAttachTo_setsDefaultTuple(): void
	{
		$dom = new \Prado\Xml\TXmlDocument('1.0', 'utf-8');
		$dom->loadFromString(
			'<module>
				<behaviors AttachTo="Application">
					<behavior Name="a" Class="Prado\Test\Unit\Util\TestModuleBehavior1"/>
				</behaviors>
			</module>',
		);
		$list = PradoUnit::invoke($this->obj, 'collectBehaviorsXml', $dom);
		$this->assertSame('Application', $list[0][3]);
	}

	public function testCollectBehaviorsPhp_returnsFourTuples(): void
	{
		$list = PradoUnit::invoke($this->obj, 'collectBehaviorsPhp', [
			['name' => 'bare', 'class' => 'X', 'attachto' => 'Application'],
			['attach' => 'Debug', 'behaviors' => [
				['name' => 'grouped', 'class' => 'X', 'attachto' => 'Application'],
			]],
		]);
		$this->assertCount(2, $list);
		$this->assertCount(4, $list[0]);
		$this->assertFalse($list[0][1]);
		$this->assertNull($list[0][2]);
		$this->assertNull($list[0][3]);
		$this->assertCount(4, $list[1]);
		$this->assertTrue($list[1][1]);
		$this->assertNull($list[1][2]);
		$this->assertNull($list[1][3]);
	}

	// -----------------------------------------------------------------------
	// Nested <behaviors> groups (4.4.0)
	// -----------------------------------------------------------------------

	public function testXmlNestedGroup_outerDebugDemotesInnerTrue(): void
	{
		// Outer Debug caps the inner Attach="true" group: combine(Debug, true)
		// = Debug, so in Performance mode the inner behavior does not attach.
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		try {
			$dom = new \Prado\Xml\TXmlDocument('1.0', 'utf-8');
			$dom->loadFromString(
				'<module>
					<behaviors Attach="Debug">
						<behavior Name="outer" Class="Prado\Test\Unit\Util\TestModuleBehavior1" AttachTo="Application"/>
						<behaviors Attach="true">
							<behavior Name="inner" Class="Prado\Test\Unit\Util\TestModuleBehavior1" AttachTo="Application"/>
						</behaviors>
					</behaviors>
				</module>',
			);
			$this->obj->init($dom);
			$this->assertNull(Prado::getApplication()->asa('outer'));
			$this->assertNull(Prado::getApplication()->asa('inner'));
		} finally {
			Prado::getApplication()->setMode($prev);
		}
	}

	public function testXmlNestedGroup_innerWithoutAttach_inheritsOuter(): void
	{
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		try {
			$dom = new \Prado\Xml\TXmlDocument('1.0', 'utf-8');
			$dom->loadFromString(
				'<module>
					<behaviors Attach="false">
						<behaviors>
							<behavior Name="leaf" Class="Prado\Test\Unit\Util\TestModuleBehavior1" AttachTo="Application"/>
						</behaviors>
					</behaviors>
				</module>',
			);
			$this->obj->init($dom);
			$this->assertNull(Prado::getApplication()->asa('leaf'));
		} finally {
			Prado::getApplication()->setMode($prev);
		}
	}

	public function testPhpNestedGroup_outerDebugDemotesInnerTrue(): void
	{
		// Outer Debug caps the inner true group: combine(Debug, true) = Debug,
		// so in Performance mode the inner behavior does not attach.
		$prev = Prado::getApplication()->getMode();
		Prado::getApplication()->setMode(TApplicationMode::Performance);
		try {
			$this->obj->init(['behaviors' => [
				['attach' => 'Debug', 'behaviors' => [
					['name' => 'outer', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application'],
					['attach' => true, 'behaviors' => [
						['name' => 'inner', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application'],
					]],
				]],
			]]);
			$this->assertNull(Prado::getApplication()->asa('outer'));
			$this->assertNull(Prado::getApplication()->asa('inner'));
		} finally {
			Prado::getApplication()->setMode($prev);
		}
	}

	// -----------------------------------------------------------------------
	// Service behaviors deferred to onInitComplete (4.4.0)
	// -----------------------------------------------------------------------

	public function testService_attachedOnInitComplete(): void
	{
		$app = Prado::getApplication();
		$service = $app->getService();
		$replaced = null;
		if ($service === null) {
			$replaced = new TestModuleBMService();
			$replaced->setID('svc');
			$app->setService($replaced);
		}
		try {
			$this->obj->init(['behaviors' => [
				['name' => 'svcb', 'class' => TestModuleBehavior1::class, 'attachto' => 'service'],
			]]);
			// Not attached yet — deferred until onInitComplete.
			$this->assertNull($app->getService()->asa('svcb'));

			$app->onInitComplete();
			$this->assertInstanceOf(TestModuleBehavior1::class, $app->getService()->asa('svcb'));
			$app->getService()->detachBehavior('svcb');
		} finally {
			if ($replaced !== null) {
				$app->setService(null);
			}
		}
	}

	public function testServiceById_mismatch_throwsOnInitComplete(): void
	{
		$app = Prado::getApplication();
		$service = new TestModuleBMService();
		$service->setID('svc');
		$prev = $app->getService();
		$app->setService($service);
		try {
			$this->obj->init(['behaviors' => [
				['name' => 'svcb', 'class' => TestModuleBehavior1::class, 'attachto' => 'service:other'],
			]]);
			$this->expectException(TConfigurationException::class);
			$app->onInitComplete();
		} finally {
			$app->setService($prev);
		}
	}

	// -----------------------------------------------------------------------
	// @behavior across modules (4.4.0)
	// -----------------------------------------------------------------------

	public function testBehaviorOnBehavior_acrossModules(): void
	{
		// Module A attaches `base` to the application; module B targets it by
		// addressing the owner (`Application@base`) — resolved live via asa(),
		// no shared registry needed.
		$app = Prado::getApplication();
		$modA = new TBehaviorsModule();
		$modB = new TBehaviorsModule();

		$modA->init(['behaviors' => [
			['name' => 'base', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application'],
		]]);
		$modB->init(['behaviors' => [
			['name' => 'stack', 'class' => TestModuleBehavior2::class, 'attachto' => 'Application@base'],
		]]);

		$base = $app->asa('base');
		$this->assertInstanceOf(TestModuleBehavior1::class, $base);
		$this->assertInstanceOf(TestModuleBehavior2::class, $base->asa('stack'));
		$app->detachBehavior('base');
	}

	public function testBehaviorOnBehavior_deepChain_outOfOrder_topologicallySorted(): void
	{
		// One module declares a `@`-on-`@` chain in reverse dependency order; the
		// module's deferred flush topologically sorts so base → mid → leaf.
		$app = Prado::getApplication();
		$this->obj->init(['behaviors' => [
			['name' => 'leaf', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application@base@mid'],
			['name' => 'mid',  'class' => TestModuleBehavior1::class, 'attachto' => 'Application@base'],
			['name' => 'base', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application'],
		]]);

		$mid = $app->asa('base')->asa('mid');
		$this->assertInstanceOf(TestModuleBehavior1::class, $mid);
		$this->assertInstanceOf(TestModuleBehavior1::class, $mid->asa('leaf'));
		$app->detachBehavior('base');
	}

	public function testInitBehaviorNotAnArrayThrows()
	{
		$this->assertInitErrorCode('behaviormodule_behavior_as_array_required', ['not an array']);
	}

	public function testInitWithoutAttachToThrows()
	{
		$this->assertInitErrorCode('behaviormodule_attachto_class_required', [['class' => TestModuleBehavior1::class]]);
	}

	public function testInitWithAttachToAndAttachToClassThrows()
	{
		$this->assertInitErrorCode('behaviormodule_attachto_and_class_only_one', [
			['class' => TestModuleBehavior1::class, 'attachto' => 'Application', 'attachtoclass' => TestModuleBM2::class],
		]);
	}

	public function testInitMissingModuleOwnerThrows()
	{
		$this->assertInitErrorCode('behaviormodule_behaviorowner_required', [
			['class' => TestModuleBehavior1::class, 'attachto' => 'module:noSuchModule'],
		]);
	}

	public function testInitMissingBehaviorOwnerThrows()
	{
		$this->assertInitErrorCode('behaviormodule_behaviorowner_required', [
			['name' => 'second', 'class' => TestModuleBehavior1::class, 'attachto' => 'Application@noSuchBehavior'],
		]);
	}

	public function testInitAnonymousPageBehavior()
	{
		$this->obj->init(['behaviors' => [['class' => TestModuleBehavior1::class, 'attachto' => 'Page', 'propertya' => 'anonymous']]]);
		$page = new TPage();
		Prado::getApplication()->applyBehaviorCollection('page', $page);

		$behaviors = $page->getBehaviors();
		self::assertCount(1, $behaviors);
		$behavior = reset($behaviors);
		self::assertInstanceOf(TestModuleBehavior1::class, $behavior);
		self::assertSame('anonymous', $behavior->getPropertyA());
	}

	public function testApplyPageCollectionWithoutPageBehaviors()
	{
		$this->obj->init(null);
		$page = new TPage();
		Prado::getApplication()->applyBehaviorCollection('page', $page);
		self::assertSame([], $page->getBehaviors());
	}
}
