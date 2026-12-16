<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\TControl;
use Prado\Web\UI\WebControls\TView;

class TViewTest extends TestCase
{
	public function testVisibleWithoutParentsIsTheOwnActiveState()
	{
		$parent = new TControl();
		$view = new TView();
		$parent->getControls()->add($view);
		$view->setActive(true);
		$parent->setVisible(false);

		$this->assertTrue($view->getVisible(false));
		$this->assertFalse($view->getVisible());
	}

	public function testAnInactiveViewIsNotVisible()
	{
		$parent = new TControl();
		$view = new TView();
		$parent->getControls()->add($view);
		$this->assertFalse($view->getVisible(false));
		$this->assertFalse($view->getVisible());
		$view->setActive(true);
		$this->assertTrue($view->getVisible(false));
		$this->assertTrue($view->getVisible());
	}
}
