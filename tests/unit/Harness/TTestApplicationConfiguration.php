<?php

/**
 * TTestApplicationConfiguration class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Test\Unit\Harness;

use Prado\TApplicationConfiguration;
use Prado\Test\Unit\PradoUnit;

/**
 * TTestApplicationConfiguration is the test-suite subclass of
 * {@see TApplicationConfiguration}. It exposes two distinct surfaces:
 *
 * 1. **In-memory configuration** — tests can feed configuration straight into
 *    memory rather than through a file on disk via
 *    {@see getMemoryConfiguration} / {@see setMemoryConfiguration}. When the
 *    property is anything other than `false`, {@see readConfigurationFile()}
 *    short-circuits and returns that payload (array →
 *    {@see TApplicationConfiguration::loadFromPhp()},
 *    {@see \Prado\Xml\TXmlDocument} →
 *    {@see TApplicationConfiguration::loadFromXml()}, `null` → skip). When
 *    the property is `false`, the parent file-based behavior runs untouched.
 *
 * 2. **Direct tuple injection** — {@see addModuleConfig()},
 *    {@see addServiceConfig()}, {@see setModuleConfigs()}, and
 *    {@see setServiceConfigs()} let integration tests prebuild module / service
 *    registry tuples without parsing XML or PHP files. Each tuple uses the
 *    four-element format consumed by `TApplication::internalLoadModule()` and
 *    `TApplication::startService()`:
 *
 *    ```
 *    [0] => class name (string)
 *    [1] => property array (string name => mixed value)
 *    [2] => raw config element (TXmlElement, array, or null)
 *    [3] => behaviors array (normalized entries; empty when omitted)
 *    ```
 *
 * Composer autoloads this class through the `autoload-dev` PSR-4 mapping.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TTestApplicationConfiguration extends TApplicationConfiguration
{
	/**
	 * @var mixed In-memory configuration payload, or `false` to defer to the
	 *   on-disk reader. Accepts the same shapes
	 *   {@see TApplicationConfiguration::readConfigurationFile()} may return:
	 *   `array`, {@see \Prado\Xml\TXmlDocument}, or `null`.
	 */
	private $_memoryConfiguration = false;

	/**
	 * @return mixed In-memory configuration payload, or `false` when the
	 *   reader should hit disk.
	 */
	public function getMemoryConfiguration()
	{
		return $this->_memoryConfiguration;
	}

	/**
	 * @param mixed $value In-memory configuration payload (`array`,
	 *   {@see \Prado\Xml\TXmlDocument}, or `null`), or `false` to defer to the
	 *   on-disk reader.
	 */
	public function setMemoryConfiguration($value): void
	{
		$this->_memoryConfiguration = $value;
	}

	/**
	 * Returns {@see getMemoryConfiguration} when it is set (anything other
	 * than `false`); otherwise delegates to the parent file reader.
	 * @param ?string $type configuration type, forwarded to the parent.
	 * @param string $fname configuration file name, forwarded to the parent.
	 * @return null|array|\Prado\Xml\TXmlDocument parsed configuration, or `null` to skip.
	 */
	protected function readConfigurationFile($type, $fname)
	{
		$memory = $this->getMemoryConfiguration();
		if ($memory !== false) {
			return $memory;
		}
		return parent::readConfigurationFile($type, $fname);
	}

	/**
	 * Registers a module configuration entry under `$id`. The tuple format
	 * matches the internal representation consumed by
	 * {@see TApplicationConfiguration::getModules()} and by
	 * `TApplication::internalLoadModule()`.
	 *
	 * @param string $id the module ID used as the configuration key.
	 * @param string $type the fully-qualified class name of the module.
	 * @param array $properties property name → value pairs applied via
	 *   `setSubProperty()` during initialization. String values simulate XML
	 *   configuration; typed values simulate PHP array configuration.
	 * @param mixed $element raw configuration element passed to `init()`;
	 *   `null` when the module has no sub-configuration.
	 * @param array $behaviors normalized behavior entries to attach after
	 *   properties are applied (same schema as
	 *   {@see TApplicationConfiguration::getConfiguredBehaviors()}); empty by default.
	 */
	public function addModuleConfig(string $id, string $type, array $properties = [], mixed $element = null, array $behaviors = []): void
	{
		$modules = PradoUnit::getProp($this, '_modules');
		$modules[$id] = [$type, $properties, $element, $behaviors];
		PradoUnit::setProp($this, '_modules', $modules);
	}

	/**
	 * Registers a service configuration entry under `$id`. The tuple format
	 * matches the internal representation consumed by
	 * {@see TApplicationConfiguration::getServices()} and by
	 * `TApplication::startService()`.
	 *
	 * @param string $id the service ID.
	 * @param string $type the fully-qualified class name of the service.
	 * @param array $properties property name → value pairs applied via
	 *   `setSubProperty()` during service startup.
	 * @param mixed $element raw configuration element passed to `init()`;
	 *   `null` when the service has no sub-configuration.
	 * @param array $behaviors normalized behavior entries to attach to the
	 *   service after properties are applied; empty by default.
	 */
	public function addServiceConfig(string $id, string $type, array $properties = [], mixed $element = null, array $behaviors = []): void
	{
		$services = PradoUnit::getProp($this, '_services');
		$services[$id] = [$type, $properties, $element, $behaviors];
		PradoUnit::setProp($this, '_services', $services);
	}

	/**
	 * Replaces the entire module configuration map. Each entry must follow
	 * the four-element tuple format `[$class, $properties, $element, $behaviors]`.
	 *
	 * @param array $modules keyed by module ID.
	 */
	public function setModuleConfigs(array $modules): void
	{
		PradoUnit::setProp($this, '_modules', $modules);
	}

	/**
	 * Replaces the entire service configuration map. Each entry must follow
	 * the four-element tuple format `[$class, $properties, $element, $behaviors]`.
	 *
	 * @param array $services keyed by service ID.
	 */
	public function setServiceConfigs(array $services): void
	{
		PradoUnit::setProp($this, '_services', $services);
	}
}
