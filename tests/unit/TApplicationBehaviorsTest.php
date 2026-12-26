<?php

/**
 * TApplicationBehaviorsTest class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit;

use Prado\Test\Unit\Harness\TTestApplication;
use Prado\Prado;
use Prado\TApplication;
use Prado\TApplicationConfiguration;
use Prado\TApplicationMode;
use Prado\TComponent;
use Prado\TModule;
use Prado\TService;
use Prado\Util\TBehavior;

/**
 * A trivial behavior that records its presence and the property assignment
 * applied by {@see TComponent::attachBehavior()}.
 */
class TestAppBehavior extends TBehavior
{
	public string $marker = '';
}

class TestAppBehaviorModule extends TModule
{
}

class TestAppBehaviorService extends TService
{
	public function run()
	{
	}
}

/**
 * Unit tests for the application-level behavior configuration pipeline.
 *
 * Covers the inline `Attach` tri-state gate (true/false/Debug) in both
 * Debug and Performance application modes, the four target-resolution
 * branches of {@see TApplication::installBehaviors()}, and the full
 * round-trip through {@see TApplication::applyConfiguration()} from a parsed
 * configuration into an attached behavior on the application, a module, and
 * a service.
 *
 */
class TApplicationBehaviorsTest extends \PHPUnit\Framework\TestCase
{
	private TTestApplication $_app;

	protected function setUp(): void
	{
		$this->_app = new TTestApplication();
	}

	protected function tearDown(): void
	{
		// Detach any class behaviors a test may have installed so the global
		// behavior registry is clean for the next test.
		TComponent::detachClassBehavior('test_class_attach', \Prado\TApplication::class, false);
		$this->_app->restoreApplication();
	}

	// =========================================================================
	// installBehaviors — Attach gate in Debug mode
	// =========================================================================

	public function testInstallBehaviors_attachTrue_attaches(): void
	{
		$this->_app->setMode(TApplicationMode::Debug);
		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attach' => true, 'marker' => 'on']],
			$this->_app,
		);
		$this->assertInstanceOf(TestAppBehavior::class, $this->_app->asa('b'));
		$this->assertSame('on', $this->_app->asa('b')->marker);
	}

	public function testInstallBehaviors_attachFalse_skips(): void
	{
		$this->_app->setMode(TApplicationMode::Debug);
		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attach' => false]],
			$this->_app,
		);
		$this->assertNull($this->_app->asa('b'));
	}

	public function testInstallBehaviors_attachDebug_inDebugMode_attaches(): void
	{
		$this->_app->setMode(TApplicationMode::Debug);
		// `null` is the normalized form of "Debug" — produced by
		// normalizeAttach at parse time.
		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attach' => null]],
			$this->_app,
		);
		$this->assertInstanceOf(TestAppBehavior::class, $this->_app->asa('b'));
	}

	public function testInstallBehaviors_attachDebug_inPerformanceMode_skips(): void
	{
		$this->_app->setMode(TApplicationMode::Performance);
		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attach' => null]],
			$this->_app,
		);
		$this->assertNull($this->_app->asa('b'));
	}

	public function testInstallBehaviors_noAttachKey_attaches(): void
	{
		// Absent `attach` key — default is "attach unconditionally"; mode is
		// irrelevant.
		$this->_app->setMode(TApplicationMode::Performance);
		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class]],
			$this->_app,
		);
		$this->assertInstanceOf(TestAppBehavior::class, $this->_app->asa('b'));
	}

	public function testInstallBehaviors_attachConsumedBeforeAttachBehavior(): void
	{
		// `attach` is config-only — it must be stripped from $properties before
		// the behavior class sees them, otherwise attachBehavior() tries to
		// setSubProperty('attach', …) and breaks for any well-formed behavior.
		$this->_app->setMode(TApplicationMode::Debug);
		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attach' => true, 'marker' => 'v']],
			$this->_app,
		);
		$this->assertSame('v', $this->_app->asa('b')->marker);
	}

	// =========================================================================
	// installBehaviors — target resolution
	// =========================================================================

	public function testInstallBehaviors_neitherAttachTo_attachesToContext(): void
	{
		$ctx = new TestAppBehaviorModule();
		$ctx->setID('ctx');
		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class]],
			$ctx,
		);
		$this->assertInstanceOf(TestAppBehavior::class, $ctx->asa('b'));
		// Context-default must NOT also attach to the application.
		$this->assertNull($this->_app->asa('b'));
	}

	public function testInstallBehaviors_attachToClass_usesAttachClassBehavior(): void
	{
		$this->_app->installBehaviors(
			[[
				'name' => 'test_class_attach',
				'class' => TestAppBehavior::class,
				'attachtoclass' => TestAppBehaviorModule::class,
			]],
			$this->_app,
		);
		// New instance of the targeted class picks up the class behavior.
		$mod = new TestAppBehaviorModule();
		$this->assertInstanceOf(TestAppBehavior::class, $mod->asa('test_class_attach'));
	}

	public function testInstallBehaviors_attachToModulePrefix_resolvesById(): void
	{
		$target = new TestAppBehaviorModule();
		$target->setID('target');
		$this->_app->setModule('target', $target);

		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attachto' => 'module:target']],
			$this->_app,
		);

		$this->assertInstanceOf(TestAppBehavior::class, $target->asa('b'));
		$this->assertNull($this->_app->asa('b'));
	}

	public function testInstallBehaviors_attachToApplication_resolvesToApp(): void
	{
		// `application` always resolves to the TApplication, regardless of the
		// $context passed (here a module).
		$ctx = new TestAppBehaviorModule();
		$ctx->setID('ctx');
		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attachto' => 'application']],
			$ctx,
		);
		$this->assertInstanceOf(TestAppBehavior::class, $this->_app->asa('b'));
		$this->assertNull($ctx->asa('b'));
	}

	public function testInstallBehaviors_attachToService_resolvesRunningService(): void
	{
		$service = new TestAppBehaviorService();
		$service->setID('svc');
		$this->_app->setService($service);

		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attachto' => 'service']],
			$this->_app,
		);
		$this->assertInstanceOf(TestAppBehavior::class, $service->asa('b'));
	}

	public function testInstallBehaviors_attachToServiceById_resolvesMatchingService(): void
	{
		$service = new TestAppBehaviorService();
		$service->setID('svc');
		$this->_app->setService($service);

		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attachto' => 'service:svc']],
			$this->_app,
		);
		$this->assertInstanceOf(TestAppBehavior::class, $service->asa('b'));
	}

	public function testInstallBehaviors_attachToServiceById_mismatch_throws(): void
	{
		$service = new TestAppBehaviorService();
		$service->setID('svc');
		$this->_app->setService($service);

		$this->expectException(\Prado\Exceptions\TConfigurationException::class);
		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attachto' => 'service:other']],
			$this->_app,
		);
	}

	public function testInstallBehaviors_attachToService_noServiceRunning_throws(): void
	{
		// No service started yet (app/module config time) → `service` throws.
		$this->expectException(\Prado\Exceptions\TConfigurationException::class);
		$this->_app->installBehaviors(
			[['name' => 'b', 'class' => TestAppBehavior::class, 'attachto' => 'service']],
			$this->_app,
		);
	}

	public function testInstallBehaviors_attachToAndAttachToClass_throws(): void
	{
		$this->expectException(\Prado\Exceptions\TConfigurationException::class);
		$this->_app->installBehaviors(
			[[
				'class' => TestAppBehavior::class,
				'attachto' => 'Application',
				'attachtoclass' => TestAppBehaviorModule::class,
			]],
			$this->_app,
		);
	}

	public function testInstallBehaviors_unresolvedAttachTo_throws(): void
	{
		$this->expectException(\Prado\Exceptions\TConfigurationException::class);
		$this->_app->installBehaviors(
			[['class' => TestAppBehavior::class, 'attachto' => 'module:does-not-exist']],
			$this->_app,
		);
	}

	// =========================================================================
	// Round-trip: applyConfiguration → installBehaviors at app level
	// =========================================================================

	public function testApplyConfiguration_appLevelBehaviorAttached(): void
	{
		$this->_app->setMode(TApplicationMode::Debug);
		$config = new TApplicationConfiguration();
		$config->loadFromPhp(
			['behaviors' => [['name' => 'audit', 'class' => TestAppBehavior::class, 'marker' => 'app']]],
			sys_get_temp_dir(),
		);

		$this->_app->applyConfiguration($config, false);

		$this->assertInstanceOf(TestAppBehavior::class, $this->_app->asa('audit'));
		$this->assertSame('app', $this->_app->asa('audit')->marker);
	}

	public function testApplyConfiguration_appLevelBehaviorsSkippedInService(): void
	{
		// $withinService = true must skip app-level behaviors so a service's
		// recursive config does not double-install the application's own behaviors.
		$config = new TApplicationConfiguration();
		$config->loadFromPhp(
			['behaviors' => [['name' => 'audit', 'class' => TestAppBehavior::class]]],
			sys_get_temp_dir(),
		);

		$this->_app->applyConfiguration($config, true);

		$this->assertNull($this->_app->asa('audit'));
	}

	public function testApplyConfiguration_attachDebug_skippedInPerformanceMode(): void
	{
		$this->_app->setMode(TApplicationMode::Performance);
		$config = new TApplicationConfiguration();
		$config->loadFromPhp(
			['behaviors' => [[
				'name' => 'profiler',
				'class' => TestAppBehavior::class,
				'attach' => 'Debug',
			]]],
			sys_get_temp_dir(),
		);

		$this->_app->applyConfiguration($config, false);

		$this->assertNull($this->_app->asa('profiler'));
	}

	public function testApplyConfiguration_attachDebug_attachedInDebugMode(): void
	{
		$this->_app->setMode(TApplicationMode::Debug);
		$config = new TApplicationConfiguration();
		$config->loadFromPhp(
			['behaviors' => [[
				'name' => 'profiler',
				'class' => TestAppBehavior::class,
				'attach' => 'Debug',
			]]],
			sys_get_temp_dir(),
		);

		$this->_app->applyConfiguration($config, false);

		$this->assertInstanceOf(TestAppBehavior::class, $this->_app->asa('profiler'));
	}

	public function testApplyConfiguration_debugGroupDemotesContainedEntries(): void
	{
		// A `Debug` group caps its children: even `attach => true` demotes to
		// Debug, so in Performance mode neither attaches.
		$this->_app->setMode(TApplicationMode::Performance);
		$config = new TApplicationConfiguration();
		$config->loadFromPhp(
			['behaviors' => [
				['attach' => 'Debug', 'behaviors' => [
					['name' => 'inherits', 'class' => TestAppBehavior::class],                  // Debug → skipped
					['name' => 'override', 'class' => TestAppBehavior::class, 'attach' => true], // true demoted to Debug → skipped
				]],
			]],
			sys_get_temp_dir(),
		);

		$this->_app->applyConfiguration($config, false);

		$this->assertNull($this->_app->asa('inherits'));
		$this->assertNull($this->_app->asa('override'));
	}

	// =========================================================================
	// Round-trip: module behaviors via internalLoadModule
	// =========================================================================

	public function testModuleLevelBehavior_attachedAfterInternalLoadModule(): void
	{
		PradoUnit::setProp($this->_app, '_lazyModules', [
			'm' => [
				TestAppBehaviorModule::class,
				['id' => 'm'],
				null,
				[['name' => 'b', 'class' => TestAppBehavior::class, 'marker' => 'mod']],
			],
		]);
		PradoUnit::setProp($this->_app, '_modules', ['m' => null]);

		$result = PradoUnit::invoke($this->_app, 'internalLoadModule', 'm');

		$this->assertNotFalse($result);
		$mod = $result[0];
		$this->assertInstanceOf(TestAppBehavior::class, $mod->asa('b'));
		$this->assertSame('mod', $mod->asa('b')->marker);
	}

	public function testModuleLevelBehavior_emptyArray_isNoOp(): void
	{
		// Empty behaviors slot must not blow up; the gate-pass through
		// installBehaviors() is unconditional.
		PradoUnit::setProp($this->_app, '_lazyModules', [
			'm' => [TestAppBehaviorModule::class, ['id' => 'm'], null, []],
		]);
		PradoUnit::setProp($this->_app, '_modules', ['m' => null]);

		$result = PradoUnit::invoke($this->_app, 'internalLoadModule', 'm');

		$this->assertNotFalse($result);
		$this->assertNull($result[0]->asa('b'));
	}

	// =========================================================================
	// Round-trip: service behaviors via startService
	// =========================================================================

	public function testServiceLevelBehavior_attachedAfterStartService(): void
	{
		$this->_app->registerService(
			'page',
			\Prado\Web\Services\TPageService::class,
			[],
			null,
			[['name' => 'b', 'class' => TestAppBehavior::class, 'marker' => 'svc']],
		);

		try {
			$this->_app->startService('page');
		} catch (\Throwable $e) {
			// TPageService::init() needs more environment than this isolated
			// test provides — that's fine, behavior install happens BEFORE
			// init() runs. We verify the behavior landed.
		}

		$svc = $this->_app->getService();
		$this->assertInstanceOf(TestAppBehavior::class, $svc->asa('b'));
		$this->assertSame('svc', $svc->asa('b')->marker);
	}

	public function testServiceLevelBehavior_fullParserRoundTripFromPhpConfig(): void
	{
		// End-to-end exercise of the documented surface: a PHP config with
		// `behaviors` declared inside a service entry must round-trip through
		// parser → applyConfiguration → registerService 4-tuple → startService
		// and land on the service instance.
		$config = new TApplicationConfiguration();
		$config->loadFromPhp(
			['services' => [
				'page' => [
					'class' => \Prado\Web\Services\TPageService::class,
					'behaviors' => [
						['name' => 'svcAudit', 'class' => TestAppBehavior::class, 'marker' => 'parsed-php'],
					],
				],
			]],
			sys_get_temp_dir(),
		);

		$this->_app->applyConfiguration($config, false);
		try {
			$this->_app->startService('page');
		} catch (\Throwable $e) {
			// init() environment; behavior attach happens earlier.
		}

		$svc = $this->_app->getService();
		$this->assertInstanceOf(TestAppBehavior::class, $svc->asa('svcAudit'));
		$this->assertSame('parsed-php', $svc->asa('svcAudit')->marker);
	}

	public function testServiceLevelBehavior_fullParserRoundTripFromXmlConfig(): void
	{
		// Mirrors the PHP round-trip via the XML form: a bare <behavior>
		// child of <service> must end up attached to the service.
		$dom = new \Prado\Xml\TXmlDocument('1.0', 'utf-8');
		$dom->loadFromString(
			'<application>
				<services>
					<service id="page" class="Prado\Web\Services\TPageService">
						<behavior Name="svcAudit" Class="' . TestAppBehavior::class . '" marker="parsed-xml"/>
					</service>
				</services>
			</application>',
		);
		$config = new TApplicationConfiguration();
		$config->loadFromXml($dom, sys_get_temp_dir());

		$this->_app->applyConfiguration($config, false);
		try {
			$this->_app->startService('page');
		} catch (\Throwable $e) {
			// init() environment.
		}

		$svc = $this->_app->getService();
		$this->assertInstanceOf(TestAppBehavior::class, $svc->asa('svcAudit'));
		$this->assertSame('parsed-xml', $svc->asa('svcAudit')->marker);
	}

	// =========================================================================
	// Behavior namespace registration
	// =========================================================================

	public function testInstallBehaviors_registersBehaviorNamespaces(): void
	{
		// A bundled behavior referenced by short class name resolves because
		// installBehaviors() registers the behavior namespaces first.
		$this->_app->installBehaviors(
			[['name' => 'evlog', 'class' => 'TEventLoggingBehavior']],
			$this->_app,
		);
		$this->assertInstanceOf(
			\Prado\Util\Behaviors\TEventLoggingBehavior::class,
			$this->_app->asa('evlog'),
		);
	}

	// =========================================================================
	// @behavior — behavior-on-behavior from application configuration
	// =========================================================================

	public function testInstallBehaviors_behaviorOnBehavior_attachesViaAtHop(): void
	{
		// `base` attaches to the application; `stack` targets it through the
		// `@` asa hop on the Application root.
		$this->_app->installBehaviors(
			[
				['name' => 'base',  'class' => TestAppBehavior::class],
				['name' => 'stack', 'class' => TestAppBehavior::class,
					'attachto' => 'application@base', 'marker' => 'stacked'],
			],
			$this->_app,
		);
		$base = $this->_app->asa('base');
		$this->assertInstanceOf(TestAppBehavior::class, $base);
		$this->assertInstanceOf(TestAppBehavior::class, $base->asa('stack'));
		$this->assertSame('stacked', $base->asa('stack')->marker);
	}

	public function testInstallBehaviors_behaviorOnBehavior_orderIndependent(): void
	{
		// `stack` is declared before its target `base`; `@` deferral resolves it.
		$this->_app->installBehaviors(
			[
				['name' => 'stack', 'class' => TestAppBehavior::class, 'attachto' => 'application@base'],
				['name' => 'base',  'class' => TestAppBehavior::class],
			],
			$this->_app,
		);
		$this->assertInstanceOf(TestAppBehavior::class, $this->_app->asa('base')->asa('stack'));
	}

	public function testInstallBehaviors_behaviorOnBehavior_deepChain(): void
	{
		// `application@base@mid` addresses the behavior `mid` on behavior `base`.
		$this->_app->installBehaviors(
			[
				['name' => 'base', 'class' => TestAppBehavior::class],
				['name' => 'mid',  'class' => TestAppBehavior::class, 'attachto' => 'application@base'],
				['name' => 'leaf', 'class' => TestAppBehavior::class, 'attachto' => 'application@base@mid'],
			],
			$this->_app,
		);
		$mid = $this->_app->asa('base')->asa('mid');
		$this->assertInstanceOf(TestAppBehavior::class, $mid);
		$this->assertInstanceOf(TestAppBehavior::class, $mid->asa('leaf'));
	}

	public function testInstallBehaviors_deepChain_declaredOutOfOrder_topologicallySorted(): void
	{
		// Deferred `@`-on-`@` entries declared in reverse dependency order:
		// `leaf` depends on `mid` depends on `base`. The topological sort of the
		// deferred set must attach them base → mid → leaf regardless of order.
		$this->_app->installBehaviors(
			[
				['name' => 'leaf', 'class' => TestAppBehavior::class, 'attachto' => 'application@base@mid'],
				['name' => 'mid',  'class' => TestAppBehavior::class, 'attachto' => 'application@base'],
				['name' => 'base', 'class' => TestAppBehavior::class],
			],
			$this->_app,
		);
		$mid = $this->_app->asa('base')->asa('mid');
		$this->assertInstanceOf(TestAppBehavior::class, $mid);
		$this->assertInstanceOf(TestAppBehavior::class, $mid->asa('leaf'));
	}

	public function testSortBehaviorDependencies_ordersTargetsBeforeDependents(): void
	{
		// Declared leaf-first; the sort must order base → mid → leaf because each
		// entry's producer (the shorter attach path) comes before it.
		$deferred = [
			['leaf', [], null, 'application@base@mid'],
			['mid',  [], null, 'application@base'],
			['base', [], null, 'application'],
		];
		$sorted = TApplication::sortBehaviorDependencies($deferred);
		$this->assertSame(['base', 'mid', 'leaf'], array_column($sorted, 0));
	}

	public function testSortBehaviorDependencies_independentEntries_keepOrder(): void
	{
		$deferred = [
			['a', [], null, 'module:x@p'],
			['b', [], null, 'module:y@q'],
		];
		$sorted = TApplication::sortBehaviorDependencies($deferred);
		$this->assertSame(['a', 'b'], array_column($sorted, 0));
	}

	public function testInstallBehaviors_atHopTarget_unknown_throws(): void
	{
		$this->expectException(\Prado\Exceptions\TConfigurationException::class);
		$this->_app->installBehaviors(
			[['name' => 'stack', 'class' => TestAppBehavior::class, 'attachto' => 'application@missing']],
			$this->_app,
		);
	}

	// =========================================================================
	// getBehaviorOwner — subproperty (.) and behavior (@) hops
	// =========================================================================

	public function testGetBehaviorOwner_atHop_resolvesBehaviorOnOwner(): void
	{
		$this->_app->attachBehavior('b', new TestAppBehavior());
		$this->assertSame(
			$this->_app->asa('b'),
			$this->_app->getBehaviorOwner('application@b', $this->_app),
		);
	}

	public function testGetBehaviorOwner_brokenPath_returnsNull(): void
	{
		$this->assertNull($this->_app->getBehaviorOwner('application@nope', $this->_app));
	}

	// =========================================================================
	// Named behavior collections — #name sigil
	// =========================================================================

	public function testGetBehaviorCollection_lazilyCreatesAndCaches(): void
	{
		$col = $this->_app->getBehaviorCollection('assets');
		$this->assertInstanceOf(\Prado\Util\TBehaviorCollection::class, $col);
		$this->assertSame('assets', $col->getName());
		// Same name returns the same instance.
		$this->assertSame($col, $this->_app->getBehaviorCollection('assets'));
	}

	public function testGetBehaviorCollection_noCreateReturnsNull(): void
	{
		$this->assertNull($this->_app->getBehaviorCollection('absent', false));
	}

	public function testGetBehaviorOwner_hashSigil_resolvesToCollection(): void
	{
		$owner = $this->_app->getBehaviorOwner('#assets', $this->_app);
		$this->assertInstanceOf(\Prado\Util\TBehaviorCollection::class, $owner);
		$this->assertSame($this->_app->getBehaviorCollection('assets', false), $owner);
	}

	public function testGetBehaviorOwner_bareHash_returnsNull(): void
	{
		$this->assertNull($this->_app->getBehaviorOwner('#', $this->_app));
	}

	public function testGetBehaviorOwner_pageAlias_resolvesToPageCollection(): void
	{
		$owner = $this->_app->getBehaviorOwner('Page', $this->_app);
		$this->assertInstanceOf(\Prado\Util\TBehaviorCollection::class, $owner);
		// `Page` and `#page` resolve to the same collection.
		$this->assertSame($this->_app->getBehaviorCollection('page', false), $owner);
		$this->assertSame($owner, $this->_app->getBehaviorOwner('#page', $this->_app));
	}

	public function testParseBucketTarget(): void
	{
		$this->assertSame(['assets', ''], $this->_app->parseBucketTarget('#assets'));
		$this->assertSame(['assets', '@inner'], $this->_app->parseBucketTarget('#assets@inner'));
		$this->assertSame(['assets', '.headers@gzip'], $this->_app->parseBucketTarget('#assets.headers@gzip'));
		$this->assertSame(['page', ''], $this->_app->parseBucketTarget('Page'));
		$this->assertSame(['page', '@b'], $this->_app->parseBucketTarget('page@b'));
		// Non-bucket targets and the malformed bare sigil.
		$this->assertNull($this->_app->parseBucketTarget('application'));
		$this->assertNull($this->_app->parseBucketTarget('module:foo'));
		$this->assertNull($this->_app->parseBucketTarget('#'));
		$this->assertNull($this->_app->parseBucketTarget(null));
	}

	public function testGetBehaviorOwner_bucketWithHop_returnsNull(): void
	{
		// A bucket root with a hop has no single owner; the collection path stores
		// the suffix instead.
		$this->assertNull($this->_app->getBehaviorOwner('#assets@inner', $this->_app));
		$this->assertNull($this->_app->getBehaviorOwner('page.object@b', $this->_app));
	}

	public function testBehaviorsWrapperAttachTo_defaultsChildren_xml(): void
	{
		// `<behaviors AttachTo="application">` is the default target; the second
		// child overrides it with its own AttachTo.
		$mod = new TestAppBehaviorModule();
		$mod->setID('ctx');
		$this->_app->setModule('ctx', $mod);
		$xml = '<application>
			<behaviors AttachTo="application">
				<behavior name="d1" class="' . TestAppBehavior::class . '"/>
				<behavior name="d2" class="' . TestAppBehavior::class . '" attachto="module:ctx"/>
			</behaviors>
		</application>';
		$dom = new \Prado\Xml\TXmlDocument('1.0', 'utf-8');
		$dom->loadFromString($xml);
		$entries = \Prado\TApplicationConfiguration::extractBehaviorsXml($dom);
		$this->_app->installBehaviors($entries, $this->_app);
		$this->assertInstanceOf(TestAppBehavior::class, $this->_app->asa('d1')); // inherited default
		$this->assertNull($mod->asa('d1'));
		$this->assertInstanceOf(TestAppBehavior::class, $mod->asa('d2'));        // own override
		$this->assertNull($this->_app->asa('d2'));
		$this->_app->detachBehavior('d1');
		$mod->detachBehavior('d2');
	}

	public function testBehaviorsWrapperAttachTo_nestedOverride(): void
	{
		// An inner wrapper's AttachTo overrides the outer for its subtree.
		$mod = new TestAppBehaviorModule();
		$mod->setID('ctx2');
		$this->_app->setModule('ctx2', $mod);
		$entries = \Prado\TApplicationConfiguration::parseBehaviorsPhp([
			['attachto' => 'application', 'behaviors' => [
				['name' => 'outer', 'class' => TestAppBehavior::class],
				['attachto' => 'module:ctx2', 'behaviors' => [
					['name' => 'inner', 'class' => TestAppBehavior::class],
				]],
			]],
		]);
		$this->_app->installBehaviors($entries, $this->_app);
		$this->assertInstanceOf(TestAppBehavior::class, $this->_app->asa('outer'));
		$this->assertInstanceOf(TestAppBehavior::class, $mod->asa('inner'));
		$this->assertNull($this->_app->asa('inner'));
		$this->_app->detachBehavior('outer');
		$mod->detachBehavior('inner');
	}

	public function testInstallBehaviors_nestedBehavior_attachesToParent(): void
	{
		// A nested entry's context is the parent behavior instance.
		$this->_app->installBehaviors(
			[[
				'name' => 'parent', 'class' => TestAppBehavior::class, 'attachto' => 'application',
				'behaviors' => [
					['name' => 'child', 'class' => TestAppBehavior::class],
				],
			]],
			$this->_app,
		);
		$parent = $this->_app->asa('parent');
		$this->assertInstanceOf(TestAppBehavior::class, $parent);
		$this->assertInstanceOf(TestAppBehavior::class, $parent->asa('child'));
		// 'behaviors' is not leaked as a property onto the parent.
		$this->_app->detachBehavior('parent');
	}

	public function testInstallBehaviors_nestedBehavior_deepAndExplicitTarget(): void
	{
		// Grandchild nests under child; a nested entry may also target elsewhere.
		$this->_app->installBehaviors(
			[[
				'name' => 'p', 'class' => TestAppBehavior::class, 'attachto' => 'application',
				'behaviors' => [
					['name' => 'c', 'class' => TestAppBehavior::class, 'behaviors' => [
						['name' => 'g', 'class' => TestAppBehavior::class],
					]],
				],
			]],
			$this->_app,
		);
		$this->assertInstanceOf(TestAppBehavior::class, $this->_app->asa('p')->asa('c')->asa('g'));
		$this->_app->detachBehavior('p');
	}

	public function testInstallBehaviors_nestedUnderBucket_attachesPerInstance(): void
	{
		$this->_app->installBehaviors(
			[[
				'name' => 'parent', 'class' => TestAppBehavior::class, 'attachto' => '#assets',
				'behaviors' => [
					['name' => 'child', 'class' => TestAppBehavior::class],
				],
			]],
			$this->_app,
		);
		$produced = new TComponent();
		$this->_app->applyBehaviorCollection('assets', $produced);
		$parent = $produced->asa('parent');
		$this->assertInstanceOf(TestAppBehavior::class, $parent);
		$this->assertInstanceOf(TestAppBehavior::class, $parent->asa('child'));
	}

	public function testInstallBehaviors_attachToClassWithNested_throws(): void
	{
		$this->expectException(\Prado\Exceptions\TConfigurationException::class);
		$this->_app->installBehaviors(
			[[
				'name' => 'cb', 'class' => TestAppBehavior::class, 'attachtoclass' => TestAppBehaviorModule::class,
				'behaviors' => [['name' => 'child', 'class' => TestAppBehavior::class]],
			]],
			$this->_app,
		);
	}

	public function testInstallBehaviors_bucketWithHop_accumulatesSuffixAndReplays(): void
	{
		$this->_app->installBehaviors(
			[['name' => 'outer', 'class' => TestAppBehavior::class, 'attachto' => '#assets@inner']],
			$this->_app,
		);
		$col = $this->_app->getBehaviorCollection('assets', false);
		$this->assertNotNull($col);
		$this->assertSame('@inner', $col->getBehaviorDefinitions()[0]['attachto']);

		// Replay onto an instance that carries an `inner` behavior; `outer` lands
		// on that behavior, not the instance.
		$produced = new TComponent();
		$produced->attachBehavior('inner', new TestAppBehavior());
		$this->_app->applyBehaviorCollection('assets', $produced);
		$this->assertNull($produced->asa('outer'));
		$this->assertInstanceOf(TestAppBehavior::class, $produced->asa('inner')->asa('outer'));
	}

	public function testInstallBehaviors_hashTarget_accumulatesInCollection(): void
	{
		$this->_app->installBehaviors(
			[['name' => 'cacheBuster', 'class' => TestAppBehavior::class, 'attachto' => '#assets']],
			$this->_app,
		);
		$col = $this->_app->getBehaviorCollection('assets', false);
		$this->assertNotNull($col);
		$this->assertSame(1, $col->getCount());
		// Accumulation does not attach to the application context itself.
		$this->assertNull($this->_app->asa('cacheBuster'));
	}

	public function testApplyBehaviorCollection_replaysOntoProducedInstance(): void
	{
		$this->_app->installBehaviors(
			[['name' => 'cacheBuster', 'class' => TestAppBehavior::class, 'attachto' => '#assets']],
			$this->_app,
		);
		$produced = new TComponent();
		$same = $this->_app->applyBehaviorCollection('assets', $produced);
		$this->assertSame($produced, $same);
		$this->assertInstanceOf(TestAppBehavior::class, $produced->asa('cacheBuster'));
	}

	public function testApplyBehaviorCollection_absentCollection_isNoOp(): void
	{
		$produced = new TComponent();
		$this->assertSame($produced, $this->_app->applyBehaviorCollection('absent', $produced));
		$this->assertNull($produced->asa('cacheBuster'));
	}

	public function testBehaviorCollection_mergesLocalAndGlobalContributions(): void
	{
		// A module-local contribution and a separate global contribution land in
		// the same named collection and both replay onto produced instances.
		$this->_app->installBehaviors(
			[['name' => 'local', 'class' => TestAppBehavior::class, 'attachto' => '#assets']],
			$this->_app,
		);
		$this->_app->installBehaviors(
			[['name' => 'global', 'class' => TestAppBehavior::class, 'attachto' => '#assets']],
			$this->_app,
		);
		$produced = new TComponent();
		$this->_app->applyBehaviorCollection('assets', $produced);
		$this->assertInstanceOf(TestAppBehavior::class, $produced->asa('local'));
		$this->assertInstanceOf(TestAppBehavior::class, $produced->asa('global'));
	}
}
