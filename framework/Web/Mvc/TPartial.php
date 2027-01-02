<?php

/**
 * TPartial class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Exceptions\TInvalidOperationException;
use Prado\Web\UI\TTemplateControl;

/**
 * TPartial class
 *
 * TPartial renders another view in place, without a layout. {@see setView() View}
 * names the view; every other attribute is a template variable of that view.
 *
 * ```html
 * <x:TForEach Items="<%= $posts %>" As="post">
 *   <x:TPartial View="_summary" post="<%= $post %>" showAuthor="true" />
 * </x:TForEach>
 * ```
 *
 * | View name | File |
 * |---|---|
 * | `_summary`, `parts/row` | relative to the directory of the template that holds the tag |
 * | `/shared/pager` | relative to the view path |
 *
 * The view path is that of the enclosing {@see TMvcView}, or
 * {@see TMvcView::getDefaultViewPath()} in a page template. The partial view is
 * render-only: a view with `<com:>` controls is included as a control,
 * `<com:Prado\Web\Mvc\TMvcView ViewName="_form" />`.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TPartial extends TElement
{
	/**
	 * @var string the view name.
	 */
	private string $_view = '';

	/**
	 * @var array<string, mixed> the template variables of the view.
	 */
	private array $_variables = [];

	/**
	 * Accepts every attribute: `View` is the view name and any other is a variable.
	 * @param string $name the attribute name.
	 * @return bool whether the name is `View` or a PHP variable name.
	 */
	public static function acceptsAttribute(string $name): bool
	{
		return preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*\z/', $name) === 1 && $name !== 'this';
	}

	/**
	 * @return bool `false`: the tag has no body.
	 */
	public function getAllowControls(): bool
	{
		return false;
	}

	/**
	 * @return string the view name.
	 */
	public function getView(): string
	{
		return $this->_view;
	}

	/**
	 * @param string $value the view name.
	 */
	public function setView(string $value): void
	{
		$this->_view = $value;
	}

	/**
	 * @return array<string, mixed> the template variables of the view.
	 */
	public function getVariables(): array
	{
		return $this->_variables;
	}

	/**
	 * @param array<string, mixed> $value the template variables of the view.
	 */
	public function setVariables(array $value): void
	{
		$this->_variables = $value;
	}

	/**
	 * Sets the view name from `View`, and a template variable from any other attribute.
	 * @param string $name the attribute name as written in the template.
	 * @param mixed $value the value.
	 */
	public function setElementProperty(string $name, mixed $value): void
	{
		if (strcasecmp($name, 'View') === 0) {
			$this->setView((string) $value);
		} else {
			$this->setVariables([$name => $value] + $this->getVariables());
		}
	}

	/**
	 * Creates the partial view and renders it without a page.
	 * @param \Prado\IO\ITextWriter $writer the writer.
	 * @throws TInvalidOperationException when the view is not found or holds controls.
	 */
	protected function renderElement($writer): void
	{
		$control = $this->getTemplateControl();
		$parent = ($control instanceof TMvcView) ? $control : null;
		$root = $parent?->getViewPath() ?? TMvcView::getDefaultViewPath();
		$context = ($control instanceof TTemplateControl) ? $control->getTemplateDirectory() : '';
		$file = TMvcView::findViewFile($this->getView(), $root, ($context === '') ? null : $context);
		if ($file === null) {
			throw new TInvalidOperationException('mvcview_file_unknown', $this->getView(), $root);
		}
		$class = ($parent !== null) ? $parent::class : TMvcView::class;
		/** @var TMvcView $view */
		$view = new $class();
		$view->setController($parent?->getController());
		$view->setViewPath($root);
		$view->setViewFile($file);
		$view->setTemplateVariables($this->getVariables());
		if ($view->getRequiresPage()) {
			throw new TInvalidOperationException('mvcview_partial_controls', $this->getView());
		}
		$view->renderStateless($writer);
	}
}
