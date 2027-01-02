<?php

/**
 * TElement class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Web\UI\IRenderable;
use Prado\Web\UI\TCompositeLiteral;
use Prado\Web\UI\TControl;

/**
 * TElement class
 *
 * TElement is the base class of a render-only template element, written
 * `<x:Type Attribute="value">body</x:Type>`. {@see TMvcTemplateBehavior} adds the
 * `x` tag prefix to {@see \Prado\Web\UI\TTemplate} and creates the element.
 *
 * An element has no ID, no control lifecycle, no view state and no post data. Its
 * attributes are its properties, its body is the template content between its tags,
 * and {@see renderElement()} writes its output.
 *
 * | Template tag | Participation |
 * |---|---|
 * | `<x:Type>` | rendering only |
 * | `<com:Type>` under `ViewStateMode="Disabled"` | lifecycle and events, no view state |
 * | `<com:Type>` | lifecycle, events and view state |
 *
 * ## Attributes
 *
 * | Attribute value | Applied |
 * |---|---|
 * | literal text, `<%$ %>`, `<%[ ]%>`, `<%~ %>`, `<prop:Name>` template | when the template is instantiated |
 * | `<%! %>` | when the template is instantiated, evaluated on the template control |
 * | `<%= %>`, `<%: %>`, `<%/ %>`, or these mixed with text | each time the element renders, evaluated on the template control |
 * | `<%# %>` | refused; an element has no data binding |
 *
 * An expression sees the template variables of the template control as local
 * variables. {@see acceptsAttribute()} decides which attribute names the class takes.
 *
 * ## Body
 *
 * The body holds text, expression tags, other elements, and the view that a
 * {@see TViewContent} stands for. They are evaluated and rendered by
 * {@see renderBody()}, so an element may render its body more than once or not at
 * all. A body that contains a `<com:>` control, or a `<x:TViewContent />` whose
 * view holds controls, is held by a {@see TElementHost}, which places the controls
 * in the control tree; an element that returns `false` from
 * {@see getAllowControls()} refuses such a body.
 *
 * ```php
 * class TBadge extends TElement
 * {
 *     private string $_color = 'gray';
 *     public function getColor(): string { return $this->_color; }
 *     public function setColor(string $value): void { $this->_color = $value; }
 *     protected function renderElement($writer): void
 *     {
 *         $writer->write('<span class="badge badge-' . THttpUtility::htmlEscape($this->getColor()) . '">');
 *         $this->renderBody($writer);
 *         $writer->write('</span>');
 *     }
 * }
 * ```
 * ```html
 * <x:TBadge Color="<%= $post->isDraft ? 'gray' : 'green' %>"><%: $post->status %></x:TBadge>
 * ```
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
abstract class TElement extends \Prado\TComponent implements IRenderable
{
	/**
	 * @var ?TControl the control that owns the template of the element.
	 */
	private ?TControl $_templateControl = null;

	/**
	 * @var ?TElementHost the control holding the body when the body contains controls.
	 */
	private ?TElementHost $_host = null;

	/**
	 * @var array<int, IRenderable|string> the body items in template order.
	 */
	private array $_body = [];

	/**
	 * @var array<string, string> expressions applied at each render, keyed by property name.
	 */
	private array $_bindings = [];

	/**
	 * Tells whether a tag of this class takes an attribute. The default accepts a
	 * name with a `set` method, and a subproperty path whose first segment has a
	 * `get` method, when a subclass of TElement declares the method. The methods of
	 * TElement and {@see \Prado\TComponent} are not attributes.
	 * @param string $name the attribute name as written in the template.
	 * @return bool whether the attribute is accepted.
	 */
	public static function acceptsAttribute(string $name): bool
	{
		$pos = strpos($name, '.');
		$method = ($pos !== false) ? 'get' . substr($name, 0, $pos) : 'set' . $name;
		if (!method_exists(static::class, $method)) {
			return false;
		}
		$reflection = new \ReflectionMethod(static::class, $method);
		return $reflection->isPublic() && !$reflection->isStatic() && !is_a(self::class, $reflection->getDeclaringClass()->getName(), true);
	}

	/**
	 * @return bool whether the body may contain `<com:>` controls, `true` by default.
	 */
	public function getAllowControls(): bool
	{
		return true;
	}

	/**
	 * @return ?TControl the control that owns the template of the element.
	 */
	public function getTemplateControl(): ?TControl
	{
		return $this->_templateControl;
	}

	/**
	 * @param ?TControl $value the control that owns the template of the element.
	 */
	public function setTemplateControl(?TControl $value): void
	{
		$this->_templateControl = $value;
	}

	/**
	 * @return ?TElementHost the control holding the body, `null` for a body without controls.
	 */
	public function getHost(): ?TElementHost
	{
		return $this->_host;
	}

	/**
	 * @param ?TElementHost $value the control holding the body.
	 */
	public function setHost(?TElementHost $value): void
	{
		$this->_host = $value;
	}

	/**
	 * @return array<int, IRenderable|string> the body items in template order.
	 */
	public function getBody(): array
	{
		return $this->_body;
	}

	/**
	 * Receives one body item from the template.
	 * @param IRenderable|string $object the text, literal or element.
	 */
	public function addParsedObject($object)
	{
		$this->_body[] = $object;
	}

	/**
	 * Sets the value of one attribute. The default sets the property or subproperty
	 * of the attribute name.
	 * @param string $name the attribute name as written in the template.
	 * @param mixed $value the value.
	 */
	public function setElementProperty(string $name, mixed $value): void
	{
		$this->setSubProperty($name, $value);
	}

	/**
	 * @return array<string, string> expressions applied at each render, keyed by attribute name.
	 */
	public function getBindings(): array
	{
		return $this->_bindings;
	}

	/**
	 * Binds an attribute to an expression evaluated at each render.
	 * @param string $name the attribute name as written in the template.
	 * @param string $expression the PHP expression.
	 */
	public function bindProperty(string $name, string $expression): void
	{
		$this->_bindings[$name] = $expression;
	}

	/**
	 * Evaluates the bound expressions on the template control and sets their attributes.
	 */
	protected function applyBindings(): void
	{
		$bindings = $this->getBindings();
		if ($bindings === []) {
			return;
		}
		$context = $this->getTemplateControl() ?? $this;
		foreach ($bindings as $name => $expression) {
			$this->setElementProperty($name, $context->evaluateExpression($expression));
		}
	}

	/**
	 * Returns what stands for the tag in the parent of the tag. The default is the
	 * element. An element that stands for another object or for text returns it.
	 * @return object|string the object or text added to the parent.
	 */
	public function getTemplateObject(): object|string
	{
		return $this;
	}

	/**
	 * Applies the bound attributes and renders the element.
	 * @param \Prado\IO\ITextWriter $writer the writer.
	 */
	public function render($writer)
	{
		$this->applyBindings();
		$this->renderElement($writer);
	}

	/**
	 * Writes the output of the element. The default writes the body.
	 * @param \Prado\IO\ITextWriter $writer the writer.
	 */
	protected function renderElement($writer): void
	{
		$this->renderBody($writer);
	}

	/**
	 * Evaluates and writes the body. Expression tags are evaluated at each call.
	 * The controls of a hosted body are rendered by the host.
	 * @param \Prado\IO\ITextWriter $writer the writer.
	 */
	public function renderBody($writer): void
	{
		if (($host = $this->getHost()) !== null) {
			$host->renderChildren($writer);
			return;
		}
		foreach ($this->getBody() as $item) {
			if (is_string($item)) {
				$writer->write($item);
			} elseif ($item instanceof TCompositeLiteral) {
				$item->evaluateDynamicContent();
				$item->render($writer);
			} elseif ($item instanceof TMvcView) {
				$item->renderStateless($writer);
			} elseif ($item instanceof IRenderable) {
				$item->render($writer);
			}
		}
	}
}
