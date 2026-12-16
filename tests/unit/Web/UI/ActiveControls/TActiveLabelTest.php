<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Test\Unit\Harness\Web\UI\TTestRenderCallbackPage;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\ActiveControls\TActiveLabel;
use Prado\Web\UI\TControl;
use Prado\Web\UI\WebControls\TTextBox;

/**
 * Regression tests of TActiveLabel ForControl in a callback.
 */
class TActiveLabelTest extends TestCase
{
	protected function createLabel(TTestRenderCallbackPage $page, string $forControl = ''): TActiveLabel
	{
		$input = new TTextBox();
		$input->setID('Input');
		$page->getControls()->add($input);
		$other = new TTextBox();
		$other->setID('Other');
		$page->getControls()->add($other);
		$label = new TActiveLabel();
		$label->setID('Label');
		if ($forControl !== '') {
			$label->setForControl($forControl);
		}
		$page->getControls()->add($label);
		PradoUnit::invoke($label, 'setControlStage', TControl::CS_LOADED);
		return $label;
	}

	public function testClearingForControlReplacesTheLabelBySpan()
	{
		$page = new TTestRenderCallbackPage();
		$label = $this->createLabel($page, 'Input');

		$label->setForControl('');

		$this->assertSame('', $label->getForControl());
		$functions = $page->getClientFunctions();
		$this->assertCount(1, $functions);
		$this->assertStringContainsString('Prado.Element.replace', json_encode($functions[0]));
	}

	public function testSetForControlChangingTheTagReplacesTheLabel()
	{
		$page = new TTestRenderCallbackPage();
		$label = $this->createLabel($page);

		$label->setForControl('Input');

		$functions = $page->getClientFunctions();
		$this->assertCount(1, $functions);
		$this->assertStringContainsString('Prado.Element.replace', json_encode($functions[0]));
	}

	public function testSetForControlToAnotherControlSetsTheForAttribute()
	{
		$page = new TTestRenderCallbackPage();
		$label = $this->createLabel($page, 'Input');

		$label->setForControl('Other');

		$functions = $page->getClientFunctions();
		$this->assertCount(1, $functions);
		$json = json_encode($functions[0]);
		$this->assertStringContainsString('Prado.Element.setAttribute', $json);
		$this->assertStringContainsString('"for"', $json);
	}

	public function testSetForControlToAMissingControlThrows()
	{
		$page = new TTestRenderCallbackPage();
		$label = $this->createLabel($page, 'Input');

		$this->expectException(TInvalidDataValueException::class);
		$label->setForControl('Missing');
	}
}
