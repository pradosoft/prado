<?php

/**
 * TAssetBundle class file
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
use Prado\TPropertyValue;

/**
 * TAssetBundle class.
 *
 * TAssetBundle is a named set of scripts and stylesheets, the folder they are in, and the
 * bundles it requires. A page or control registers the bundle by its ID with
 * {@see \Prado\Web\UI\TClientScriptManager::registerBundle()}. PRADO publishes the folder,
 * loads the required bundles first, and renders the tags.
 *
 * | Property | Meaning |
 * |---|---|
 * | {@see setID ID} | unique name, such as `charts` |
 * | {@see setFolder Folder} | source folder in namespace form; published whole, less the filters |
 * | {@see setBaseUrl BaseUrl} | URL the files are relative to; nothing is published |
 * | {@see setRequires Requires} | IDs of the bundles loaded first |
 * | {@see setPosition Position} | where the scripts render; default `Form` |
 * | {@see setOnly Only}, {@see setExcept Except} | publishing filters of the folder |
 * | {@see setEnabled Enabled} | false loads neither the files nor the requirements |
 *
 * ```php
 * $bundle = new TAssetBundle();
 * $bundle->setID('charts');
 * $bundle->setFolder('Application.assets.charts');
 * $bundle->setRequires('jquery');
 * $bundle->addScript('charts.js');
 * $bundle->addStyleSheet(['path' => 'charts-print.css', 'media' => 'print']);
 * ```
 *
 * A bundle without files groups its requirements under one name.
 *
 * {@see TAssetBundleManager} holds the definitions. Every page and control of a request
 * shares them, so a definition is fixed once the manager resolves it: a setter called
 * later throws a {@see TInvalidOperationException}.
 *
 * The published folder is readable by every visitor. A bundle folder holds only public files.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TAssetBundle extends \Prado\TApplicationComponent
{
	/**
	 * The pattern of the ID of a bundle that is added or configured. The prefix is the one
	 * of the imported style packages. An imported package keeps its name as its ID.
	 */
	public const ID_PATTERN = '/^(?:style:)?[A-Za-z0-9._\-]+$/D';

	/** @var string the unique name of the bundle */
	private string $_id = '';

	/** @var string the source folder, in namespace form */
	private string $_folder = '';

	/** @var string the URL the files are relative to */
	private string $_baseUrl = '';

	/** @var string[] the IDs of the required bundles */
	private array $_requires = [];

	/** @var string the TAssetPosition of the scripts */
	private string $_position = TAssetPosition::Form;

	/** @var ?string[] the patterns a published file matches */
	private ?array $_only = null;

	/** @var ?string[] the patterns that keep a file from being published */
	private ?array $_except = null;

	/** @var bool whether the bundle loads */
	private bool $_enabled = true;

	/** @var TAssetBundleFile[] the scripts, in load order */
	private array $_scripts = [];

	/** @var TAssetBundleFile[] the stylesheets, in load order */
	private array $_styleSheets = [];

	/** @var bool whether the manager resolved the bundle */
	private bool $_resolved = false;

	/** @var ?TAssetBundleManager the manager that holds the bundle */
	private ?TAssetBundleManager $_manager = null;

	/**
	 * @return string the unique name of the bundle
	 */
	public function getID(): string
	{
		return $this->_id;
	}

	/**
	 * Sets the unique name. {@see TAssetBundleManager} accepts the IDs that match {@see ID_PATTERN}.
	 * @param string $value the unique name: letters, digits, `.`, `-`, and `_`
	 * @throws TInvalidOperationException when a manager holds the bundle
	 */
	public function setID($value)
	{
		if ($this->_manager !== null) {
			$this->throwUnchangeable('ID');
		}
		$this->_id = TPropertyValue::ensureString($value);
	}

	/**
	 * @return string the source folder in namespace form, such as `Application.assets.charts`
	 */
	public function getFolder(): string
	{
		return $this->_folder;
	}

	/**
	 * @param string $value the source folder in namespace form
	 */
	public function setFolder($value)
	{
		$this->assertUnresolved('Folder');
		$this->_folder = TPropertyValue::ensureString($value);
	}

	/**
	 * Returns the directory of {@see getFolder Folder}. A folder that is no namespace is the
	 * directory as given.
	 * @return ?string the directory without a trailing separator, or null without a folder
	 */
	public function getFolderPath(): ?string
	{
		return static::resolveFolder($this->_folder);
	}

	/**
	 * Converts a folder in namespace form to a directory.
	 * @param string $folder the folder in namespace form, or a directory
	 * @return ?string the directory without a trailing separator, or null for an empty folder
	 */
	public static function resolveFolder(string $folder): ?string
	{
		if ($folder === '') {
			return null;
		}
		return rtrim(Prado::getPathOfNamespace($folder) ?? $folder, '/\\');
	}

	/**
	 * @return string the URL the files are relative to, or empty when the folder is published
	 */
	public function getBaseUrl(): string
	{
		return $this->_baseUrl;
	}

	/**
	 * Sets the URL the files are relative to, such as a CDN folder. With a base URL nothing
	 * is published, and {@see getFolder Folder} is not used.
	 * @param string $value the base URL: `http`, `https`, `//host`, or a path starting with `/`
	 * @throws TInvalidDataValueException when the URL has another scheme, no host, a query, a
	 *   fragment, a `..` segment, a backslash, a space, or a control character
	 */
	public function setBaseUrl($value)
	{
		$this->assertUnresolved('BaseUrl');
		$value = trim(TPropertyValue::ensureString($value));
		if ($value !== '' && !static::isValidBaseUrl($value)) {
			throw new TInvalidDataValueException('assetbundle_baseurl_invalid', $value);
		}
		$this->_baseUrl = $value === '/' ? $value : rtrim($value, '/');
	}

	/**
	 * @param string $url the base URL
	 * @return bool whether the URL is an `http`, `https`, or `//` URL with a host, or a path
	 *   starting with a single `/`, without a query or fragment
	 */
	protected static function isValidBaseUrl(string $url): bool
	{
		if (preg_match('/[\\\\?\#\x00-\x20\x7f]/', $url) || TAssetBundleFile::hasParentSegment($url)) {
			return false;
		}
		if (preg_match('#^(?:https?:)?//#i', $url)) {
			$host = parse_url(str_starts_with($url, '//') ? 'http:' . $url : $url, PHP_URL_HOST);
			return is_string($host) && $host !== '';
		}
		return $url[0] === '/';
	}

	/**
	 * Joins the {@see getBaseUrl BaseUrl} and a path relative to the bundle.
	 * @param string $path the relative path
	 * @return string the URL of the path below the base URL
	 */
	public function combineBaseUrl(string $path): string
	{
		return rtrim($this->_baseUrl, '/') . '/' . $path;
	}

	/**
	 * @return string[] the IDs of the bundles that load before this one, in load order
	 */
	public function getRequires(): array
	{
		return $this->_requires;
	}

	/**
	 * @param string|string[] $value the IDs of the required bundles; a string separates them with commas or spaces
	 */
	public function setRequires($value)
	{
		$this->assertUnresolved('Requires');
		$this->_requires = array_values(array_unique(static::ensureList($value, '/[\s,]+/')));
	}

	/**
	 * @return string the {@see TAssetPosition} of the scripts; default `Form`
	 */
	public function getPosition(): string
	{
		return $this->_position;
	}

	/**
	 * Sets where the scripts render. The scripts of a bundle that a `Head` bundle requires
	 * render in the head too.
	 * @param string $value a {@see TAssetPosition}
	 */
	public function setPosition($value)
	{
		$this->assertUnresolved('Position');
		$this->_position = TPropertyValue::ensureEnum($value, TAssetPosition::class);
	}

	/**
	 * @return ?string[] the patterns a file matches to be published, or null for every file
	 */
	public function getOnly(): ?array
	{
		return $this->_only;
	}

	/**
	 * Sets the `only` filter of {@see TAssetManager::publish()} for the folder.
	 * @param null|string|string[] $value the patterns; a string separates them with commas
	 */
	public function setOnly($value)
	{
		$this->assertUnresolved('Only');
		$this->_only = array_values(array_unique(static::ensureList($value, '/\s*,\s*/'))) ?: null;
	}

	/**
	 * @return ?string[] the patterns that keep a file from being published, or null for none
	 */
	public function getExcept(): ?array
	{
		return $this->_except;
	}

	/**
	 * Sets the `except` filter of {@see TAssetManager::publish()} for the folder.
	 * @param null|string|string[] $value the patterns; a string separates them with commas
	 */
	public function setExcept($value)
	{
		$this->assertUnresolved('Except');
		$this->_except = array_values(array_unique(static::ensureList($value, '/\s*,\s*/'))) ?: null;
	}

	/**
	 * @return bool whether the bundle loads; default true
	 */
	public function getEnabled(): bool
	{
		return $this->_enabled;
	}

	/**
	 * @param bool $value false loads neither the files nor the requirements of the bundle
	 */
	public function setEnabled($value)
	{
		$this->assertUnresolved('Enabled');
		$this->_enabled = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return TAssetBundleFile[] the scripts, in load order
	 */
	public function getScripts(): array
	{
		return $this->_scripts;
	}

	/**
	 * Replaces the scripts.
	 * @param array|string $value the scripts: each a {@see TAssetBundleFile}, a path, or an array of
	 *   file properties; a string separates paths with commas
	 */
	public function setScripts($value)
	{
		$this->assertUnresolved('Scripts');
		$this->_scripts = static::ensureFiles($value);
	}

	/**
	 * Adds a script after the scripts of the bundle.
	 * @param array|string|TAssetBundleFile $file the file, its path, or an array of file properties
	 * @return TAssetBundleFile the added file
	 */
	public function addScript($file): TAssetBundleFile
	{
		$this->assertUnresolved('Scripts');
		return $this->_scripts[] = static::ensureFile($file);
	}

	/**
	 * @return TAssetBundleFile[] the stylesheets, in load order
	 */
	public function getStyleSheets(): array
	{
		return $this->_styleSheets;
	}

	/**
	 * Replaces the stylesheets.
	 * @param array|string $value the stylesheets: each a {@see TAssetBundleFile}, a path, or an array
	 *   of file properties; a string separates paths with commas
	 */
	public function setStyleSheets($value)
	{
		$this->assertUnresolved('StyleSheets');
		$this->_styleSheets = static::ensureFiles($value);
	}

	/**
	 * Adds a stylesheet after the stylesheets of the bundle.
	 * @param array|string|TAssetBundleFile $file the file, its path, or an array of file properties
	 * @return TAssetBundleFile the added file
	 */
	public function addStyleSheet($file): TAssetBundleFile
	{
		$this->assertUnresolved('StyleSheets');
		return $this->_styleSheets[] = static::ensureFile($file);
	}

	/**
	 * Returns the URL of a file in the bundle, such as an image, and publishes the folder
	 * when it is not published yet.
	 *
	 * | Condition | URL |
	 * |---|---|
	 * | the path is an absolute URL | the path |
	 * | {@see TAssetManager::getAssetMap() AssetMap} maps the path | the mapped URL |
	 * | the bundle has a {@see getBaseUrl BaseUrl} | the base URL and the path |
	 * | otherwise | the published folder and the path |
	 *
	 * The folder is published with the filters of this bundle and of the bundles that share
	 * it, also when this bundle is disabled or no manager holds it. A query and fragment of
	 * the path stay on the URL and take no part in finding the file.
	 * @param string $path the path relative to the bundle
	 * @throws TInvalidDataValueException when the path is invalid, as in {@see TAssetBundleFile::isValidPath()}
	 * @throws TConfigurationException when the bundle has neither a folder nor a base URL, the
	 *   folder is no directory, or the bundles sharing the folder have different filters
	 * @return string the URL of the file
	 */
	public function getFileUrl(string $path): string
	{
		if (!TAssetBundleFile::isValidPath($path)) {
			throw new TInvalidDataValueException('assetbundle_path_invalid', $path);
		}
		if (preg_match('#^(https?:)?//#i', $path)) {
			return $path;
		}
		[$name, $suffix] = TAssetBundleFile::splitPath($path);
		$folder = $this->getFolderPath();
		if (($url = $this->getApplication()->getAssetManager()->resolveAsset($name, $folder)) !== null) {
			return $url;
		}
		if ($this->_baseUrl !== '') {
			return $this->combineBaseUrl($path);
		}
		if ($folder === null) {
			throw new TConfigurationException('assetbundle_source_missing', $this->_id, $path);
		}
		return $this->getManager()->publishFolder($folder, $this)[1] . '/' . $name . $suffix;
	}

	/**
	 * @return TAssetBundleManager the manager that holds the bundle, or the manager of the application
	 */
	public function getManager(): TAssetBundleManager
	{
		return $this->_manager ?? TAssetBundleManager::getInstance();
	}

	/**
	 * Sets the manager that holds the bundle. {@see TAssetBundleManager::addBundle()} calls this.
	 * @param TAssetBundleManager $manager the manager
	 * @throws TInvalidOperationException when another manager holds the bundle
	 */
	public function setManager(TAssetBundleManager $manager): void
	{
		if ($this->_manager !== null && $this->_manager !== $manager) {
			$this->throwUnchangeable('Manager');
		}
		$this->_manager = $manager;
	}

	/**
	 * @return bool whether the manager resolved the bundle, which fixes the definition
	 */
	public function getIsResolved(): bool
	{
		return $this->_resolved;
	}

	/**
	 * Fixes the definition and its files. {@see TAssetBundleManager::resolve()} calls this.
	 */
	public function markResolved(): void
	{
		$this->_resolved = true;
		foreach ($this->_scripts as $file) {
			$file->markResolved();
		}
		foreach ($this->_styleSheets as $file) {
			$file->markResolved();
		}
	}

	/**
	 * Guards a setter against a change after the bundle is resolved.
	 * @param string $property the property name for the message
	 * @throws TInvalidOperationException when the bundle is resolved
	 */
	protected function assertUnresolved(string $property): void
	{
		if ($this->_resolved) {
			$this->throwUnchangeable($property);
		}
	}

	/**
	 * Throws the exception of a property that is fixed.
	 * @param string $property the property name for the message
	 * @throws TInvalidOperationException always
	 */
	private function throwUnchangeable(string $property): never
	{
		throw new TInvalidOperationException('assetbundle_unchangeable', $property, substr(strrchr('\\' . static::class, '\\'), 1));
	}

	/**
	 * Converts a script or stylesheet given in configuration to a file.
	 * @param array|string|TAssetBundleFile $file the file, its path, or an array of file properties
	 * @return TAssetBundleFile the file
	 */
	protected static function ensureFile($file): TAssetBundleFile
	{
		return $file instanceof TAssetBundleFile ? $file : new TAssetBundleFile($file);
	}

	/**
	 * Converts the scripts or stylesheets given in configuration to files.
	 * @param mixed $files the files: an array of files, paths, and arrays of file properties, one
	 *   file, or a string of paths separated by commas
	 * @throws TInvalidDataValueException when the value is no array or string, or an item is no
	 *   file, path, or array
	 * @return TAssetBundleFile[] the files
	 */
	protected static function ensureFiles($files): array
	{
		if (is_string($files)) {
			$files = static::ensureList($files, '/\s*,\s*/');
		} elseif ($files instanceof TAssetBundleFile) {
			$files = [$files];
		} elseif (!is_array($files)) {
			throw new TInvalidDataValueException('assetbundle_file_invalid', get_debug_type($files));
		}
		$result = [];
		foreach ($files as $file) {
			if (!is_string($file) && !is_array($file) && !($file instanceof TAssetBundleFile)) {
				throw new TInvalidDataValueException('assetbundle_file_invalid', get_debug_type($file));
			}
			$result[] = static::ensureFile($file);
		}
		return $result;
	}

	/**
	 * Converts a list given as an array or a delimited string to an array of its non-empty items.
	 * @param null|string|string[] $value the list
	 * @param string $delimiter the pattern that separates the items of a string
	 * @throws TInvalidDataValueException when the value or an item of the array is no string or number
	 * @return string[] the items
	 */
	protected static function ensureList($value, string $delimiter): array
	{
		if ($value === null) {
			return [];
		}
		if (!is_array($value)) {
			if (!is_scalar($value)) {
				throw new TInvalidDataValueException('assetbundle_list_invalid', get_debug_type($value));
			}
			$value = preg_split($delimiter, trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);
		}
		$items = [];
		foreach ($value as $item) {
			if (!is_scalar($item)) {
				throw new TInvalidDataValueException('assetbundle_list_invalid', get_debug_type($item));
			}
			if (($item = trim((string) $item)) !== '') {
				$items[] = $item;
			}
		}
		return $items;
	}
}
