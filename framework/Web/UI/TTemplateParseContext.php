<?php

/**
 * TTemplateParseContext class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI;

/**
 * TTemplateParseContext class
 *
 * TTemplateParseContext describes where {@see TTemplate} is in a template when it
 * calls a parser behavior. The `dyTagPrefixes`, `dyExpressionTypes`,
 * `dyParseExpression`, `dyParseAttribute` and `dyValidateTag` methods of a behavior
 * receive it as their last parameter.
 *
 * | Property | Value |
 * |---|---|
 * | `Template`, `TemplateFile`, `ContextPath`, `IsSourceTemplate` | the template being parsed |
 * | `Directive` | the `<%@ %>` values read so far, `[]` before the directive |
 * | `Line`, `Offset` | position of the current tag in the preprocessed template |
 * | `IsAttribute`, `AttributeName` | whether the value is an attribute, and its name |
 * | `TagPrefix`, `TagType` | the tag that owns the attribute, `null` in the template body |
 * | `ContainerPrefix`, `ContainerType`, `ContainerAttributes` | the tag enclosing the position, `null` at the root |
 * | `Ancestors` | every enclosing tag, nearest first |
 *
 * The template keeps one context and updates it for each tag. A behavior reads it
 * during the call and does not keep it.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TTemplateParseContext extends \Prado\TComponent
{
	/** @var TTemplate the template being parsed */
	private TTemplate $_template;
	/** @var string the preprocessed template text */
	private string $_input = '';
	/** @var int the line the template text starts from */
	private int $_startingLine = 0;
	/** @var int the offset of the current tag in the template text */
	private int $_offset = 0;
	/** @var array the directive values read so far */
	private array $_directive = [];
	/** @var int the item index of the enclosing tag, -1 at the root */
	private int $_container = -1;
	/** @var ?string the prefix of the tag that owns the current attribute */
	private ?string $_tagPrefix = null;
	/** @var ?string the type of the tag that owns the current attribute */
	private ?string $_tagType = null;
	/** @var ?string the name of the current attribute */
	private ?string $_attributeName = null;

	/**
	 * Creates the context of a template.
	 * @param TTemplate $template the template being parsed.
	 * @param string $input the preprocessed template text.
	 * @param int $startingLine the line the template text starts from.
	 */
	public function __construct(TTemplate $template, string $input = '', int $startingLine = 0)
	{
		$this->_template = $template;
		$this->_input = $input;
		$this->_startingLine = $startingLine;
		parent::__construct();
	}

	/**
	 * Returns the template being parsed.
	 * @return TTemplate the template.
	 */
	public function getTemplate(): TTemplate
	{
		return $this->_template;
	}

	/**
	 * Returns the file of the template.
	 * @return ?string the template file path, `null` for a template without a file.
	 */
	public function getTemplateFile(): ?string
	{
		return $this->_template->getTemplateFile();
	}

	/**
	 * Returns the directory that relative paths in the template resolve against.
	 * @return ?string the context directory.
	 */
	public function getContextPath(): ?string
	{
		return $this->_template->getContextPath();
	}

	/**
	 * Tells a template loaded from storage apart from one nested in another template.
	 * @return bool `false` for the template of a `*Template` property.
	 */
	public function getIsSourceTemplate(): bool
	{
		return $this->_template->getIsSourceTemplate();
	}

	/**
	 * Returns the directive values read so far.
	 * @return array name-value pairs of the `<%@ %>` directive, `[]` before it is read.
	 */
	public function getDirective(): array
	{
		return $this->_directive;
	}

	/**
	 * Sets the directive values.
	 * @param array $value name-value pairs of the `<%@ %>` directive.
	 */
	public function setDirective(array $value): void
	{
		$this->_directive = $value;
	}

	/**
	 * Returns the offset of the current tag.
	 * @return int the byte offset in the preprocessed template text.
	 */
	public function getOffset(): int
	{
		return $this->_offset;
	}

	/**
	 * Returns the line of the current tag.
	 * The line counts the text of `<%include %>` files expanded into the template.
	 * @return int the one-based line number.
	 */
	public function getLine(): int
	{
		return $this->_startingLine + substr_count($this->_input, "\n", 0, min($this->_offset, strlen($this->_input))) + 1;
	}

	/**
	 * Moves the context to a tag in the template body.
	 * The owning tag and the attribute name are cleared.
	 * @param int $offset the offset of the tag in the template text.
	 * @param int $container the item index of the enclosing tag, -1 at the root.
	 */
	public function setPosition(int $offset, int $container): void
	{
		$this->_offset = $offset;
		$this->_container = $container;
		$this->_tagPrefix = null;
		$this->_tagType = null;
		$this->_attributeName = null;
	}

	/**
	 * Tells an attribute value apart from a value in the template body.
	 * @return bool whether the value being parsed is an attribute or a property tag.
	 */
	public function getIsAttribute(): bool
	{
		return $this->_attributeName !== null;
	}

	/**
	 * Returns the name of the attribute being parsed.
	 * @return ?string the attribute name as written, `null` in the template body.
	 */
	public function getAttributeName(): ?string
	{
		return $this->_attributeName;
	}

	/**
	 * Sets the name of the attribute being parsed.
	 * @param ?string $value the attribute name, `null` to leave the attribute.
	 */
	public function setAttributeName(?string $value): void
	{
		$this->_attributeName = $value;
	}

	/**
	 * Returns the prefix of the tag that owns the attribute.
	 * @return ?string the tag prefix such as `com`, `null` in the template body and in the directive.
	 */
	public function getTagPrefix(): ?string
	{
		return $this->_tagPrefix;
	}

	/**
	 * Returns the type of the tag that owns the attribute.
	 * @return ?string the type as written in the tag, `null` in the template body and in the directive.
	 */
	public function getTagType(): ?string
	{
		return $this->_tagType;
	}

	/**
	 * Sets the tag that owns the attributes parsed next.
	 * @param ?string $prefix the tag prefix, `null` for no tag.
	 * @param ?string $type the type as written in the tag.
	 */
	public function setTag(?string $prefix, ?string $type): void
	{
		$this->_tagPrefix = $prefix;
		$this->_tagType = $type;
	}

	/**
	 * Returns the prefix of the enclosing tag.
	 * @return ?string the tag prefix such as `com`, `null` at the root of the template.
	 */
	public function getContainerPrefix(): ?string
	{
		if (($item = $this->getContainerItem()) === null) {
			return null;
		}
		return $item[TTemplate::TPL_PREFIX] ?? TTemplate::TAG_PREFIX_COMPONENT;
	}

	/**
	 * Returns the type of the enclosing tag.
	 * @return ?string the resolved type, a class name for a `com` tag, `null` at the root of the template.
	 */
	public function getContainerType(): ?string
	{
		return $this->getContainerItem()[TTemplate::TPL_TYPE] ?? null;
	}

	/**
	 * Returns the attributes of the enclosing tag.
	 * @return array the parsed attributes keyed by lowercase name, `[]` at the root of the template.
	 */
	public function getContainerAttributes(): array
	{
		return $this->getContainerItem()[TTemplate::TPL_PROPS] ?? [];
	}

	/**
	 * Returns every enclosing tag.
	 * Each entry holds {@see TTemplate::TPL_PREFIX}, {@see TTemplate::TPL_TYPE} and
	 * {@see TTemplate::TPL_PROPS}.
	 * @return array the enclosing tags, nearest first, `[]` at the root of the template.
	 */
	public function getAncestors(): array
	{
		$items = $this->_template->getItems();
		$ancestors = [];
		for ($index = $this->_container; $index !== -1 && isset($items[$index]); $index = $items[$index][TTemplate::TPL_PARENT_INDEX]) {
			$ancestors[] = [
				TTemplate::TPL_PREFIX => $items[$index][TTemplate::TPL_PREFIX] ?? TTemplate::TAG_PREFIX_COMPONENT,
				TTemplate::TPL_TYPE => $items[$index][TTemplate::TPL_TYPE],
				TTemplate::TPL_PROPS => $items[$index][TTemplate::TPL_PROPS] ?? [],
			];
		}
		return $ancestors;
	}

	/**
	 * Returns the template item of the enclosing tag.
	 * @return ?array the item, `null` at the root of the template.
	 */
	protected function getContainerItem(): ?array
	{
		if ($this->_container === -1) {
			return null;
		}
		return $this->_template->getItems()[$this->_container] ?? null;
	}
}
