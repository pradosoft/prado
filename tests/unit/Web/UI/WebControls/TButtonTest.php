<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\Harness\Traits\TWebControlRenderTrait;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TButton;
use Prado\Web\UI\WebControls\TButtonTag;
use Prado\Web\UI\WebControls\TLiteral;

class TButtonTest extends TestCase
{
	use TWebControlRenderTrait;

	private function createButton(): TButton
	{
		$page = new TPage();
		PradoUnit::setProp($page, '_inFormRender', true);
		$button = new TButton();
		$button->setID('save');
		$page->getControls()->add($button);
		return $button;
	}

	public function testButtonTagRendersItsChildrenThenTheText()
	{
		$button = $this->createButton();
		$button->setButtonTag(TButtonTag::Button);
		$button->setText('Save');
		$icon = new TLiteral();
		$icon->setText('<i></i>');
		$button->getControls()->add($icon);
		$first = $this->render($button);
		$this->assertStringContainsString('><i></i>Save</button>', $first);
		$this->assertSame($first, $this->render($button));
		$this->assertCount(1, $button->getControls());
	}
}
