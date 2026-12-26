<?php

/**
 * TAssetBundleManager class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\TApplication;
use Prado\TModule;
use Prado\Web\Services\TPageService;
use Prado\Web\UI\TClientScriptManager;
use Prado\Xml\TXmlElement;

/**
 * TAssetBundleManager class.
 *
 * TAssetBundleManager is the registry of the {@see TAssetBundle} definitions of an
 * application. It loads the definitions, applies the overrides of the configuration, and
 * resolves a bundle to the list of bundles to load.
 *
 * The manager works without configuration: {@see getInstance()} returns the configured
 * module, or creates a manager that holds the framework packages.
 *
 * ```xml
 * <module id="bundles" class="Prado\Web\TAssetBundleManager">
 *     <bundle id="charts" Folder="Application.assets.charts" Requires="jquery">
 *         <script path="charts.js" />
 *         <stylesheet path="charts.css" />
 *         <stylesheet path="charts-print.css" media="print" />
 *     </bundle>
 *     <bundle id="jquery" BaseUrl="https://cdn.example.com/jquery/3.7.1">
 *         <script path="jquery.min.js" integrity="sha384-..." />
 *     </bundle>
 *     <bundle id="tinymce" Enabled="false" />
 * </module>
 * ```
 *
 * The PHP configuration has the same content:
 *
 * ```php
 * 'bundles' => [
 *     'class' => 'Prado\Web\TAssetBundleManager',
 *     'bundles' => [
 *         'charts' => [
 *             'properties' => ['Folder' => 'Application.assets.charts', 'Requires' => 'jquery'],
 *             'scripts' => [['path' => 'charts.js']],
 *             'stylesheets' => [['path' => 'charts.css'], ['path' => 'charts-print.css', 'media' => 'print']],
 *         ],
 *     ],
 * ],
 * ```
 *
 * ## Sources
 *
 * The definitions load once, on the first lookup, in this order:
 *
 * 1. The script and style packages of {@see TClientScriptManager}, with the result of
 *    `fxLoadPradoJavascript`. A script package keeps its name. A style package has the ID
 *    `style:<name>`. The dependency list of a package, less the package, is its
 *    {@see TAssetBundle::getRequires() Requires}.
 * 2. Plugins, through the global event `fxLoadAssetBundles`. The sender is the manager,
 *    and a handler calls {@see addBundle()}.
 * 3. The `<bundle>` elements of the configuration.
 *
 * | Configured bundle | Result |
 * |---|---|
 * | the ID is new | defines a bundle |
 * | the ID exists | sets the attributes that are present and keeps the others |
 * | the ID exists, with `<script>` elements | replaces the script list; `<stylesheet>` elements replace the stylesheets |
 * | the ID exists, with a `class` | replaces the definition |
 *
 * ## Resolution
 *
 * {@see resolve()} lists a bundle after the bundles it requires, each once.
 *
 * | Condition | Result |
 * |---|---|
 * | two bundles require a third | it loads once, at its first place |
 * | a bundle requires an unknown ID | {@see TConfigurationException} |
 * | the requirements form a cycle | {@see TConfigurationException} with the path, such as `a > b > a` |
 * | a cycle among imported packages | the repeated package is skipped |
 * | a required bundle is disabled | it is skipped, and the dependent loads |
 *
 * ## Shared Folders
 *
 * {@see TAssetManager} publishes a folder into one directory whatever the filters, so the
 * bundles that share a folder publish it with one filter set:
 *
 * | Filters of the bundles sharing a folder | Result |
 * |---|---|
 * | the same | published with them |
 * | one bundle has none | published without filters |
 * | different, and none is empty | {@see TConfigurationException} |
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TAssetBundleManager extends TModule
{
	/** The prefix of the ID of an imported style package. */
	public const STYLE_PREFIX = 'style:';

	/** @var ?\WeakMap<TApplication, TAssetBundleManager> the manager of each application */
	private static ?\WeakMap $_instances = null;

	/** @var array<string, TAssetBundle> the definitions, by ID */
	private array $_bundles = [];

	/** @var array<string, array> the bundle configurations of the module, by ID */
	private array $_config = [];

	/** @var bool whether the definitions are loaded, or loading */
	private bool $_loaded = false;

	/** @var array<string, TAssetBundle[]> the resolved bundles, by the ID resolved */
	private array $_resolved = [];

	/** @var array<string, string[]> the requirements each imported package had at import, by ID */
	private array $_packageRequires = [];

	/** @var array<string, array{0: bool, 1: \Throwable}> the error of an imported package, thrown
	 *   when it is resolved, with whether the error is in its stylesheets */
	private array $_packageErrors = [];

	/** @var array<int, array{0: bool, 1: string, 2: TAssetBundleFile}> by the object ID of each
	 *   imported file: whether it is a stylesheet, its package path such as `prado/prado.js`, and the file */
	private array $_packageFiles = [];

	/** @var ?array<string, array> the bundles using each folder: lists of `[id, only, except]` by {@see folderKey()} */
	private ?array $_folderUsers = null;

	/**
	 * Initializes the module. The `<bundle>` elements are kept for {@see ensureLoaded()}, and
	 * the module becomes the manager of the application.
	 * @param null|array|TXmlElement $config the module configuration
	 */
	public function init($config)
	{
		foreach ($this->normalizeConfig($config) as $id => $bundle) {
			$this->_config[$id] = $bundle;
		}
		if (($app = $this->getApplication()) !== null) {
			self::getInstances()[$app] = $this;
		}
		parent::init($config);
	}

	/**
	 * Returns the bundle manager of the application: the manager that initialized last,
	 * else the first configured module of this class, else a new manager without
	 * configuration. Without an application each call returns a new manager.
	 * @return TAssetBundleManager the manager of the application
	 */
	public static function getInstance(): TAssetBundleManager
	{
		if (($app = Prado::getApplication()) === null) {
			return new self();
		}
		$instances = self::getInstances();
		if (!isset($instances[$app])) {
			foreach ($app->getModulesByType(self::class) as $id => $module) {
				if (($module ?? $app->getModule($id)) instanceof self && isset($instances[$app])) {
					return $instances[$app];
				}
			}
			$manager = new self();
			$manager->init(null);
		}
		return $instances[$app];
	}

	/**
	 * @return \WeakMap<TApplication, TAssetBundleManager> the manager of each application
	 */
	private static function getInstances(): \WeakMap
	{
		return self::$_instances ??= new \WeakMap();
	}

	/**
	 * Converts a module configuration to the PHP form: bundle configurations by ID, each
	 * with the optional keys `class`, `properties`, `scripts`, and `stylesheets`.
	 *
	 * | Form | Accepted |
	 * |---|---|
	 * | XML | `<bundle>` children with `<script>` and `<stylesheet>` children |
	 * | PHP | the key `bundles`: bundle arrays by ID, or a list of bundle arrays with an `id` |
	 *
	 * @param mixed $config the module configuration, a PHP array or an XML element
	 * @throws TConfigurationException when the configuration has another element or key, a
	 *   bundle is no array, or a bundle has no valid ID
	 * @return array<string, array> the bundle configurations by ID
	 */
	protected function normalizeConfig($config): array
	{
		$bundles = [];
		if ($config instanceof TXmlElement) {
			foreach ($config->getElements() as $element) {
				$bundles[] = $this->normalizeBundleElement($element);
			}
		} elseif (is_array($config)) {
			if (($unknown = array_diff(array_keys($config), ['bundles', 'class', 'properties'])) !== []) {
				throw new TConfigurationException('assetbundle_config_invalid', '', "unknown key '" . reset($unknown) . "'; use 'bundles'.");
			}
			if (!is_array($config['bundles'] ?? [])) {
				throw new TConfigurationException('assetbundle_config_invalid', '', "'bundles' is an array of bundle arrays by ID.");
			}
			foreach ($config['bundles'] ?? [] as $id => $bundle) {
				if (!is_array($bundle)) {
					throw new TConfigurationException('assetbundle_config_invalid', $id, 'a bundle is an array.');
				}
				$bundle += isset($bundle['id']) || is_int($id) && array_is_list($config['bundles']) ? [] : ['id' => (string) $id];
				if (($unknown = array_diff(array_keys($bundle), ['id', 'class', 'properties', 'scripts', 'stylesheets'])) !== []) {
					throw new TConfigurationException('assetbundle_config_invalid', $bundle['id'] ?? $id, "unknown key '" . reset($unknown) . "'; use 'class', 'properties', 'scripts', or 'stylesheets'.");
				}
				$bundles[] = $bundle;
			}
		}
		$result = [];
		foreach ($bundles as $bundle) {
			$id = $bundle['id'] ?? '';
			if (!is_string($id) || !preg_match(TAssetBundle::ID_PATTERN, $id)) {
				throw new TConfigurationException('assetbundle_id_invalid', is_scalar($id) ? $id : get_debug_type($id));
			}
			unset($bundle['id']);
			if (!is_array($bundle['properties'] ?? [])) {
				throw new TConfigurationException('assetbundle_config_invalid', $id, "'properties' is an array.");
			}
			if (isset($result[$id])) {
				$properties = array_merge($result[$id]['properties'] ?? [], $bundle['properties'] ?? []);
				$bundle = ['properties' => $properties] + $bundle + $result[$id];
			}
			$result[$id] = $bundle;
		}
		return $result;
	}

	/**
	 * Converts a `<bundle>` element to the PHP form of a bundle configuration.
	 * @param TXmlElement $element a child element of the module configuration
	 * @throws TConfigurationException when the element is no `<bundle>`, or has a child that
	 *   is no `<script>` or `<stylesheet>`
	 * @return array the bundle configuration, with its `id`
	 */
	private function normalizeBundleElement(TXmlElement $element): array
	{
		if ($element->getTagName() !== 'bundle') {
			throw new TConfigurationException('assetbundle_config_invalid', '', "unknown element '" . $element->getTagName() . "'; use 'bundle'.");
		}
		$properties = $element->getAttributes()->toArray();
		$bundle = [];
		foreach (['id', 'class'] as $key) {
			foreach ($properties as $name => $value) {
				if (strcasecmp($name, $key) === 0) {
					$bundle[$key] = $value;
					unset($properties[$name]);
				}
			}
		}
		$bundle['properties'] = $properties;
		foreach ($element->getElements() as $child) {
			$key = ['script' => 'scripts', 'stylesheet' => 'stylesheets'][$child->getTagName()] ?? null;
			if ($key === null) {
				throw new TConfigurationException('assetbundle_config_invalid', $bundle['id'] ?? '', "unknown element '" . $child->getTagName() . "'; use 'script' or 'stylesheet'.");
			}
			$bundle[$key][] = $child->getAttributes()->toArray();
		}
		return $bundle;
	}

	/**
	 * Loads the definitions on the first call: the packages, the bundles of the plugins,
	 * then the configuration. A load that throws leaves the manager without definitions, and
	 * the next call loads again.
	 */
	protected function ensureLoaded(): void
	{
		if ($this->_loaded) {
			return;
		}
		$this->_loaded = true;
		try {
			$this->importPackages();
			$this->raiseEvent('fxLoadAssetBundles', $this, null);
			foreach ($this->_config as $id => $config) {
				$this->configureBundle($id, $config);
			}
		} catch (\Throwable $e) {
			$this->_bundles = $this->_resolved = $this->_packageRequires = $this->_packageErrors = [];
			$this->_packageFiles = [];
			$this->_folderUsers = null;
			$this->_loaded = false;
			throw $e;
		}
	}

	/**
	 * Imports the script and style packages of the client script manager as bundles.
	 */
	protected function importPackages(): void
	{
		$class = $this->getClientScriptManagerClass();
		$this->importPackageSet('', $class::getPradoScriptsFolders(), $class::getPradoPackages(), $class::getPradoScripts(), false);
		$this->importPackageSet(self::STYLE_PREFIX, $class::getPradoStylesFolders(), $class::getPradoStylePackages(), $class::getPradoStyles(), true);
	}

	/**
	 * Imports one set of packages. Each name with files or a dependency list becomes a
	 * bundle. Each file has the folder of its package as its own folder, since a package
	 * takes files from several folders. A file with an unknown folder key or an invalid path
	 * is left out, and its error is thrown when the package is resolved. A script package
	 * whose name starts with the {@see STYLE_PREFIX} is not imported.
	 * @param string $prefix the prefix of the bundle IDs
	 * @param array $folders the namespaces of the package folders, by folder key
	 * @param array $packages the file paths of each package, such as `prado/prado.js`
	 * @param array $dependencies the dependency list of each package
	 * @param bool $styles whether the files are stylesheets
	 */
	protected function importPackageSet(string $prefix, array $folders, array $packages, array $dependencies, bool $styles): void
	{
		foreach (array_keys($packages + $dependencies) as $name) {
			$id = $prefix . $name;
			if (isset($this->_bundles[$id]) || (!$styles && str_starts_with((string) $name, self::STYLE_PREFIX))) {
				continue;
			}
			$bundle = new TAssetBundle();
			foreach ((array) ($packages[$name] ?? []) as $packageFile) {
				[$base, $path] = explode('/', (string) $packageFile, 2) + [1 => ''];
				if (!isset($folders[$base])) {
					$this->_packageErrors[$id] = [$styles, new TInvalidOperationException('csmanager_pradostyle_invalid', $base)];
					continue;
				}
				if (!TAssetBundleFile::isValidPath($path)) {
					$this->_packageErrors[$id] = [$styles, new TInvalidDataValueException('assetbundle_path_invalid', $packageFile)];
					continue;
				}
				$file = new TAssetBundleFile(['Path' => $path, 'Folder' => $folders[$base]]);
				$this->_packageFiles[spl_object_id($file)] = [$styles, (string) $packageFile, $file];
				$styles ? $bundle->addStyleSheet($file) : $bundle->addScript($file);
			}
			$requires = [];
			foreach ((array) ($dependencies[$name] ?? []) as $dependency) {
				if ((string) $dependency !== (string) $name) {
					$requires[] = $prefix . $dependency;
				}
			}
			$bundle->setRequires($requires);
			$this->_packageRequires[$id] = $bundle->getRequires();
			$this->storeBundle($id, $bundle);
		}
	}

	/**
	 * Returns the package path an imported file has in the package arrays.
	 * {@see TClientScriptManager} resolves the folder of such a file as it resolves a package file.
	 * @param TAssetBundleFile $file a script or stylesheet
	 * @return ?array{0: bool, 1: string} whether the file is a stylesheet and its package path,
	 *   such as `prado/prado.js`; null for a file that was not imported
	 */
	public function getPackageFile(TAssetBundleFile $file): ?array
	{
		$package = $this->_packageFiles[spl_object_id($file)] ?? null;
		return $package !== null && $package[2] === $file ? [$package[0], $package[1]] : null;
	}

	/**
	 * Returns the client script manager class whose packages are imported: the class of the
	 * page service, or {@see TClientScriptManager}.
	 * @return class-string<TClientScriptManager> the client script manager class
	 */
	protected function getClientScriptManagerClass(): string
	{
		$service = $this->getApplication()?->getService();
		if ($service instanceof TPageService) {
			$class = Prado::usingClass($service->getClientScriptManagerClass());
			if (is_string($class) && is_a($class, TClientScriptManager::class, true)) {
				return $class;
			}
		}
		return TClientScriptManager::class;
	}

	/**
	 * Applies one bundle of the configuration: it defines a bundle, or overrides the
	 * definition that has the ID.
	 * @param string $id the bundle ID
	 * @param array $config the bundle configuration, with the optional keys `class`,
	 *   `properties`, `scripts`, and `stylesheets`
	 * @throws TConfigurationException when the class is not a {@see TAssetBundle}, or a
	 *   property, script, or stylesheet has a value of the wrong type
	 * @throws \Prado\Exceptions\TException when a value is invalid, as its setter documents
	 */
	protected function configureBundle(string $id, array $config): void
	{
		$class = $config['class'] ?? null;
		try {
			if (($bundle = $this->_bundles[$id] ?? null) === null || $class !== null) {
				$bundle = Prado::createComponent($class ?? TAssetBundle::class);
				if (!($bundle instanceof TAssetBundle)) {
					throw new TConfigurationException('assetbundle_class_invalid', $id, $class);
				}
				unset($this->_packageRequires[$id], $this->_packageErrors[$id]);
				$this->storeBundle($id, $bundle);
			}
			foreach ($config['properties'] ?? [] as $name => $value) {
				$bundle->setSubProperty($name, $value);
			}
			if (array_key_exists('scripts', $config)) {
				$bundle->setScripts($config['scripts']);
				$this->clearPackageError($id, false);
			}
			if (array_key_exists('stylesheets', $config)) {
				$bundle->setStyleSheets($config['stylesheets']);
				$this->clearPackageError($id, true);
			}
		} catch (\Prado\Exceptions\TPhpErrorException | \Error $e) {
			throw new TConfigurationException('assetbundle_config_invalid', $id, $e->getMessage());
		}
	}

	/**
	 * Removes the error of an imported package when the file list that has it is replaced.
	 * @param string $id the bundle ID
	 * @param bool $styles whether the stylesheets are replaced, else the scripts
	 */
	private function clearPackageError(string $id, bool $styles): void
	{
		if (($this->_packageErrors[$id][0] ?? null) === $styles) {
			unset($this->_packageErrors[$id]);
		}
	}

	/**
	 * Stores a definition under an ID and makes this manager its manager.
	 * @param string $id the bundle ID
	 * @param TAssetBundle $bundle the definition
	 */
	private function storeBundle(string $id, TAssetBundle $bundle): void
	{
		if ($bundle->getID() !== $id) {
			$bundle->setID($id);
		}
		$bundle->setManager($this);
		$this->_bundles[$id] = $bundle;
		$this->_folderUsers = null;
	}

	/**
	 * Adds a definition.
	 * @param TAssetBundle $bundle the bundle, with its ID set
	 * @throws TInvalidDataValueException when the ID is empty or has a character that is no
	 *   letter, digit, `.`, `-`, or `_`
	 * @throws TInvalidOperationException when the manager has a bundle with the ID
	 */
	public function addBundle(TAssetBundle $bundle): void
	{
		$this->ensureLoaded();
		if (!preg_match(TAssetBundle::ID_PATTERN, $id = $bundle->getID())) {
			throw new TInvalidDataValueException('assetbundle_id_invalid', $id);
		}
		if (isset($this->_bundles[$id])) {
			throw new TInvalidOperationException('assetbundle_id_duplicate', $id);
		}
		$this->storeBundle($id, $bundle);
	}

	/**
	 * @param string $id the bundle ID
	 * @return bool whether the manager has a definition with the ID
	 */
	public function hasBundle(string $id): bool
	{
		$this->ensureLoaded();
		return isset($this->_bundles[$id]);
	}

	/**
	 * Returns a definition. A definition that is not resolved yet can be changed.
	 * @param string $id the bundle ID
	 * @throws TInvalidOperationException when the manager has no bundle with the ID
	 * @return TAssetBundle the definition
	 */
	public function getBundle(string $id): TAssetBundle
	{
		$this->ensureLoaded();
		if (!isset($this->_bundles[$id])) {
			throw new TInvalidOperationException('assetbundle_unknown', $id);
		}
		return $this->_bundles[$id];
	}

	/**
	 * @return array<string, TAssetBundle> the definitions, by ID
	 */
	public function getBundles(): array
	{
		$this->ensureLoaded();
		return $this->_bundles;
	}

	/**
	 * Lists a bundle and the bundles it requires, in load order. Each requirement is
	 * listed in its declared order, after its own requirements, and once. The definitions
	 * that were looked at are fixed, the disabled ones included.
	 * @param string $id the bundle ID
	 * @throws TInvalidOperationException when the manager has no bundle with the ID
	 * @throws TConfigurationException when a bundle requires an unknown ID, the requirements
	 *   form a cycle, a file has no path, or a relative file has neither a folder nor a base URL
	 * @return TAssetBundle[] the enabled bundles to load, the bundle itself last; empty when it is disabled
	 */
	public function resolve(string $id): array
	{
		$this->ensureLoaded();
		if (!isset($this->_resolved[$id])) {
			if (!isset($this->_bundles[$id])) {
				throw new TInvalidOperationException('assetbundle_unknown', $id);
			}
			$order = $path = $seen = [];
			$this->collect($id, $path, $order, $seen);
			foreach ($seen as $bundle) {
				$bundle->markResolved();
			}
			$this->_folderUsers = null;
			$this->_resolved[$id] = array_values($order);
		}
		return $this->_resolved[$id];
	}

	/**
	 * Adds a bundle to the load order, after the bundles it requires.
	 * @param string $id the bundle to add
	 * @param array<string, true> $path the bundles being added that led to this one, in order
	 * @param array<string, TAssetBundle> $order the load order so far, by ID
	 * @param array<string, TAssetBundle> $seen the bundles looked at so far, by ID
	 * @throws TConfigurationException when the ID is unknown, the path is a cycle, or a
	 *   file of the bundle has no path or no source
	 */
	private function collect(string $id, array &$path, array &$order, array &$seen): void
	{
		if (isset($order[$id])) {
			return;
		}
		if (isset($path[$id])) {
			$ids = array_keys($path);
			$cycle = array_slice($ids, (int) array_search($id, $ids, true));
			if ($this->isPackageCycle($cycle)) {
				return;
			}
			throw new TConfigurationException('assetbundle_requires_cycle', implode(' > ', [...$cycle, $id]));
		}
		if (($bundle = $this->_bundles[$id] ?? null) === null) {
			throw new TConfigurationException('assetbundle_requires_unknown', array_key_last($path), $id);
		}
		$seen[$id] = $bundle;
		if (!$bundle->getEnabled()) {
			return;
		}
		if (isset($this->_packageErrors[$id])) {
			throw $this->_packageErrors[$id][1];
		}
		$this->assertFilesHaveSource($bundle);
		$path[$id] = true;
		foreach ($bundle->getRequires() as $required) {
			$this->collect($required, $path, $order, $seen);
		}
		unset($path[$id]);
		$order[$id] = $bundle;
	}

	/**
	 * Returns whether a cycle has only imported packages with the requirements they were
	 * imported with. The package system ends such a cycle at the repeated package.
	 * @param string[] $cycle the IDs of the bundles of the cycle
	 * @return bool whether each bundle is an unchanged imported package
	 */
	private function isPackageCycle(array $cycle): bool
	{
		foreach ($cycle as $id) {
			if (!isset($this->_packageRequires[$id]) || $this->_packageRequires[$id] !== $this->_bundles[$id]->getRequires()) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Checks that each file of a bundle has a path, and that each relative file has a
	 * folder or the base URL of the bundle.
	 * @param TAssetBundle $bundle the bundle
	 * @throws TConfigurationException when a file has no path, or a relative file has no source
	 */
	private function assertFilesHaveSource(TAssetBundle $bundle): void
	{
		$hasSource = $bundle->getBaseUrl() !== '' || $bundle->getFolder() !== '';
		foreach ([...$bundle->getScripts(), ...$bundle->getStyleSheets()] as $file) {
			if ($file->getPath() === '') {
				throw new TConfigurationException('assetbundle_config_invalid', $bundle->getID(), 'a script or stylesheet has no path.');
			}
			if (!$hasSource && !$file->getIsAbsolute() && $file->getFolder() === '') {
				throw new TConfigurationException('assetbundle_source_missing', $bundle->getID(), $file->getPath());
			}
		}
	}

	/**
	 * Returns the filters a folder is published with, from the enabled bundles that use it.
	 * Two spellings of one directory are one folder.
	 * @param string $folder the directory, as {@see TAssetBundle::getFolderPath()} gives it
	 * @param ?TAssetBundle $for a bundle that uses the folder although it is disabled or the
	 *   manager does not hold it, as in {@see TAssetBundle::getFileUrl()}
	 * @throws TConfigurationException when two bundles give the folder different filters
	 *   and no bundle uses it without filters
	 * @return array the `only` and `except` options of {@see TAssetManager::publish()}; empty for no filter
	 */
	public function getFolderFilters(string $folder, ?TAssetBundle $for = null): array
	{
		$this->ensureLoaded();
		if ($for !== null && !$for->getIsResolved()) {
			$this->_folderUsers = null;
		}
		$users = $this->getFolderUsers()[static::folderKey($folder)] ?? [];
		if ($for !== null && (!$for->getEnabled() || ($this->_bundles[$for->getID()] ?? null) !== $for)) {
			$users = [...$users, ...($this->getBundleFolders($for)[static::folderKey($folder)] ?? [])];
		}
		foreach ($users as [, $only, $except]) {
			if ($only === null && $except === null) {
				return [];
			}
		}
		$filters = $first = null;
		foreach ($users as [$id, $only, $except]) {
			$options = array_filter(['only' => $only, 'except' => $except], fn ($patterns) => $patterns !== null);
			if ($filters === null) {
				[$filters, $first] = [$options, $id];
			} elseif ($filters !== $options) {
				throw new TConfigurationException('assetbundle_filter_conflict', $folder, $first, $id);
			}
		}
		return $filters ?? [];
	}

	/**
	 * @param string $folder a directory
	 * @return string the key of the directory in the table of folder users: its real path, or
	 *   the directory as given when it does not exist
	 */
	protected static function folderKey(string $folder): string
	{
		return ($real = realpath($folder)) === false ? $folder : $real;
	}

	/**
	 * Returns the bundles using each folder: the enabled bundles of the manager. The table
	 * is built again after a definition is added or resolved.
	 * @return array<string, array> lists of `[id, only, except]`, by {@see folderKey()}
	 */
	private function getFolderUsers(): array
	{
		if ($this->_folderUsers === null) {
			$this->_folderUsers = [];
			foreach ($this->_bundles as $bundle) {
				if ($bundle->getEnabled()) {
					foreach ($this->getBundleFolders($bundle) as $key => $users) {
						$this->_folderUsers[$key] = [...($this->_folderUsers[$key] ?? []), ...$users];
					}
				}
			}
		}
		return $this->_folderUsers;
	}

	/**
	 * Returns the folders one bundle uses. A bundle uses its folder with its filters when it
	 * has no base URL. A file with a folder of its own uses that folder without filters.
	 * @param TAssetBundle $bundle the bundle
	 * @return array<string, array> lists of `[id, only, except]`, by {@see folderKey()}
	 */
	private function getBundleFolders(TAssetBundle $bundle): array
	{
		$folders = [];
		if ($bundle->getBaseUrl() !== '') {
			return $folders;
		}
		$id = $bundle->getID();
		if (($folder = $bundle->getFolderPath()) !== null) {
			[$only, $except] = [$bundle->getOnly(), $bundle->getExcept()];
			if ($only !== null) {
				sort($only, SORT_STRING);
			}
			if ($except !== null) {
				sort($except, SORT_STRING);
			}
			$folders[static::folderKey($folder)][] = [$id, $only, $except];
		}
		foreach ([...$bundle->getScripts(), ...$bundle->getStyleSheets()] as $file) {
			if (($folder = $file->getFolderPath()) !== null) {
				$folders[static::folderKey($folder)][] = [$id, null, null];
			}
		}
		return $folders;
	}

	/**
	 * Publishes a bundle folder with the filters of the bundles that use it.
	 * @param string $folder the directory, as {@see TAssetBundle::getFolderPath()} gives it
	 * @param ?TAssetBundle $for a bundle that uses the folder although it is disabled or the
	 *   manager does not hold it
	 * @throws TConfigurationException when the folder is no directory, or the bundles sharing
	 *   the folder have different filters
	 * @return array{0: string, 1: string} the published directory and its URL
	 */
	public function publishFolder(string $folder, ?TAssetBundle $for = null): array
	{
		if (!is_dir($folder)) {
			throw new TConfigurationException('assetbundle_folder_invalid', $for?->getID() ?? '', $folder);
		}
		$assets = $this->getApplication()->getAssetManager();
		$filters = $this->getFolderFilters($folder, $for);
		$url = $filters === [] ? $assets->publishFilePath($folder) : $assets->publish($folder, $filters);
		return [$assets->getPublishedPath($folder), $url];
	}
}
