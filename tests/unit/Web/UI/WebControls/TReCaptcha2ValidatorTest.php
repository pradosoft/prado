<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Exceptions\TConfigurationException;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TReCaptcha2;
use Prado\Web\UI\WebControls\TReCaptcha2Validator;
use Prado\Web\UI\WebControls\TTextBox;

class TReCaptcha2ValidatorTest extends TestCase
{
	private function create(string $target): TReCaptcha2Validator
	{
		$page = new TPage();
		$captcha = new TReCaptcha2();
		$captcha->setID('Captcha');
		$page->getControls()->add($captcha);
		$text = new TTextBox();
		$text->setID('Text');
		$page->getControls()->add($text);
		$validator = new TReCaptcha2Validator();
		$validator->setID('Val');
		$validator->setControlToValidate($target);
		$page->getControls()->add($validator);
		return $validator;
	}

	public function testTheTargetIsATReCaptcha2()
	{
		$validator = $this->create('Captcha');
		$this->assertInstanceOf(TReCaptcha2::class, PradoUnit::invoke($validator, 'getCaptchaControl'));
	}

	public function testTheTargetMustBeATReCaptcha2()
	{
		$validator = $this->create('Text');
		try {
			PradoUnit::invoke($validator, 'getCaptchaControl');
			$this->fail('Expected TConfigurationException');
		} catch (TConfigurationException $e) {
			$this->assertSame('recaptcha2validator_control_invalid', $e->getErrorCode());
			$this->assertStringContainsString('Text', $e->getMessage());
		}
	}

	public function testAnEmptyTargetThrowsTConfigurationException()
	{
		$validator = $this->create('');
		$this->expectException(TConfigurationException::class);
		PradoUnit::invoke($validator, 'getCaptchaControl');
	}
}
