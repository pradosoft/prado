<?php

/**
 * TClientScriptManager and TClientSideOptions class file.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @author Gabor Berczi <gabor.berczi@devworx.hu> (lazyload additions & progressive rendering)
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI;

use Prado\Prado;
use Prado\TApplicationMode;
use Prado\TEventResults;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Web\Javascripts\IMinifier;
use Prado\Web\Javascripts\TJavaScript;
use Prado\Web\Javascripts\TJavaScriptAsset;
use Prado\Web\Javascripts\TStyleSheetHelper;
use Prado\Web\UI\ActiveControls\ICallbackEventHandler;
use Prado\Web\TAssetBundle;
use Prado\Web\TAssetBundleFile;
use Prado\Web\TAssetBundleManager;
use Prado\Web\TAssetPosition;
use Prado\Web\THttpUtility;

/**
 * TClientScriptManager class.
 *
 * TClientScriptManager manages javascript and CSS stylesheets for a page.
 *
 * This class provides functionality for registering and rendering JavaScript files
 * and blocks, CSS stylesheets and blocks, hidden fields, and callback/postback
 * scripts. It integrates with the PRADO framework's asset management system
 * to publish and manage JavaScript libraries.
 *
 * ## JavaScript Package System
 *
 * PRADO uses a package-based JavaScript loading system defined in
 * {@see PACKAGES_FILE} (Web/Javascripts/packages.php). Each package consists of:
 * - **Folders**: Base folders for JavaScript libraries in PRADO namespace notation
 * - **Packages**: Named collections of JavaScript files
 * - **Dependencies**: Package dependency mappings determining load order. A package loads
 *   the dependencies of its dependencies too, and its own files after them.
 *
 * ## Asset Bundles
 *
 * Each package is an asset bundle of {@see \Prado\Web\TAssetBundleManager}: a script package
 * under its name, and a style package under `style:<name>`. {@see registerBundle()} registers
 * a bundle by its ID, with the scripts and stylesheets of the bundles it requires first:
 * ```php
 * $this->getPage()->getClientScript()->registerBundle('charts');
 * ```
 * {@see registerPradoScript()} and {@see registerPradoStyle()} register the bundle of a package,
 * so the configuration of the bundle manager overrides, disables, or moves a package.
 *
 * | File of a bundle | URL |
 * |---|---|
 * | the path is an absolute URL | the path |
 * | {@see \Prado\Web\TAssetManager::getAssetMap() AssetMap} maps the path | the mapped URL |
 * | the bundle has a `BaseUrl` | the base URL and the path |
 * | otherwise | the published folder and the path; outside Debug mode, the minified copy |
 *
 * {@see \Prado\Web\TAssetManager::getAppendTimestamp() AppendTimestamp} applies to a published file.
 *
 * A script that another registered bundle requires renders without `async`. It keeps `defer`
 * only when the scripts that require it are deferred too. The inline scripts of the controls
 * run while the page is parsed, so the framework packages have neither attribute.
 *
 * Available default packages include: 'prado', 'jquery', 'ajax', 'validator',
 * 'datepicker', 'tabpanel', 'accordion', 'slider', 'keyboard', 'htmlarea',
 * 'htmlarea5', 'colorpicker', 'ratings', 'inlineeditor', 'activefileupload',
 * 'activedatepicker', 'logger', 'tinymce', 'highlightjs', 'clipboard', etc.
 *
 * ## Global Event fxLoadPradoJavascript
 *
 * When {@see ensurePradoJavascript} is called, it raises the global event
 * `fxLoadPradoJavascript` to allow plugins to extend the JavaScript package
 * system. This event uses the feed-forward pattern via
 * {@see \Prado\TEventResults::EVENT_RESULT_FEED_FORWARD}, allowing event
 * handlers to modify the folders, packages, and dependencies arrays.
 *
 * The event signature is:
 * ```php
 * function fxLoadPradoJavascript($sender, $foldersPackagesDependencies)
 * ```
 *
 * - `string $sender` The class name raising the event ('TClientScriptManager')
 * - `array $foldersPackagesDependencies` Array containing:
 *   - `[0] => array $folders` Map of package base folder keys to PRADO namespace paths
 *   - `[1] => array $packages` Map of package names to arrays of script file paths
 *   - `[2] => array $dependencies` Map of package names to arrays of dependency package names
 *
 * Handlers should return the modified `$foldersPackagesDependencies` array
 * to feed forward the updated data. Multiple handlers can progressively modify
 * the data. Returning null is no results, and is skipped in the feed forward.
 *
 * Example plugin implementation:
 * ```php
 * class TMyPlugin extends \Prado\Util\TBehavior
 * {
 *     public function fxLoadPradoJavascript($sender, $foldersPackagesDependencies)
 *     {
 *         [$folders, $packages, $dependencies] = $foldersPackagesDependencies;
 *
 *         // Add new JavaScript folder
 *         $folders['myplugin'] = 'MyPlugin\\Javascript';
 *
 *         // Add new package
 *         $packages['myplugin'] = ['myplugin/myplugin.js'];
 *
 *         // Add dependencies
 *         $dependencies['myplugin'] = ['jquery', 'prado'];
 *
 *         return [$folders, $packages, $dependencies];
 *     }
 * }
 * ```
 *
 * ## CSS Package System
 *
 * CSS stylesheets use a similar package system defined in
 * {@see CSS_PACKAGES_FILE} (Web/Javascripts/css-packages.php) with the same
 * folder, package, and dependency structure.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @author Gabor Berczi <gabor.berczi@devworx.hu> (lazyload additions & progressive rendering)
 * @since 3.0
 */
class TClientScriptManager extends \Prado\TApplicationComponent
{
	/**
	 * file containing javascript packages and their cross dependencies
	 */
	public const PACKAGES_FILE = 'Web/Javascripts/packages.php';
	/**
	 * file containing css packages and their cross dependencies
	 */
	public const CSS_PACKAGES_FILE = 'Web/Javascripts/css-packages.php';
	/**
	 * @var TPage page who owns this manager
	 */
	private $_page;
	/**
	 * @var array registered hidden fields, indexed by hidden field names
	 */
	private $_hiddenFields = [];
	/**
	 * @var array javascript blocks to be rendered at the beginning of the form
	 */
	private $_beginScripts = [];
	/**
	 * @var array javascript blocks to be rendered at the end of the form
	 */
	private $_endScripts = [];
	/**
	 * @var array javascript files to be rendered in the form
	 */
	private $_scriptFiles = [];
	/**
	 * @var array javascript files to be rendered in page head section
	 */
	private $_headScriptFiles = [];
	/**
	 * @var array javascript blocks to be rendered in page head section
	 */
	private $_headScripts = [];
	/**
	 * @var array CSS files
	 */
	private $_styleSheetFiles = [];
	/**
	 * @var array CSS declarations
	 */
	private $_styleSheets = [];
	/**
	 * @var array registered PRADO script libraries
	 */
	private $_registeredScripts = [];
	/**
	 * Client-side javascript library dependencies, loads from PACKAGES_FILE;
	 * @var array
	 */
	private static $_scripts;
	/**
	 * Client-side javascript library packages, loads from PACKAGES_FILE;
	 * @var array
	 */
	private static $_scriptsPackages;
	/**
	 * Client-side javascript library source folders, loads from PACKAGES_FILE;
	 * @var array
	 */
	private static $_scriptsFolders;
	/**
	 * @var array registered PRADO style libraries, keyed by style name.
	 */
	private $_registeredStyles = [];
	/**
	 * Client-side style library dependencies, keyed by package name.
	 * Loaded from CSS_PACKAGES_FILE and fxLoadPradoJavascript.
	 * @var array
	 */
	private static $_styles;
	/**
	 * Client-side style library packages, keyed by package name.
	 * Loaded from CSS_PACKAGES_FILE and fxLoadPradoJavascript.
	 * @var array
	 */
	private static $_stylesPackages;
	/**
	 * Client-side style library folders, keyed by base folder key.
	 * Loaded from CSS_PACKAGES_FILE and fxLoadPradoJavascript.
	 * @var array
	 */
	private static $_stylesFolders;

	/**
	 * @var array Tracks which hidden fields have been rendered to prevent duplicate rendering.
	 */
	private $_renderedHiddenFields;

	/**
	 * @var array Map of script URLs that have been rendered.
	 */
	private $_renderedScriptFiles = [];

	/**
	 * @var array<string, true> the IDs of the registered asset bundles
	 */
	private $_registeredBundles = [];

	/**
	 * @var array<string, array<string, TAssetBundleFile>> the scripts of each registered bundle, by bundle ID and URL
	 */
	private $_bundleScripts = [];

	/**
	 * @var array<string, TJavaScriptAsset> the tags of the bundle scripts that have attributes or render in the head, by URL
	 */
	private $_scriptAssets = [];

	/**
	 * @var array<string, string> the name of the timestamp parameter of each bundle file URL that has one
	 */
	private $_timestampVars = [];

	/**
	 * @var int the depth of the bundle registrations in progress, whose file registrations the output caches do not record
	 */
	private $_bundleRegistering = 0;

	/**
	 * @var bool whether the head script files are rendered
	 */
	private $_headScriptFilesRendered = false;

	/**
	 * @var ?TAssetBundleManager the registry of the asset bundles
	 */
	private $_bundleManager;

	/**
	 * Constructor.
	 * @param TPage $owner page that owns this client script manager
	 */
	public function __construct(TPage $owner)
	{
		$this->_page = $owner;
		parent::__construct();
	}

	/**
	 * @return bool whether THead is required in order to render CSS and js within head
	 * @since 3.1.1
	 */
	public function getRequiresHead()
	{
		return count($this->_styleSheetFiles) || count($this->_styleSheets)
			|| count($this->_headScriptFiles) || count($this->_headScripts);
	}

	/**
	 * Returns the PRADO JavaScript packages definitions.
	 *
	 * Packages define named collections of JavaScript files and their dependencies.
	 * Ensures JavaScript packages are loaded via {@see ensurePradoJavascript}.
	 *
	 * @return array Map of package names to arrays of script file paths relative to their package folder.
	 */
	public static function getPradoPackages()
	{
		static::ensurePradoJavascript();
		return self::$_scriptsPackages;
	}

	/**
	 * Returns the PRADO JavaScript package dependencies.
	 *
	 * Dependencies map each package name to an array of its dependency package names.
	 * The dependencies determine the load order when registering scripts.
	 * Ensures JavaScript packages are loaded via {@see ensurePradoJavascript}.
	 *
	 * @return array Map of package names to arrays of dependency package names.
	 */
	public static function getPradoScripts()
	{
		static::ensurePradoJavascript();
		return self::$_scripts;
	}

	/**
	 * Returns the PRADO JavaScript source folder mappings.
	 *
	 * Folders map package base keys (e.g., 'prado', 'jquery') to PRADO namespace
	 * paths where the JavaScript files are located.
	 * Ensures JavaScript packages are loaded via {@see ensurePradoJavascript}.
	 *
	 * @return array Map of package base keys to PRADO namespace paths.
	 * @since 4.3.3
	 */
	public static function getPradoScriptsFolders()
	{
		static::ensurePradoJavascript();
		return self::$_scriptsFolders;
	}

	/**
	 * Ensures the PRADO JavaScript packages are loaded.
	 *
	 * This method loads the JavaScript package definitions from {@see PACKAGES_FILE}
	 * and raises the global event `fxLoadPradoJavascript` to allow plugins to extend
	 * the package system with custom JavaScript libraries.
	 *
	 * The event uses {@see \Prado\TEventResults::EVENT_RESULT_FEED_FORWARD}, meaning
	 * handlers can modify and return the folders/packages/dependencies array to
	 * feed forward their changes. See the class docblock for the full event signature
	 * and example implementation.
	 *
	 * {@see TPage::getClientScript()} calls {@see TPageService::getClientScriptManagerClass()}
	 * to instantiate its own client script manager.
	 *
	 * @since 4.3.3
	 * @see loadPradoJavascript
	 */
	public static function ensurePradoJavascript()
	{
		if (self::$_scripts === null) {
			$foldersPackagesDependencies = static::loadPradoJavascript();

			// Connect Plugins
			$results = Prado::getApplication()->raiseEvent('fxLoadPradoJavascript', static::class, $foldersPackagesDependencies, TEventResults::EVENT_RESULT_FEED_FORWARD);
			if (!empty($results)) {
				$foldersPackagesDependencies = array_pop($results);
			}

			[$folders, $packages, $deps] = $foldersPackagesDependencies;

			self::$_scriptsFolders = $folders;
			self::$_scriptsPackages = $packages;
			self::$_scripts = $deps;
		}
	}

	/**
	 * This loads the Prado Javascript Folders, Packages, and Dependencies.
	 * @return array[3] Script Folders, Scripts, and Script Packages.
	 * @since 4.3.3
	 */
	public static function loadPradoJavascript()
	{
		$packageFile = Prado::getFrameworkPath() . DIRECTORY_SEPARATOR . self::PACKAGES_FILE;
		return include($packageFile);
	}

	/**
	 * Registers Prado javascript by library name. See "Web/Javascripts/packages.php"
	 * for library names.
	 * @param string $name script library name.
	 */
	public function registerPradoScript($name)
	{
		$this->registerPradoScriptInternal($name);
		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerPradoScript', $params);
	}

	/**
	 * Registers the asset bundle of a Prado javascript library, with the libraries it depends on.
	 * @param mixed $name script library name.
	 * @throws TInvalidOperationException if the name has no dependency list in the packages.
	 */
	protected function registerPradoScriptInternal($name)
	{
		// $this->checkIfNotInRender();
		if (!isset($this->_registeredScripts[$name])) {
			static::ensurePradoJavascript();

			if (!isset(self::$_scripts[$name]) || str_starts_with((string) $name, TAssetBundleManager::STYLE_PREFIX)) {
				throw new TInvalidOperationException('csmanager_pradoscript_invalid', $name);
			}
			$this->registerBundleInternal((string) $name);
			$this->_registeredScripts[$name] = true;
		}
	}

	/**
	 * Returns the published asset URL for a PRADO JavaScript library.
	 *
	 * This method ensures the JavaScript packages are loaded and returns the published
	 * asset URL of the library folder through the application's asset manager.
	 *
	 * @param string $script The script library folder key (e.g., 'prado', 'jquery', 'jquery-ui').
	 *                       Defaults to 'prado'.
	 * @throws TInvalidOperationException if the key names no script library folder.
	 * @return string The published asset URL for the script library.
	 */
	public function getPradoScriptAssetUrl($script = 'prado')
	{
		static::ensurePradoJavascript();

		if (!isset(self::$_scriptsFolders[$script])) {
			throw new TInvalidOperationException('csmanager_pradoscript_invalid', $script);
		}

		$base = Prado::getPathOfNameSpace(self::$_scriptsFolders[$script]);
		$assets = $this->getApplication()->getAssetManager();
		return $assets->getPublishedUrl($base);
	}

	/**
	 * Returns the local filesystem path for a PRADO JavaScript library asset.
	 *
	 * This method ensures the JavaScript packages are loaded and returns the published
	 * filesystem path of the library folder through the application's asset manager.
	 *
	 * @param string $script The script library folder key (e.g., 'prado', 'jquery', 'tinymce').
	 *                       Defaults to 'prado'.
	 * @throws TInvalidOperationException if the key names no script library folder.
	 * @return string The published filesystem path for the script library.
	 */
	public function getPradoScriptAssetPath($script = 'prado')
	{
		static::ensurePradoJavascript();

		if (!isset(self::$_scriptsFolders[$script])) {
			throw new TInvalidOperationException('csmanager_pradoscript_invalid', $script);
		}

		$base = Prado::getPathOfNameSpace(self::$_scriptsFolders[$script]);
		$assets = $this->getApplication()->getAssetManager();
		return $assets->getPublishedPath($base);
	}

	/**
	 * Returns all registered JavaScript file URLs.
	 *
	 * This includes both head section scripts (registered via {@see registerHeadScriptFile})
	 * and form-body scripts (registered via {@see registerScriptFile}). URLs are returned
	 * in registration order with duplicates removed.
	 *
	 * @return array Combined list of all unique script URLs used in the page.
	 */
	public function getScriptUrls()
	{
		static::ensurePradoJavascript();

		$scripts = array_values(array_map(function ($v) {
			return $v->getUrl();
		}, $this->_headScriptFiles));
		$scripts = array_merge($scripts, array_values($this->_scriptFiles));
		$scripts = array_unique($scripts);

		return $scripts;
	}

	/**
	 * Resolves the filesystem path and URL for a package base folder.
	 *
	 * A base that is the asset manager's base URL, or starts with it and a `/`, is
	 * already published; its path is the asset base path joined with the rest of the
	 * URL. Any other base is a folder, which is published.
	 *
	 * @param string $base The base folder path (javascript or css package path).
	 * @return array Tuple containing `[$path, $url]` where:
	 *   - `string $path` Local filesystem path to the published asset
	 *   - `string $url` URL to access the published asset
	 */
	protected function getPackagePathUrl($base)
	{
		$assets = $this->getApplication()->getAssetManager();
		$baseUrl = $assets->getBaseUrl();
		if ($baseUrl === '' || ($base !== $baseUrl && !str_starts_with($base, $baseUrl . '/'))) {
			return [$assets->getPublishedPath($base), $assets->publishFilePath($base)];
		}
		return [$assets->getBasePath() . substr($base, strlen($baseUrl)), $base];
	}

	/**
	 * Returns the minified copy of a package file, used outside Debug mode, and writes it
	 * into the published package folder when it is missing.  The copy of "name.ext" is
	 * "name.min.ext"; a file already named "name.min.ext", or one without an extension,
	 * is its own copy.
	 * @param string $base The package source folder.
	 * @param string $path The published package folder.
	 * @param string $subPath The file path relative to the package folder.
	 * @param IMinifier $minifier The minifier for the file's language.
	 * @return string The path of the minified copy, relative to the package folder.
	 * @since 4.4.0
	 */
	protected function minifiedPackageFile(string $base, string $path, string $subPath, IMinifier $minifier): string
	{
		$minPath = preg_replace('/^(.*)(?<!\.min)(\.[^.\/]+)$/', '\1.min\2', $subPath);
		if ($minPath !== $subPath && !is_file($filePath = $path . DIRECTORY_SEPARATOR . $minPath)) {
			file_put_contents($filePath, $minifier->minify(file_get_contents($base . '/' . $subPath)));
			chmod($filePath, Prado::getDefaultFilePermissions());
		}
		return $minPath;
	}

	/**
	 * Resolves the base folder and relative path for a JavaScript package script.
	 *
	 * Given a script path like 'prado/prado.js', this splits it into the package
	 * base folder (e.g., 'prado') and the relative script path (e.g., 'prado.js').
	 * The base folder is resolved from the namespace to a filesystem directory.
	 *
	 * @param string $script JavaScript package source path (e.g., 'prado/prado.js').
	 * @throws TInvalidOperationException if the package base folder is not registered
	 * @return array Tuple containing `[$basepath, $subpath]` where:
	 *   - `string $basepath` Resolved filesystem path to the package base folder
	 *   - `string $subpath` Relative path to the script within the package
	 */
	protected function getScriptPackageFolder($script)
	{
		static::ensurePradoJavascript();

		[$base, $subPath] = explode("/", $script, 2);

		if (!array_key_exists($base, self::$_scriptsFolders)) {
			throw new TInvalidOperationException('csmanager_pradostyle_invalid', $base);
		}

		$namespace = self::$_scriptsFolders[$base];
		if (($dir = Prado::getPathOfNameSpace($namespace)) !== null) {
			$namespace = $dir;
		}

		return [$namespace, $subPath];
	}

	/**
	 * Resolves the base folder and relative path for a CSS package stylesheet.
	 *
	 * Given a style path like 'jquery-ui/jquery-ui.css', this splits it into the package
	 * base folder (e.g., 'jquery-ui') and the relative stylesheet path (e.g., 'jquery-ui.css').
	 * The base folder is resolved from the namespace to a filesystem directory.
	 *
	 * @param string $script CSS package source path (e.g., 'jquery-ui/jquery-ui.css').
	 * @throws TInvalidOperationException if the package base folder is not registered
	 * @return array Tuple containing `[$basepath, $subpath]` where:
	 *   - `string $basepath` Resolved filesystem path to the package base folder
	 *   - `string $subpath` Relative path to the stylesheet within the package
	 */
	protected function getStylePackageFolder($script)
	{
		[$base, $subPath] = explode("/", $script, 2);

		if (!array_key_exists($base, self::$_stylesFolders)) {
			throw new TInvalidOperationException('csmanager_pradostyle_invalid', $base);
		}

		$namespace = self::$_stylesFolders[$base];
		if (($dir = Prado::getPathOfNameSpace($namespace)) !== null) {
			$namespace = $dir;
		}

		return [$namespace, $subPath];
	}

	/**
	 * Returns javascript statement that create a new callback request object.
	 * @param ICallbackEventHandler&\Prado\Web\UI\TControl $callbackHandler callback response handler
	 * @param null|array $options additional callback options
	 * @return string javascript statement that creates a new callback request.
	 */
	public function getCallbackReference(ICallbackEventHandler $callbackHandler, $options = null)
	{
		$options = !is_array($options) ? [] : $options;
		$clientSide = $callbackHandler->getActiveControl()->getClientSide();
		$options = array_merge($options, $clientSide->getOptions()->toArray());
		$optionString = TJavaScript::encode($options);
		$this->registerPradoScriptInternal('ajax');
		$id = $callbackHandler->getUniqueID();
		return "new Prado.CallbackRequest('{$id}',{$optionString})";
	}

	/**
	 * Registers a JavaScript callback control.
	 *
	 * This registers a JavaScript class that handles callback requests from a control.
	 * The callback script will be rendered at the end of the form. This method also
	 * automatically registers the 'ajax' Prado script package which is required
	 * for callback functionality.
	 *
	 * @param string $class JavaScript class name responsible for handling the callback
	 *                      (e.g., 'Prado.WebUI.CallbackControl').
	 * @param array $options Callback options that will be passed to the JavaScript class constructor.
	 */
	public function registerCallbackControl($class, $options)
	{
		$optionString = TJavaScript::encode($options);
		$code = "new {$class}({$optionString});";
		$this->_endScripts[sprintf('%08X', crc32($code))] = $code;
		$this->registerPradoScriptInternal('ajax');

		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerCallbackControl', $params);
	}

	/**
	 * Registers a JavaScript postback control.
	 *
	 * This registers a JavaScript class that handles postback requests from a control.
	 * The postback script will be rendered at the end of the form. This method also
	 * automatically registers the 'prado' Prado script package which is required
	 * for postback functionality.
	 *
	 * If $class is null, no JavaScript code will be registered.
	 *
	 * @param null|string $class JavaScript class name responsible for handling the postback
	 *                           (e.g., 'Prado.WebUI.PostBackControl'), or null to skip registration.
	 * @param array $options Postback options that will be passed to the JavaScript class constructor.
	 *                       If 'FormID' is not provided, it will be auto-detected from the page form.
	 */
	public function registerPostBackControl($class, $options)
	{
		if ($class === null) {
			return;
		}
		if (!isset($options['FormID']) && ($form = $this->_page->getForm()) !== null) {
			$options['FormID'] = $form->getClientID();
		}
		$optionString = TJavaScript::encode($options);
		$code = "new {$class}({$optionString});";

		$this->_endScripts[sprintf('%08X', crc32($code))] = $code;
		$this->registerPradoScriptInternal('prado');

		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerPostBackControl', $params);
	}

	/**
	 * Register a default button to panel. When the $panel is in focus and
	 * the 'enter' key is pressed, the $button will be clicked.
	 * @param string|TControl $panel panel (or its unique ID) to register the default button action
	 * @param string|TControl $button button (or its unique ID) to trigger a postback
	 */
	public function registerDefaultButton($panel, $button)
	{
		$panelID = is_string($panel) ? $panel : $panel->getUniqueID();

		if (is_string($button)) {
			$buttonID = $button;
		} elseif ($button instanceof \Prado\Web\UI\IButtonControl) {
			$button->setIsDefaultButton(true);
			$buttonID = $button->getUniqueID();
		} else {
			return;
		}
		$options = TJavaScript::encode($this->getDefaultButtonOptions($panelID, $buttonID));
		$code = "new Prado.WebUI.DefaultButton($options);";

		$this->_endScripts['prado:' . $panelID] = $code;
		$this->registerPradoScriptInternal('prado');

		$params = [$panelID, $buttonID];
		$this->_page->registerCachingAction('Page.ClientScript', 'registerDefaultButton', $params);
	}

	/**
	 * Builds the JavaScript options for a default button registration.
	 *
	 * These options are used by the Prado.WebUI.DefaultButton JavaScript class
	 * to handle the default button behavior (pressing Enter in a panel triggers
	 * the button click).
	 *
	 * @param string $panelID The unique ID of the container panel control.
	 * @param string $buttonID The unique ID of the button control to trigger.
	 * @return array Default button options containing:
	 *   - `ID`: Client-side ID of the panel
	 *   - `Panel`: Client-side ID of the panel (same as ID)
	 *   - `Target`: Client-side ID of the button
	 *   - `EventTarget`: Server-side unique ID of the button
	 *   - `Event`: Event name ('click')
	 */
	protected function getDefaultButtonOptions($panelID, $buttonID)
	{
		$options['ID'] = TControl::convertUniqueIdToClientId($panelID);
		$options['Panel'] = TControl::convertUniqueIdToClientId($panelID);
		$options['Target'] = TControl::convertUniqueIdToClientId($buttonID);
		$options['EventTarget'] = $buttonID;
		$options['Event'] = 'click';
		return $options;
	}

	/**
	 * Registers the control to receive default focus.
	 * @param string $target the client ID of the control to receive default focus
	 */
	public function registerFocusControl($target)
	{
		$this->registerPradoScriptInternal('jquery');
		if ($target instanceof TControl) {
			$target = $target->getClientID();
		}
		$this->_endScripts['prado:focus'] = 'jQuery(\'#' . $target . '\').focus();';

		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerFocusControl', $params);
	}

	/**
	 * Registers a PRADO CSS style library to be loaded.
	 *
	 * Style libraries are defined in {@see CSS_PACKAGES_FILE} and include
	 * packages like 'jquery-ui', etc. The registered styles will be
	 * automatically expanded to include their dependencies.
	 *
	 * @param string $name The CSS library name (e.g., 'jquery-ui').
	 * @throws TInvalidOperationException if the style name is not a valid registered package.
	 */
	public function registerPradoStyle($name)
	{
		$this->registerPradoStyleInternal($name);
		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerPradoStyle', $params);
	}

	/**
	 * Registers the asset bundle of a Prado CSS style library, `style:<name>`, with the
	 * libraries it depends on.
	 *
	 * @param string $name The CSS library name (e.g., 'jquery-ui').
	 * @throws TInvalidOperationException if the style name is not a valid registered package.
	 * @see CSS_PACKAGES_FILE
	 */
	protected function registerPradoStyleInternal($name)
	{
		// $this->checkIfNotInRender();
		if (!isset($this->_registeredStyles[$name])) {
			static::ensurePradoStyles();

			if (!isset(self::$_styles[$name])) {
				throw new TInvalidOperationException('csmanager_pradostyle_invalid', $name);
			}
			$this->registerBundleInternal(TAssetBundleManager::STYLE_PREFIX . $name);
			$this->_registeredStyles[$name] = true;
		}
	}

	/**
	 * Ensures the PRADO style packages are loaded from {@see CSS_PACKAGES_FILE}.
	 * @since 4.4.0
	 * @see loadPradoStyles
	 */
	public static function ensurePradoStyles()
	{
		if (self::$_styles === null) {
			[$folders, $packages, $deps] = static::loadPradoStyles();
			self::$_stylesFolders = $folders;
			self::$_stylesPackages = $packages;
			self::$_styles = $deps;
		}
	}

	/**
	 * This loads the Prado style Folders, Packages, and Dependencies.
	 * @return array[3] Style Folders, Style Packages, and Style Dependencies.
	 * @since 4.4.0
	 */
	public static function loadPradoStyles()
	{
		return include(Prado::getFrameworkPath() . DIRECTORY_SEPARATOR . self::CSS_PACKAGES_FILE);
	}

	/**
	 * Returns the PRADO style packages.
	 * @return array Map of package names to arrays of stylesheet paths, such as 'jquery-ui/themes/base/core.css'.
	 * @since 4.4.0
	 */
	public static function getPradoStylePackages()
	{
		static::ensurePradoStyles();
		return self::$_stylesPackages;
	}

	/**
	 * Returns the PRADO style package dependencies.
	 * @return array Map of package names to arrays of dependency package names.
	 * @since 4.4.0
	 */
	public static function getPradoStyles()
	{
		static::ensurePradoStyles();
		return self::$_styles;
	}

	/**
	 * Returns the PRADO style source folders.
	 * @return array Map of package base keys to PRADO namespace paths.
	 * @since 4.4.0
	 */
	public static function getPradoStylesFolders()
	{
		static::ensurePradoStyles();
		return self::$_stylesFolders;
	}

	/**
	 * Returns the registry of the asset bundles.
	 * @return TAssetBundleManager the bundle manager of the application
	 * @since 4.4.0
	 */
	public function getBundleManager(): TAssetBundleManager
	{
		return $this->_bundleManager ??= TAssetBundleManager::getInstance();
	}

	/**
	 * Registers an asset bundle by its ID. The scripts and stylesheets of the bundles it
	 * requires are registered first. A second registration of a bundle does nothing.
	 * {@see \Prado\Web\UI\WebControls\TOutputCache} replays the registration, and does not
	 * record the files it registers.
	 * @param string $id the ID of the bundle
	 * @throws TInvalidOperationException when no bundle has the ID
	 * @throws TConfigurationException when the bundles cannot be resolved, as in
	 *   {@see TAssetBundleManager::resolve()}, a folder is no directory, a file is not in its
	 *   folder, or the bundles sharing a folder have different filters
	 * @since 4.4.0
	 */
	public function registerBundle($id)
	{
		$this->registerBundleInternal((string) $id);
	}

	/**
	 * Registers the files of a bundle and of the bundles it requires, and records the
	 * registration for the output caches. The URLs of all the files are found first, so a
	 * bundle that cannot be registered registers nothing.
	 * @param string $id the ID of the bundle
	 * @since 4.4.0
	 */
	protected function registerBundleInternal(string $id): void
	{
		$bundles = $this->getBundleManager()->resolve($id);
		$styleSheets = $scripts = [];
		foreach ($bundles as $bundle) {
			if (!isset($this->_registeredBundles[$bundleId = $bundle->getID()])) {
				$styleSheets[$bundleId] = $this->getBundleFiles($bundle, true);
				$scripts[$bundleId] = $this->getBundleFiles($bundle, false);
			}
		}
		foreach ($scripts as $bundleId => $files) {
			$this->_registeredBundles[$bundleId] = true;
			$this->_bundleScripts[$bundleId] = $files;
		}
		$plan = $this->planBundleScripts($bundles);
		++$this->_bundleRegistering;
		try {
			foreach ($bundles as $bundle) {
				$bundleId = $bundle->getID();
				foreach ($styleSheets[$bundleId] ?? [] as $url => $file) {
					$this->registerStyleSheetFile($url, $url, $file->getMedia());
				}
				$this->registerBundleScripts($bundleId, ...$plan[$bundleId]);
			}
		} finally {
			--$this->_bundleRegistering;
		}
		$this->_page->registerCachingAction('Page.ClientScript', 'registerBundle', [$id]);
	}

	/**
	 * Decides where the scripts of each bundle render, and which of their `async` and
	 * `defer` attributes are kept.
	 *
	 * | Bundle | Result |
	 * |---|---|
	 * | has the `Head` position, or a head bundle requires it | its scripts render in the head |
	 * | another bundle requires it | no `async` |
	 * | a bundle with a script that renders without `defer` requires it | no `defer` |
	 *
	 * A script that is registered already renders with the attributes of its registration.
	 * @param TAssetBundle[] $bundles the registered bundles in load order, each after the bundles it requires
	 * @return array<string, array{0: bool, 1: bool, 2: bool}> by bundle ID: whether the scripts
	 *   render in the head, whether `async` is kept, and whether `defer` is kept
	 */
	private function planBundleScripts(array $bundles): array
	{
		$head = $required = $deferrable = [];
		foreach ($bundles as $bundle) {
			$head[$bundle->getID()] = $bundle->getPosition() === TAssetPosition::Head;
			$required[$bundle->getID()] = false;
			$deferrable[$bundle->getID()] = true;
		}
		foreach (array_reverse($bundles) as $bundle) {
			$id = $bundle->getID();
			$allDeferred = !$required[$id] || $deferrable[$id];
			foreach ($this->_bundleScripts[$id] as $url => $script) {
				[$wasAsync, $wasDefer] = $this->getRegisteredScriptAttributes($url) ?? [true, true];
				$async = $script->getAsync() && $wasAsync && !$required[$id];
				$defer = $script->getDefer() && $wasDefer && (!$required[$id] || $deferrable[$id]);
				$allDeferred = $allDeferred && $defer && !$async;
			}
			foreach ($bundle->getRequires() as $requiredId) {
				if (isset($required[$requiredId])) {
					$required[$requiredId] = true;
					$deferrable[$requiredId] = $deferrable[$requiredId] && $allDeferred;
					$head[$requiredId] = $head[$requiredId] || $head[$id];
				}
			}
		}
		$plan = [];
		foreach ($head as $id => $inHead) {
			$plan[$id] = [$inHead, !$required[$id], !$required[$id] || $deferrable[$id]];
		}
		return $plan;
	}

	/**
	 * Returns the scripts or the stylesheets of a bundle by their URLs, publishes their
	 * folders, and registers the integrity of each remote file that has none registered.
	 * @param TAssetBundle $bundle the bundle
	 * @param bool $styleSheets whether to return the stylesheets, else the scripts
	 * @throws TConfigurationException as {@see getBundleFileUrl()} does
	 * @return array<string, TAssetBundleFile> the files, by URL
	 */
	private function getBundleFiles(TAssetBundle $bundle, bool $styleSheets): array
	{
		$files = [];
		$minifier = $styleSheets ? TStyleSheetHelper::getMinifier() : TJavaScript::getMinifier();
		foreach ($styleSheets ? $bundle->getStyleSheets() : $bundle->getScripts() as $file) {
			$url = $this->getBundleFileUrl($bundle, $file, $minifier);
			if (($integrity = $file->getIntegrity()) !== null) {
				if ($styleSheets && !TStyleSheetHelper::hasStyleIntegrity($url)) {
					TStyleSheetHelper::setStyleIntegrity($url, $integrity);
				} elseif (!$styleSheets && !TJavaScript::hasScriptIntegrity($url)) {
					TJavaScript::setScriptIntegrity($url, $integrity);
				}
			}
			$files[$url] = $file;
		}
		return $files;
	}

	/**
	 * Registers the scripts of a registered bundle in the form or in the head.
	 *
	 * | Script | Result |
	 * |---|---|
	 * | rendered already | nothing changes |
	 * | registered already, under any key | keeps its place, and loses the attributes that are not kept |
	 * | for the head, after the head scripts rendered or while the form renders | registers in the form |
	 *
	 * @param string $bundleId the ID of the bundle
	 * @param bool $head whether the scripts render in the head
	 * @param bool $keepAsync whether a script keeps its `async` attribute
	 * @param bool $keepDefer whether a script keeps its `defer` attribute
	 */
	private function registerBundleScripts(string $bundleId, bool $head, bool $keepAsync, bool $keepDefer): void
	{
		$head = $head && !$this->_headScriptFilesRendered && !$this->_page->getInFormRender();
		foreach ($this->_bundleScripts[$bundleId] as $url => $file) {
			if (isset($this->_renderedScriptFiles[$url])) {
				continue;
			}
			$async = $keepAsync && $file->getAsync();
			$defer = $keepDefer && $file->getDefer();
			$registered = $this->isScriptUrlRegistered($url);
			if (($asset = $this->_scriptAssets[$url] ?? $this->findHeadScriptAsset($url)) !== null) {
				$asset->setAsync($asset->getAsync() && $async);
				$asset->setDefer($asset->getDefer() && $defer);
			} elseif ($head || (!$registered && ($async || $defer))) {
				$asset = new TJavaScriptAsset($url, !$registered && $async, !$registered && $defer);
			}
			if ($asset !== null) {
				$this->_scriptAssets[$url] = $asset;
			}
			if (!$head) {
				if (!$registered) {
					$this->registerScriptFile($url, $url);
				}
			} elseif (!in_array($asset, $this->_headScriptFiles, true)) {
				$this->_headScriptFiles[$url] = $asset;
			}
		}
	}

	/**
	 * @param string $url the URL of a script file
	 * @return bool whether the URL is registered for the form or the head, under any key
	 */
	private function isScriptUrlRegistered(string $url): bool
	{
		return isset($this->_scriptFiles[$url]) || in_array($url, $this->_scriptFiles, true) || $this->findHeadScriptAsset($url) !== null;
	}

	/**
	 * @param string $url the URL of a script file
	 * @return ?TJavaScriptAsset the head script with the URL, under any key, or null
	 */
	private function findHeadScriptAsset(string $url): ?TJavaScriptAsset
	{
		foreach ($this->_headScriptFiles as $asset) {
			if ($asset->getUrl() === $url) {
				return $asset;
			}
		}
		return null;
	}

	/**
	 * @param string $url the URL of a script file
	 * @return ?array{0: bool, 1: bool} whether the registered script has `async` and `defer`, or
	 *   null when the URL is not registered
	 */
	private function getRegisteredScriptAttributes(string $url): ?array
	{
		if (($asset = $this->_scriptAssets[$url] ?? $this->findHeadScriptAsset($url)) !== null) {
			return [$asset->getAsync(), $asset->getDefer()];
		}
		return $this->isScriptUrlRegistered($url) ? [false, false] : null;
	}

	/**
	 * Returns the URL of a script or stylesheet of a bundle, and publishes its folder when
	 * the URL is in it.
	 *
	 * | Condition | URL |
	 * |---|---|
	 * | the path is an absolute URL | the path |
	 * | {@see \Prado\Web\TAssetManager::getAssetMap() AssetMap} maps the file | the mapped URL |
	 * | the bundle has a {@see TAssetBundle::getBaseUrl() BaseUrl} | the base URL and the path |
	 * | otherwise | the published folder and the path |
	 *
	 * A published file outside Debug mode is its minified copy, as in {@see minifiedPackageFile()},
	 * and has the timestamp of {@see \Prado\Web\TAssetManager::getAppendTimestamp() AppendTimestamp}.
	 * The query and fragment of the path stay on the URL and take no part in finding the file.
	 * The folder of an imported package file comes from {@see getScriptPackageFolder()} or
	 * {@see getStylePackageFolder()}.
	 * @param TAssetBundle $bundle the bundle
	 * @param TAssetBundleFile $file the script or stylesheet
	 * @param IMinifier $minifier the minifier for the file's language
	 * @throws TConfigurationException when the folder is no directory, the file is not in the
	 *   folder, or the bundles that share the folder have different publishing filters
	 * @return string the URL of the file
	 * @since 4.4.0
	 */
	protected function getBundleFileUrl(TAssetBundle $bundle, TAssetBundleFile $file, IMinifier $minifier): string
	{
		if ($file->getIsAbsolute()) {
			return $file->getPath();
		}
		$manager = $this->getBundleManager();
		if (($package = $manager->getPackageFile($file)) !== null) {
			[$folder, $path] = $package[0] ? $this->getStylePackageFolder($package[1]) : $this->getScriptPackageFolder($package[1]);
			[$name, $suffix] = TAssetBundleFile::splitPath($path);
		} else {
			$folder = $file->getFolderPath() ?? $bundle->getFolderPath();
			[$name, $suffix] = [$file->getFilePath(), $file->getPathSuffix()];
		}
		$application = $this->getApplication();
		if (($url = $application->getAssetManager()->resolveAsset($name, $folder)) !== null) {
			return $url;
		}
		if ($bundle->getBaseUrl() !== '') {
			return $bundle->combineBaseUrl($name . $suffix);
		}
		if (is_file($folder)) {
			throw new TConfigurationException('assetbundle_folder_invalid', $bundle->getID(), $folder);
		}
		if (is_dir($folder) && !is_file($folder . DIRECTORY_SEPARATOR . $name)) {
			throw new TConfigurationException('assetbundle_file_missing', $bundle->getID(), $name, $folder);
		}
		try {
			[$published, $baseUrl] = $manager->getFolderFilters($folder) === [] ? $this->getPackagePathUrl($folder) : $manager->publishFolder($folder);
		} catch (TInvalidDataValueException $e) {
			throw new TConfigurationException('assetbundle_folder_invalid', $bundle->getID(), $folder);
		}
		if ($application->getMode() !== TApplicationMode::Debug) {
			$name = $this->minifiedPackageFile($folder, $published, $name, $minifier);
		}
		return $this->appendFileTimestamp($baseUrl . '/' . $name, $published . DIRECTORY_SEPARATOR . $name, $suffix);
	}

	/**
	 * Completes the URL of a published file: adds its modification time when
	 * {@see \Prado\Web\TAssetManager::getAppendTimestamp() AppendTimestamp} is on, as the
	 * {@see \Prado\Web\TAssetManager::getTimestampVar() TimestampVar} parameter, then the
	 * query and fragment of the path.
	 * @param string $url the URL of the published file
	 * @param string $file the published file
	 * @param string $suffix the query and fragment of the path, or empty
	 * @return string the URL; without a timestamp when the file is missing or the parameter has no name
	 */
	private function appendFileTimestamp(string $url, string $file, string $suffix = ''): string
	{
		$assets = $this->getApplication()->getAssetManager();
		$var = null;
		if ($assets->getAppendTimestamp() && ($name = (string) $assets->getTimestampVar()) !== '' && is_file($file) && ($time = @filemtime($file)) !== false) {
			$url .= (str_contains($url, '?') ? '&' : '?') . rawurlencode($var = $name) . '=' . $time;
		}
		if ($suffix !== '') {
			$url .= $suffix[0] === '?' && str_contains($url, '?') ? '&' . substr($suffix, 1) : $suffix;
		}
		if ($var !== null) {
			$this->_timestampVars[$url] = $var;
		}
		return $url;
	}

	/**
	 * Registers a CSS file to be rendered in the page head
	 *
	 * The CSS files in themes are registered in {@see OnPreRenderComplete onPreRenderComplete} if you want to override
	 * CSS styles in themes you need to register it after this event is completed.
	 *
	 * Example:
	 * ```php
	 * <?php
	 * class BasePage extends TPage {
	 *   public function onPreRenderComplete($param) {
	 *     parent::onPreRenderComplete($param);
	 *     $url = 'path/to/your/stylesheet.css';
	 *     $this->getPage()->getClientScript()->registerStyleSheetFile($url, $url);
	 *   }
	 * }
	 * ```
	 *
	 * @param string $key a unique key identifying the file
	 * @param string $url URL to the CSS file
	 * @param string $media media type of the CSS (such as 'print', 'screen', etc.). Defaults to empty, meaning the CSS applies to all media types.
	 */
	public function registerStyleSheetFile($key, $url, $media = '')
	{
		if ($media === '') {
			$this->_styleSheetFiles[$key] = $url;
		} else {
			$this->_styleSheetFiles[$key] = [$url, $media];
		}

		if ($this->_bundleRegistering === 0) {
			$params = func_get_args();
			$this->_page->registerCachingAction('Page.ClientScript', 'registerStyleSheetFile', $params);
		}
	}

	/**
	 * Registers a CSS block to be rendered in the page head
	 * @param string $key a unique key identifying the CSS block
	 * @param string $css CSS block
	 * @param string $media media type of the CSS (such as 'print', 'screen', etc.). Defaults to empty, meaning the CSS applies to all media types.
	 */
	public function registerStyleSheet($key, $css, $media = '')
	{
		$this->_styleSheets[$key] = $css;

		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerStyleSheet', $params);
	}

	/**
	 * Returns the URLs of all stylesheet files referenced on the page
	 * @return array List of all stylesheet urls used in the page
	 */
	public function getStyleSheetUrls()
	{
		$stylesheets = array_values(
			array_map(function ($e) {
				return is_array($e) ? $e[0] : $e;
			}, $this->_styleSheetFiles)
		);

		foreach ($this->getApplication()->getAssetManager()->getPublished() as $path => $url) {
			if (substr($url, strlen($url) - 4) == '.css') {
				$stylesheets[] = $url;
			}
		}

		$stylesheets = array_unique($stylesheets);

		return $stylesheets;
	}

	/**
	 * Returns the scripts of the page for a callback response. A script without attributes
	 * is its URL. A script with attributes is an array:
	 *
	 * | Key | Value |
	 * |---|---|
	 * | `url` | the URL |
	 * | `integrity` | the Subresource Integrity value of a remote script |
	 * | `async`, `defer` | true when the tag has the attribute |
	 * | `timestamp` | the name of the timestamp parameter of the URL |
	 *
	 * @throws \Prado\Exceptions\TConfigurationException when a remote script has no integrity and
	 *   {@see TJavaScript::getRequireScriptIntegrity()} is on
	 * @return array the URLs and arrays, in load order
	 * @since 4.4.0
	 */
	public function getCallbackScriptList(): array
	{
		$assets = [];
		foreach ($this->_headScriptFiles as $asset) {
			$assets[$asset->getUrl()] = $asset;
		}
		$assets += $this->_scriptAssets;
		$list = [];
		foreach ($this->getScriptUrls() as $url) {
			$asset = $assets[$url] ?? new TJavaScriptAsset($url);
			$entry = ['url' => $url];
			if (!THttpUtility::isLocalUrl($url)) {
				if (($integrity = $asset->getIntegrity()) !== null) {
					$entry['integrity'] = $integrity;
				} elseif (TJavaScript::getRequireScriptIntegrity()) {
					$asset->__toString();	// throws as the tag of a page render does, unless the asset suppresses integrity
				}
			}
			if ($asset->getAsync()) {
				$entry['async'] = true;
			}
			if ($asset->getDefer()) {
				$entry['defer'] = true;
			}
			if (isset($this->_timestampVars[$url])) {
				$entry['timestamp'] = $this->_timestampVars[$url];
			}
			$list[] = count($entry) > 1 ? $entry : $url;
		}
		return $list;
	}

	/**
	 * Returns the stylesheets of the page for a callback response. A stylesheet without
	 * attributes is its URL. A stylesheet with attributes is an array with its `url`, and
	 * the `media` and the `integrity` that it has. A URL registered under several keys has
	 * the media of all of them, and none when one registration has none.
	 * @throws \Prado\Exceptions\TConfigurationException when a remote stylesheet has no integrity
	 *   and {@see TStyleSheetHelper::getRequireStyleIntegrity()} is on
	 * @return array the URLs and arrays, in load order
	 * @since 4.4.0
	 */
	public function getCallbackStyleSheetList(): array
	{
		$media = [];
		foreach ($this->_styleSheetFiles as $file) {
			[$url, $query] = is_array($file) ? $file : [$file, ''];
			if ((string) $query === '') {
				$media[$url] = false;
			} elseif (($media[$url] ?? []) !== false) {
				$media[$url][$query] = $query;
			}
		}
		$list = [];
		foreach ($this->getStyleSheetUrls() as $url) {
			$entry = ['url' => $url];
			if (!empty($media[$url])) {
				$entry['media'] = implode(', ', $media[$url]);
			}
			if (!THttpUtility::isLocalUrl($url)) {
				if (($integrity = TStyleSheetHelper::getStyleIntegrity($url)) !== null) {
					$entry['integrity'] = $integrity;
				} elseif (TStyleSheetHelper::getRequireStyleIntegrity()) {
					throw new TConfigurationException('stylesheet_integrity_required', $url);
				}
			}
			$list[] = count($entry) > 1 ? $entry : $url;
		}
		return $list;
	}

	/**
	 * Returns all the stylesheet code snippets referenced on the page
	 * @return array List of all stylesheet snippets used in the page
	 */
	public function getStyleSheetCodes()
	{
		return array_unique(array_values($this->_styleSheets));
	}

	/**
	 * Registers a javascript file in the page head
	 * @param string $key a unique key identifying the file
	 * @param string $url URL to the javascript file
	 * @param bool $async load the javascript file asynchronously, default false
	 */
	public function registerHeadScriptFile($key, $url, $async = false)
	{
		$this->checkIfNotInRender();
		$this->_headScriptFiles[$key] = new TJavaScriptAsset($url, $async);

		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerHeadScriptFile', $params);
	}

	/**
	 * Registers a javascript block in the page head.
	 * @param string $key a unique key identifying the script block
	 * @param string $script javascript block
	 */
	public function registerHeadScript($key, $script)
	{
		$this->checkIfNotInRender();
		$this->_headScripts[$key] = $script;

		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerHeadScript', $params);
	}

	/**
	 * Registers a javascript file to be rendered within the form
	 * @param string $key a unique key identifying the file
	 * @param string $url URL to the javascript file to be rendered
	 */
	public function registerScriptFile($key, $url)
	{
		$this->_scriptFiles[$key] = $url;

		if ($this->_bundleRegistering === 0) {
			$params = func_get_args();
			$this->_page->registerCachingAction('Page.ClientScript', 'registerScriptFile', $params);
		}
	}

	/**
	 * Registers a javascript script block at the beginning of the form
	 * @param string $key a unique key identifying the script block
	 * @param string $script javascript block
	 */
	public function registerBeginScript($key, $script)
	{
		$this->checkIfNotInRender();
		$this->_beginScripts[$key] = $script;

		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerBeginScript', $params);
	}

	/**
	 * Registers a javascript script block at the end of the form
	 * @param string $key a unique key identifying the script block
	 * @param string $script javascript block
	 */
	public function registerEndScript($key, $script)
	{
		$this->_endScripts[$key] = $script;

		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerEndScript', $params);
	}

	/**
	 * Registers a hidden field to be rendered in the form.
	 * @param string $name a unique key identifying the hidden field
	 * @param array|string $value hidden field value, if the value is an array, every element
	 * in the array will be rendered as a hidden field value.
	 */
	public function registerHiddenField($name, $value)
	{
		$this->_hiddenFields[$name] = $value;

		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'registerHiddenField', $params);
	}

	/**
	 * @param string $key a unique key
	 * @return bool whether there is a CSS file registered with the specified key
	 */
	public function isStyleSheetFileRegistered($key)
	{
		return isset($this->_styleSheetFiles[$key]);
	}

	/**
	 * @param string $key a unique key
	 * @return bool whether there is a CSS block registered with the specified key
	 */
	public function isStyleSheetRegistered($key)
	{
		return isset($this->_styleSheets[$key]);
	}

	/**
	 * @param string $key a unique key
	 * @return bool whether there is a head javascript file registered with the specified key
	 */
	public function isHeadScriptFileRegistered($key)
	{
		return isset($this->_headScriptFiles[$key]);
	}

	/**
	 * @param string $key a unique key
	 * @return bool whether there is a head javascript block registered with the specified key
	 */
	public function isHeadScriptRegistered($key)
	{
		return isset($this->_headScripts[$key]);
	}

	/**
	 * @param string $key a unique key
	 * @return bool whether there is a javascript file registered with the specified key
	 */
	public function isScriptFileRegistered($key)
	{
		return isset($this->_scriptFiles[$key]);
	}

	/**
	 * @param string $key a unique key
	 * @return bool whether there is a beginning javascript block registered with the specified key
	 */
	public function isBeginScriptRegistered($key)
	{
		return isset($this->_beginScripts[$key]);
	}

	/**
	 * @param string $key a unique key
	 * @return bool whether there is an ending javascript block registered with the specified key
	 */
	public function isEndScriptRegistered($key)
	{
		return isset($this->_endScripts[$key]);
	}

	/**
	 * @return bool true if any end scripts are registered.
	 */
	public function hasEndScripts()
	{
		return count($this->_endScripts) > 0;
	}

	/**
	 * @return bool true if any begin scripts are registered.
	 */
	public function hasBeginScripts()
	{
		return count($this->_beginScripts) > 0;
	}

	/**
	 * @param string $key a unique key
	 * @return bool whether there is a hidden field registered with the specified key
	 */
	public function isHiddenFieldRegistered($key)
	{
		return isset($this->_hiddenFields[$key]);
	}

	/**
	 * Renders the registered stylesheet files as `<link rel="stylesheet">` tags through
	 * {@see TStyleSheetHelper::renderStyleSheetFiles()}, with the CSP nonce and, for
	 * remote URLs, the registered integrity.
	 * @param \Prado\Web\UI\THtmlWriter $writer writer for the rendering purpose
	 */
	public function renderStyleSheetFiles($writer)
	{
		$writer->write(TStyleSheetHelper::renderStyleSheetFiles($this->_styleSheetFiles));
	}

	/**
	 * Renders the registered CSS blocks in one `<style>` element through
	 * {@see TStyleSheetHelper::renderStyleBlocks()}, with the CSP nonce.
	 * @param \Prado\Web\UI\THtmlWriter $writer writer for the rendering purpose
	 */
	public function renderStyleSheets($writer)
	{
		$writer->write(TStyleSheetHelper::renderStyleBlocks($this->_styleSheets));
	}

	/**
	 * @param \Prado\Web\UI\THtmlWriter $writer writer for the rendering purpose
	 */
	public function renderHeadScriptFiles($writer)
	{
		$this->_headScriptFilesRendered = true;
		$this->renderScriptFiles($writer, $this->_headScriptFiles);
	}

	/**
	 * @param \Prado\Web\UI\THtmlWriter $writer writer for the rendering purpose
	 */
	public function renderHeadScripts($writer)
	{
		$writer->write(TJavaScript::renderScriptBlocks($this->_headScripts));
	}

	/**
	 * Renders pending script files at the beginning of the form.
	 *
	 * This is typically called during form rendering to output script file tags.
	 * Scripts marked as already rendered will be skipped.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer The HTML writer for output.
	 */
	public function renderScriptFilesBegin($writer)
	{
		$this->renderAllPendingScriptFiles($writer);
	}

	/**
	 * Renders pending script files at the end of the form.
	 *
	 * This is typically called during form rendering to output script file tags.
	 * Scripts marked as already rendered will be skipped.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer The HTML writer for output.
	 */
	public function renderScriptFilesEnd($writer)
	{
		$this->renderAllPendingScriptFiles($writer);
	}

	/**
	 * Marks a script file as rendered to prevent duplicate rendering.
	 *
	 * Call this method to indicate that a script file has already been output
	 * and should not be rendered again by subsequent render calls.
	 *
	 * @param string|TJavaScriptAsset $url The URL of the script file to mark as rendered,
	 *                                      or a TJavaScriptAsset object.
	 */
	public function markScriptFileAsRendered($url)
	{
		$url = ($url instanceof TJavaScriptAsset) ? $url->getUrl() : $url;
		$this->_renderedScriptFiles[$url] = $url;
		$params = func_get_args();
		$this->_page->registerCachingAction('Page.ClientScript', 'markScriptFileAsRendered', $params);
	}

	/**
	 * Renders a collection of script files to the writer.
	 *
	 * Each script is output using {@see TJavaScript::renderScriptFile} and
	 * marked as rendered. The URL of a bundle script that has attributes renders
	 * with them.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer The HTML writer for output.
	 * @param array $scripts Array of script file URLs or TJavaScriptAsset objects.
	 */
	protected function renderScriptFiles($writer, array $scripts)
	{
		foreach ($scripts as $script) {
			if (is_string($script) && isset($this->_scriptAssets[$script])) {
				$script = $this->_scriptAssets[$script];
			}
			$writer->write(TJavaScript::renderScriptFile($script));
			$this->markScriptFileAsRendered($script);
		}
	}

	/**
	 * Returns the list of script files that have been marked as rendered.
	 *
	 * @return array Map of rendered script URLs to themselves.
	 */
	protected function getRenderedScriptFiles()
	{
		return $this->_renderedScriptFiles;
	}

	/**
	 * Renders all pending (not yet rendered) script files.
	 *
	 * Only scripts that have not been marked as rendered will be output.
	 * After rendering, scripts are marked as rendered to prevent duplicates.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer The HTML writer for output.
	 */
	public function renderAllPendingScriptFiles($writer)
	{
		if (!empty($this->_scriptFiles)) {
			$addedScripts = array_diff($this->_scriptFiles, $this->getRenderedScriptFiles());
			$this->renderScriptFiles($writer, $addedScripts);
		}
	}

	/**
	 * @param \Prado\Web\UI\THtmlWriter $writer writer for the rendering purpose
	 */
	public function renderBeginScripts($writer)
	{
		$writer->write(TJavaScript::renderScriptBlocks($this->_beginScripts));
	}

	/**
	 * @param \Prado\Web\UI\THtmlWriter $writer writer for the rendering purpose
	 */
	public function renderEndScripts($writer)
	{
		$writer->write(TJavaScript::renderScriptBlocks($this->_endScripts));
	}

	/**
	 * @param \Prado\Web\UI\THtmlWriter $writer writer for the rendering purpose
	 */
	public function renderBeginScriptsCallback($writer)
	{
		$writer->write(TJavaScript::renderScriptBlocksCallback($this->_beginScripts));
	}

	/**
	 * @param \Prado\Web\UI\THtmlWriter $writer writer for the rendering purpose
	 */
	public function renderEndScriptsCallback($writer)
	{
		$writer->write(TJavaScript::renderScriptBlocksCallback($this->_endScripts));
	}

	/**
	 * Renders hidden fields at the beginning of the form.
	 *
	 * Hidden fields are rendered as text input elements with autocomplete="off"
	 * to prevent browser restoration of values on page reload.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer The HTML writer for output.
	 */
	public function renderHiddenFieldsBegin($writer)
	{
		$this->renderHiddenFieldsInt($writer, true);
	}

	/**
	 * Renders hidden fields at the end of the form.
	 *
	 * Hidden fields that were already rendered in begin will be skipped.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer The HTML writer for output.
	 */
	public function renderHiddenFieldsEnd($writer)
	{
		$this->renderHiddenFieldsInt($writer, false);
	}

	/**
	 * Flushes all pending script file registrations.
	 *
	 * This forces any pending script files to be rendered immediately.
	 * This is useful when a control needs to ensure its scripts are included
	 * before rendering completes. On callback requests, this does nothing
	 * as scripts are handled differently for callbacks.
	 *
	 * @param \Prado\Web\UI\THtmlWriter $writer The HTML writer for output.
	 * @param null|TControl $control The control forcing the flush (used only in error messages).
	 * @see renderAllPendingScriptFiles
	 */
	public function flushScriptFiles($writer, $control = null)
	{
		if (!$this->_page->getIsCallback()) {
			$this->_page->ensureRenderInForm($control);
			$this->renderAllPendingScriptFiles($writer);
		}
	}

	/**
	 * Renders hidden fields. To avoid browsers from trying to restore the previous
	 * state of the fields after a page reload, the autocomplete="off" attribute is used.
	 * Unfortunately this attribute is invalid for hidden fields, so text fields are
	 * rendered instead (#642). Their container carries `data-prado-dirty-ignore`, so
	 * {@see \Prado\Web\UI\WebControls\TUnsavedChangesGuard} does not watch them.
	 * The `id` of a field is its name. An array field renders one `name[]` field per
	 * element; only the first carries the `id`, since an `id` is unique in a page.
	 * @param \Prado\Web\UI\THtmlWriter $writer writer for the rendering purpose
	 * @param mixed $initial
	 */
	protected function renderHiddenFieldsInt($writer, $initial)
	{
		if ($initial) {
			$this->_renderedHiddenFields = [];
		}
		$str = '';
		foreach ($this->_hiddenFields as $name => $value) {
			if (in_array($name, $this->_renderedHiddenFields)) {
				continue;
			}
			if (is_array($value)) {
				$idAttribute = ' id="' . $name . '"';
				foreach ($value as $v) {
					$str .= '<input type="text" style="display:none" autocomplete="off" name="' . $name . '[]"' . $idAttribute . ' value="' . THttpUtility::htmlEncode($v) . "\" />\n";
					$idAttribute = '';
				}
			} else {
				$str .= '<input type="text" style="display:none" autocomplete="off" name="' . $name . '" id="' . $name . '" value="' . THttpUtility::htmlEncode($value) . "\" />\n";
			}
			$this->_renderedHiddenFields[] = $name;
		}
		if ($str !== '') {
			$writer->write("<div style=\"visibility:hidden;\" data-prado-dirty-ignore=\"\">\n" . $str . "</div>\n");
		}
	}

	/**
	 * Returns all registered hidden fields.
	 *
	 * @return array Map of hidden field names to their values.
	 *                If a value is an array, multiple hidden fields will be rendered.
	 */
	public function getHiddenFields()
	{
		return $this->_hiddenFields;
	}

	/**
	 * Checks whether page rendering has not begun yet
	 * @throws \Exception
	 */
	protected function checkIfNotInRender()
	{
		if ($form = $this->_page->getInFormRender()) {
			throw new \Exception('Operation invalid when page is already rendering');
		}
	}
}
