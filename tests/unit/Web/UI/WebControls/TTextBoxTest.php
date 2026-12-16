<?php

namespace Prado\Test\Unit\Web\UI\WebControls;

use PHPUnit\Framework\TestCase;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\WebControls\TTextBox;

class TTextBoxTest extends TestCase
{
	private mixed $_savedParser;

	protected function setUp(): void
	{
		parent::setUp();
		$this->_savedParser = PradoUnit::getStaticProp(TTextBox::class, '_safeTextParser');
		// A parser without a definition cache keeps the test from writing to the runtime path.
		PradoUnit::setStaticProp(TTextBox::class, '_safeTextParser', new \HTMLPurifier($this->uncachedConfig()));
	}

	protected function tearDown(): void
	{
		PradoUnit::setStaticProp(TTextBox::class, '_safeTextParser', $this->_savedParser);
		parent::tearDown();
	}

	private function uncachedConfig(): \HTMLPurifier_Config
	{
		$config = \HTMLPurifier_Config::createDefault();
		$config->set('Cache.DefinitionImpl', null);
		return $config;
	}

	public function testSafeTextUsesEachTextBoxConfig()
	{
		$default = new TTextBox();
		$default->setText('<b>bold</b><i>it</i>');
		$this->assertSame('<b>bold</b><i>it</i>', $default->getSafeText());

		$strict = new TTextBox();
		$config = $this->uncachedConfig();
		$config->set('HTML.Allowed', 'b');
		$strict->setConfig($config);
		$strict->setText('<b>bold</b><i>it</i>');
		$this->assertSame('<b>bold</b>it', $strict->getSafeText());

		$other = new TTextBox();
		$other->setText('<b>bold</b><i>it</i>');
		$this->assertSame('<b>bold</b><i>it</i>', $other->getSafeText());
	}

	public function testSetConfigResetsTheSafeText()
	{
		$textbox = new TTextBox();
		$textbox->setText('<b>bold</b><i>it</i>');
		$this->assertSame('<b>bold</b><i>it</i>', $textbox->getSafeText());
		$config = $this->uncachedConfig();
		$config->set('HTML.Allowed', 'i');
		$textbox->setConfig($config);
		$this->assertSame('bold<i>it</i>', $textbox->getSafeText());
		$config = $this->uncachedConfig();
		$config->set('HTML.Allowed', 'b');
		$textbox->setConfig($config);
		$this->assertSame('<b>bold</b>it', $textbox->getSafeText());
	}

	public function testLoadPostDataReadsAScalarValue()
	{
		$textbox = new TTextBox();
		$textbox->setAutoTrim(true);
		$this->assertTrue($textbox->loadPostData('tb', ['tb' => ' hello ']));
		$this->assertSame('hello', $textbox->getText());
		$this->assertFalse($textbox->loadPostData('tb', ['tb' => 'hello']));
	}

	public function testLoadPostDataIgnoresAnArrayValue()
	{
		$textbox = new TTextBox();
		$textbox->setAutoTrim(true);
		$textbox->setText('kept');
		$this->assertFalse($textbox->loadPostData('tb', ['tb' => ['x']]));
		$this->assertFalse($textbox->loadPostData('tb', []));
		$this->assertSame('kept', $textbox->getText());
	}
}
