<?php

/**
 * TMvcTemplateBehavior class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Prado;
use Prado\TComponent;
use Prado\Util\TBehavior;
use Prado\Util\TCallChain;
use Prado\Web\UI\TTemplate;

/**
 * TMvcTemplateBehavior class
 *
 * TMvcTemplateBehavior is the {@see \Prado\Web\UI\TTemplate} parser behavior of the
 * MVC layer. It adds two things to the template format of every template of the
 * application, page templates included:
 *
 * | Syntax | Meaning |
 * |---|---|
 * | `<x:Type Attribute="value">body</x:Type>` | a render-only {@see TElement}; `Type` is a class name as in a `<com:>` tag |
 * | `<com:TButton OnClick="@save" />` | the event handler is the `save` method of the controller of the {@see TMvcPage} |
 *
 * {@see attachToTemplates()} attaches the behavior to the TTemplate class.
 * {@see TMvcModule} and {@see TMvcService} call it during their `init()`. A template
 * is parsed in its constructor and the parsed template is cached, so the behavior is
 * attached before any template is loaded, and the template cache is cleared after
 * the tag prefix changes.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TMvcTemplateBehavior extends TBehavior
{
	/**
	 * @var string the name of the class behavior on TTemplate.
	 */
	public const BEHAVIOR_NAME = 'mvc';

	/**
	 * @var string the default tag prefix of an element.
	 */
	public const DEFAULT_TAG_PREFIX = 'x';

	/**
	 * @var string the prefix of an event handler that names a controller method.
	 */
	public const CONTROLLER_HANDLER_PREFIX = '@';

	/**
	 * @var ?string the tag prefix of the attached class behavior, `null` when not attached.
	 */
	private static ?string $_attachedTagPrefix = null;

	/**
	 * @var string the tag prefix of an element.
	 */
	private string $_tagPrefix = self::DEFAULT_TAG_PREFIX;

	/**
	 * Attaches the behavior to the TTemplate class. A second call with the same
	 * prefix does nothing; a call with another prefix replaces the behavior.
	 * @param string $tagPrefix the tag prefix of an element.
	 */
	public static function attachToTemplates(string $tagPrefix = self::DEFAULT_TAG_PREFIX): void
	{
		if (self::getAttachedTagPrefix() === $tagPrefix) {
			return;
		}
		self::detachFromTemplates();
		TComponent::attachClassBehavior(self::BEHAVIOR_NAME, ['class' => static::class, 'TagPrefix' => $tagPrefix], TTemplate::class);
		self::$_attachedTagPrefix = $tagPrefix;
	}

	/**
	 * Detaches the behavior from the TTemplate class.
	 */
	public static function detachFromTemplates(): void
	{
		if (self::getAttachedTagPrefix() !== null) {
			TComponent::detachClassBehavior(self::BEHAVIOR_NAME, TTemplate::class);
			self::$_attachedTagPrefix = null;
		}
	}

	/**
	 * @return ?string the tag prefix of the attached class behavior, `null` when not attached.
	 */
	public static function getAttachedTagPrefix(): ?string
	{
		return self::$_attachedTagPrefix;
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
	 * Adds the element tag prefix to the prefixes of the template.
	 * @param array $prefixes the prefixes added so far.
	 * @param \Prado\Web\UI\TTemplateParseContext $context the parse position.
	 * @param TCallChain $chain the behavior chain.
	 * @return array the prefixes.
	 */
	public function dyTagPrefixes($prefixes, $context, TCallChain $chain)
	{
		$prefixes[] = $this->getTagPrefix();
		return $chain->dyTagPrefixes($prefixes, $context);
	}

	/**
	 * Validates an element tag and returns its class name.
	 * @param ?string $type the type accepted so far.
	 * @param string $prefix the tag prefix.
	 * @param string $tag the type as written in the tag.
	 * @param array $attributes the parsed attributes keyed by lowercase name.
	 * @param \Prado\Web\UI\TTemplateParseContext $context the parse position.
	 * @param TCallChain $chain the behavior chain.
	 * @return ?string the type to store for the tag.
	 */
	public function dyValidateTag($type, $prefix, $tag, $attributes, $context, TCallChain $chain)
	{
		if ($prefix === $this->getTagPrefix()) {
			$type = $this->validateElement($tag, $attributes);
		}
		return $chain->dyValidateTag($type, $prefix, $tag, $attributes, $context);
	}

	/**
	 * Creates the element of an element tag.
	 * @param null|object|string $object the object created so far.
	 * @param array $item the template item.
	 * @param int $key the index of the item in the template.
	 * @param \Prado\Web\UI\TControl $tplControl the control that owns the template.
	 * @param object $parent the object that receives the result.
	 * @param TCallChain $chain the behavior chain.
	 * @return null|object|string the object or text standing for the tag.
	 */
	public function dyInstantiateTag($object, $item, $key, $tplControl, $parent, TCallChain $chain)
	{
		if ($object === null && ($item[TTemplate::TPL_PREFIX] ?? null) === $this->getTagPrefix()) {
			$object = $this->createElement($item, (int) $key, $tplControl);
		}
		return $chain->dyInstantiateTag($object, $item, $key, $tplControl, $parent);
	}

	/**
	 * Rewrites an event handler of a `<com:>` tag that starts with `@` to the
	 * controller method of the page, `Page.Controller.method`.
	 * @param array $propInfo the packed property.
	 * @param string $name the attribute name.
	 * @param string $value the attribute value as written.
	 * @param \Prado\Web\UI\TTemplateParseContext $context the parse position.
	 * @param TCallChain $chain the behavior chain.
	 * @return array the packed property.
	 */
	public function dyParseAttribute($propInfo, $name, $value, $context, TCallChain $chain)
	{
		if ($this->isControllerHandler($propInfo, (string) $name, $context)) {
			$propInfo[TTemplate::PROP_VALUE] = 'Page.Controller.' . substr($propInfo[TTemplate::PROP_VALUE], strlen(self::CONTROLLER_HANDLER_PREFIX));
		}
		return $chain->dyParseAttribute($propInfo, $name, $value, $context);
	}

	/**
	 * @param mixed $propInfo the packed property.
	 * @param string $name the attribute name.
	 * @param \Prado\Web\UI\TTemplateParseContext $context the parse position.
	 * @return bool whether the attribute is an event of a `<com:>` tag whose handler starts with `@`.
	 */
	protected function isControllerHandler(mixed $propInfo, string $name, $context): bool
	{
		return is_array($propInfo)
			&& strncasecmp($name, 'on', 2) === 0
			&& $context->getTagPrefix() === TTemplate::TAG_PREFIX_COMPONENT
			&& ($propInfo[TTemplate::PROP_TYPE] ?? null) === TTemplate::CONFIG_VALUE
			&& is_string($propInfo[TTemplate::PROP_VALUE] ?? null)
			&& strlen($propInfo[TTemplate::PROP_VALUE]) > strlen(self::CONTROLLER_HANDLER_PREFIX)
			&& str_starts_with($propInfo[TTemplate::PROP_VALUE], self::CONTROLLER_HANDLER_PREFIX);
	}

	/**
	 * Resolves the class of an element tag and checks its attributes.
	 * @param string $tag the type as written in the tag, or the class name of an earlier validation.
	 * @param array $attributes the parsed attributes keyed by lowercase name.
	 * @throws TConfigurationException when the class is not a TElement, or refuses an attribute.
	 * @return string the element class name.
	 */
	protected function validateElement(string $tag, array $attributes): string
	{
		$class = Prado::usingClass($tag);
		if (!is_string($class) || !is_subclass_of($class, TElement::class)) {
			throw new TConfigurationException('mvcelement_class_invalid', $tag);
		}
		foreach ($attributes as $propInfo) {
			$name = (string) $propInfo[TTemplate::PROP_NAME];
			if ($propInfo[TTemplate::PROP_TYPE] === TTemplate::CONFIG_DATABIND) {
				throw new TConfigurationException('mvcelement_databind_forbidden', $tag, $name);
			}
			if (!$class::acceptsAttribute($name)) {
				throw new TConfigurationException('mvcelement_attribute_unknown', $tag, $name);
			}
		}
		return $class;
	}

	/**
	 * Creates and configures the element of a template item. An item that encloses
	 * `<com:>` controls, or the `<x:TViewContent />` of a content view with controls,
	 * gets a {@see TElementHost}; any other item gets
	 * {@see TElement::getTemplateObject()}.
	 * @param array $item the template item.
	 * @param int $key the index of the item in the template.
	 * @param \Prado\Web\UI\TControl $tplControl the control that owns the template.
	 * @throws TConfigurationException when the element refuses controls in its body.
	 * @return object|string the object or text standing for the tag.
	 */
	protected function createElement(array $item, int $key, $tplControl): object|string
	{
		/** @var TElement $element */
		$element = Prado::createComponent($item[TTemplate::TPL_TYPE]);
		$element->setTemplateControl($tplControl);
		foreach ($item[TTemplate::TPL_PROPS] as $propInfo) {
			$this->configureElement($element, $propInfo, $tplControl);
		}
		if (!empty($item[TTemplate::TPL_HAS_COMPONENTS]) || $this->enclosesContentControls($key, $tplControl)) {
			if (!$element->getAllowControls()) {
				throw new TConfigurationException('mvcelement_controls_forbidden', $element::class);
			}
			return new TElementHost($element);
		}
		return $element->getTemplateObject();
	}

	/**
	 * Tells whether an item of a layout template encloses the {@see TViewContent}
	 * tag of a content view that holds controls. The controls of that view join the
	 * control tree through the element, as `<com:>` tags of its own body do.
	 * @param int $key the index of the item in the template.
	 * @param \Prado\Web\UI\TControl $tplControl the control that owns the template.
	 * @return bool whether the element is the parent of controls through the content view.
	 */
	protected function enclosesContentControls(int $key, $tplControl): bool
	{
		if (!($tplControl instanceof TMvcView)) {
			return false;
		}
		$content = $tplControl->getContent();
		if (!($content instanceof TMvcView) || !$content->getRequiresPage()) {
			return false;
		}
		$items = $this->getOwner()->getItems();
		$prefix = $this->getTagPrefix();
		foreach ($items as $item) {
			if (($item[TTemplate::TPL_PREFIX] ?? null) !== $prefix || !is_a((string) $item[TTemplate::TPL_TYPE], TViewContent::class, true)) {
				continue;
			}
			for ($index = $item[TTemplate::TPL_PARENT_INDEX]; $index !== -1; $index = $items[$index][TTemplate::TPL_PARENT_INDEX]) {
				if ($index === $key) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Applies one attribute to an element, now or as a binding for each render.
	 * @param TElement $element the element.
	 * @param array $propInfo the packed property.
	 * @param \Prado\Web\UI\TControl $tplControl the control that owns the template.
	 * @throws TConfigurationException when the attribute type is not supported.
	 */
	protected function configureElement(TElement $element, array $propInfo, $tplControl): void
	{
		$name = (string) $propInfo[TTemplate::PROP_NAME];
		$value = $propInfo[TTemplate::PROP_VALUE];
		switch ($propInfo[TTemplate::PROP_TYPE]) {
			case TTemplate::CONFIG_VALUE:
			case TTemplate::CONFIG_TEMPLATE:
				$element->setElementProperty($name, $value);
				break;
			case TTemplate::CONFIG_EXPRESSION:
				$element->bindProperty($name, $value);
				break;
			case TTemplate::CONFIG_INIT_EXPRESSION:
				$element->setElementProperty($name, $tplControl->evaluateExpression($value));
				break;
			case TTemplate::CONFIG_ASSET:
				$element->setElementProperty($name, $tplControl->publishFilePath($this->getOwner()->getContextPath() . DIRECTORY_SEPARATOR . $value));
				break;
			case TTemplate::CONFIG_PARAMETER:
				$element->setElementProperty($name, Prado::getApplication()->getParameters()->itemAt($value));
				break;
			case TTemplate::CONFIG_LOCALIZATION:
				$element->setElementProperty($name, Prado::localize($value));
				break;
			default:
				throw new TConfigurationException('template_tag_unexpected', $name . ' (tag-type: ' . $propInfo[TTemplate::PROP_TYPE] . ')', $value);
		}
	}
}
