<?php

/**
 * TIf class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\TPropertyValue;

/**
 * TIf class
 *
 * TIf renders its body when {@see setTest() Test} is true.
 *
 * ```html
 * <x:TIf Test="<%= $user->isAdmin %>"><a href="<%: $adminUrl %>">Administration</a></x:TIf>
 * ```
 *
 * A body with `<com:>` controls keeps its controls in the control tree whatever
 * the value of `Test`; the value decides whether they render.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TIf extends TElement
{
	/**
	 * @var bool whether the body renders.
	 */
	private bool $_test = false;

	/**
	 * @return bool whether the body renders, `false` by default.
	 */
	public function getTest(): bool
	{
		return $this->_test;
	}

	/**
	 * @param mixed $value whether the body renders. A string is read as a boolean word, any other value by PHP truth.
	 */
	public function setTest(mixed $value): void
	{
		$this->_test = is_string($value) ? TPropertyValue::ensureBoolean($value) : (bool) $value;
	}

	/**
	 * Writes the body when `Test` is true.
	 * @param \Prado\IO\ITextWriter $writer the writer.
	 */
	protected function renderElement($writer): void
	{
		if ($this->getTest()) {
			$this->renderBody($writer);
		}
	}
}
