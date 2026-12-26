<?php

/**
 * TAssetBundleFile class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\TPropertyValue;

/**
 * TAssetBundleFile class.
 *
 * TAssetBundleFile is one script or stylesheet of a {@see TAssetBundle}, with the
 * attributes of its tag.
 *
 * | Property | Applies to | Meaning |
 * |---|---|---|
 * | {@see setPath Path} | both | path relative to the bundle, or an `http`, `https`, or `//host` URL |
 * | {@see setFolder Folder} | both | source folder of this file, when it differs from the bundle's |
 * | {@see setIntegrity Integrity} | both | Subresource Integrity value of a remote file |
 * | {@see setAsync Async}, {@see setDefer Defer} | scripts | the boolean attributes |
 * | {@see setMedia Media} | stylesheets | media query; empty for all media |
 *
 * A file is fixed with its bundle: a setter throws once the bundle is resolved.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TAssetBundleFile extends \Prado\TComponent
{
	/** @var string the path or URL of the file */
	private string $_path = '';

	/** @var string the source folder of the file, in namespace form */
	private string $_folder = '';

	/** @var ?string the Subresource Integrity value */
	private ?string $_integrity = null;

	/** @var bool whether the script tag has `async` */
	private bool $_async = false;

	/** @var bool whether the script tag has `defer` */
	private bool $_defer = false;

	/** @var string the media query of the stylesheet */
	private string $_media = '';

	/** @var bool whether the bundle of the file is resolved */
	private bool $_resolved = false;

	/**
	 * Creates a file from a path, or from an array of property names and values.
	 * @param array|string $config the path, or the properties such as `['path' => 'a.js', 'defer' => true]`
	 */
	public function __construct(array|string $config = [])
	{
		parent::__construct();
		foreach (is_string($config) ? ['Path' => $config] : $config as $name => $value) {
			$this->setSubProperty($name, $value);
		}
	}

	/**
	 * @return string the path relative to the bundle, or the absolute URL
	 */
	public function getPath(): string
	{
		return $this->_path;
	}

	/**
	 * Sets the path of the file. A relative path is below the folder or the base URL of the
	 * bundle. An absolute URL starts with `http://`, `https://`, or `//`.
	 * @param string $value the path or URL
	 * @throws TInvalidDataValueException when the path is not valid, as in {@see isValidPath()}
	 */
	public function setPath($value)
	{
		$this->assertUnresolved('Path');
		$value = trim(TPropertyValue::ensureString($value));
		if (!static::isValidPath($value)) {
			throw new TInvalidDataValueException('assetbundle_path_invalid', $value);
		}
		$this->_path = $value;
	}

	/**
	 * Returns whether a path is one a bundle file accepts.
	 *
	 * | Path | Valid |
	 * |---|---|
	 * | empty, or with a backslash or a control character | no |
	 * | an `http`, `https`, or `//` URL with a host, without a `..` segment before its query | yes |
	 * | starts with `/`, or has a colon before its query, as another URL scheme has | no |
	 * | relative, with a `..` segment anywhere, plain or percent-encoded | no |
	 * | any other relative path, with an optional query and fragment | yes |
	 *
	 * @param string $path the path or URL
	 * @return bool whether the path is a valid relative path or an `http`, `https`, or `//host` URL
	 */
	public static function isValidPath(string $path): bool
	{
		if ($path === '' || preg_match('/[\\\\\x00-\x1f\x7f]/', $path)) {
			return false;
		}
		$name = static::splitPath($path)[0];
		if (preg_match('#^(?:https?:)?//#i', $path)) {
			$host = parse_url(str_starts_with($path, '//') ? 'http:' . $path : $path, PHP_URL_HOST);
			return is_string($host) && trim($host) !== '' && !static::hasParentSegment($name);
		}
		return $name !== '' && $path[0] !== '/' && !str_contains($name, ':') && !static::hasParentSegment($path);
	}

	/**
	 * Returns whether a path has a segment of two or more dots, in its file part, query, or
	 * fragment. The dots, the separators, and spaces count plain and percent-encoded, and
	 * spaces around the dots are ignored as Windows ignores them.
	 * @param string $path a path or URL
	 * @return bool whether the path has a `..` segment
	 */
	public static function hasParentSegment(string $path): bool
	{
		$path = str_ireplace(['%2e', '%20', '%2f', '%5c'], ['.', ' ', '/', '/'], $path);
		return preg_match('#(?:^|[/?\#=&])[. ]*\.[. ]*\.[. ]*(?:[/?\#&]|$)#', $path) === 1;
	}

	/**
	 * Splits a path into its file part and its query and fragment.
	 * @param string $path the path
	 * @return array{0: string, 1: string} the part before the first `?` or `#`, and the rest
	 */
	public static function splitPath(string $path): array
	{
		$length = strcspn($path, '?#');
		return [substr($path, 0, $length), substr($path, $length)];
	}

	/**
	 * @return string the path without its query and fragment: the file below the folder
	 */
	public function getFilePath(): string
	{
		return static::splitPath($this->_path)[0];
	}

	/**
	 * @return string the query and fragment of the path, with the leading `?` or `#`, or empty
	 */
	public function getPathSuffix(): string
	{
		return static::splitPath($this->_path)[1];
	}

	/**
	 * @return bool whether the path is an absolute URL, which is used as given
	 */
	public function getIsAbsolute(): bool
	{
		return preg_match('#^(https?:)?//#i', $this->_path) === 1;
	}

	/**
	 * @return string the source folder of this file in namespace form, or empty for the bundle's
	 */
	public function getFolder(): string
	{
		return $this->_folder;
	}

	/**
	 * @param string $value the source folder of this file in namespace form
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
		return TAssetBundle::resolveFolder($this->_folder);
	}

	/**
	 * @return ?string the Subresource Integrity value, or null for none
	 */
	public function getIntegrity(): ?string
	{
		return $this->_integrity;
	}

	/**
	 * Sets the Subresource Integrity value of a remote file. The value is one or more
	 * `algo-digest` hashes separated by spaces, such as `sha384-oqVu...`.
	 * @param ?string $value the integrity value; empty for none
	 * @throws TInvalidDataValueException when a hash is not `sha256`, `sha384`, or `sha512` with a base64 digest
	 */
	public function setIntegrity($value)
	{
		$this->assertUnresolved('Integrity');
		$value = trim(TPropertyValue::ensureString($value));
		if ($value === '') {
			$this->_integrity = null;
			return;
		}
		$algorithms = implode('|', TIntegrityManager::SRI_ALGORITHMS);
		if (!preg_match('#^(?:(?:' . $algorithms . ')-[A-Za-z0-9+/]+={0,2}(?:\s+|$))+$#', $value)) {
			throw new TInvalidDataValueException('assetbundle_integrity_invalid', $value);
		}
		$this->_integrity = $value;
	}

	/**
	 * @return bool whether the script tag has the `async` attribute
	 */
	public function getAsync(): bool
	{
		return $this->_async;
	}

	/**
	 * @param bool $value whether the script tag has the `async` attribute
	 */
	public function setAsync($value)
	{
		$this->assertUnresolved('Async');
		$this->_async = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return bool whether the script tag has the `defer` attribute
	 */
	public function getDefer(): bool
	{
		return $this->_defer;
	}

	/**
	 * @param bool $value whether the script tag has the `defer` attribute
	 */
	public function setDefer($value)
	{
		$this->assertUnresolved('Defer');
		$this->_defer = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * @return string the media query of the stylesheet, or empty for all media
	 */
	public function getMedia(): string
	{
		return $this->_media;
	}

	/**
	 * @param string $value the media query of the stylesheet, such as `print`
	 */
	public function setMedia($value)
	{
		$this->assertUnresolved('Media');
		$this->_media = trim(TPropertyValue::ensureString($value));
	}

	/**
	 * @return bool whether the bundle of the file is resolved, which fixes the file
	 */
	public function getIsResolved(): bool
	{
		return $this->_resolved;
	}

	/**
	 * Fixes the file. {@see TAssetBundle::markResolved()} calls this for each of its files.
	 */
	public function markResolved(): void
	{
		$this->_resolved = true;
	}

	/**
	 * Guards a setter against a change after the bundle is resolved.
	 * @param string $property the property name for the message
	 * @throws TInvalidOperationException when the file is resolved
	 */
	protected function assertUnresolved(string $property): void
	{
		if ($this->_resolved) {
			throw new TInvalidOperationException('assetbundle_unchangeable', $property, substr(strrchr('\\' . static::class, '\\'), 1));
		}
	}
}
