<?php

/**
 * TApplicationBootstrapTest class file.
 *
 * Comprehensive coverage for the 4.4.0 default-module bootstrap surface
 * on {@see \Prado\TApplication}:
 *
 *  - the nine `DEFAULT_*_ID` constants and their late-static-binding override
 *  - {@see TApplication::runModuleLifecycle} — the extracted four-phase
 *    runner shared by `getModule` (lazy load) and `bootstrapModule`
 *  - {@see TApplication::bootstrapModule} — assigns the module's ID and
 *    runs its lifecycle; `$register` (bool, default true) toggles
 *    whether the module is added to `$_modules`
 *  - {@see TApplication::shouldRegisterDefault} — the framework
 *    predicate the lazy default accessors pass as `$register`: true
 *    only after the sweep flag is set and no same-type collision
 *  - {@see TApplication::bootstrapDefaultModules} — sweep that enrols
 *    each instanced default in `$_modules` (type-collision suppression
 *    keeps configured same-type modules in place) and flips the
 *    STATE_DEFAULT_MODULES_BOOTSTRAPPED flag so subsequent late-arrival
 *    defaults are registered automatically
 *  - the nine lazy default-module accessors and their canonical-ID
 *    assignment via `bootstrapModule(..., shouldRegisterDefault(...))`
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit;

use Prado\Exceptions\TConfigurationException;
use Prado\IModule;
use Prado\IModuleDependency;
use Prado\IStatePersister;
use Prado\Prado;
use Prado\TApplication;
use Prado\TComponent;
use Prado\TModule;
use Prado\Test\Unit\Harness\TTestApplication;

// =============================================================================
// Fixtures
// =============================================================================

/**
 * Public-wrapper subclass of TApplication exposing the protected bootstrap
 * surface and the related test helpers. Instantiated via
 * {@see \ReflectionClass::newInstanceWithoutConstructor()} so each test starts
 * from a clean, fully-controllable instance — no Prado singleton swap.
 */
class TApplicationBootstrapAccessor extends TApplication
{
	public function pubBootstrapModule(IModule $module, string $id, bool $register = true): void
	{
		$this->bootstrapModule($module, $id, $register);
	}

	public function pubShouldRegisterDefault(string $type): bool
	{
		return $this->shouldRegisterDefault($type);
	}

	public function pubBootstrapDefaultModules(): void
	{
		$this->bootstrapDefaultModules();
	}

	public function pubRunModuleLifecycle(IModule $module, mixed $config): void
	{
		$this->runModuleLifecycle($module, $config);
	}
}

/**
 * Subclass that overrides one canonical-ID constant to verify the bootstrap
 * surface reads `static::DEFAULT_*_ID` (late static binding).
 */
class TApplicationBootstrapAccessorCustomRequestId extends TApplicationBootstrapAccessor
{
	public const DEFAULT_REQUEST_ID = 'custom_http_request';
}

/**
 * Subclass exposing {@see TApplication::initApplication} as public and
 * stubbing {@see TApplication::initService} to a no-op so the full
 * initialization sequence can be driven from a test without HTTP setup
 * or registered services.
 */
class TApplicationBootstrapInitAccessor extends TApplicationBootstrapAccessor
{
	public function pubInitApplication(): void
	{
		$this->initApplication();
	}

	protected function initService(): void
	{
		// No-op: bypass service resolution so initApplication() can
		// reach setStateFlag(STATE_INITIALIZED) without a configured service.
	}
}

/**
 * `TComponent`-rooted module that records every lifecycle dispatch in order.
 * Overriding the `dy*` methods as concrete instance methods short-circuits
 * `TComponent::__call`'s behavior-chain dispatch — which is what we want for
 * tests that need to observe the call deterministically.
 */
class AppBootstrapSpyModule extends TModule
{
	/** @var array<int, array{phase: string, config: mixed}> */
	public array $calls = [];

	public function dyPreInit($config = null, $chain = null): void
	{
		$this->calls[] = ['phase' => 'dyPreInit', 'config' => $config];
	}

	public function init($config)
	{
		$this->calls[] = ['phase' => 'init', 'config' => $config];
	}

	public function dyPostInit($config = null, $chain = null): void
	{
		$this->calls[] = ['phase' => 'dyPostInit', 'config' => $config];
	}
}

/**
 * Bare `IModule` implementation that intentionally does NOT extend `TComponent`.
 * Used to confirm `runModuleLifecycle` skips `dyPreInit`/`dyPostInit` for
 * non-component modules without erroring on the missing methods.
 */
class AppBootstrapBareIModule implements IModule
{
	public int $initCount = 0;
	public mixed $lastConfig = 'NOT_SET';
	private string $_id = '';

	public function init($config)
	{
		$this->initCount++;
		$this->lastConfig = $config;
	}

	public function getID()
	{
		return $this->_id;
	}

	public function setID($id)
	{
		$this->_id = (string) $id;
	}
}

/**
 * Spy module with configurable {@see IModuleDependency} output, used to
 * exercise the required/advisory/lazy-load branches in `runModuleLifecycle`.
 */
class AppBootstrapDepSpyModule extends AppBootstrapSpyModule implements IModuleDependency
{
	/** What `getModuleDependencies` returns; mirrors the documented shapes. */
	public null|string|array $declaredDeps = null;

	public function getModuleDependencies(bool $isPreInit): null|string|array
	{
		return $this->declaredDeps;
	}
}

/**
 * Application whose default-module factories create nothing, as a subclass
 * does to leave a default module out.
 */
class TApplicationBootstrapNullFactoryAccessor extends TApplicationBootstrapAccessor
{
	protected function newRequest()
	{
		return null;
	}

	protected function newResponse()
	{
		return null;
	}

	protected function newSession()
	{
		return null;
	}

	protected function newErrorHandler()
	{
		return null;
	}

	protected function newSecurityManager()
	{
		return null;
	}

	protected function newAssetManager()
	{
		return null;
	}

	protected function newGlobalization()
	{
		return null;
	}

	protected function newTemplateManager()
	{
		return null;
	}

	protected function newThemeManager()
	{
		return null;
	}

	protected function newApplicationStatePersister()
	{
		return null;
	}
}

/**
 * Application whose state persister is a plain {@see IStatePersister}, not a module.
 */
class TApplicationBootstrapPlainPersisterAccessor extends TApplicationBootstrapAccessor
{
	protected function newApplicationStatePersister()
	{
		return new AppBootstrapPlainStatePersister();
	}
}

/**
 * State persister that is not an {@see IModule}; it has no `init()` for the
 * application to call.
 */
class AppBootstrapPlainStatePersister implements IStatePersister
{
	public mixed $state = null;

	public function load()
	{
		return $this->state;
	}

	public function save($state)
	{
		$this->state = $state;
	}
}

// =============================================================================
// Tests
// =============================================================================

/**
 * Coverage for the bootstrap surface added to TApplication in 4.4.0.
 *
 * Each test instantiates a {@see TApplicationBootstrapAccessor} via
 * `newInstanceWithoutConstructor()` so the global Prado singleton is never
 * touched. Where the accessor needs initialised collections (`_modules`,
 * `_lazyModules`), `PradoUnit::setProp` sets them explicitly.
 *
 * @package System
 */
class TApplicationBootstrapTest extends \PHPUnit\Framework\TestCase
{
	private function newAccessor(string $class = TApplicationBootstrapAccessor::class): TApplicationBootstrapAccessor
	{
		$ref = new \ReflectionClass($class);
		$acc = $ref->newInstanceWithoutConstructor();
		PradoUnit::setProp($acc, '_modules', []);
		PradoUnit::setProp($acc, '_lazyModules', []);
		return $acc;
	}

	// =======================================================================
	// DEFAULT_*_ID canonical default-module ID constants
	// =======================================================================

	public function testConstant_defaultRequestId(): void
	{
		$this->assertSame('request', TApplication::DEFAULT_REQUEST_ID);
	}

	public function testConstant_defaultResponseId(): void
	{
		$this->assertSame('response', TApplication::DEFAULT_RESPONSE_ID);
	}

	public function testConstant_defaultSessionId(): void
	{
		$this->assertSame('session', TApplication::DEFAULT_SESSION_ID);
	}

	public function testConstant_defaultErrorHandlerId(): void
	{
		$this->assertSame('errorHandler', TApplication::DEFAULT_ERROR_HANDLER_ID);
	}

	public function testConstant_defaultSecurityManagerId(): void
	{
		$this->assertSame('securityManager', TApplication::DEFAULT_SECURITY_MANAGER_ID);
	}

	public function testConstant_defaultAssetManagerId(): void
	{
		$this->assertSame('assetManager', TApplication::DEFAULT_ASSET_MANAGER_ID);
	}

	public function testConstant_defaultGlobalizationId(): void
	{
		$this->assertSame('globalization', TApplication::DEFAULT_GLOBALIZATION_ID);
	}

	public function testConstant_defaultTemplateManagerId(): void
	{
		$this->assertSame('templateManager', TApplication::DEFAULT_TEMPLATE_MANAGER_ID);
	}

	public function testConstant_defaultThemeManagerId(): void
	{
		$this->assertSame('themeManager', TApplication::DEFAULT_THEME_MANAGER_ID);
	}

	public function testConstant_subclassOverrideHonored(): void
	{
		$this->assertSame(
			'custom_http_request',
			TApplicationBootstrapAccessorCustomRequestId::DEFAULT_REQUEST_ID
		);
	}

	public function testConstant_baseClassUnaffectedBySubclassOverride(): void
	{
		// Sanity: subclass override must not bleed into the parent constant.
		$this->assertSame('request', TApplication::DEFAULT_REQUEST_ID);
	}

	// =======================================================================
	// STATE_* bit constants
	// =======================================================================

	public function testConstant_stateDefaultModulesBootstrapped(): void
	{
		$this->assertSame(1 << 0, TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED);
	}

	public function testConstant_stateInitialized(): void
	{
		$this->assertSame(1 << 1, TApplication::STATE_INITIALIZED);
	}

	public function testConstant_stateBitsAreDistinct(): void
	{
		// No two STATE_* bits may share a position.
		$this->assertSame(
			0,
			TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED & TApplication::STATE_INITIALIZED,
			'STATE_* bits must occupy distinct positions in $_stateFlags'
		);
	}

	// =======================================================================
	// State-flag helpers — getStateFlags / hasStateFlag / setStateFlag
	// =======================================================================

	public function testStateFlags_initialValueIsZero(): void
	{
		$acc = $this->newAccessor();
		$this->assertSame(0, $acc->getStateFlags());
	}

	public function testHasStateFlag_falseWhenNotSet(): void
	{
		$acc = $this->newAccessor();
		$this->assertFalse($acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED));
		$this->assertFalse($acc->hasStateFlag(TApplication::STATE_INITIALIZED));
	}

	public function testSetStateFlag_setsBit_thenHasStateFlagReportsTrue(): void
	{
		$acc = $this->newAccessor();

		// setStateFlag is protected; drive it via reflection so we test the
		// helper itself, not through bootstrapDefaultModules.
		$rm = new \ReflectionMethod(TApplication::class, 'setStateFlag');
		$rm->invoke($acc, TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED);

		$this->assertTrue($acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED));
		$this->assertSame(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED, $acc->getStateFlags());
	}

	public function testSetStateFlag_clearsBitWhenOnIsFalse(): void
	{
		$acc = $this->newAccessor();
		$rm = new \ReflectionMethod(TApplication::class, 'setStateFlag');

		$rm->invoke($acc, TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED, true);
		$this->assertTrue($acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED));

		$rm->invoke($acc, TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED, false);
		$this->assertFalse($acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED));
		$this->assertSame(0, $acc->getStateFlags());
	}

	public function testSetStateFlag_idempotentOnAlreadySetBit(): void
	{
		$acc = $this->newAccessor();
		$rm = new \ReflectionMethod(TApplication::class, 'setStateFlag');

		$rm->invoke($acc, TApplication::STATE_INITIALIZED);
		$rm->invoke($acc, TApplication::STATE_INITIALIZED);

		$this->assertTrue($acc->hasStateFlag(TApplication::STATE_INITIALIZED));
		$this->assertSame(TApplication::STATE_INITIALIZED, $acc->getStateFlags());
	}

	public function testSetStateFlag_multipleBitsCoexist(): void
	{
		$acc = $this->newAccessor();
		$rm = new \ReflectionMethod(TApplication::class, 'setStateFlag');

		$rm->invoke($acc, TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED);
		$rm->invoke($acc, TApplication::STATE_INITIALIZED);

		$this->assertTrue($acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED));
		$this->assertTrue($acc->hasStateFlag(TApplication::STATE_INITIALIZED));
		$this->assertSame(
			TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED | TApplication::STATE_INITIALIZED,
			$acc->getStateFlags()
		);
	}

	public function testHasStateFlag_multiBitRequiresAllBitsSet(): void
	{
		$acc = $this->newAccessor();
		$rm = new \ReflectionMethod(TApplication::class, 'setStateFlag');

		// Only set one of two bits.
		$rm->invoke($acc, TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED);

		// Combined check must report false when any requested bit is missing.
		$combined = TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED | TApplication::STATE_INITIALIZED;
		$this->assertFalse($acc->hasStateFlag($combined));

		// After setting the second bit, the combined check passes.
		$rm->invoke($acc, TApplication::STATE_INITIALIZED);
		$this->assertTrue($acc->hasStateFlag($combined));
	}

	public function testSetStateFlag_clearOnlyAffectsRequestedBits(): void
	{
		$acc = $this->newAccessor();
		$rm = new \ReflectionMethod(TApplication::class, 'setStateFlag');

		$rm->invoke($acc, TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED);
		$rm->invoke($acc, TApplication::STATE_INITIALIZED);

		// Clear only one bit.
		$rm->invoke($acc, TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED, false);

		$this->assertFalse($acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED));
		$this->assertTrue($acc->hasStateFlag(TApplication::STATE_INITIALIZED));
	}

	// =======================================================================
	// runModuleLifecycle — TComponent vs bare IModule, config passthrough
	// =======================================================================

	public function testRunModuleLifecycle_tComponentModule_callsAllPhasesInOrder(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapSpyModule();

		$acc->pubRunModuleLifecycle($module, 'cfg');

		$this->assertSame(
			['dyPreInit', 'init', 'dyPostInit'],
			array_column($module->calls, 'phase'),
			'TComponent module must receive dyPreInit, init, dyPostInit in order'
		);
	}

	public function testRunModuleLifecycle_configForwardedToEveryPhase(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapSpyModule();

		$acc->pubRunModuleLifecycle($module, 'shared_cfg');

		foreach ($module->calls as $call) {
			$this->assertSame(
				'shared_cfg',
				$call['config'],
				"Phase {$call['phase']} did not receive the supplied config"
			);
		}
	}

	public function testRunModuleLifecycle_nullConfigForwarded(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapSpyModule();

		$acc->pubRunModuleLifecycle($module, null);

		foreach ($module->calls as $call) {
			$this->assertNull($call['config'], "Phase {$call['phase']} should receive null config");
		}
	}

	public function testRunModuleLifecycle_bareIModule_skipsDyPhases_butStillCallsInit(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapBareIModule();

		// If runModuleLifecycle attempted dyPreInit/dyPostInit on a class that
		// has no such methods, PHP would throw. Reaching the assertion proves
		// the isComponent guard correctly skipped both.
		$acc->pubRunModuleLifecycle($module, 'cfg');

		$this->assertSame(1, $module->initCount, 'init must be called exactly once');
		$this->assertSame('cfg', $module->lastConfig, 'init must receive the config');
	}

	public function testRunModuleLifecycle_requiredDepMissing_throws(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapDepSpyModule();
		$module->declaredDeps = ['ghost_required'];

		$this->expectException(TConfigurationException::class);
		$acc->pubRunModuleLifecycle($module, null);
	}

	public function testRunModuleLifecycle_advisoryDepMissing_silentlySkipped(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapDepSpyModule();
		$module->declaredDeps = ['ghost_advisory' => false];

		// Must not throw; init still runs.
		$acc->pubRunModuleLifecycle($module, null);

		$initCount = count(array_filter($module->calls, fn($c) => $c['phase'] === 'init'));
		$this->assertSame(1, $initCount, 'init must run even when advisory dep is missing');
	}

	public function testRunModuleLifecycle_presentDepForceLoaded(): void
	{
		$acc = $this->newAccessor();

		// Register a lazy module slot keyed 'lazyDep' that, when force-loaded,
		// instantiates AppTestModule. setLazyModule is protected so we bypass
		// it and write _lazyModules / _modules directly via reflection.
		PradoUnit::setProp($acc, '_lazyModules', [
			'lazyDep' => [AppTestModule::class, [], null, []],
		]);
		PradoUnit::setProp($acc, '_modules', ['lazyDep' => null]);

		$module = new AppBootstrapDepSpyModule();
		$module->declaredDeps = ['lazyDep'];

		$acc->pubRunModuleLifecycle($module, null);

		// After force-load, _modules['lazyDep'] is a concrete AppTestModule.
		$loaded = $acc->getModule('lazyDep');
		$this->assertInstanceOf(AppTestModule::class, $loaded);
	}

	public function testRunModuleLifecycle_noIModuleDependency_noDepLoop(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapSpyModule();  // does NOT implement IModuleDependency

		// Should run cleanly with no deps to resolve.
		$acc->pubRunModuleLifecycle($module, null);

		$this->assertContains('init', array_column($module->calls, 'phase'));
	}

	// =======================================================================
	// bootstrapModule — setID + lifecycle; $register toggles registry write
	// =======================================================================

	public function testBootstrapModule_assignsCanonicalId(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapSpyModule();

		$acc->pubBootstrapModule($module, 'my_canon_id');

		$this->assertSame('my_canon_id', $module->getID());
	}

	public function testBootstrapModule_runsFullLifecycle_withNullConfig(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapSpyModule();

		$acc->pubBootstrapModule($module, 'spy');

		// All three phases ran (TComponent module) with null config.
		$this->assertSame(['dyPreInit', 'init', 'dyPostInit'], array_column($module->calls, 'phase'));
		foreach ($module->calls as $call) {
			$this->assertNull($call['config']);
		}
	}

	public function testBootstrapModule_registerTrue_addsToModules(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapSpyModule();

		$acc->pubBootstrapModule($module, 'spy_id', true);

		$this->assertSame($module, $acc->getModules()['spy_id'] ?? null);
	}

	public function testBootstrapModule_registerFalse_doesNotAddToModules(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapSpyModule();

		$acc->pubBootstrapModule($module, 'spy_id', false);

		$this->assertArrayNotHasKey('spy_id', $acc->getModules());
	}

	public function testBootstrapModule_registerDefaultsToTrue(): void
	{
		// Omit the third argument; the parameter default is true so the
		// module is added to $_modules.
		$acc = $this->newAccessor();
		$module = new AppBootstrapSpyModule();

		$acc->pubBootstrapModule($module, 'spy_id');

		$this->assertSame($module, $acc->getModules()['spy_id'] ?? null);
	}

	public function testBootstrapModule_registry_keyedByModuleGetId(): void
	{
		// Registration always keys on the module's own getID() — which is
		// what bootstrapModule just set via setID($id) — so renaming via a
		// post-init setID call wins over the id passed to bootstrapModule.
		$acc = $this->newAccessor();
		$module = new AppBootstrapSpyModule();

		$acc->pubBootstrapModule($module, 'initial_id', true);

		$this->assertArrayHasKey('initial_id', $acc->getModules());
		$this->assertSame($module, $acc->getModules()['initial_id']);
	}

	public function testBootstrapModule_requiredDepMissing_propagates(): void
	{
		$acc = $this->newAccessor();
		$module = new AppBootstrapDepSpyModule();
		$module->declaredDeps = ['ghost_required'];

		$this->expectException(TConfigurationException::class);
		$acc->pubBootstrapModule($module, 'spy_id');
	}

	public function testBootstrapModule_registerTrue_idTaken_keepsRegisteredModule(): void
	{
		// A configured module already holds the ID: the default runs its lifecycle
		// but does not replace the configured module in $_modules.
		$acc = $this->newAccessor();
		$configured = new AppBootstrapSpyModule();
		$configured->setID('spy_id');
		PradoUnit::setProp($acc, '_modules', ['spy_id' => $configured]);
		$default = new AppBootstrapSpyModule();

		$acc->pubBootstrapModule($default, 'spy_id', true);

		$this->assertSame($configured, $acc->getModules()['spy_id']);
		$this->assertCount(1, $acc->getModules());
		$this->assertSame(['dyPreInit', 'init', 'dyPostInit'], array_column($default->calls, 'phase'));
	}

	public function testBootstrapModule_registerTrue_idPendingLazy_keepsLazySlot(): void
	{
		// A lazy module registered under the ID is still pending (null placeholder):
		// the default must not take the slot, or the lazy module could never load.
		$acc = $this->newAccessor();
		PradoUnit::setProp($acc, '_lazyModules', [
			'spy_id' => [AppTestModule::class, [], null],
		]);
		PradoUnit::setProp($acc, '_modules', ['spy_id' => null]);

		$acc->pubBootstrapModule(new AppBootstrapSpyModule(), 'spy_id', true);

		$this->assertNull($acc->getModules()['spy_id']);
		$this->assertInstanceOf(AppTestModule::class, $acc->getModule('spy_id'));
	}


	// =======================================================================
	// shouldRegisterDefault — predicate the lazy default accessors call
	// =======================================================================

	public function testShouldRegisterDefault_falseBeforeSweep(): void
	{
		$acc = $this->newAccessor();
		// Flag clear → no default registration is appropriate.
		$this->assertFalse($acc->pubShouldRegisterDefault(\Prado\Web\THttpRequest::class));
	}

	public function testShouldRegisterDefault_trueAfterSweepWithNoTypeCollision(): void
	{
		$acc = $this->newAccessor();
		$acc->pubBootstrapDefaultModules();  // sweep flips the flag

		$this->assertTrue($acc->pubShouldRegisterDefault(\Prado\Web\THttpRequest::class));
	}

	public function testShouldRegisterDefault_falseAfterSweepWhenSameTypeAlreadyRegistered(): void
	{
		$acc = $this->newAccessor();
		// Pre-register a configured same-type module under SOME id.
		$configured = new \Prado\Web\THttpRequest();
		$configured->setID('configured_request');
		PradoUnit::setProp($acc, '_modules', ['configured_request' => $configured]);

		$acc->pubBootstrapDefaultModules();

		$this->assertFalse(
			$acc->pubShouldRegisterDefault(\Prado\Web\THttpRequest::class),
			'Predicate must defer to a configured same-type module'
		);
	}

	public function testShouldRegisterDefault_falseAfterSweepWhenSubclassAlreadyRegistered(): void
	{
		// Non-strict type match: a subclass of the target type also suppresses.
		$acc = $this->newAccessor();
		$configured = new class extends \Prado\Web\THttpRequest {};
		$configured->setID('subclass_request');
		PradoUnit::setProp($acc, '_modules', ['subclass_request' => $configured]);

		$acc->pubBootstrapDefaultModules();

		$this->assertFalse($acc->pubShouldRegisterDefault(\Prado\Web\THttpRequest::class));
	}

	// =======================================================================
	// Lazy default-module accessors — canonical ID assigned on creation
	// =======================================================================
	//
	// Each accessor is tested via the bootstrap singleton (Prado::getApplication).
	// The state is snapshotted in setUp and restored in tearDown so per-test
	// nullification doesn't leak. For each accessor: null the backing field,
	// call the accessor, observe (a) returned instance type, (b) ID equals
	// canonical, (c) subsequent call returns the same instance.

	/** @var TApplication The bootstrap singleton. */
	private TApplication $_app;
	private array $_snap = [];

	protected function setUp(): void
	{
		$this->_app = Prado::getApplication();
		$this->_snap = TTestApplication::snapshotApp($this->_app);
	}

	protected function tearDown(): void
	{
		TTestApplication::restoreApp($this->_snap, $this->_app);
	}

	public function testLazyAccessor_request_assignsCanonicalId(): void
	{
		PradoUnit::setProp($this->_app, '_request', null);
		$instance = $this->_app->getRequest();
		$this->assertInstanceOf(\Prado\Web\THttpRequest::class, $instance);
		$this->assertSame(TApplication::DEFAULT_REQUEST_ID, $instance->getID());
		$this->assertSame($instance, $this->_app->getRequest(), 'Second call returns same instance');
	}

	public function testLazyAccessor_response_assignsCanonicalId(): void
	{
		PradoUnit::setProp($this->_app, '_response', null);
		$levelBefore = ob_get_level();
		$instance = $this->_app->getResponse();
		while (ob_get_level() > $levelBefore) {
			ob_end_clean();
		}
		$this->assertInstanceOf(\Prado\Web\THttpResponse::class, $instance);
		$this->assertSame(TApplication::DEFAULT_RESPONSE_ID, $instance->getID());
	}

	public function testLazyAccessor_session_assignsCanonicalId(): void
	{
		PradoUnit::setProp($this->_app, '_session', null);
		$instance = $this->_app->getSession();
		$this->assertInstanceOf(\Prado\Web\THttpSession::class, $instance);
		$this->assertSame(TApplication::DEFAULT_SESSION_ID, $instance->getID());
	}

	public function testLazyAccessor_session_idTakenByConfiguredModule_keepsIt(): void
	{
		// A configured module of another type is registered under 'session'; the
		// accessor still creates the default session but getModule('session')
		// keeps returning the configured module.
		$configured = new AppBootstrapSpyModule();
		$configured->setID(TApplication::DEFAULT_SESSION_ID);
		$modules = $this->_app->getModules();
		$modules[TApplication::DEFAULT_SESSION_ID] = $configured;
		PradoUnit::setProp($this->_app, '_modules', $modules);
		PradoUnit::setProp($this->_app, '_session', null);
		PradoUnit::invoke($this->_app, 'setStateFlag', TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED);

		$instance = $this->_app->getSession();

		$this->assertInstanceOf(\Prado\Web\THttpSession::class, $instance);
		$this->assertSame($instance, $this->_app->getSession(), 'Second call returns same instance');
		$this->assertSame($configured, $this->_app->getModule(TApplication::DEFAULT_SESSION_ID));
	}


	public function testLazyAccessor_errorHandler_assignsCanonicalId(): void
	{
		PradoUnit::setProp($this->_app, '_errorHandler', null);
		$instance = $this->_app->getErrorHandler();
		$this->assertInstanceOf(\Prado\Exceptions\TErrorHandler::class, $instance);
		$this->assertSame(TApplication::DEFAULT_ERROR_HANDLER_ID, $instance->getID());
	}

	public function testLazyAccessor_securityManager_assignsCanonicalId(): void
	{
		PradoUnit::setProp($this->_app, '_security', null);
		$instance = $this->_app->getSecurityManager();
		$this->assertInstanceOf(\Prado\Security\TSecurityManager::class, $instance);
		$this->assertSame(TApplication::DEFAULT_SECURITY_MANAGER_ID, $instance->getID());
	}

	public function testLazyAccessor_globalization_assignsCanonicalId(): void
	{
		PradoUnit::setProp($this->_app, '_globalization', null);
		$instance = $this->_app->getGlobalization(true);
		$this->assertInstanceOf(\Prado\I18N\TGlobalization::class, $instance);
		$this->assertSame(TApplication::DEFAULT_GLOBALIZATION_ID, $instance->getID());
	}

	public function testLazyAccessor_globalization_createFalse_returnsNull(): void
	{
		PradoUnit::setProp($this->_app, '_globalization', null);
		$this->assertNull(
			$this->_app->getGlobalization(false),
			'getGlobalization(false) must NOT auto-create'
		);
	}

	public function testLazyAccessor_templateManager_assignsCanonicalId(): void
	{
		PradoUnit::setProp($this->_app, '_templateManager', null);
		$instance = $this->_app->getTemplateManager();
		$this->assertInstanceOf(\Prado\Web\UI\TTemplateManager::class, $instance);
		$this->assertSame(TApplication::DEFAULT_TEMPLATE_MANAGER_ID, $instance->getID());
	}

	public function testLazyAccessor_themeManager_assignsCanonicalId(): void
	{
		PradoUnit::setProp($this->_app, '_themeManager', null);
		$instance = $this->_app->getThemeManager();
		$this->assertInstanceOf(\Prado\Web\UI\TThemeManager::class, $instance);
		$this->assertSame(TApplication::DEFAULT_THEME_MANAGER_ID, $instance->getID());
	}

	public function testLazyAccessor_assetManager_createsDefaultUnderTheScriptDirectory(): void
	{
		$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tab_asset_' . uniqid('', true);
		mkdir($dir . DIRECTORY_SEPARATOR . 'assets', 0o777, true);
		$script = $dir . DIRECTORY_SEPARATOR . 'index.php';
		file_put_contents($script, '');
		$_SERVER['SCRIPT_FILENAME'] = $script;
		$_SERVER['SCRIPT_NAME'] = '/site/index.php';
		unset($_SERVER['ORIG_SCRIPT_NAME']);
		PradoUnit::setProp($this->_app, '_assetManager', null);
		try {
			$instance = $this->_app->getAssetManager();

			$this->assertSame(\Prado\Web\TAssetManager::class, $instance::class);
			$this->assertSame(TApplication::DEFAULT_ASSET_MANAGER_ID, $instance->getID());
			$this->assertSame(realpath($dir) . DIRECTORY_SEPARATOR . 'assets', $instance->getBasePath());
			$this->assertSame('/site/assets', $instance->getBaseUrl());
			$this->assertSame($instance, $this->_app->getAssetManager(), 'Second call returns same instance');
		} finally {
			PradoUnit::restoreInitialState();
			unlink($script);
			rmdir($dir . DIRECTORY_SEPARATOR . 'assets');
			rmdir($dir);
		}
	}

	public function testLazyAccessor_assetManager_afterSweep_registersTheDefault(): void
	{
		$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tab_asset_' . uniqid('', true);
		mkdir($dir . DIRECTORY_SEPARATOR . 'assets', 0o777, true);
		$script = $dir . DIRECTORY_SEPARATOR . 'index.php';
		file_put_contents($script, '');
		$_SERVER['SCRIPT_FILENAME'] = $script;
		$_SERVER['SCRIPT_NAME'] = '/index.php';
		unset($_SERVER['ORIG_SCRIPT_NAME']);
		PradoUnit::setProp($this->_app, '_assetManager', null);
		PradoUnit::setProp($this->_app, '_modules', []);
		PradoUnit::invoke($this->_app, 'setStateFlag', TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED);
		try {
			$instance = $this->_app->getAssetManager();

			$this->assertSame($instance, $this->_app->getModule(TApplication::DEFAULT_ASSET_MANAGER_ID));
			$this->assertSame('/assets', $instance->getBaseUrl());
		} finally {
			PradoUnit::restoreInitialState();
			unlink($script);
			rmdir($dir . DIRECTORY_SEPARATOR . 'assets');
			rmdir($dir);
		}
	}

	public function testLazyAccessor_setterBypassesBootstrap(): void
	{
		// When the setter is called directly with a fully-constructed instance,
		// no bootstrap fires and the ID stays whatever the setter passed-in
		// instance had.
		$pre = new \Prado\Web\THttpRequest();
		$pre->setID('prebuilt');
		$this->_app->setRequest($pre);
		$this->assertSame('prebuilt', $this->_app->getRequest()->getID());
	}

	// =======================================================================
	// Lazy accessors — a factory that creates nothing
	// =======================================================================

	public static function nullFactoryAccessorProvider(): array
	{
		return [
			'request' => ['getRequest', '_request'],
			'response' => ['getResponse', '_response'],
			'session' => ['getSession', '_session'],
			'errorHandler' => ['getErrorHandler', '_errorHandler'],
			'securityManager' => ['getSecurityManager', '_security'],
			'assetManager' => ['getAssetManager', '_assetManager'],
			'globalization' => ['getGlobalization', '_globalization'],
			'templateManager' => ['getTemplateManager', '_templateManager'],
			'themeManager' => ['getThemeManager', '_themeManager'],
			'applicationStatePersister' => ['getApplicationStatePersister', '_statePersister'],
		];
	}

	/**
	 * @dataProvider nullFactoryAccessorProvider
	 */
	public function testLazyAccessor_factoryCreatesNothing_returnsNullAndRegistersNothing(string $getter, string $field): void
	{
		$acc = $this->newAccessor(TApplicationBootstrapNullFactoryAccessor::class);
		// After the sweep a created default registers at once, so an empty registry shows none was created.
		$acc->pubBootstrapDefaultModules();

		$this->assertNull($acc->$getter());
		$this->assertNull(PradoUnit::getProp($acc, $field));
		$this->assertSame([], $acc->getModules());
	}

	// =======================================================================
	// getApplicationStatePersister — module and plain persisters
	// =======================================================================

	public function testApplicationStatePersister_plainPersister_isStoredWithoutInit(): void
	{
		$acc = $this->newAccessor(TApplicationBootstrapPlainPersisterAccessor::class);

		$persister = $acc->getApplicationStatePersister();

		$this->assertInstanceOf(AppBootstrapPlainStatePersister::class, $persister);
		$this->assertNotInstanceOf(IModule::class, $persister);
		$this->assertSame($persister, $acc->getApplicationStatePersister(), 'Second call returns same instance');
		$this->assertSame([], $acc->getModules(), 'The persister is not an application module');
	}

	public function testApplicationStatePersister_plainPersister_carriesGlobalState(): void
	{
		$acc = $this->newAccessor(TApplicationBootstrapPlainPersisterAccessor::class);
		PradoUnit::setProp($acc, '_globals', []);

		$acc->setGlobalState('visits', 3, null, true);

		$this->assertSame(['visits' => 3], $acc->getApplicationStatePersister()->state);
	}

	// =======================================================================
	// bootstrapDefaultModules — registry sweep with type-collision suppression
	// =======================================================================

	/**
	 * @return array<string, array{0: string, 1: IModule}> backing field and instance of each default module, by canonical ID.
	 */
	private function newAllDefaults(): array
	{
		return [
			TApplication::DEFAULT_REQUEST_ID => ['_request', new \Prado\Web\THttpRequest()],
			TApplication::DEFAULT_RESPONSE_ID => ['_response', new \Prado\Web\THttpResponse()],
			TApplication::DEFAULT_SESSION_ID => ['_session', new \Prado\Web\THttpSession()],
			TApplication::DEFAULT_ERROR_HANDLER_ID => ['_errorHandler', new \Prado\Exceptions\TErrorHandler()],
			TApplication::DEFAULT_SECURITY_MANAGER_ID => ['_security', new \Prado\Security\TSecurityManager()],
			TApplication::DEFAULT_ASSET_MANAGER_ID => ['_assetManager', new \Prado\Web\TAssetManager()],
			TApplication::DEFAULT_GLOBALIZATION_ID => ['_globalization', new \Prado\I18N\TGlobalization()],
			TApplication::DEFAULT_TEMPLATE_MANAGER_ID => ['_templateManager', new \Prado\Web\UI\TTemplateManager()],
			TApplication::DEFAULT_THEME_MANAGER_ID => ['_themeManager', new \Prado\Web\UI\TThemeManager()],
		];
	}

	public function testBootstrapDefaultModules_everyDefaultInstanced_registersAllNine(): void
	{
		$acc = $this->newAccessor();
		$expected = [];
		foreach ($this->newAllDefaults() as $id => [$field, $module]) {
			$module->setID($id);
			PradoUnit::setProp($acc, $field, $module);
			$expected[$id] = $module;
		}

		$acc->pubBootstrapDefaultModules();

		$this->assertSame($expected, $acc->getModules());
		$this->assertTrue($acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED));
	}

	public function testBootstrapDefaultModules_everyDefaultCollides_registersNone(): void
	{
		$acc = $this->newAccessor();
		$configured = [];
		foreach ($this->newAllDefaults() as $id => [$field, $module]) {
			$module->setID($id);
			PradoUnit::setProp($acc, $field, $module);
			$sameType = new ($module::class)();
			$sameType->setID('configured_' . $id);
			$configured['configured_' . $id] = $sameType;
		}
		PradoUnit::setProp($acc, '_modules', $configured);

		$acc->pubBootstrapDefaultModules();

		$this->assertSame($configured, $acc->getModules());
		$this->assertTrue($acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED));
	}

	public function testBootstrapDefaultModules_emptyApp_registersNothing(): void
	{
		$acc = $this->newAccessor();
		$acc->pubBootstrapDefaultModules();
		$this->assertSame([], $acc->getModules());
	}

	public function testBootstrapDefaultModules_registersInstancedDefaultUnderModuleSelfReportedId(): void
	{
		$acc = $this->newAccessor();
		$req = new \Prado\Web\THttpRequest();
		$req->setID('my_custom_req_id');  // NOT the canonical literal
		PradoUnit::setProp($acc, '_request', $req);

		$acc->pubBootstrapDefaultModules();

		// Registry keys on the module's own getID(), not on the canonical
		// DEFAULT_REQUEST_ID literal — so a module that's been renamed via
		// setID after bootstrapModule still lands under its own name.
		$this->assertArrayHasKey('my_custom_req_id', $acc->getModules());
		$this->assertSame($req, $acc->getModules()['my_custom_req_id']);
	}

	public function testBootstrapDefaultModules_typeCollision_suppressesDefault(): void
	{
		$acc = $this->newAccessor();
		// A configured THttpRequest already registered under SOME id.
		$configured = new \Prado\Web\THttpRequest();
		$configured->setID('configured_request');
		PradoUnit::setProp($acc, '_modules', ['configured_request' => $configured]);

		// A lazy default-request instance also exists.
		$defaultReq = new \Prado\Web\THttpRequest();
		$defaultReq->setID(TApplication::DEFAULT_REQUEST_ID);
		PradoUnit::setProp($acc, '_request', $defaultReq);

		$acc->pubBootstrapDefaultModules();

		$this->assertSame($configured, $acc->getModules()['configured_request']);
		$this->assertArrayNotHasKey(TApplication::DEFAULT_REQUEST_ID, $acc->getModules());
		$this->assertCount(1, $acc->getModules());
	}

	public function testBootstrapDefaultModules_idCollision_keepsConfiguredModule(): void
	{
		// A configured module of another type holds the canonical ID: the sweep
		// leaves it in place instead of overwriting it with the instanced default.
		$acc = $this->newAccessor();
		$configured = new AppBootstrapSpyModule();
		$configured->setID(TApplication::DEFAULT_REQUEST_ID);
		PradoUnit::setProp($acc, '_modules', [TApplication::DEFAULT_REQUEST_ID => $configured]);

		$defaultReq = new \Prado\Web\THttpRequest();
		$defaultReq->setID(TApplication::DEFAULT_REQUEST_ID);
		PradoUnit::setProp($acc, '_request', $defaultReq);

		$acc->pubBootstrapDefaultModules();

		$this->assertSame([TApplication::DEFAULT_REQUEST_ID => $configured], $acc->getModules());
		$this->assertTrue($acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED));
	}


	public function testBootstrapDefaultModules_neverInstantiatesAbsentSlot(): void
	{
		$acc = $this->newAccessor();
		$acc->pubBootstrapDefaultModules();

		foreach (['_request', '_response', '_session', '_errorHandler',
			'_security', '_assetManager', '_globalization',
			'_templateManager', '_themeManager'] as $field) {
			$this->assertNull(
				PradoUnit::getProp($acc, $field),
				"Backing field $field must remain null — bootstrapDefaultModules must never instantiate"
			);
		}
	}

	public function testBootstrapDefaultModules_idempotent_secondCallIsNoOp(): void
	{
		$acc = $this->newAccessor();
		$req = new \Prado\Web\THttpRequest();
		$req->setID(TApplication::DEFAULT_REQUEST_ID);
		PradoUnit::setProp($acc, '_request', $req);

		$acc->pubBootstrapDefaultModules();
		$first = $acc->getModules();
		$acc->pubBootstrapDefaultModules();
		$second = $acc->getModules();

		$this->assertSame($first, $second);
	}

	public function testBootstrapDefaultModules_setsStateDefaultModulesBootstrappedFlag(): void
	{
		$acc = $this->newAccessor();
		$this->assertFalse(
			$acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED),
			'Sanity: flag should start clear'
		);

		$acc->pubBootstrapDefaultModules();

		$this->assertTrue(
			$acc->hasStateFlag(TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED),
			'bootstrapDefaultModules() must flip STATE_DEFAULT_MODULES_BOOTSTRAPPED on completion'
		);
	}

	// =======================================================================
	// Late-arrival default-module integration — bootstrapModule + shouldRegisterDefault
	// =======================================================================
	//
	// The lazy default-module accessors all call:
	//   $this->bootstrapModule($mod, ID, $this->shouldRegisterDefault(Type::class));
	// These tests exercise that combination end-to-end.

	public function testLateDefault_beforeSweep_doesNotRegister(): void
	{
		$acc = $this->newAccessor();
		$module = new \Prado\Web\THttpRequest();

		$acc->pubBootstrapModule(
			$module,
			'pre_sweep_id',
			$acc->pubShouldRegisterDefault(\Prado\Web\THttpRequest::class)
		);

		$this->assertArrayNotHasKey('pre_sweep_id', $acc->getModules());
	}

	public function testLateDefault_afterSweep_registers(): void
	{
		$acc = $this->newAccessor();
		$acc->pubBootstrapDefaultModules();  // sweep flips the flag

		$module = new \Prado\Web\THttpSession();
		$acc->pubBootstrapModule(
			$module,
			TApplication::DEFAULT_SESSION_ID,
			$acc->pubShouldRegisterDefault(\Prado\Web\THttpSession::class)
		);

		$this->assertSame(
			$module,
			$acc->getModules()[TApplication::DEFAULT_SESSION_ID] ?? null,
			'Late-arrival default must register when the sweep has completed'
		);
	}

	public function testLateDefault_afterSweep_typeCollisionSuppresses(): void
	{
		$acc = $this->newAccessor();
		$configured = new \Prado\Web\THttpRequest();
		$configured->setID('configured_request');
		PradoUnit::setProp($acc, '_modules', ['configured_request' => $configured]);

		$acc->pubBootstrapDefaultModules();

		$lateDefault = new \Prado\Web\THttpRequest();
		$acc->pubBootstrapModule(
			$lateDefault,
			TApplication::DEFAULT_REQUEST_ID,
			$acc->pubShouldRegisterDefault(\Prado\Web\THttpRequest::class)
		);

		$this->assertArrayNotHasKey(TApplication::DEFAULT_REQUEST_ID, $acc->getModules());
		$this->assertSame($configured, $acc->getModules()['configured_request']);
		$this->assertCount(1, $acc->getModules());
	}

	public function testLateDefault_afterSweep_idCollisionKeepsConfiguredModule(): void
	{
		// No same-type module exists, so the predicate asks to register, but a
		// configured module of another type holds the canonical ID and keeps it.
		$acc = $this->newAccessor();
		$configured = new AppBootstrapSpyModule();
		$configured->setID(TApplication::DEFAULT_SESSION_ID);
		PradoUnit::setProp($acc, '_modules', [TApplication::DEFAULT_SESSION_ID => $configured]);

		$acc->pubBootstrapDefaultModules();
		$this->assertTrue($acc->pubShouldRegisterDefault(\Prado\Web\THttpSession::class));

		$lateDefault = new \Prado\Web\THttpSession();
		$acc->pubBootstrapModule(
			$lateDefault,
			TApplication::DEFAULT_SESSION_ID,
			$acc->pubShouldRegisterDefault(\Prado\Web\THttpSession::class)
		);

		$this->assertSame($configured, $acc->getModules()[TApplication::DEFAULT_SESSION_ID]);
		$this->assertCount(1, $acc->getModules());
	}


	// =======================================================================
	// initApplication — STATE_INITIALIZED set after onInitComplete
	// =======================================================================

	private function newInitAccessor(): TApplicationBootstrapInitAccessor
	{
		$ref = new \ReflectionClass(TApplicationBootstrapInitAccessor::class);
		$acc = $ref->newInstanceWithoutConstructor();
		PradoUnit::setProp($acc, '_modules', []);
		PradoUnit::setProp($acc, '_lazyModules', []);
		return $acc;
	}

	public function testInitApplication_setsStateInitializedFlagOnCompletion(): void
	{
		$acc = $this->newInitAccessor();
		$this->assertFalse(
			$acc->hasStateFlag(TApplication::STATE_INITIALIZED),
			'Sanity: STATE_INITIALIZED should start clear'
		);

		$acc->pubInitApplication();

		$this->assertTrue(
			$acc->hasStateFlag(TApplication::STATE_INITIALIZED),
			'initApplication() must set STATE_INITIALIZED after onInitComplete returns'
		);
	}

	public function testInitApplication_setsBothBootstrapAndInitializedFlags(): void
	{
		$acc = $this->newInitAccessor();

		$acc->pubInitApplication();

		// bootstrapDefaultModules is part of the initApplication sequence,
		// so both bits should be set when initApplication returns.
		$combined = TApplication::STATE_DEFAULT_MODULES_BOOTSTRAPPED
			| TApplication::STATE_INITIALIZED;
		$this->assertTrue($acc->hasStateFlag($combined));
		$this->assertSame($combined, $acc->getStateFlags());
	}

	public function testInitApplication_initializedFlagSetAfterOnInitComplete(): void
	{
		$acc = $this->newInitAccessor();

		// Capture the flag value INSIDE the onInitComplete handler: must be
		// false there (the flag is set AFTER onInitComplete returns).
		$flagDuringOnInitComplete = null;
		$acc->attachEventHandler('onInitComplete', function () use ($acc, &$flagDuringOnInitComplete) {
			$flagDuringOnInitComplete = $acc->hasStateFlag(TApplication::STATE_INITIALIZED);
		});

		$acc->pubInitApplication();

		$this->assertFalse(
			$flagDuringOnInitComplete,
			'STATE_INITIALIZED must NOT be set yet while onInitComplete handlers are running'
		);
		$this->assertTrue(
			$acc->hasStateFlag(TApplication::STATE_INITIALIZED),
			'STATE_INITIALIZED must be set once initApplication returns'
		);
	}

	// =======================================================================
	// onConfiguration — thin event raise
	// =======================================================================

	public function testOnConfiguration_raisesEventToAttachedHandlers(): void
	{
		$acc = $this->newAccessor();

		$fired = false;
		$acc->attachEventHandler('onConfiguration', function () use (&$fired) {
			$fired = true;
		});

		$acc->onConfiguration();

		$this->assertTrue($fired);
	}
}
