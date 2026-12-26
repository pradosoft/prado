<?php

/**
 * TConfigRoleManager class
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Roles;

use Prado\Prado;
use Prado\TApplication;
use Prado\Xml\TXmlDocument;
use Prado\Xml\TXmlElement;
use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\TModule;

/**
 * TConfigRoleManager class
 *
 * Roles reach the manager through the two channels provided by the base class:
 *
 * 1. **Inline module configuration**:
 *    ```xml
 *    <module id="roles" class="Prado\Security\TArrayRoleManager" UserFile="Application.config.roles">
 *      <role name="Administrator" />
 *      <role name="Editor" />
 *      <role name="Author" />
 *    </module>
 *    ```
 *    PHP equivalent:
 *    ```php
 *    'roles' => [
 *        'class'      => 'Prado\Security\TArrayRoleManager',
 *        'properties' => ['UserFile' => 'Application.config.roles'],
 *        'roles'      => 'Administrator, Editor, Author',
 *    ]
 *    ```
 *
 * 2. **External file** – {@see TRoleManager::setUserFile()} accepts a PRADO
 *    namespace path to an XML or PHP file in the same role-list format.
 *
 * For roles stored in an application parameter or a database, use
 * {@see TParameterRoleManager} or {@see TDbRoleManager} respectively.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TConfigRoleManager extends TArrayRoleManager
{
	// ── Private state ─────────────────────────────────────────────────────────

	/** @var ?string References an optional external role-data file. */
	private ?string $_rolesFile = null;

	// ── Property accessors ────────────────────────────────────────────────────
	/**
	 * @return ?string the resolved filesystem path of the external role file,
	 *                     or `null` when none is configured
	 */
	public function getRolesFile(): ?string
	{
		return $this->_rolesFile;
	}

	/**
	 * Sets the path to an external XML or PHP file containing additional role
	 * definitions in the same format as inline module configuration.
	 * The path must be given in PRADO namespace notation.
	 *
	 * @param string $value namespace path to the file
	 * @throws \Prado\Exceptions\TInvalidOperationException if the module is already initialized
	 * @throws \Prado\Exceptions\TConfigurationException if the resolved path does not point to a file
	 */
	public function setRolesFile($value): void
	{
		$this->assertUninitialized('RolesFile');
		$ext = $this->getApplication()->getConfigurationFileExt();
		$path = Prado::getPathOfNamespace($value, $ext);
		if ($path === null || !is_file($path)) {
			throw new TConfigurationException('configrolemanager_rolesfile_invalid', $value);
		}
		$this->_rolesFile = $path;
	}

	// ── Configuration loading ─────────────────────────────────────────────────


	/**
	 * Converts module configuration to the internal PHP array format and loads it.
	 * XML configurations are converted via {@see configXml2Php()} first.
	 *
	 * @param null|array|TXmlElement $config raw module configuration
	 */
	protected function loadRoleData($config): void
	{
		if ($config instanceof TXmlElement) {
			$config = $this->configXml2Php($config);
		}
		if (is_array($config)) {
			$this->loadRoleDataFromPhp($config);
		}

		$rolesFile = $this->getRolesFile();
		if ($rolesFile !== null) {
			if ($this->getApplication()->getConfigurationType() == TApplication::CONFIG_TYPE_PHP) {
				$rolesData = include $rolesFile;
			} else {
				$dom = new TXmlDocument();
				$dom->loadFromFile($rolesFile);
				$rolesData = $this->configXml2Php($dom);
			}
			if (is_array($rolesData)) {
				$this->loadRoleDataFromPhp($rolesData);
			}
		}
	}

	/**
	 * Transforms an XML configuration node into the PHP array shape consumed by
	 * {@see loadRoleDataFromPhp()}.
	 *
	 * ```xml
	 * <module id="roles" class="Prado\Security\TArrayRoleManager">
	 *   <role name="Administrator" />
	 *   <role name="Editor" />
	 * </module>
	 * ```
	 * becomes `['roles' => [['name' => 'Administrator'], ['name' => 'Editor']]]`.
	 *
	 * @param null|TXmlElement $xmlNode the module XML element
	 * @return array the equivalent PHP configuration array
	 */
	protected function configXml2Php(?TXmlElement $xmlNode): array
	{
		if ($xmlNode === null) {
			return [];
		}
		$roles = $xmlNode->getElementsAttrArrayByTagName('role');
		return !empty($roles) ? ['roles' => $roles] : [];
	}

	/**
	 * Loads roles from a PHP configuration array.
	 *
	 * Accepted shapes for `$config['roles']`:
	 *  - `'Admin, Editor, Author'`               – comma-separated string
	 *  - `['Admin', 'Editor', 'Author']`          – flat string array
	 *  - `[['name'=>'Admin'],['name'=>'Editor']]` – attribute array (from XML)
	 *  - Mixed combinations of the array shapes above
	 *
	 * @param array $config the PHP configuration array
	 */
	protected function loadRoleDataFromPhp(array $config): void
	{
		if (!isset($config['roles'])) {
			return;
		}
		foreach ($this->parseRolesFromValue($config['roles']) as $role) {
			$this->addRole($role);
		}
	}
}
