<?php

/**
 * TElementHost class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Web\UI\TControl;

/**
 * TElementHost class
 *
 * TElementHost is the control that stands in the control tree for a {@see TElement}
 * whose body contains `<com:>` controls. The body becomes the child controls of the
 * host, so the controls run the page lifecycle, and the element renders around them
 * through {@see TElement::renderBody()}.
 *
 * {@see TMvcTemplateBehavior} creates the host for a tag that
 * {@see \Prado\Web\UI\TTemplate::TPL_HAS_COMPONENTS} marks. The host is not a naming
 * container and renders no markup of its own.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TElementHost extends TControl
{
	/**
	 * @var TElement the element the host stands for.
	 */
	private TElement $_element;

	/**
	 * Constructor.
	 * @param TElement $element the element the host stands for.
	 */
	public function __construct(TElement $element)
	{
		$this->_element = $element;
		parent::__construct();
		$element->setHost($this);
	}

	/**
	 * @return TElement the element the host stands for.
	 */
	public function getElement(): TElement
	{
		return $this->_element;
	}

	/**
	 * Renders the element, which renders the child controls as its body.
	 * @param \Prado\Web\UI\THtmlWriter $writer the writer.
	 */
	public function render($writer)
	{
		$this->getElement()->render($writer);
	}
}
