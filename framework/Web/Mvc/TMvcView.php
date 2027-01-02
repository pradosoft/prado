<?php

/**
 * TMvcView class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\IO\TTextWriter;
use Prado\Prado;
use Prado\Web\UI\IRenderable;
use Prado\Web\UI\TCompositeLiteral;
use Prado\Web\UI\TControl;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TPage;
use Prado\Web\UI\TTemplate;
use Prado\Web\UI\TTemplateControl;

/**
 * TMvcView class
 *
 * TMvcView is a view of the MVC layer: a PRADO template file rendered with the
 * variables a {@see TController} gives it. The template format is that of
 * {@see \Prado\Web\UI\TTemplate}. `$this` in an expression is the view, and each
 * template variable is a local variable:
 *
 * ```html
 * <h1><%: $post->title %></h1>
 * <x:TIf Test="<%= $post->isDraft %>"><p class="draft">Draft</p></x:TIf>
 * <a href="<%: $this->createUrl('post.edit', ['id' => $post->id]) %>">Edit</a>
 * ```
 *
 * ## Two ways to render
 *
 * {@see renderView()} chooses by the content of the templates:
 *
 * | Templates hold | Rendering | Cost |
 * |---|---|---|
 * | text, expression tags and `<x:>` elements | {@see renderStateless()}: the template is instantiated and written | no page, no lifecycle, no state |
 * | a `<com:>` control in the view, its layout, or a `<com:TMvcView>` | a {@see TMvcPage} hosts the view and runs the page lifecycle | the cost of a page, with post backs, events, validation and view state |
 *
 * {@see getRequiresPage()} tells which applies. The choice is per view, so one
 * action renders without a page and another hosts a form of controls. Within a
 * hosted view each `<com:>` control keeps or drops view state by its
 * {@see \Prado\Web\UI\TControl::setViewStateMode() ViewStateMode}, and a view
 * directive sets the default of the whole view: `<%@ ViewStateMode="Disabled" %>`.
 *
 * ## Layout
 *
 * A layout is a view whose template places `<x:TViewContent />` where the content
 * view goes. {@see TController::render()} sets the content view as the
 * {@see getContent() Content} of the layout view and returns the layout view.
 *
 * ## View files
 *
 * {@see findViewFile()} maps a view name to a file of {@see VIEW_FILE_EXT}. A name
 * is made of letters, digits, `_` and `-` in segments joined by `/`. A leading `/`
 * makes it relative to the view path; any other name is relative to the context
 * directory: the view directory of the controller, or the directory of the template
 * that includes the view.
 *
 * ## As a control
 *
 * `<com:Prado\Web\Mvc\TMvcView ViewName="_form" />` includes a view with controls in
 * another view or in a page. The name is resolved when the property is set.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TMvcView extends TTemplateControl
{
	/**
	 * @var string the extension of a view file.
	 */
	public const VIEW_FILE_EXT = '.tpl';

	/**
	 * @var string the pattern of a view name.
	 */
	public const VIEW_NAME_PATTERN = '/^\/?[A-Za-z0-9_\-]+(?:\/[A-Za-z0-9_\-]+)*\z/';

	/**
	 * @var string the namespace of the default view path.
	 */
	public const DEFAULT_VIEW_NAMESPACE = 'Application.Views';

	/**
	 * @var ?TController the controller that renders the view.
	 */
	private ?TController $_controller = null;

	/**
	 * @var ?string the directory that `/` view names are relative to.
	 */
	private ?string $_viewPath = null;

	/**
	 * @var ?string the view name set through {@see setViewName()}.
	 */
	private ?string $_viewName = null;

	/**
	 * @var null|string|TMvcView the content of a layout view.
	 */
	private null|string|TMvcView $_content = null;

	/**
	 * @var string the class of the page that hosts a view with controls.
	 */
	private string $_pageClass = TMvcPage::class;

	/**
	 * Returns the view path of views created outside a controller: that of the
	 * running {@see TMvcService}, else that of the {@see TMvcModule}, else the
	 * directory of {@see DEFAULT_VIEW_NAMESPACE}.
	 * @return string the directory, without a trailing separator.
	 */
	public static function getDefaultViewPath(): string
	{
		if (($service = TMvcService::getInstance()) !== null) {
			return $service->getViewPath();
		}
		if (($module = TMvcModule::getInstance()) !== null) {
			return $module->getViewPath();
		}
		return (string) Prado::getPathOfNamespace(self::DEFAULT_VIEW_NAMESPACE);
	}

	/**
	 * Maps a view name to its file.
	 * @param string $name the view name; a leading `/` makes it relative to `$viewPath`.
	 * @param string $viewPath the view path.
	 * @param ?string $contextPath the directory a relative name starts from, `null` for `$viewPath`.
	 * @throws TInvalidDataValueException when the name does not match {@see VIEW_NAME_PATTERN}.
	 * @return ?string the file, `null` when there is none.
	 */
	public static function findViewFile(string $name, string $viewPath, ?string $contextPath = null): ?string
	{
		if (preg_match(self::VIEW_NAME_PATTERN, $name) !== 1) {
			throw new TInvalidDataValueException('mvcview_name_invalid', $name);
		}
		$directory = ($name[0] === '/' || $contextPath === null) ? $viewPath : $contextPath;
		$file = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . strtr(ltrim($name, '/'), '/', DIRECTORY_SEPARATOR) . self::VIEW_FILE_EXT;
		return is_file($file) ? $file : null;
	}

	/**
	 * @return ?TController the controller that renders the view, `null` for none.
	 */
	public function getController(): ?TController
	{
		return $this->_controller;
	}

	/**
	 * @param ?TController $value the controller that renders the view.
	 */
	public function setController(?TController $value): void
	{
		$this->_controller = $value;
	}

	/**
	 * Returns the directory that `/` view names are relative to: the one set, else
	 * that of the enclosing TMvcView, else {@see getDefaultViewPath()}.
	 * @return string the directory.
	 */
	public function getViewPath(): string
	{
		if ($this->_viewPath !== null) {
			return $this->_viewPath;
		}
		$owner = $this->getTemplateControl();
		return ($owner instanceof self) ? $owner->getViewPath() : self::getDefaultViewPath();
	}

	/**
	 * @param ?string $value the directory that `/` view names are relative to.
	 */
	public function setViewPath(?string $value): void
	{
		$this->_viewPath = $value;
	}

	/**
	 * @return ?string the view name set through {@see setViewName()}.
	 */
	public function getViewName(): ?string
	{
		return $this->_viewName;
	}

	/**
	 * Loads the template of a view by name. A relative name starts from the template
	 * directory of the control whose template holds this view.
	 * @param string $value the view name.
	 * @throws TConfigurationException when the view file is not found.
	 */
	public function setViewName(string $value): void
	{
		$owner = $this->getTemplateControl();
		$context = ($owner instanceof TTemplateControl) ? $owner->getTemplateDirectory() : '';
		$file = self::findViewFile($value, $this->getViewPath(), ($context === '') ? null : $context);
		if ($file === null) {
			throw new TConfigurationException('mvcview_file_unknown', $value, $this->getViewPath());
		}
		$this->_viewName = $value;
		$this->setViewFile($file);
	}

	/**
	 * Loads the template of the view from a file through the template manager.
	 * @param string $file the template file.
	 * @throws TConfigurationException when the file is not a template.
	 */
	public function setViewFile(string $file): void
	{
		$template = $this->resolveTemplateManager()->getTemplateByFileName($file);
		if ($template === null) {
			throw new TConfigurationException('mvcview_file_unknown', $file, dirname($file));
		}
		$this->setTemplate($template);
	}

	/**
	 * @return null|string|TMvcView the content of a layout view, `null` for none.
	 */
	public function getContent(): null|string|TMvcView
	{
		return $this->_content;
	}

	/**
	 * @param null|string|TMvcView $value the content that `<x:TViewContent />` stands for.
	 */
	public function setContent(null|string|TMvcView $value): void
	{
		$this->_content = $value;
	}

	/**
	 * @return string the class of the page that hosts a view with controls, {@see TMvcPage} by default.
	 */
	public function getPageClass(): string
	{
		return $this->_pageClass;
	}

	/**
	 * @param string $value the class of the page that hosts a view with controls, a {@see \Prado\Web\UI\TPage}.
	 */
	public function setPageClass(string $value): void
	{
		$this->_pageClass = $value;
	}

	/**
	 * Returns the URL of a route, through {@see TController::createUrl()} of the
	 * controller or {@see TMvcService::constructUrl()} of the running service.
	 * @param string $route the route name, or `controller.action`.
	 * @param array $parameters the route parameters and GET variables.
	 * @throws TInvalidOperationException when there is no controller and no MVC service.
	 * @return string the URL.
	 */
	public function createUrl(string $route, array $parameters = []): string
	{
		if (($controller = $this->getController()) !== null) {
			return $controller->createUrl($route, $parameters);
		}
		if (($service = TMvcService::getInstance()) !== null) {
			return $service->constructUrl($route, $parameters);
		}
		throw new TInvalidOperationException('mvcservice_required', 'createUrl');
	}

	/**
	 * Tells whether the view is rendered by a page: its template, or the template of
	 * its content view, holds a `<com:>` tag.
	 * @return bool whether {@see renderView()} hosts the view in a page.
	 */
	public function getRequiresPage(): bool
	{
		if ($this->getTemplateHasControls()) {
			return true;
		}
		$content = $this->getContent();
		return ($content instanceof self) && $content->getRequiresPage();
	}

	/**
	 * @return bool whether the template holds a `<com:>` tag. A template that is not a TTemplate is taken to hold one.
	 */
	protected function getTemplateHasControls(): bool
	{
		$template = $this->getTemplate();
		if ($template === null) {
			return false;
		}
		if (!($template instanceof TTemplate)) {
			return true;
		}
		foreach ($template->getItems() as $item) {
			if (isset($item[TTemplate::TPL_PROPS]) && !isset($item[TTemplate::TPL_PREFIX])) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Renders the view: as a control when it is in a page, through a new host page
	 * when {@see getRequiresPage()} is true, and without a page otherwise.
	 * @param \Prado\Web\UI\THtmlWriter $writer the writer.
	 */
	public function renderView($writer): void
	{
		if ($this->getPage() !== null) {
			$this->renderControl($writer);
		} elseif ($this->getRequiresPage()) {
			$this->createPage()->run($writer);
		} else {
			$this->renderStateless($writer);
		}
	}

	/**
	 * Renders the view without a page. The template is instantiated, each expression
	 * tag is evaluated, and the text, the elements and the nested views are written
	 * in template order.
	 * @param \Prado\IO\ITextWriter $writer the writer.
	 * @throws TInvalidOperationException when the view holds a control.
	 */
	public function renderStateless($writer): void
	{
		$this->ensureChildControls();
		foreach ($this->getControls() as $child) {
			if (is_string($child)) {
				$writer->write($child);
			} elseif ($child instanceof TCompositeLiteral) {
				$child->evaluateDynamicContent();
				$child->render($writer);
			} elseif ($child instanceof self) {
				$child->renderStateless($writer);
			} elseif ($child instanceof TControl) {
				throw new TInvalidOperationException('mvcview_page_required', $child::class);
			} elseif ($child instanceof IRenderable) {
				$child->render($writer);
			}
		}
	}

	/**
	 * Renders the view to a string through {@see renderView()}.
	 * @return string the output.
	 */
	public function renderToString(): string
	{
		$text = new TTextWriter();
		$this->renderView(new THtmlWriter($text));
		return $text->flush();
	}

	/**
	 * Creates the page that hosts the view and adds the view as its only child. A
	 * {@see TMvcPage} receives the controller, and the page path is the route of the
	 * running action, `controller.action`.
	 * @throws TConfigurationException when {@see getPageClass() PageClass} is not a TPage.
	 * @return TPage the host page.
	 */
	protected function createPage(): TPage
	{
		$page = Prado::createComponent($this->getPageClass());
		if (!($page instanceof TPage)) {
			throw new TConfigurationException('mvcview_pageclass_invalid', $this->getPageClass());
		}
		$controller = $this->getController();
		if ($page instanceof TMvcPage) {
			$page->setController($controller);
		}
		if ($controller !== null && $controller->getActionID() !== null) {
			$page->setPagePath($controller->getID() . '.' . $controller->getActionID());
		}
		$page->getControls()->add($this);
		return $page;
	}
}
