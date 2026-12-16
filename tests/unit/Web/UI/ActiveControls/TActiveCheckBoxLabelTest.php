<?php

namespace Prado\Test\Unit\Web\UI\ActiveControls;

use PHPUnit\Framework\TestCase;
use Prado\Web\UI\ActiveControls\TActiveCheckBox;
use Prado\Web\UI\ActiveControls\TActiveRadioButton;

/**
 * Regression tests of the label ID of TActiveCheckBox and TActiveRadioButton.
 */
class TActiveCheckBoxLabelTest extends TestCase
{
	public static function controlProvider(): array
	{
		return [
			'check box' => [TActiveCheckBox::class],
			'radio button' => [TActiveRadioButton::class],
		];
	}

	/**
	 * @dataProvider controlProvider
	 */
	public function testLabelAttributesCarryTheDefaultLabelId(string $class)
	{
		$control = new $class();
		$control->setID('Box');

		$this->assertSame($control->getClientID() . '_label', $control->getLabelAttributes()->itemAt('id'));
		// asked again after the attributes exist
		$this->assertSame($control->getClientID() . '_label', $control->getLabelAttributes()->itemAt('id'));
	}

	/**
	 * @dataProvider controlProvider
	 */
	public function testLabelAttributesKeepAnIdTheyAlreadyHave(string $class)
	{
		$control = new $class();
		$control->setID('Box');
		$control->getLabelAttributes()->add('id', 'MyLabel');

		$this->assertSame('MyLabel', $control->getLabelAttributes()->itemAt('id'));
	}
}
