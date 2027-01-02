<?php

namespace Prado\Test\Unit\Web\UI;

use Prado\IO\TTextWriter;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\TCompositeLiteral;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TTemplate;
use Prado\Web\UI\TTemplateControl;

/**
 * Tests for the `<%: %>` template tag.
 */
class TTemplateEncodedExpressionTest extends \PHPUnit\Framework\TestCase
{
	private function newTemplate(string $template): TTemplate
	{
		return new TTemplate($template, sys_get_temp_dir());
	}

	private function render(string $template): string
	{
		$control = new TTemplateControl();
		$this->newTemplate($template)->instantiateIn($control);
		PradoUnit::invoke($control, 'preRenderRecursive');
		$control->renderControl(new THtmlWriter($writer = new TTextWriter()));
		return $writer->flush();
	}

	public static function bodyProvider(): array
	{
		return [
			'all five characters' => ['<%: \'<a b="1" c=\\\'2\\\'>&\' %>', '&lt;a b=&quot;1&quot; c=&#039;2&#039;&gt;&amp;'],
			'null' => ['[<%: null %>]', '[]'],
			'integer' => ['<%: 40 + 2 %>', '42'],
			'float' => ['<%: 1.5 %>', '1.5'],
			'false' => ['[<%: false %>]', '[]'],
			'no space' => ['<%:\'<\'%>', '&lt;'],
			'several tags on a line' => ['<%: \'<\' %>|<%: \'>\' %>|<%= \'<\' %>', '&lt;|&gt;|<'],
			'multiple lines' => ["<%: '<'\n\t. '>'\n%>", '&lt;&gt;'],
			'ternary' => ['<%: true ? \'&\' : \'b\' %>', '&amp;'],
			'static call' => ['<%: \\Prado\\Web\\UI\\TTemplate::TAG_PREFIX_COMPONENT %>', 'com'],
			'raw tag' => ['<%= \'<b>&"\' %>', '<b>&"'],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('bodyProvider')]
	public function testBodyOutput(string $template, string $expected): void
	{
		$this->assertSame($expected, $this->render($template));
	}

	public function testBodyItemIsAnExpression(): void
	{
		$items = $this->newTemplate('<%: $this->ID %>')->getItems();
		$literal = reset($items)[TTemplate::TPL_TYPE];
		$this->assertInstanceOf(TCompositeLiteral::class, $literal);
		$this->assertSame(
			[TCompositeLiteral::TYPE_EXPRESSION => ['\Prado\Web\THttpUtility::htmlEscape($this->ID)']],
			[TCompositeLiteral::TYPE_EXPRESSION => array_values(PradoUnit::getProp($literal, '_expressions'))]
		);
	}

	public static function attributeProvider(): array
	{
		return [
			'alone' => ['<com:TLabel Text="<%: \'<b>\' %>" />', '&lt;b&gt;'],
			'unquoted' => ['<com:TLabel Text=<%: \'<b>\' %> />', '&lt;b&gt;'],
			'mixed with text' => ['<com:TLabel Text="a <%: \'<b>\' %> z" />', 'a &lt;b&gt; z'],
			'mixed with a raw tag' => ['<com:TLabel Text="<%: \'<\' %><%= \'<i>\' %>" />', '&lt;<i>'],
			'null' => ['<com:TLabel Text="a<%: null %>z" />', 'az'],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('attributeProvider')]
	public function testAttributeValueIsEscaped(string $template, string $expected): void
	{
		$items = $this->newTemplate($template)->getItems();
		$property = reset($items)[TTemplate::TPL_PROPS]['text'];
		$this->assertSame(TTemplate::CONFIG_EXPRESSION, $property[TTemplate::PROP_TYPE]);
		$this->assertStringContainsString('THttpUtility::htmlEscape(', $property[TTemplate::PROP_VALUE]);
		$this->assertSame('<span>' . $expected . '</span>', $this->render($template));
	}

	public function testAttributeWithDataBindingTagStaysDataBinding(): void
	{
		$items = $this->newTemplate('<com:TLabel Text="<%: 1 %><%# 2 %>" />')->getItems();
		$this->assertSame(TTemplate::CONFIG_DATABIND, reset($items)[TTemplate::TPL_PROPS]['text'][TTemplate::PROP_TYPE]);
	}
}
