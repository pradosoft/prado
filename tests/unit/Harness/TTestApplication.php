<?php

/**
 * TTestApplication class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness;

use Prado\Exceptions\TConfigurationException;
use Prado\Prado;
use Prado\TApplication;
use Prado\TApplicationMode;
use Prado\Test\Unit\Harness\Traits\TTestApplicationRestorationTrait;
use Prado\Test\Unit\PradoUnit;

/**
 * TTestApplication extends {@see TApplication} with test-friendly behaviour.
 *
 * Five things differ from the production class:
 *
 * **1. Full global-state safety.**
 * {@see TTestApplicationRestorationTrait::registerApplication()} snapshots the complete
 * static state of both {@see \Prado\Prado} and {@see \Prado\TComponent} — including the
 * singleton, all path aliases, the class-behavior registry, and the global event-handler
 * registry — before registering `$this`. {@see TTestApplicationRestorationTrait::restoreApplication()}
 * writes every field back via {@see PradoUnit::restoreStatic()}. This covers mutations
 * from the constructor, from `run()`, and from any module loaded during the test. Call
 * `restoreApplication()` from `tearDown()` in any test that constructs a
 * `TTestApplication`; the destructor calls it as a safety net if you forget.
 *
 * **2. Lightweight path resolution.**
 * {@see resolvePaths()} accepts any writable directory, creates the runtime
 * sub-directory if it is absent, and does not require or search for an
 * application configuration file. It does not create the versioned runtime
 * sub-directories that the production implementation adds.
 *
 * **3. Sane test defaults.**
 * `$basePath` defaults to {@see getDefaultBasePath()} and `$cacheConfig` defaults
 * to `false`, so a plain `new TTestApplication()` works without any setup.
 * The default base path is a directory in `sys_get_temp_dir()` that belongs to the
 * test process and is removed, with its `runtime/`, when the process ends.
 * The mode defaults to Debug ({@see DEFAULT_APPLICATION_MODE}); Normal and
 * Performance mode write a class fx-event cache into the runtime directory that
 * a later run reads back, so a test of those modes sets the mode itself.
 *
 * **4. Exit capture.**
 * {@see exit()} is overridden to store the exit code in {@see $capturedExitCode}
 * instead of terminating the process, letting tests assert on TExitException
 * paths without ending the test runner.
 *
 * **5. Application snapshot helpers.**
 * {@see snapshotApp()} and {@see restoreApp()} delegate to {@see PradoUnit} to
 * capture and restore every instance property on a `TApplication` (including
 * private ancestor properties) across the full class hierarchy.
 *
 * Typical usage:
 *
 * ```php
 * class MyTest extends PHPUnit\Framework\TestCase
 * {
 *     private TTestApplication $app;
 *
 *     protected function setUp(): void
 *     {
 *         $this->app = new TTestApplication();
 *     }
 *
 *     protected function tearDown(): void
 *     {
 *         $this->app->restoreApplication();
 *     }
 * }
 * ```
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.3.3
 */
class TTestApplication extends TApplication
{
	use TTestApplicationRestorationTrait;

	/**
	 * The harness application runs in Debug mode, so a test writes no fx-event cache.
	 */
	public const DEFAULT_APPLICATION_MODE = TApplicationMode::Debug;

	/**
	 * @var ?int Exit code passed to {@see exit()} by the last TExitException
	 *   caught in {@see run()}. Null until run() encounters a TExitException.
	 */
	public ?int $capturedExitCode = null;

	/**
	 * @var ?\Throwable Exception captured by {@see onError()} or any
	 *   override that intercepts non-exit errors. Null until such an error
	 *   is encountered.
	 */
	public ?\Throwable $capturedError = null;

	/** @var ?string The default base path, created by {@see getDefaultBasePath()}. */
	private static ?string $_defaultBasePath = null;

	/** @var ?int The process ID that created the default base path. */
	private static ?int $_defaultBasePathOwner = null;

	/**
	 * @var mixed In-memory configuration payload propagated to every
	 *   {@see TTestApplicationConfiguration} this application creates via
	 *   {@see newApplicationConfiguration()}. Defaults to `false`, in which
	 *   case configuration is read from disk as usual. Accepts the same
	 *   shapes {@see TApplicationConfiguration::readConfigurationFile()}
	 *   returns: `array`, {@see \Prado\Xml\TXmlDocument}, or `null`.
	 */
	private $_memoryConfiguration = false;

	/**
	 * Overrides {@see TApplication::APPLICATION_CONFIGURATION_CLASS} so
	 * {@see newApplicationConfiguration()} builds a test-aware parser.
	 * Downstream test subclasses can redeclare this constant again to swap
	 * in a further-customized parser.
	 */
	public const APPLICATION_CONFIGURATION_CLASS = TTestApplicationConfiguration::class;

	/**
	 * @return mixed In-memory configuration payload, or `false` when
	 *   configuration should be read from disk.
	 */
	public function getMemoryConfiguration()
	{
		return $this->_memoryConfiguration;
	}

	/**
	 * @param mixed $value In-memory configuration payload (`array`,
	 *   {@see \Prado\Xml\TXmlDocument}, or `null`), or `false` to read from disk.
	 */
	public function setMemoryConfiguration($value): void
	{
		$this->_memoryConfiguration = $value;
	}

	/**
	 * Constructor.
	 * @param ?string $basePath Application base path. Defaults to {@see getDefaultBasePath()}.
	 * @param bool $cacheConfig Whether to cache parsed configuration to a file.
	 *   Defaults to `false` — no cache file is written during unit tests.
	 * @param ?string $configType Configuration type constant. Defaults to
	 *   {@see TApplication::CONFIG_TYPE_XML}.
	 */
	public function __construct($basePath = null, $cacheConfig = false, $configType = null)
	{
		parent::__construct($basePath ?? static::getDefaultBasePath(), $cacheConfig, $configType);
	}

	/**
	 * Returns the default application base path of the test process.
	 *
	 * The first call creates `prado-test-app-<pid>-<random>` in `sys_get_temp_dir()` and
	 * registers {@see removeDefaultBasePath()} as a shutdown function. Every harness
	 * application in the process shares the directory and its `runtime/`.
	 * @return string The absolute path of the directory.
	 * @since 4.4.0
	 */
	public static function getDefaultBasePath(): string
	{
		if (self::$_defaultBasePath === null || !is_dir(self::$_defaultBasePath)) {
			$path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'prado-test-app-' . getmypid() . '-' . bin2hex(random_bytes(4));
			mkdir($path, 0o777, true);
			if (self::$_defaultBasePath === null) {
				register_shutdown_function([self::class, 'removeDefaultBasePath']);
			}
			self::$_defaultBasePath = realpath($path);
			self::$_defaultBasePathOwner = getmypid();
		}
		return self::$_defaultBasePath;
	}

	/**
	 * Removes the default base path and everything in it.
	 *
	 * Only the process that created the directory removes it, so a forked child that
	 * exits leaves the parent's directory in place.
	 * @since 4.4.0
	 */
	public static function removeDefaultBasePath(): void
	{
		if (self::$_defaultBasePath === null || self::$_defaultBasePathOwner !== getmypid()) {
			return;
		}
		static::removeTree(self::$_defaultBasePath);
	}

	/**
	 * Removes a directory and everything in it without following symbolic links.
	 * @param string $dir The directory to remove.
	 */
	private static function removeTree(string $dir): void
	{
		if (!is_dir($dir) || is_link($dir)) {
			return;
		}
		foreach (scandir($dir) as $entry) {
			if ($entry === '.' || $entry === '..') {
				continue;
			}
			$path = $dir . DIRECTORY_SEPARATOR . $entry;
			if (is_dir($path) && !is_link($path)) {
				static::removeTree($path);
			} else {
				@unlink($path);
			}
		}
		@rmdir($dir);
	}

	// =========================================================================
	// Application property snapshot / restore
	// =========================================================================

	/**
	 * Captures a snapshot of every instance property on a `TApplication`.
	 *
	 * Delegates to {@see PradoUnit::snapshot()} so the full class hierarchy
	 * (including private properties declared in `TApplication` and any ancestor)
	 * is covered. Pass an explicit `$propNames` list to capture only a subset.
	 *
	 * The returned array can be passed directly to {@see restoreApp()}.
	 *
	 * ```php
	 * $snap = TTestApplication::snapshotApp();
	 * // ... exercise code that mutates the app ...
	 * TTestApplication::restoreApp($snap);
	 * ```
	 *
	 * @param TApplication|null $app    Instance to snapshot; defaults to the
	 *   current global singleton ({@see Prado::getApplication()}).
	 * @param string[]          $propNames Optional list of property names to
	 *   capture. When empty every non-static instance property is captured.
	 * @return array<string, mixed> Snapshot map of property name to value.
	 */
	public static function snapshotApp(?TApplication $app = null, array $propNames = []): array
	{
		return PradoUnit::snapshot($app ?? Prado::getApplication(), $propNames);
	}

	/**
	 * Restores `TApplication` instance properties from a snapshot produced by
	 * {@see snapshotApp()}.
	 *
	 * Only the properties present in `$snapshot` are written back, so a
	 * partial snapshot (captured with an explicit `$propNames` list) is safe.
	 *
	 * @param array<string, mixed> $snapshot Snapshot previously returned by snapshotApp().
	 * @param TApplication|null    $app      Instance to restore; defaults to the
	 *   current global singleton.
	 */
	public static function restoreApp(array $snapshot, ?TApplication $app = null): void
	{
		PradoUnit::restore($app ?? Prado::getApplication(), $snapshot);
	}

	/**
	 * Stores `$exitCode` in {@see $capturedExitCode} instead of terminating the process.
	 * @param int $exitCode exit status that would have been passed to the OS.
	 */
	protected function exit(int $exitCode): void
	{
		$this->capturedExitCode = $exitCode;
	}

	/**
	 * Constructs a fresh {@see TTestApplicationConfiguration} and seeds it
	 * with this application's {@see getMemoryConfiguration}. Tests that set
	 * a memory payload on the application get it forwarded into every
	 * configuration object the framework creates — initial config, recursive
	 * includes, and per-service nested configs.
	 * @return TTestApplicationConfiguration the seeded configuration parser.
	 */
	protected function newApplicationConfiguration()
	{
		$config = parent::newApplicationConfiguration();
		$config->setMemoryConfiguration($this->getMemoryConfiguration());
		return $config;
	}

	/**
	 * Resolves the application base and runtime paths for a test environment.
	 *
	 * Unlike {@see TApplication::resolvePaths()}, this method:
	 * - Accepts any writable directory — the standard PRADO directory layout is
	 *   not required.
	 * - Does not search for an application configuration file.
	 * - Delegates runtime path creation to {@see resolveRuntimePath()}.
	 *
	 * @param string $basePath Absolute path to a writable directory to use as
	 *   the application base.
	 * @throws TConfigurationException if `$basePath` is not a directory or the
	 *   runtime sub-directory cannot be created.
	 */
	protected function resolvePaths($basePath): void
	{
		if (!is_dir($basePath)) {
			throw new TConfigurationException('application_basepath_invalid', $basePath);
		}

		$this->setBasePath($basePath);
		$this->setRuntimePathDirect($this->resolveRuntimePath($basePath, null));
	}

	/**
	 * Creates and returns the runtime sub-directory for a test environment.
	 * Creates `runtime/` inside `$basePath` when it is absent. Versioned
	 * sub-directories are not created — tests share a single flat runtime dir.
	 *
	 * @param string $basePath the validated application base path.
	 * @param string|null $configFile ignored in the test environment.
	 * @return string absolute path to the runtime directory.
	 * @throws TConfigurationException if the runtime sub-directory cannot be
	 *   created.
	 */
	protected function resolveRuntimePath(string $basePath, ?string $configFile): string
	{
		$runtimePath = $basePath . DIRECTORY_SEPARATOR . static::RUNTIME_PATH;
		if (!is_dir($runtimePath)) {
			if (@mkdir($runtimePath, 0777, true) === false) {
				throw new TConfigurationException('application_runtimepath_failed', $runtimePath);
			}
			@chmod($runtimePath, Prado::getDefaultDirPermissions());
		}
		return $runtimePath;
	}
}
