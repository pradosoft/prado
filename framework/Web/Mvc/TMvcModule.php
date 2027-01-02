<?php

/**
 * TMvcModule class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Prado;

/**
 * TMvcModule class
 *
 * TMvcModule makes the template additions of the MVC layer available to every
 * service of the application. With the module loaded, a page of
 * {@see \Prado\Web\Services\TPageService} writes `<x:>` elements and
 * `<x:TPartial>` views in its template as a view of {@see TMvcService} does.
 *
 * ```xml
 * <modules>
 *   <module id="mvc" class="Prado\Web\Mvc\TMvcModule" TagPrefix="x" ViewPath="Application.Views" />
 * </modules>
 * ```
 *
 * | Property | Meaning |
 * |---|---|
 * | {@see setTagPrefix() TagPrefix} | the tag prefix of an element, `x` by default |
 * | {@see setViewPath() ViewPath} | the directory of the views, the default of {@see TMvcService::getViewPath()} and of views created outside a controller |
 *
 * {@see init()} attaches {@see TMvcTemplateBehavior} to the template class. An
 * application that runs only TMvcService needs no module: the service attaches the
 * behavior itself with the default prefix.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TMvcModule extends \Prado\TModule
{
	/**
	 * @var ?\WeakReference<TMvcModule> the module of the running application.
	 */
	private static ?\WeakReference $_instance = null;

	/**
	 * @var string the tag prefix of an element.
	 */
	private string $_tagPrefix = TMvcTemplateBehavior::DEFAULT_TAG_PREFIX;

	/**
	 * @var ?string the directory of the views.
	 */
	private ?string $_viewPath = null;

	/**
	 * Returns the module of the application, once its {@see init()} has run.
	 * @param ?\Prado\TApplication $app the application, {@see \Prado\Prado::getApplication()} by default.
	 * @return ?TMvcModule the module, `null` when the application has none.
	 */
	public static function getInstance(?\Prado\TApplication $app = null): ?self
	{
		$module = self::$_instance?->get();
		$app ??= Prado::getApplication();
		return ($module !== null && $module->getApplication() === $app) ? $module : null;
	}

	/**
	 * Resolves a view path given as a directory or in namespace format.
	 * @param string $value the directory, or a namespace such as `Application.Views`.
	 * @throws TConfigurationException when the directory does not exist.
	 * @return string the directory, without a trailing separator.
	 */
	public static function resolveViewPath(string $value): string
	{
		$path = is_dir($value) ? realpath($value) : false;
		if ($path === false) {
			$path = Prado::getPathOfNamespace($value);
			$path = ($path !== null && is_dir($path)) ? realpath($path) : false;
		}
		if ($path === false) {
			throw new TConfigurationException('mvcview_viewpath_invalid', $value);
		}
		return $path;
	}

	/**
	 * Attaches {@see TMvcTemplateBehavior} to the templates with the tag prefix of
	 * the module, and registers the module as the one of the application.
	 * @param null|array|\Prado\Xml\TXmlElement $config the module configuration.
	 */
	public function init($config)
	{
		self::$_instance = \WeakReference::create($this);
		TMvcTemplateBehavior::attachToTemplates($this->getTagPrefix());
		parent::init($config);
	}

	/**
	 * @return string the tag prefix of an element, `x` by default.
	 */
	public function getTagPrefix(): string
	{
		return $this->_tagPrefix;
	}

	/**
	 * @param string $value the tag prefix of an element: a lowercase letter followed by lowercase letters and digits.
	 */
	public function setTagPrefix(string $value): void
	{
		$this->_tagPrefix = $value;
	}

	/**
	 * @return string the directory of the views, that of {@see TMvcView::DEFAULT_VIEW_NAMESPACE} unless set.
	 */
	public function getViewPath(): string
	{
		return $this->_viewPath ?? (string) Prado::getPathOfNamespace(TMvcView::DEFAULT_VIEW_NAMESPACE);
	}

	/**
	 * @param string $value the directory of the views, as a path or in namespace format.
	 * @throws TConfigurationException when the directory does not exist.
	 */
	public function setViewPath(string $value): void
	{
		$this->_viewPath = self::resolveViewPath($value);
	}
}
