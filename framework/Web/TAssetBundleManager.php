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

	/** @var array<string, \Throwable> the error of an imported package, thrown when it is resolved */
	private array $_packageErrors = [];

	/** @var ?array<string, array> the bundles using each folder: lists of `[id, only, except]` by directory */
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
	 * configuration.
	 * @return TAssetBundleManager the manager of the application
	 */
	public static function getInstance(): TAssetBundleManager
	{
		$app = Prado::getApplication();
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
	 * @param mixed $config the module configuration, a PHP array or an XML element
	 * @throws TConfigurationException when a bundle has no ID or is not an array
	 * @return array<string, array> the bundle configurations by ID
	 */
	protected function normalizeConfig($config): array
	{
		$bundles = [];
		if ($config instanceof TXmlElement) {
			foreach ($config->getElementsByTagName('bundle') as $element) {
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
				foreach (['script' => 'scripts', 'stylesheet' => 'stylesheets'] as $tag => $key) {
					if (($files = $element->getElementsAttrArrayByTagName($tag)) !== []) {
						$bundle[$key] = $files;
					}
				}
				$bundles[] = $bundle;
			}
		} elseif (is_array($config) && isset($config['bundles']) && is_array($config['bundles'])) {
			foreach ($config['bundles'] as $id => $bundle) {
				if (!is_array($bundle)) {
					throw new TConfigurationException('assetbundle_config_invalid', $id);
				}
				$bundles[] = $bundle + (is_string($id) ? ['id' => $id] : []);
			}
		}
		$result = [];
		foreach ($bundles as $bundle) {
			$id = $bundle['id'] ?? '';
			if (!is_string($id) || !preg_match(TAssetBundle::ID_PATTERN, $id)) {
				throw new TConfigurationException('assetbundle_id_invalid', is_scalar($id) ? $id : gettype($id));
			}
			unset($bundle['id']);
			if (isset($result[$id])) {
				$properties = array_merge((array) ($result[$id]['properties'] ?? []), (array) ($bundle['properties'] ?? []));
				$bundle = ['properties' => $properties] + $bundle + $result[$id];
			}
			$result[$id] = $bundle;
		}
		return $result;
	}

	/**
	 * Loads the definitions on the first call: the packages, the bundles of the plugins,
	 * then the configuration.
	 */
	protected function ensureLoaded(): void
	{
		if ($this->_loaded) {
			return;
		}
		$this->_loaded = true;
		$this->importPackages();
		$this->raiseEvent('fxLoadAssetBundles', $this, null);
		foreach ($this->_config as $id => $config) {
			$this->configureBundle($id, $config);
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
	 * is left out, and its error is thrown when the package is resolved.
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
			if (isset($this->_bundles[$id])) {
				continue;
			}
			$bundle = new TAssetBundle();
			foreach ((array) ($packages[$name] ?? []) as $packageFile) {
				[$base, $path] = explode('/', (string) $packageFile, 2) + [1 => ''];
				if (!isset($folders[$base])) {
					$this->_packageErrors[$id] = new TInvalidOperationException('csmanager_pradostyle_invalid', $base);
					continue;
				}
				if (!TAssetBundleFile::isValidPath($path)) {
					$this->_packageErrors[$id] = new TInvalidDataValueException('assetbundle_path_invalid', $packageFile);
					continue;
				}
				$file = new TAssetBundleFile(['Path' => $path, 'Folder' => $folders[$base]]);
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
	 * @throws TConfigurationException when the class is not a {@see TAssetBundle}, or the
	 *   properties are not an array
	 */
	protected function configureBundle(string $id, array $config): void
	{
		$class = $config['class'] ?? null;
		$properties = $config['properties'] ?? [];
		if (!is_array($properties)) {
			throw new TConfigurationException('assetbundle_config_invalid', $id);
		}
		if (($bundle = $this->_bundles[$id] ?? null) === null || $class !== null) {
			$bundle = Prado::createComponent($class ?? TAssetBundle::class);
			if (!($bundle instanceof TAssetBundle)) {
				throw new TConfigurationException('assetbundle_class_invalid', $id, $class);
			}
			unset($this->_packageRequires[$id], $this->_packageErrors[$id]);
			$this->storeBundle($id, $bundle);
		}
		foreach ($properties as $name => $value) {
			$bundle->setSubProperty($name, $value);
		}
		if (array_key_exists('scripts', $config)) {
			$bundle->setScripts($config['scripts']);
			unset($this->_packageErrors[$id]);
		}
		if (array_key_exists('stylesheets', $config)) {
			$bundle->setStyleSheets($config['stylesheets']);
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
	 * listed in its declared order, after its own requirements, and once. The listed
	 * definitions are fixed.
	 * @param string $id the bundle ID
	 * @throws TInvalidOperationException when the manager has no bundle with the ID
	 * @throws TConfigurationException when a bundle requires an unknown ID, the requirements
	 *   form a cycle, or a relative file has neither a folder nor a base URL
	 * @return TAssetBundle[] the enabled bundles to load, the bundle itself last; empty when it is disabled
	 */
	public function resolve(string $id): array
	{
		$this->ensureLoaded();
		if (!isset($this->_resolved[$id])) {
			if (!isset($this->_bundles[$id])) {
				throw new TInvalidOperationException('assetbundle_unknown', $id);
			}
			$order = [];
			$this->collect($id, [], $order);
			foreach ($order as $bundle) {
				$bundle->markResolved();
			}
			$this->_resolved[$id] = array_values($order);
		}
		return $this->_resolved[$id];
	}

	/**
	 * Adds a bundle to the load order, after the bundles it requires.
	 * @param string $id the bundle to add
	 * @param string[] $path the bundles being added that led to this one
	 * @param array<string, TAssetBundle> $order the load order so far, by ID
	 * @throws TConfigurationException when the ID is unknown, the path is a cycle, or a
	 *   file of the bundle has no source
	 */
	private function collect(string $id, array $path, array &$order): void
	{
		if (isset($order[$id])) {
			return;
		}
		if (($start = array_search($id, $path, true)) !== false) {
			$cycle = array_slice($path, $start);
			if ($this->isPackageCycle($cycle)) {
				return;
			}
			throw new TConfigurationException('assetbundle_requires_cycle', implode(' > ', [...$cycle, $id]));
		}
		if (($bundle = $this->_bundles[$id] ?? null) === null) {
			throw new TConfigurationException('assetbundle_requires_unknown', end($path), $id);
		}
		if (!$bundle->getEnabled()) {
			return;
		}
		if (isset($this->_packageErrors[$id])) {
			throw $this->_packageErrors[$id];
		}
		$this->assertFilesHaveSource($bundle);
		$path[] = $id;
		foreach ($bundle->getRequires() as $required) {
			$this->collect($required, $path, $order);
		}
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
	 * Checks that each relative file of a bundle has a folder or the base URL of the bundle.
	 * @param TAssetBundle $bundle the bundle
	 * @throws TConfigurationException when a relative file has no source
	 */
	private function assertFilesHaveSource(TAssetBundle $bundle): void
	{
		if ($bundle->getBaseUrl() !== '' || $bundle->getFolder() !== '') {
			return;
		}
		foreach ([...$bundle->getScripts(), ...$bundle->getStyleSheets()] as $file) {
			if (!$file->getIsAbsolute() && $file->getFolder() === '') {
				throw new TConfigurationException('assetbundle_source_missing', $bundle->getID(), $file->getPath());
			}
		}
	}

	/**
	 * Returns the filters a folder is published with, from the enabled bundles that use it.
	 * @param string $folder the directory, as {@see TAssetBundle::getFolderPath()} gives it
	 * @throws TConfigurationException when two bundles give the folder different filters
	 *   and no bundle uses it without filters
	 * @return array the `only` and `except` options of {@see TAssetManager::publish()}; empty for no filter
	 */
	public function getFolderFilters(string $folder): array
	{
		$this->ensureLoaded();
		$users = $this->getFolderUsers()[$folder] ?? [];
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
			} elseif ($filters != $options) {
				throw new TConfigurationException('assetbundle_filter_conflict', $folder, $first, $id);
			}
		}
		return $filters ?? [];
	}

	/**
	 * Returns the bundles using each folder. A bundle uses its folder with its filters when
	 * it has no base URL. A file with a folder of its own uses that folder without filters.
	 * @return array<string, array> lists of `[id, only, except]`, by directory
	 */
	private function getFolderUsers(): array
	{
		if ($this->_folderUsers === null) {
			$this->_folderUsers = [];
			foreach ($this->_bundles as $id => $bundle) {
				if (!$bundle->getEnabled() || $bundle->getBaseUrl() !== '') {
					continue;
				}
				if (($folder = $bundle->getFolderPath()) !== null) {
					[$only, $except] = [$bundle->getOnly(), $bundle->getExcept()];
					if ($only !== null) {
						sort($only);
					}
					if ($except !== null) {
						sort($except);
					}
					$this->_folderUsers[$folder][] = [$id, $only, $except];
				}
				foreach ([...$bundle->getScripts(), ...$bundle->getStyleSheets()] as $file) {
					if (($folder = $file->getFolderPath()) !== null) {
						$this->_folderUsers[$folder][] = [$id, null, null];
					}
				}
			}
		}
		return $this->_folderUsers;
	}

	/**
	 * Publishes a bundle folder with the filters of the bundles that use it.
	 * @param string $folder the directory, as {@see TAssetBundle::getFolderPath()} gives it
	 * @throws TConfigurationException when the bundles sharing the folder have different filters
	 * @return array{0: string, 1: string} the published directory and its URL
	 */
	public function publishFolder(string $folder): array
	{
		$assets = $this->getApplication()->getAssetManager();
		$filters = $this->getFolderFilters($folder);
		$url = $filters === [] ? $assets->publishFilePath($folder) : $assets->publish($folder, $filters);
		return [$assets->getPublishedPath($folder), $url];
	}
}
