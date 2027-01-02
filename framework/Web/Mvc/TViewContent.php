<?php

/**
 * TViewContent class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

/**
 * TViewContent class
 *
 * TViewContent marks the place of the content view in a layout:
 *
 * ```html
 * <html>
 * <body>
 *   <header><%: $title %></header>
 *   <x:TViewContent />
 * </body>
 * </html>
 * ```
 *
 * The tag stands for {@see TMvcView::getContent()} of the layout view. A content
 * {@see TMvcView} becomes a child of the parent of the tag, so a content view with
 * controls joins the control tree at that place, inside a `<com:TForm>` of the
 * layout for example. A string content is written as it is. Without a content, or
 * in a template whose control is not a TMvcView, the tag stands for nothing.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TViewContent extends TElement
{
	/**
	 * @return object|string the content of the layout view, `''` for none.
	 */
	public function getTemplateObject(): object|string
	{
		$control = $this->getTemplateControl();
		return ($control instanceof TMvcView) ? ($control->getContent() ?? '') : '';
	}

	/**
	 * Writes nothing: the content stands in place of the tag.
	 * @param \Prado\IO\ITextWriter $writer the writer.
	 */
	protected function renderElement($writer): void
	{
	}
}
