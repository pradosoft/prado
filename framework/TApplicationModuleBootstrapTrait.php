<?php

/**
 * TApplicationModuleBootstrapTrait class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TErrorHandler;
use Prado\I18N\TGlobalization;
use Prado\Security\TSecurityManager;
use Prado\Web\{THttpRequest, THttpResponse, THttpSession};
use Prado\Web\TAssetManager;
use Prado\Web\UI\TTemplateManager;
use Prado\Web\UI\TThemeManager;

/**
 * TApplicationModuleBootstrapTrait holds {@see TApplication}'s module-bootstrap
 * surface: the shared four-phase module lifecycle runner, the bootstrap-and-register
 * step, and the default-core-module enrolment sweep. It is mixed into
 * {@see TApplication} and uses the host's module registry (`$_modules`), state
 * flags, and the `get*Direct()` default-module accessors.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
trait TApplicationModuleBootstrapTrait
{
	/**
	 * Runs the four post-construction lifecycle phases on `$module`:
	 *  - `dyPreInit($config)`
	 *  - dependency resolution via {@see resolveModuleDependencies()}
	 *  - `init($config)`
	 *  - `dyPostInit($config)`
	 *
	 * Single source of truth for both the lazy-load path in
	 * {@see getModule()} and {@see bootstrapModule()}.
	 * @param IModule $module the module to bring online.
	 * @param mixed   $config configuration forwarded to every phase; `null`
	 *   for default-bootstrapped modules.
	 * @throws TConfigurationException when a required dependency is missing.
	 * @since 4.4.0
	 */
	protected function runModuleLifecycle(IModule $module, mixed $config): void
	{
		$isComponent = $module instanceof TComponent;
		if ($isComponent) {
			$module->dyPreInit($config);
		}
		$this->resolveModuleDependencies($module);
		$module->init($config);
		if ($isComponent) {
			$module->dyPostInit($config);
		}
	}

	/**
	 * Brings the init-pass dependencies of `$module` online before its
	 * {@see IModule::init()}. Each dependency from
	 * {@see collectModuleDependencies()} is handled by one rule:
	 *  - registered → loaded through {@see getModule()}, which force-loads a lazy module
	 *  - not registered and required → {@see TConfigurationException}
	 *  - not registered and advisory → skipped
	 *
	 * {@see runModuleLifecycle()} applies the rule to lazy and default modules;
	 * {@see applyConfiguration()} applies it to eagerly loaded modules.
	 * @param IModule $module the module about to be initialized.
	 * @throws TConfigurationException `application_module_required_dep_missing`
	 *   when a required dependency is not registered.
	 * @since 4.4.0
	 */
	protected function resolveModuleDependencies(IModule $module): void
	{
		foreach ($this->collectModuleDependencies($module, false)['deps'] as $dep) {
			if (!array_key_exists($dep['id'], $this->_modules)) {
				if ($dep['required']) {
					throw new TConfigurationException(
						'application_module_required_dep_missing',
						$module->getID(),
						$dep['id']
					);
				}
				continue;
			}
			$this->getModule($dep['id']);
		}
	}

	/**
	 * Assigns the module's ID, runs its lifecycle via
	 * {@see runModuleLifecycle()}, and, when `$register` is true, registers it
	 * through {@see registerDefaultModule()}; a module already registered under
	 * the ID keeps it.
	 * @param IModule $module   freshly-constructed module instance.
	 * @param string  $id       ID to assign.
	 * @param bool    $register register after the lifecycle; `true` by default.
	 * @throws TConfigurationException when a required dependency is missing.
	 * @since 4.4.0
	 */
	protected function bootstrapModule(IModule $module, string $id, bool $register = true): void
	{
		$module->setID($id);
		$this->runModuleLifecycle($module, null);
		if ($register) {
			$this->registerDefaultModule($module);
		}
	}

	/**
	 * Registers a default module in `$_modules` under its ID when the ID is free.
	 * {@see setModule()} refuses a duplicate ID; a default yields instead. A module
	 * the configuration registers under the ID, loaded or pending as lazy, keeps
	 * the ID and stays the result of {@see getModule()}; the default remains
	 * available through its accessor, such as {@see getSession()}.
	 * @param IModule $module the default module to register.
	 * @return bool whether the module was registered.
	 * @since 4.4.0
	 */
	protected function registerDefaultModule(IModule $module): bool
	{
		$id = $module->getID();
		if (array_key_exists($id, $this->_modules)) {
			return false;
		}
		$this->_modules[$id] = $module;
		return true;
	}

	/**
	 * Returns true when {@see bootstrapModule()} should register a
	 * default-core module of `$type`: the
	 * {@see STATE_DEFAULT_MODULES_BOOTSTRAPPED} flag is set AND no
	 * same-type module is already in `$_modules`. An ID collision is
	 * resolved by {@see registerDefaultModule()}.
	 * @param string $type FQN of the default's canonical class.
	 * @since 4.4.0
	 */
	protected function shouldRegisterDefault(string $type): bool
	{
		return $this->hasStateFlag(static::STATE_DEFAULT_MODULES_BOOTSTRAPPED)
			&& empty($this->getModulesByType($type));
	}

	/**
	 * Registers each instanced default-core module through
	 * {@see registerDefaultModule()} unless a same-type module is already
	 * registered; never instantiates. Sets
	 * {@see STATE_DEFAULT_MODULES_BOOTSTRAPPED} on completion so later
	 * defaults register immediately via {@see bootstrapModule()}.
	 * @since 4.4.0
	 */
	protected function bootstrapDefaultModules(): void
	{
		$defaults = [
			static::DEFAULT_REQUEST_ID => [THttpRequest::class,    $this->getRequestDirect()],
			static::DEFAULT_RESPONSE_ID => [THttpResponse::class,   $this->getResponseDirect()],
			static::DEFAULT_SESSION_ID => [THttpSession::class,    $this->getSessionDirect()],
			static::DEFAULT_ERROR_HANDLER_ID => [TErrorHandler::class,   $this->getErrorHandlerDirect()],
			static::DEFAULT_SECURITY_MANAGER_ID => [TSecurityManager::class, $this->getSecurityManagerDirect()],
			static::DEFAULT_ASSET_MANAGER_ID => [TAssetManager::class,   $this->getAssetManagerDirect()],
			static::DEFAULT_GLOBALIZATION_ID => [TGlobalization::class,  $this->getGlobalizationDirect()],
			static::DEFAULT_TEMPLATE_MANAGER_ID => [TTemplateManager::class, $this->getTemplateManagerDirect()],
			static::DEFAULT_THEME_MANAGER_ID => [TThemeManager::class,   $this->getThemeManagerDirect()],
		];
		foreach ($defaults as $id => [$type, $module]) {
			if ($module === null) {
				continue;
			}
			if (!empty($this->getModulesByType($type))) {
				continue;
			}
			$this->registerDefaultModule($module);
		}
		$this->setStateFlag(static::STATE_DEFAULT_MODULES_BOOTSTRAPPED);
	}
}
