<?php

/**
 * TCheckBoxItem class file
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI\WebControls;

/**
 * TCheckBoxItem class
 *
 * TCheckBoxItem is the check box that {@see TCheckBoxList} renders for each of its items.
 * It renders no client-side script of its own.
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 3.3.0
 */
class TCheckBoxItem extends TCheckBox
{
	/**
	 * Override client implementation to avoid emitting the javascript
	 * @param mixed $writer
	 */
	protected function renderClientControlScript($writer)
	{
	}
}
