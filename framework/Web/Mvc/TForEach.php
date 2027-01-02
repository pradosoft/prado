<?php

/**
 * TForEach class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Exceptions\TInvalidOperationException;
use Prado\Web\UI\TTemplateControl;

/**
 * TForEach class
 *
 * TForEach renders its body once for each item of {@see setItems() Items}. The
 * item is the template variable named by {@see setAs() As}, and the key is the
 * template variable named by {@see setKeyAs() KeyAs} when that is set. The
 * variables the loop sets are restored after the loop.
 *
 * ```html
 * <ul>
 * <x:TForEach Items="<%= $posts %>" As="post" KeyAs="index">
 *   <li class="row-<%= $index % 2 %>"><%: $post->title %></li>
 * </x:TForEach>
 * </ul>
 * ```
 *
 * The body is evaluated for each item, so it holds text, expression tags and other
 * elements. A `<com:>` control is created once and cannot repeat; a repeated
 * control is the work of {@see \Prado\Web\UI\WebControls\TRepeater}.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TForEach extends TElement
{
	/**
	 * @var iterable the items.
	 */
	private iterable $_items = [];

	/**
	 * @var string the template variable that receives the item.
	 */
	private string $_as = 'item';

	/**
	 * @var string the template variable that receives the key, `''` for none.
	 */
	private string $_keyAs = '';

	/**
	 * @return bool `false`: the body repeats, and a control cannot.
	 */
	public function getAllowControls(): bool
	{
		return false;
	}

	/**
	 * @return iterable the items, an empty array by default.
	 */
	public function getItems(): iterable
	{
		return $this->_items;
	}

	/**
	 * @param ?iterable $value the items; `null` is an empty list.
	 */
	public function setItems(?iterable $value): void
	{
		$this->_items = $value ?? [];
	}

	/**
	 * @return string the template variable that receives the item, `item` by default.
	 */
	public function getAs(): string
	{
		return $this->_as;
	}

	/**
	 * @param string $value the template variable that receives the item.
	 */
	public function setAs(string $value): void
	{
		$this->_as = $value;
	}

	/**
	 * @return string the template variable that receives the key, `''` for none.
	 */
	public function getKeyAs(): string
	{
		return $this->_keyAs;
	}

	/**
	 * @param string $value the template variable that receives the key, `''` for none.
	 */
	public function setKeyAs(string $value): void
	{
		$this->_keyAs = $value;
	}

	/**
	 * Writes the body for each item, then restores the template variables.
	 * @param \Prado\IO\ITextWriter $writer the writer.
	 * @throws TInvalidOperationException when the template control has no template variables.
	 */
	protected function renderElement($writer): void
	{
		$control = $this->getTemplateControl();
		if (!($control instanceof TTemplateControl)) {
			throw new TInvalidOperationException('mvcelement_templatecontrol_required', static::class);
		}
		$saved = $control->getTemplateVariables();
		$as = $this->getAs();
		$keyAs = $this->getKeyAs();
		try {
			foreach ($this->getItems() as $key => $item) {
				$control->setTemplateVariable($as, $item);
				if ($keyAs !== '') {
					$control->setTemplateVariable($keyAs, $key);
				}
				$this->renderBody($writer);
			}
		} finally {
			$control->setTemplateVariables($saved);
		}
	}
}
