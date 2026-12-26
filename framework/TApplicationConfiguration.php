<?php

/**
 * TApplication class file
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado;

use Prado\Exceptions\TConfigurationException;
use Prado\Prado;
use Prado\Util\TComposerReflection;
use Prado\Util\Traits\TModuleConfigurationFileTrait;
use Prado\Xml\TXmlDocument;

/**
 * TApplicationConfiguration class
 *
 * TApplicationConfiguration parses an application configuration file, either XML
 * (`application.xml`) or PHP (an array returned from `application.php`), into a
 * structured, cache-safe form that {@see TApplication::applyConfiguration()}
 * consumes. Both formats describe the same logical sections:
 *
 * - **Application properties** are direct property assignments on
 *   {@see TApplication} (for example `Mode`, `DefaultModule`).
 * - **Paths** are `aliases` (named directory shortcuts resolved via
 *   {@see \Prado\Prado::setPathOfAlias()}) and `using` namespaces forwarded to
 *   {@see \Prado\Prado::using()}.
 * - **Includes** are recursive include entries, optionally guarded by a `when`
 *   expression evaluated against the live application.
 * - **Error messages** are extra exception-message files declared by `<errorMessage>`
 *   tags (XML), an `errormessages` key (PHP), or any installed Composer extension's
 *   `extra.prado.error-messages` (system-wide). Their absolute paths are exposed via
 *   {@see getErrorMessages()}.
 * - **Class map** is the Prado3-namespace class map (class name => PHP FQN) declared
 *   by any installed Composer extension's `extra.prado.class-map` (system-wide, data
 *   only), exposed via {@see getClassMap()}.
 * - **Modules** are declarative module registrations, instantiated in dependency
 *   order during {@see TApplication::applyConfiguration()}. A module id that is a
 *   Composer package name (`vendor/package`) resolves its class from the package's
 *   bootstrap declaration via {@see getComposerExtensionClass()}.
 * - **Services** are service-class registrations stored as four-element tuples
 *   `[class, properties, configElement, behaviors]`. The `behaviors` come from the
 *   `<behavior>` / `<behaviors>` children of `<service>` (XML) or its `behaviors` key
 *   (PHP) and attach to the service instance before its properties are set. The rest
 *   of the body (`configElement`) is held
 *   lazily until {@see TApplication::startService()} resolves a request; at that
 *   point a fresh `TApplicationConfiguration` parses the body and is applied
 *   recursively with `$withinService = true`, letting the service declare its own
 *   modules, parameters, and includes that do not affect the application until the
 *   service runs.
 * - **Parameters** are named values exposed via {@see TApplication::getParameters()},
 *   either bare scalars or component-typed entries. A parameter with `final` set
 *   true is finalized when applied ({@see TApplicationParameters}); later
 *   configurations and code cannot change it. {@see getFinalParameters()} lists them.
 * - **Behaviors** are application-level behavior definitions, exposed via
 *   {@see getConfiguredBehaviors()}. {@see \Prado\Util\TBehaviorsModule} documents the
 *   entry schema and the `<behavior>` / `<behaviors>` syntax, which modules and services share.
 *
 * ### XML configuration
 *
 * ```xml
 * <application id="my-app" Mode="Performance">
 *
 *   <include file="Application.Common.shared-config" when="$this->getMode() == 'Performance'"/>
 *
 *   <paths>
 *     <alias id="Common" path="../common"/>
 *     <using namespace="Application.Common.*"/>
 *   </paths>
 *
 *   <errorMessage file="Application.messages.app-messages"/>
 *
 *   <parameters>
 *     <parameter id="SiteName" value="My Site"/>
 *     <parameter id="DeveloperMode" value="0" final="true"/>
 *     <parameter id="Mailer" class="MyMailer" Host="smtp.example.com"/>
 *   </parameters>
 *
 *   <!-- Application-wide behaviors. `<behaviors>` groups may nest; a wrapper's
 *        Attach caps its descendants (false < Debug < true). -->
 *   <behavior Name="audit" Class="MyAuditBehavior" />
 *   <behaviors>  <!-- Acme plugin's behavior set -->
 *     <behavior Name="plugin"   Class="Acme\PluginBehavior"   AttachTo="Application"/>
 *     <behaviors Attach="Debug">  <!-- caps this subset to Debug-only -->
 *       <behavior Name="profiler" Class="Acme\ProfilerBehavior" AttachTo="Application"/>
 *     </behaviors>
 *   </behaviors>
 *
 *   <modules>
 *     <module id="cache" class="Prado\Caching\TFileCache" Directory="runtime/cache"/>
 *   </modules>
 *
 *   <services>
 *     <service id="page" class="Prado\Web\Services\TPageService" DefaultPage="Home">
 *       <!-- Attaches to the page service instance when "page" starts. -->
 *       <behavior Name="pageAudit" Class="MyPageServiceAuditBehavior"/>
 *       <!-- The rest of the body is held lazily until the "page" service starts. -->
 *       <parameters>
 *         <parameter id="PageTitle" value="My Site"/>
 *       </parameters>
 *       <modules>
 *         <module id="pageThemes" class="Prado\Web\UI\TThemeManager"/>
 *       </modules>
 *     </service>
 *   </services>
 *
 * </application>
 * ```
 *
 * ### PHP configuration
 *
 * Equivalent shape returned from `application.php`. Top-level keys mirror the XML
 * element names.
 *
 * ```php
 * return [
 *   'application' => ['Mode' => 'Performance'],
 *
 *   'includes' => [
 *     ['file' => 'Application.Common.shared-config', 'when' => '$this->getMode() == "Performance"'],
 *   ],
 *
 *   'paths' => [
 *     'aliases' => ['Common' => '../common'],
 *     'using'   => ['Application.Common.*'],
 *   ],
 *
 *   'errormessages' => ['Application.messages.app-messages'],
 *
 *   'parameters' => [
 *     'SiteName' => 'My Site',
 *     'DeveloperMode' => ['value' => '0', 'final' => true],
 *     'Mailer'   => ['class' => 'MyMailer', 'properties' => ['Host' => 'smtp.example.com']],
 *   ],
 *
 *   'behaviors' => [
 *     ['name' => 'audit',    'class' => 'MyAuditBehavior'],
 *     ['attach' => 'Debug', 'behaviors' => [
 *       ['name' => 'profiler', 'class' => 'MyProfilerBehavior', 'attachto' => 'Application'],
 *     ]],
 *   ],
 *
 *   'modules' => [
 *     'cache' => ['class' => Prado\Caching\TFileCache::class,
 *                 'properties' => ['Directory' => 'runtime/cache']],
 *   ],
 *
 *   'services' => [
 *     'page' => ['class' => Prado\Web\Services\TPageService::class,
 *                'properties' => ['DefaultPage' => 'Home'],
 *                // Attached to the page service instance when "page" starts:
 *                'behaviors'  => [['name' => 'pageAudit', 'class' => 'MyPageServiceAuditBehavior']],
 *                // Held verbatim until the service starts, then parsed
 *                // by a fresh TApplicationConfiguration:
 *                'modules'    => [ ... ],
 *                'parameters' => [ ... ]],
 *   ],
 * ];
 * ```
 *
 * ### Composer extension packages
 *
 * An installed Composer package that declares an `extra.prado` section is a Prado
 * extension. Its fields:
 *
 * | Field            | Value                                      | Effect |
 * |------------------|--------------------------------------------|--------|
 * | `bootstrap`      | bootstrap {@see \Prado\TModule} class name | Opt-in module by id |
 * | `error-messages` | path or array of paths                     | System-wide message files |
 * | `class-map`      | map, JSON file, or array of both           | System-wide class map (data) |
 *
 * `bootstrap` runs as a module only when `<module id="vendor/package"/>` appears in
 * `<modules>`; {@see getComposerExtensionClass()} resolves the class, falling back to the
 * legacy top-level `extra.bootstrap` ({@see getComposerExtensionClassLegacy()}, deprecated).
 * Giving such a module an explicit `class` is an error, since the class comes from the package.
 *
 * `error-messages` and `class-map` load for every installed extension, independent of the
 * bootstrap module, and {@see TApplication::applyConfiguration()} applies them before any
 * module initializes.
 *
 * `error-messages` is a package-relative path (or array of paths) to message files, resolved
 * to absolute via {@see \Prado\Util\TComposerReflection::getPackagePath()} and registered with
 * {@see \Prado\Exceptions\TException::addMessageFile()} (exposed by {@see getErrorMessages()}).
 *
 * `class-map` is data, never executed. A single value is treated as a one-element array; in
 * the array a non-numeric key is a Prado3 class name mapped to its PHP FQN, and a numeric key
 * (a list entry) is a package-relative path to a JSON file holding such a map. The merged
 * map is exposed via {@see getClassMap()} and registered with {@see \Prado\Prado::registerClassMap()};
 * the first declaration of a class name wins.
 *
 * ```json
 * {
 *   "name": "acme/prado-extension",
 *   "extra": {
 *     "bootstrap":     "OldKeyIs\\Deprecated\\TBootstrapModule",
 *     "prado": {
 *       "bootstrap":      "Acme\\PradoExtension\\TBootstrapModule",
 *       "error-messages": "messages/acme-messages.txt",
 *       "class-map":      { "TAcmeWidget": "Acme\\Widget\\TAcmeWidget", "0": "config/more-classes.json" }
 *     }
 *   }
 * }
 * ```
 *
 * ```xml
 * <!-- Using the extension's bootstrap module in the application configuration.
 *      Its error-messages and class-map load system-wide even without this entry. -->
 * <modules>
 *   <module id="acme/prado-extension"/>
 * </modules>
 * ```
 *
 * ### How a parsed configuration is applied
 *
 * {@see TApplication::applyConfiguration()} consumes the parsed object in this
 * order: path aliases and usings → class map ({@see \Prado\Prado::registerClassMap()})
 * and error-message files ({@see \Prado\Exceptions\TException::addMessageFile()}) →
 * application behaviors and properties (skipped under `$withinService`) → service registrations →
 * parameters → modules (instantiate → sort by {@see \Prado\Util\IModuleDependency}
 * → `dyPreInit` → `init` → `dyPostInit`) → recursive includes. Services do not
 * start here; each service's
 * `configElement` is reparsed and applied via a fresh `TApplicationConfiguration`
 * only when {@see TApplication::startService()} resolves a request.
 *
 * ### File I/O
 *
 * {@see loadFromFile()} delegates the actual read to {@see readConfigurationFile()},
 * which subclasses override to add formats (JSON, YAML, in-memory test payloads).
 * When the configuration type is `null`, the file extension picks PHP vs. XML.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @author Carl G. Mathisen <carlgmathisen@gmail.com>
 * @author Brad Anderson <belisoful@icloud.com> Composer Bootstrap, error messages,
 *		class maps, behaviors
 * @since 3.0
 */
class TApplicationConfiguration extends \Prado\TApplicationComponent
{
	use TModuleConfigurationFileTrait;
	/**
	 * Name of the Composer field naming a package's Prado bootstrap module class,
	 * read from `extra.prado.bootstrap` (preferred) or the legacy `extra.bootstrap`.
	 */
	public const COMPOSER_EXTRA_CLASS = 'bootstrap';
	/**
	 * Name of the `extra.prado` field naming a package's exception message
	 * file(s) (a string or array of paths relative to the package), registered
	 * via {@see \Prado\Exceptions\TException::addMessageFile()}.
	 * @since 4.4.0
	 */
	public const COMPOSER_EXTRA_ERRORMESSAGES = 'error-messages';
	/**
	 * Name of the `extra.prado` field carrying a package's Prado3-namespace class map
	 * (data, never executed). The value is a class name => PHP FQN map, a package-relative
	 * path to a JSON file holding such a map, or an array mixing both (string keys are
	 * class names, integer keys are JSON file paths). Merged into the autoloader via
	 * {@see \Prado\Prado::registerClassMap()}.
	 * @since 4.4.0
	 */
	public const COMPOSER_EXTRA_CLASSMAP = 'class-map';
	/**
	 * @var array list of included configurations
	 */
	private $_includes = [];
	/**
	 * @var array list of path aliases, indexed by alias names
	 */
	private $_aliases = [];
	/**
	 * @var array list of namespaces to be used
	 */
	private $_usings = [];
	/**
	 * @var array<string, string> merged Prado3-namespace class map (class name =>
	 *   PHP FQN) collected from installed extensions, applied via
	 *   {@see \Prado\Prado::registerClassMap()} at apply time.
	 * @since 4.4.0
	 */
	private $_classMap = [];
	/**
	 * @var string[] absolute paths of extra exception message files to register
	 *   via {@see \Prado\Exceptions\TException::addMessageFile()} at apply time.
	 * @since 4.4.0
	 */
	private $_errorMessages = [];
	/**
	 * @var array list of application initial property values, indexed by property names
	 */
	private $_properties = [];
	/**
	 * @var array list of service configurations
	 */
	private $_services = [];
	/**
	 * @var array list of parameters
	 */
	private $_parameters = [];
	/**
	 * @var array<int|string, true> ids of the parameters marked final
	 */
	private $_finalParameters = [];
	/**
	 * @var array list of module configurations
	 */
	private $_modules = [];
	/**
	 * @var array list of application-level behavior configuration entries
	 * @since 4.4.0
	 */
	private $_behaviors = [];
	/**
	 * @var bool whether this configuration contains actual stuff
	 */
	private $_empty = true;
	/**
	 * @var ?string configuration type used while parsing ({@see TApplication::CONFIG_TYPE_PHP}
	 *   or {@see TApplication::CONFIG_TYPE_XML}); `null` defers to the application
	 *   then to extension-based auto-detect.
	 * @since 4.4.0
	 */
	private $_configurationType;

	/**
	 * @return ?string the configuration type used while parsing, or `null` when
	 *   not set (defers to the application then to extension auto-detect).
	 * @since 4.4.0
	 */
	public function getConfigurationType(): ?string
	{
		return $this->_configurationType;
	}

	/**
	 * Sets the configuration type used while parsing, the first fallback for a
	 * `null` `$type` in {@see loadFromFile()}.
	 * @param ?string $value the configuration type ({@see TApplication::CONFIG_TYPE_PHP}
	 *   or {@see TApplication::CONFIG_TYPE_XML}), or `null` to defer.
	 * @since 4.4.0
	 */
	public function setConfigurationType(?string $value): void
	{
		$this->_configurationType = $value;
	}

	/**
	 * Parses the application configuration file. Delegates the raw read to
	 * {@see readConfigurationFile()} and dispatches the result by shape:
	 * `array` → {@see loadFromPhp()}, {@see TXmlDocument} → {@see loadFromXml()},
	 * `null` → no-op.
	 * @param string $fname configuration file name.
	 * @param ?string $type configuration type ({@see TApplication::CONFIG_TYPE_PHP}
	 *   or {@see TApplication::CONFIG_TYPE_XML}). When `null`, falls back to
	 *   {@see getConfigurationType()}, then the active application's type, then
	 *   extension-based auto-detect.
	 * @throws TConfigurationException if there is any parsing error
	 */
	public function loadFromFile($fname, ?string $type = null)
	{
		$type ??= $this->getConfigurationType();
		$type ??= $this->getApplication()?->getConfigurationType();
		$content = $this->readConfigurationFile($type, $fname);

		if ($content instanceof TXmlDocument) {
			$this->loadFromXml($content, dirname($fname));
		} elseif (is_array($content)) {
			$this->loadFromPhp($content, dirname($fname));
		}
	}

	/**
	 * Reads a configuration file into the shape its loader expects. `null`
	 * `$type` auto-detects by extension (`.php` → PHP, else XML). Override
	 * to add formats (JSON, YAML, ...).
	 * @param ?string $type {@see TApplication::CONFIG_TYPE_PHP},
	 *   {@see TApplication::CONFIG_TYPE_XML}, or `null` to auto-detect.
	 * @param string $fname configuration file name.
	 * @return null|array|TXmlDocument array for {@see loadFromPhp()},
	 *   TXmlDocument for {@see loadFromXml()}, `null` to skip.
	 * @since 4.4.0
	 */
	protected function readConfigurationFile($type, $fname)
	{
		if ($type === null) {
			$type = strtolower(pathinfo($fname, PATHINFO_EXTENSION)) === 'php'
				? TApplication::CONFIG_TYPE_PHP
				: TApplication::CONFIG_TYPE_XML;
		}
		if ($type === TApplication::CONFIG_TYPE_PHP) {
			$content = include $fname;
			return is_array($content) ? $content : null;
		}
		$dom = new TXmlDocument();
		$dom->loadFromFile($fname);
		return $dom;
	}

	/**
	 * @return bool whether this configuration contains actual stuff
	 */
	public function getIsEmpty()
	{
		return $this->_empty;
	}

	/**
	 * Parses the application configuration given in terms of a PHP array.
	 * @param array $config the PHP array
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	public function loadFromPhp($config, $configPath)
	{
		// application properties
		if (isset($config['application'])) {
			foreach ($config['application'] as $name => $value) {
				$this->_properties[$name] = $value;
			}
			$this->_empty = false;
		}

		if (isset($config['paths']) && is_array($config['paths'])) {
			$this->loadPathsPhp($config['paths'], $configPath);
		}

		if (isset($config['modules']) && is_array($config['modules'])) {
			$this->loadModulesPhp($config['modules'], $configPath);
		}

		if (isset($config['services']) && is_array($config['services'])) {
			$this->loadServicesPhp($config['services'], $configPath);
		}

		if (isset($config['parameters']) && is_array($config['parameters'])) {
			$this->loadParametersPhp($config['parameters'], $configPath);
		}

		if (isset($config['includes']) && is_array($config['includes'])) {
			$this->loadExternalPhp($config['includes'], $configPath);
		}

		if (isset($config['errormessages'])) {
			foreach ((array) $config['errormessages'] as $file) {
				if (is_string($file) && $file !== '') {
					$this->addErrorMessageFile($file, $configPath);
					$this->_empty = false;
				}
			}
		}

		if (isset($config['behaviors']) && is_array($config['behaviors'])) {
			foreach (self::parseBehaviorsPhp($config['behaviors']) as $entry) {
				$this->_behaviors[] = $entry;
			}
			$this->_empty = false;
		}
	}

	/**
	 * Parses the application configuration given in terms of a TXmlElement.
	 * @param \Prado\Xml\TXmlElement $dom the XML element
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	public function loadFromXml($dom, $configPath)
	{
		// application properties
		foreach ($dom->getAttributes() as $name => $value) {
			$this->_properties[$name] = $value;
			$this->_empty = false;
		}

		foreach ($dom->getElements() as $element) {
			switch ($element->getTagName()) {
				case 'paths':
					$this->loadPathsXml($element, $configPath);
					break;
				case 'modules':
					$this->loadModulesXml($element, $configPath);
					break;
				case 'services':
					$this->loadServicesXml($element, $configPath);
					break;
				case 'parameters':
					$this->loadParametersXml($element, $configPath);
					break;
				case 'include':
					$this->loadExternalXml($element, $configPath);
					break;
				case 'behaviors':
					foreach (self::parseBehaviorsXml($element) as $entry) {
						$this->_behaviors[] = $entry;
					}
					$this->_empty = false;
					break;
				case 'behavior':
					$this->_behaviors[] = self::parseBehaviorXml($element);
					$this->_empty = false;
					break;
				case 'errorMessage':
					$file = $element->getAttribute('file');
					if ($file !== null && $file !== '') {
						$this->addErrorMessageFile($file, $configPath);
						$this->_empty = false;
					}
					break;
				default:
					//throw new TConfigurationException('appconfig_tag_invalid',$element->getTagName());
					break;
			}
		}
	}

	/**
	 * Loads the paths PHP array
	 * @param array $pathsNode the paths PHP array
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	protected function loadPathsPhp($pathsNode, $configPath)
	{
		if (isset($pathsNode['aliases']) && is_array($pathsNode['aliases'])) {
			foreach ($pathsNode['aliases'] as $id => $path) {
				$path = str_replace('\\', '/', $path);
				if (preg_match('/^\\/|.:\\/|.:\\\\/', $path)) {	// if absolute path
					$p = realpath($path);
				} else {
					$p = realpath($configPath . DIRECTORY_SEPARATOR . $path);
				}
				if ($p === false || !is_dir($p)) {
					throw new TConfigurationException('appconfig_aliaspath_invalid', $id, $path);
				}
				if (isset($this->_aliases[$id])) {
					throw new TConfigurationException('appconfig_alias_redefined', $id);
				}
				$this->_aliases[$id] = $p;
				$this->_empty = false;
			}
		}

		if (isset($pathsNode['using']) && is_array($pathsNode['using'])) {
			foreach ($pathsNode['using'] as $namespace) {
				$this->_usings[] = $namespace;
				$this->_empty = false;
			}
		}
	}

	/**
	 * Loads the paths XML node.
	 * @param \Prado\Xml\TXmlElement $pathsNode the paths XML node
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	protected function loadPathsXml($pathsNode, $configPath)
	{
		foreach ($pathsNode->getElements() as $element) {
			switch ($element->getTagName()) {
				case 'alias':
					{
						if (($id = $element->getAttribute('id')) !== null && ($path = $element->getAttribute('path')) !== null) {
							$path = str_replace('\\', '/', $path);
							if (preg_match('/^\\/|.:\\/|.:\\\\/', $path)) {	// if absolute path
								$p = realpath($path);
							} else {
								$p = realpath($configPath . DIRECTORY_SEPARATOR . $path);
							}
							if ($p === false || !is_dir($p)) {
								throw new TConfigurationException('appconfig_aliaspath_invalid', $id, $path);
							}
							if (isset($this->_aliases[$id])) {
								throw new TConfigurationException('appconfig_alias_redefined', $id);
							}
							$this->_aliases[$id] = $p;
						} else {
							throw new TConfigurationException('appconfig_alias_invalid');
						}
						$this->_empty = false;
						break;
					}
				case 'using':
					{
						if (($namespace = $element->getAttribute('namespace')) !== null) {
							$this->_usings[] = $namespace;
						} else {
							throw new TConfigurationException('appconfig_using_invalid');
						}
						$this->_empty = false;
						break;
					}
				default:
					throw new TConfigurationException('appconfig_paths_invalid', $element->getTagName());
			}
		}
	}

	/**
	 * Returns the bootstrap {@see \Prado\TModule} class a Composer package declares.
	 * Read from `extra.prado.bootstrap` (preferred); falls back to the legacy
	 * `extra.bootstrap` via {@see getComposerExtensionClassLegacy()}. Used to
	 * resolve a module id that is a Composer package name (`vendor/package`).
	 * @param string $name the Composer package name, for example `vendor/package`.
	 * @return null|string the bootstrap class, or null when the package declares none.
	 * @since 4.2.0
	 */
	public function getComposerExtensionClass($name)
	{
		$class = TComposerReflection::getPradoExtra($name, self::COMPOSER_EXTRA_CLASS);
		if (!is_string($class)) {
			$class = $this->getComposerExtensionClassLegacy($name);
		}
		return is_string($class) ? $class : null;
	}

	/**
	 * Returns the bootstrap class from the legacy un-nested `extra.bootstrap`
	 * Composer field.
	 * @param string $name the Composer package name, for example `vendor/package`.
	 * @return null|string the bootstrap class, or null when the field is absent.
	 * @deprecated 4.4.0 declare the bootstrap under `extra.prado.bootstrap` instead.
	 * @since 4.4.0
	 */
	protected function getComposerExtensionClassLegacy($name)
	{
		$class = TComposerReflection::getExtra($name, self::COMPOSER_EXTRA_CLASS);
		return is_string($class) ? $class : null;
	}

	/**
	 * Loads the modules PHP array.
	 * @param array $modulesNode the modules PHP array
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	protected function loadModulesPhp($modulesNode, $configPath)
	{
		foreach ($modulesNode as $id => $module) {
			if (strpos($id, '/') !== false && ($class = $this->getComposerExtensionClass($id))) {
				if (isset($module['class'])) {
					throw new TConfigurationException('appconfig_moduletype_inapplicable', $id);
				}
				$module['class'] = $class;
			}
			if (!isset($module['class'])) {
				throw new TConfigurationException('appconfig_moduletype_required', $id);
			}
			$type = $module['class'];
			unset($module['class']);
			$properties = [];
			if (isset($module['properties'])) {
				$properties = $module['properties'];
				unset($module['properties']);
			}
			$properties['id'] = $id;
			$behaviors = [];
			if (isset($module['behaviors']) && is_array($module['behaviors'])) {
				$behaviors = self::parseBehaviorsPhp($module['behaviors']);
				unset($module['behaviors']);
			}
			$this->_modules[$id] = [$type, $properties, $module, $behaviors];
			$this->_empty = false;
		}
	}

	/**
	 * Loads the modules XML node.
	 * @param \Prado\Xml\TXmlElement $modulesNode the modules XML node
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	protected function loadModulesXml($modulesNode, $configPath)
	{
		foreach ($modulesNode->getElements() as $element) {
			if ($element->getTagName() === 'module') {
				$properties = $element->getAttributes();
				$id = $properties->itemAt('id');
				$type = $properties->remove('class');
				if (strpos($id ?? '', '/') !== false && ($class = $this->getComposerExtensionClass($id))) {
					if ($type) {
						throw new TConfigurationException('appconfig_moduletype_inapplicable', $id);
					}
					$type = $class;
				}
				if ($type === null) {
					throw new TConfigurationException('appconfig_moduletype_required', $id);
				}
				$behaviors = self::extractBehaviorsXml($element);
				$element->setParent(null);
				if ($id === null) {
					$this->_modules[] = [$type, $properties->toArray(), $element, $behaviors];
				} else {
					$this->_modules[$id] = [$type, $properties->toArray(), $element, $behaviors];
				}
				$this->_empty = false;
			} else {
				throw new TConfigurationException('appconfig_modules_invalid', $element->getTagName());
			}
		}
	}

	/**
	 * Loads the services PHP array.
	 * @param array $servicesNode the services PHP array
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	protected function loadServicesPhp($servicesNode, $configPath)
	{
		foreach ($servicesNode as $id => $service) {
			if (!isset($service['class'])) {
				throw new TConfigurationException('appconfig_servicetype_required', $id);
			}
			$type = $service['class'];
			$properties = $service['properties'] ?? [];
			unset($service['properties']);
			$properties['id'] = $id;
			$behaviors = [];
			if (isset($service['behaviors']) && is_array($service['behaviors'])) {
				$behaviors = self::parseBehaviorsPhp($service['behaviors']);
				unset($service['behaviors']);
			}
			$this->_services[$id] = [$type, $properties, $service, $behaviors];
			$this->_empty = false;
		}
	}

	/**
	 * Loads the services XML node.
	 * @param \Prado\Xml\TXmlElement $servicesNode the services XML node
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	protected function loadServicesXml($servicesNode, $configPath)
	{
		foreach ($servicesNode->getElements() as $element) {
			if ($element->getTagName() === 'service') {
				$properties = $element->getAttributes();
				if (($id = $properties->itemAt('id')) === null) {
					throw new TConfigurationException('appconfig_serviceid_required');
				}
				if (($type = $properties->remove('class')) === null) {
					throw new TConfigurationException('appconfig_servicetype_required', $id);
				}
				$behaviors = self::extractBehaviorsXml($element);
				$element->setParent(null);
				$this->_services[$id] = [$type, $properties->toArray(), $element, $behaviors];
				$this->_empty = false;
			} else {
				throw new TConfigurationException('appconfig_services_invalid', $element->getTagName());
			}
		}
	}

	/**
	 * Loads the parameters PHP array.
	 * @param array $parametersNode the parameters PHP array
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	protected function loadParametersPhp($parametersNode, $configPath)
	{
		foreach ($parametersNode as $id => $parameter) {
			if (is_array($parameter)) {
				$final = TPropertyValue::ensureBoolean($parameter['final'] ?? false);
				unset($parameter['final']);
				if (isset($parameter['class'])) {
					$type = $parameter['class'];
					unset($parameter['class']);
					$properties = $parameter['properties'] ?? [];
					$properties['id'] = $id;
					$this->setParameter($id, [$type, $properties, $parameter], $final);
				} elseif (array_key_exists('value', $parameter)) {
					$this->setParameter($id, $parameter['value'], $final);
				}
			} else {
				$this->setParameter($id, $parameter, false);
			}
		}
	}

	/**
	 * Loads the parameters XML node.
	 * @param \Prado\Xml\TXmlElement $parametersNode the parameters XML node
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	protected function loadParametersXml($parametersNode, $configPath)
	{
		foreach ($parametersNode->getElements() as $element) {
			if ($element->getTagName() === 'parameter') {
				$properties = $element->getAttributes();
				if (($id = $properties->remove('id')) === null) {
					throw new TConfigurationException('appconfig_parameterid_required');
				}
				$final = TPropertyValue::ensureBoolean($properties->remove('final') ?? false);
				if (($type = $properties->remove('class')) === null) {
					if (($value = $properties->remove('value')) === null) {
						$this->setParameter($id, $element, $final);
					} else {
						$this->setParameter($id, $value, $final);
					}
				} else {
					$this->setParameter($id, [$type, $properties->toArray(), $element], $final);
				}
			} else {
				throw new TConfigurationException('appconfig_parameters_invalid', $element->getTagName());
			}
		}
	}

	/**
	 * Loads the external PHP array.
	 * @param array $includeNode the application PHP array
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	protected function loadExternalPhp($includeNode, $configPath)
	{
		foreach ($includeNode as $include) {
			$when = $include['when'] ?? true;
			if (!isset($include['file'])) {
				throw new TConfigurationException('appconfig_includefile_required');
			}
			$filePath = $include['file'];
			if (isset($this->_includes[$filePath])) {
				$this->_includes[$filePath] = '(' . $this->_includes[$filePath] . ') || (' . $when . ')';
			} else {
				$this->_includes[$filePath] = $when;
			}
			$this->_empty = false;
		}
	}

	/**
	 * Loads the external XML configurations.
	 * @param \Prado\Xml\TXmlElement $includeNode the application DOM element
	 * @param string $configPath the context path (for specifying relative paths)
	 */
	protected function loadExternalXml($includeNode, $configPath)
	{
		if (($when = $includeNode->getAttribute('when')) === null) {
			$when = true;
		}
		if (($filePath = $includeNode->getAttribute('file')) === null) {
			throw new TConfigurationException('appconfig_includefile_required');
		}
		if (isset($this->_includes[$filePath])) {
			$this->_includes[$filePath] = '(' . $this->_includes[$filePath] . ') || (' . $when . ')';
		} else {
			$this->_includes[$filePath] = $when;
		}
		$this->_empty = false;
	}

	/**
	 * Returns list of page initial property values.
	 * Each array element represents a single property with the key
	 * being the property name and the value the initial property value.
	 * @return array list of page initial property values
	 */
	public function getProperties()
	{
		return $this->_properties;
	}

	/**
	 * Returns list of path alias definitions.
	 * The definitions are aggregated (top-down) from configuration files along the path
	 * to the specified page. Each array element represents a single alias definition,
	 * with the key being the alias name and the value the absolute path.
	 * @return array list of path alias definitions
	 */
	public function getAliases()
	{
		return $this->_aliases;
	}

	/**
	 * Returns list of namespaces to be used.
	 * The namespaces are aggregated (top-down) from configuration files along the path
	 * to the specified page. Each array element represents a single namespace usage,
	 * with the value being the namespace to be used.
	 * @return array list of namespaces to be used
	 */
	public function getUsings()
	{
		return $this->_usings;
	}

	/**
	 * Returns the parsed module configuration map, keyed by module id. Each
	 * value is a four-element tuple `[$class, $properties, $configElement, $behaviors]`:
	 * - `$class` — fully-qualified module class.
	 * - `$properties` — initial property values applied via `setSubProperty()`.
	 * - `$configElement` — raw `<module>` body (TXmlElement) or PHP sub-array
	 *   passed to `init()`; behavior sub-elements/keys have already been stripped.
	 * - `$behaviors` — normalized behavior entries to attach after properties
	 *   (always an array, possibly empty); same schema as {@see getConfiguredBehaviors()}.
	 * @return array module-id → 4-tuple map.
	 */
	public function getModules()
	{
		return $this->_modules;
	}

	/**
	 * Returns the parsed service configuration map, keyed by service id.
	 * Each value has the same four-element shape as {@see getModules()}:
	 * `[$class, $properties, $configElement, $behaviors]`.
	 * @return array service-id → 4-tuple map.
	 */
	public function getServices()
	{
		return $this->_services;
	}

	/**
	 * Returns list of parameter definitions.
	 * The parameter definitions are aggregated (top-down) from configuration files
	 * along the path to the specified page. Each array element represents
	 * a single parameter definition, with the key being the parameter ID and
	 * the value the parameter definition. A parameter definition can be either
	 * a string representing a string-typed parameter, or an array.
	 * The latter defines a component-typed parameter whose format is as follows,
	 * ([0]=>component type, [1]=>component properties)
	 * The component properties are an array of property values indexed by property names.
	 * @return array list of parameter definitions to be used
	 */
	public function getParameters()
	{
		return $this->_parameters;
	}

	/**
	 * Returns the parameters marked final by the `final` attribute or key.
	 * {@see TApplication::applyConfiguration()} finalizes each of them after setting its value.
	 * @return array<int|string, true> the final parameter ids as keys.
	 * @since 4.4.0
	 */
	public function getFinalParameters(): array
	{
		return $this->_finalParameters;
	}

	/**
	 * Stores a parsed parameter definition and its final flag.
	 * A later definition of the same id replaces the value and the final flag.
	 * @param int|string $id the parameter id.
	 * @param mixed $parameter the parameter definition.
	 * @param bool $final whether the parameter is final.
	 * @since 4.4.0
	 */
	protected function setParameter($id, $parameter, bool $final): void
	{
		$this->_parameters[$id] = $parameter;
		if ($final) {
			$this->_finalParameters[$id] = true;
		} else {
			unset($this->_finalParameters[$id]);
		}
		$this->_empty = false;
	}

	/**
	 * @return array list of external configuration files. Each element is like $filePath=>$condition
	 */
	public function getExternalConfigurations()
	{
		return $this->_includes;
	}

	/**
	 * Returns the list of application-level behavior configuration entries.
	 * Each entry is a normalized associative array of behavior properties as
	 * consumed by {@see TApplication::installBehaviors()} — the schema mirrors
	 * {@see \Prado\Util\TBehaviorsModule} (lowercase keys: `class`, `name`,
	 * `priority`, `attachto`, `attachtoclass`, plus behavior properties).
	 * @return array list of application-level behavior configuration entries.
	 * @since 4.4.0
	 */
	public function getConfiguredBehaviors(): array
	{
		return $this->_behaviors;
	}

	/**
	 * Returns the absolute paths of extra exception message files declared by the
	 * configuration (`<errorMessage>` tags) and by every installed Composer extension
	 * (`extra.prado.error-messages`, captured by {@see captureComposerExtensions()}).
	 * {@see TApplication} registers each via
	 * {@see \Prado\Exceptions\TException::addMessageFile()}.
	 * @return string[] absolute message-file paths in declaration order.
	 * @since 4.4.0
	 */
	public function getErrorMessages()
	{
		return $this->_errorMessages;
	}

	/**
	 * Returns the merged Prado3-namespace class map declared by every installed
	 * Composer extension (`extra.prado.class-map`, captured by
	 * {@see captureComposerExtensions()}). {@see TApplication} merges it into the
	 * autoloader via {@see \Prado\Prado::registerClassMap()}.
	 * @return array<string, string> class name => PHP FQN, first declaration winning.
	 * @since 4.4.0
	 */
	public function getClassMap()
	{
		return $this->_classMap;
	}

	/**
	 * Adds an extra exception message file by namespace or path, resolved
	 * relative to `$configPath` when not a Prado namespace. Deduplicated.
	 * @param string $file the message file namespace or path.
	 * @param string $configPath the configuration directory for relative paths.
	 * @since 4.4.0
	 */
	protected function addErrorMessageFile(string $file, string $configPath): void
	{
		$path = Prado::getPathOfNamespace($file);
		if ($path === null || !is_file($path)) {
			$path = (preg_match('#^(?:[a-zA-Z]:)?[/\\\\]#', $file) ? $file : $configPath . DIRECTORY_SEPARATOR . $file);
		}
		if (!in_array($path, $this->_errorMessages, true)) {
			$this->_errorMessages[] = $path;
		}
	}

	/**
	 * Captures the error-message files and class map of every installed Prado
	 * Composer extension, independent of the application configuration. A package
	 * is a Prado extension when it declares an `extra.prado` section. Each such
	 * package's `extra.prado.error-messages` and `extra.prado.class-map` are recorded
	 * for {@see TApplication::applyConfiguration()} to register before any module
	 * initializes. The presence of an extension's bootstrap module in the
	 * configuration is a separate opt-in for running that module; it does not
	 * affect these system-wide entries.
	 *
	 * Intended to run once for the top-level application configuration, so the
	 * captured data is serialized with the configuration cache.
	 * {@see TApplication::initApplication()} invalidates that cache when any Composer
	 * `installed.json` changes (via {@see \Prado\Util\TComposerReflection::getInstalledManifestsTime()}),
	 * so installing, updating, or removing an extension is picked up on the next request.
	 * @since 4.4.0
	 */
	public function captureComposerExtensions(): void
	{
		foreach (array_keys(TComposerReflection::getInstalledPackages()) as $name) {
			if (TComposerReflection::getPradoExtra($name) !== null) {
				$this->captureComposerExtensionExtras($name);
			}
		}
	}

	/**
	 * Captures the `extra.prado` error-message files and class map a single Prado
	 * Composer extension declares, resolving package-relative paths against the
	 * package directory ({@see \Prado\Util\TComposerReflection::getPackagePath()}). The
	 * `error-messages` field is a path or array of paths, deduplicated to absolute
	 * paths. The `class-map` field is a class name => PHP FQN map, a JSON file path,
	 * or an array mixing both ({@see mergeClassMap()}, {@see readClassMapFile()}). A
	 * package that is not installed (no resolvable path) is skipped.
	 * @param string $name the Composer package name (`vendor/package`).
	 * @since 4.4.0
	 */
	protected function captureComposerExtensionExtras(string $name): void
	{
		$base = TComposerReflection::getPackagePath($name);
		if ($base === null) {
			return;
		}
		foreach ((array) (TComposerReflection::getPradoExtra($name, self::COMPOSER_EXTRA_ERRORMESSAGES) ?? []) as $file) {
			if (is_string($file) && $file !== '') {
				$path = $base . DIRECTORY_SEPARATOR . $file;
				if (!in_array($path, $this->_errorMessages, true)) {
					$this->_errorMessages[] = $path;
					$this->_empty = false;
				}
			}
		}
		foreach ((array) (TComposerReflection::getPradoExtra($name, self::COMPOSER_EXTRA_CLASSMAP) ?? []) as $key => $value) {
			if (is_numeric($key)) {
				if (is_string($value) && $value !== '') {
					$this->mergeClassMap($this->readClassMapFile($base . DIRECTORY_SEPARATOR . $value));
				}
			} elseif (is_string($value)) {
				$this->mergeClassMap([$key => $value]);
			}
		}
	}

	/**
	 * Merges class name => PHP FQN entries into the collected class map. Only
	 * non-empty string keys and values are kept, and the first declaration of a
	 * class name wins, so neither an extension file nor a later extension can shadow
	 * an earlier mapping.
	 * @param array $map the class name => PHP FQN entries to merge.
	 * @since 4.4.0
	 */
	protected function mergeClassMap(array $map): void
	{
		foreach ($map as $class => $fqn) {
			if (is_string($class) && $class !== '' && is_string($fqn) && $fqn !== '' && !isset($this->_classMap[$class])) {
				$this->_classMap[$class] = $fqn;
				$this->_empty = false;
			}
		}
	}

	/**
	 * Reads a JSON class-map file into a class name => PHP FQN array. The file is
	 * parsed as data with no code execution; a missing file or content that is not a
	 * JSON object yields an empty map. Invalid entries are filtered by
	 * {@see mergeClassMap()}.
	 * @param string $path the absolute path to the JSON class-map file.
	 * @return array the decoded class map, or an empty array.
	 * @since 4.4.0
	 */
	protected function readClassMapFile(string $path): array
	{
		$contents = $this->getFileContents($path);
		if (!is_string($contents)) {
			return [];
		}
		$data = json_decode($contents, true);
		return is_array($data) ? $data : [];
	}

	/**
	 * Reads a file's contents, the seam isolating filesystem access from
	 * {@see readClassMapFile()} so tests can supply class-map JSON without a file on
	 * disk. A missing or unreadable file yields `false`.
	 * @param string $path the absolute file path.
	 * @return false|string the file contents, or `false` when the file is absent or unreadable.
	 * @since 4.4.0
	 */
	protected function getFileContents(string $path): string|false
	{
		return is_file($path) ? file_get_contents($path) : false;
	}

	/**
	 * Flattens a PHP behaviors list into normalized lowercase-keyed entries.
	 * Each input element is either a behavior entry or a group entry (`behaviors`
	 * sub-key). A group's optional `attach` is combined into every contained
	 * entry via {@see combineAttach()} — the group caps its descendants on the
	 * ordering `false < Debug < true` (a `Debug` group demotes a `true` entry to
	 * `Debug`, a `false` group forces all `false`). Groups nest to any depth;
	 * the cap accumulates inward.
	 *
	 * A group's `attachto` is the default target for descendants that set neither
	 * `attachto` nor `attachtoclass`; a descendant's own target (or a nested
	 * group's `attachto`) overrides it. The default propagates inward.
	 * @param array $node behaviors PHP list (flat or with group entries).
	 * @param ?string $inheritedAttachTo the default `attachto` from an enclosing group.
	 * @return array list of normalized behavior entries in document order.
	 * @since 4.4.0
	 */
	public static function parseBehaviorsPhp($node, $inheritedAttachTo = null)
	{
		$entries = [];
		foreach ($node as $entry) {
			if (!is_array($entry)) {
				throw new TConfigurationException('behaviormodule_behavior_as_array_required');
			}
			// An entry with `behaviors` and no `class` is a group wrapper; with a
			// `class` it is a leaf behavior whose `behaviors` are nested children
			// (handled by parseBehaviorPhp). Keys are matched case-insensitively.
			$lc = array_change_key_case($entry);
			if (!isset($lc['class']) && isset($lc['behaviors']) && is_array($lc['behaviors'])) {
				$hasGroupAttach = array_key_exists('attach', $lc);
				$groupAttach = $hasGroupAttach ? self::normalizeAttach($lc['attach']) : null;
				$attachTo = array_key_exists('attachto', $lc) ? $lc['attachto'] : $inheritedAttachTo;
				$sub = self::parseBehaviorsPhp($lc['behaviors'], $attachTo);
				if ($hasGroupAttach) {
					$sub = self::capEntriesAttach($sub, $groupAttach);
				}
				foreach ($sub as $inner) {
					$entries[] = $inner;
				}
				continue;
			}
			$entries[] = self::defaultEntryAttachTo(self::parseBehaviorPhp($entry), $inheritedAttachTo);
		}
		return $entries;
	}

	/**
	 * Applies a group `Attach` cap to a flat list of normalized entries: each
	 * entry's `attach` becomes {@see combineAttach()} of `$groupAttach` and the
	 * entry's own value (a missing `attach` is treated as `true`, so the entry
	 * simply inherits the group value).
	 * @param array $entries normalized entries to cap.
	 * @param ?bool $groupAttach the enclosing group's normalized `Attach`.
	 * @return array the capped entries.
	 * @since 4.4.0
	 */
	protected static function capEntriesAttach(array $entries, ?bool $groupAttach): array
	{
		foreach ($entries as &$entry) {
			$own = array_key_exists('attach', $entry) ? $entry['attach'] : true;
			$entry['attach'] = self::combineAttach($groupAttach, $own);
		}
		unset($entry);
		return $entries;
	}

	/**
	 * Normalizes a single PHP behavior entry to lowercase-keyed form,
	 * stashing the original under {@see \Prado\Util\IBaseBehavior::CONFIG_KEY}.
	 * A `properties` sub-key is unwrapped (matching the {@see \Prado\Util\TBehaviorsModule}
	 * PHP form); reserved outer keys (`class`, `name`, `attachto`, `attachtoclass`,
	 * `priority`, `attach`) are hoisted into the unwrapped dict.
	 * @param array $entry the raw PHP behavior entry.
	 * @return array normalized behavior entry.
	 * @since 4.4.0
	 */
	protected static function parseBehaviorPhp($entry)
	{
		// Nested `behaviors` on a leaf attach to this behavior, not become its
		// properties; normalize them recursively and set them aside. The key is
		// matched case-insensitively.
		$children = null;
		foreach ($entry as $key => $value) {
			if (strcasecmp($key, 'behaviors') === 0 && is_array($value)) {
				$children = self::parseBehaviorsPhp($value);
				unset($entry[$key]);
				break;
			}
		}
		$element = $entry;
		if (isset($entry['properties'])) {
			$properties = $entry['properties'];
			unset($element['properties']);
			foreach (['class', 'name', 'attachto', 'attachtoclass', 'priority', 'attach'] as $key) {
				if (array_key_exists($key, $element)) {
					$properties[$key] = $element[$key];
					unset($element[$key]);
				}
			}
		} else {
			$properties = $entry;
		}
		$properties[\Prado\Util\IBaseBehavior::CONFIG_KEY] = $element;
		$properties = array_change_key_case($properties);
		if (array_key_exists('attach', $properties)) {
			$properties['attach'] = self::normalizeAttach($properties['attach']);
		}
		if ($children) {
			$properties['behaviors'] = $children;
		}
		return $properties;
	}

	/**
	 * Flattens a `<behaviors>` wrapper into normalized lowercase-keyed entries.
	 * Direct `<behavior>` children become individual entries; nested
	 * `<behaviors>` children are recursively unfolded. The wrapper's `Attach`
	 * attribute is combined into every contained entry via {@see combineAttach()}
	 * — the wrapper caps its descendants on the ordering `false < Debug < true`
	 * (a `Debug` wrapper demotes a `true` entry to `Debug`, a `false` wrapper
	 * forces all `false`). The cap accumulates through nested wrappers.
	 *
	 * The wrapper's `AttachTo` is the default target for descendants that set
	 * neither `AttachTo` nor `AttachToClass`; a descendant's own `AttachTo` (or a
	 * nested wrapper's) overrides it. The default propagates inward.
	 * @param \Prado\Xml\TXmlElement $node the `<behaviors>` XML element.
	 * @param ?string $inheritedAttachTo the default `AttachTo` from an enclosing wrapper.
	 * @return array list of normalized behavior entries in document order.
	 * @since 4.4.0
	 */
	protected static function parseBehaviorsXml($node, $inheritedAttachTo = null)
	{
		$wrapperAttrs = array_change_key_case($node->getAttributes()->toArray());
		$hasGroupAttach = array_key_exists('attach', $wrapperAttrs);
		$groupAttach = $hasGroupAttach ? self::normalizeAttach($wrapperAttrs['attach']) : null;
		$attachTo = array_key_exists('attachto', $wrapperAttrs) ? $wrapperAttrs['attachto'] : $inheritedAttachTo;
		$entries = [];
		foreach ($node->getElements() as $child) {
			$tag = $child->getTagName();
			if ($tag === 'behavior') {
				$entries[] = self::defaultEntryAttachTo(self::parseBehaviorXml($child), $attachTo);
			} elseif ($tag === 'behaviors') {
				foreach (self::parseBehaviorsXml($child, $attachTo) as $entry) {
					$entries[] = $entry;
				}
			}
		}
		if ($hasGroupAttach) {
			$entries = self::capEntriesAttach($entries, $groupAttach);
		}
		return $entries;
	}

	/**
	 * Sets the default `AttachTo` on a normalized entry that targets neither an
	 * `attachto` nor an `attachtoclass`, so an enclosing `<behaviors AttachTo>`
	 * supplies the target while an explicit target on the entry wins.
	 * @param array $entry the normalized behavior entry.
	 * @param ?string $attachTo the default `AttachTo`, or `null` for none.
	 * @return array the entry, with `attachto` set when it was untargeted.
	 * @since 4.4.0
	 */
	protected static function defaultEntryAttachTo(array $entry, ?string $attachTo): array
	{
		if ($attachTo !== null && !isset($entry['attachto']) && !isset($entry['attachtoclass'])) {
			$entry['attachto'] = $attachTo;
		}
		return $entry;
	}

	/**
	 * Normalizes a single `<behavior>` XML element into a lowercase-keyed entry.
	 * @param \Prado\Xml\TXmlElement $node the `<behavior>` XML element.
	 * @return array normalized behavior entry.
	 * @since 4.4.0
	 */
	protected static function parseBehaviorXml($node)
	{
		// Nested `<behavior>`/`<behaviors>` children are extracted (and removed
		// from the node) so they attach to this behavior, not become its properties.
		$children = self::extractBehaviorsXml($node);
		$properties = array_change_key_case($node->getAttributes()->toArray());
		if (array_key_exists('attach', $properties)) {
			$properties['attach'] = self::normalizeAttach($properties['attach']);
		}
		$properties[\Prado\Util\IBaseBehavior::CONFIG_KEY] = $node;
		if ($children) {
			$properties['behaviors'] = $children;
		}
		return $properties;
	}

	/**
	 * Extracts behavior configuration from a container XML element, supporting
	 * two forms: direct `<behavior>` children, and `<behaviors><behavior/></behaviors>`
	 * wrappers. Matched child elements are removed from the container so they
	 * are not also exposed as part of the host element's configuration.
	 * @param \Prado\Xml\TXmlElement $element the container element (module, service, ...).
	 * @return array list of normalized behavior entries in document order.
	 * @since 4.4.0
	 */
	public static function extractBehaviorsXml($element)
	{
		$entries = [];
		$toRemove = [];
		foreach ($element->getElements() as $child) {
			$tag = $child->getTagName();
			if ($tag === 'behavior') {
				$entries[] = self::parseBehaviorXml($child);
				$toRemove[] = $child;
			} elseif ($tag === 'behaviors') {
				foreach (self::parseBehaviorsXml($child) as $entry) {
					$entries[] = $entry;
				}
				$toRemove[] = $child;
			}
		}
		foreach ($toRemove as $child) {
			$element->getElements()->remove($child);
		}
		return $entries;
	}

	/**
	 * Normalizes a raw `Attach` configuration value for storage. `"Debug"`
	 * (case-insensitive) and `null` map to `null` (resolved at attach time by
	 * the inline gate inside {@see TApplication::installBehaviors()}: `null`
	 * means attach only when the application runs in
	 * {@see TApplicationMode::Debug}); anything else is coerced via
	 * {@see TPropertyValue::ensureBoolean()}.
	 * @param mixed $raw raw `Attach` value from configuration.
	 * @return ?bool `null` = debug-only, bool = absolute.
	 * @since 4.4.0
	 */
	public static function normalizeAttach($raw): ?bool
	{
		if ($raw === null) {
			return null;
		}
		if (is_string($raw) && strcasecmp($raw, 'Debug') === 0) {
			return null;
		}
		return \Prado\TPropertyValue::ensureBoolean($raw);
	}

	/**
	 * Combines an enclosing-group `Attach` with a contained value, returning the
	 * weaker of the two on the ordering `false < Debug (null) < true`. A group
	 * thus caps its descendants: a `false` group forces everything `false`, a
	 * `Debug` group demotes any `true` descendant to `Debug`, and a `true` group
	 * leaves descendants as-is. Applied recursively so the cap accumulates
	 * through nested `<behaviors>` wrappers / PHP group entries.
	 * @param ?bool $outer the enclosing group value (already normalized).
	 * @param ?bool $inner the contained value (entry or inner group, already normalized).
	 * @return ?bool the combined value (`null` = debug-only).
	 * @since 4.4.0
	 */
	public static function combineAttach(?bool $outer, ?bool $inner): ?bool
	{
		$rank = static fn (?bool $v): int => $v === false ? 0 : ($v === null ? 1 : 2);
		return $rank($outer) <= $rank($inner) ? $outer : $inner;
	}
}
