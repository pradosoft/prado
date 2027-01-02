<?php

namespace Prado\Test\Unit\Web\UI;

use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\IO\TTextWriter;
use Prado\TComponent;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TTemplate;
use Prado\Web\UI\TTemplateControl;

/**
 * Tests for the template variables of {@see TTemplateControl}.
 */
class TTemplateControlVariablesTest extends \PHPUnit\Framework\TestCase
{
	private function render(TTemplateControl $control, string $template): string
	{
		(new TTemplate($template, sys_get_temp_dir()))->instantiateIn($control);
		PradoUnit::invoke($control, 'preRenderRecursive');
		$control->renderControl(new THtmlWriter($writer = new TTextWriter()));
		return $writer->flush();
	}

	public function testVariablesAreEmptyByDefault(): void
	{
		$control = new TTemplateControl();
		$this->assertSame([], $control->getTemplateVariables());
		$this->assertSame([], PradoUnit::invoke($control, 'getEvaluationVariables'));
	}

	public function testSetGetAndClear(): void
	{
		$control = new TTemplateControl();
		$control->setTemplateVariable('a', 1);
		$control->setTemplateVariable('_b2', null);
		$control->setTemplateVariable('a', 3);
		$this->assertSame(['a' => 3, '_b2' => null], $control->getTemplateVariables());
		$control->clearTemplateVariable('a');
		$control->clearTemplateVariable('missing');
		$this->assertSame(['_b2' => null], $control->getTemplateVariables());
	}

	public function testSetTemplateVariablesReplaces(): void
	{
		$control = new TTemplateControl();
		$control->setTemplateVariable('old', 1);
		$control->setTemplateVariables(['x' => 2, "\u{e9}t\u{e9}" => 3]);
		$this->assertSame(['x' => 2, "\u{e9}t\u{e9}" => 3], $control->getTemplateVariables());
		$control->setTemplateVariables([]);
		$this->assertSame([], $control->getTemplateVariables());
	}

	public static function invalidNameProvider(): array
	{
		return [
			'this' => ['this'],
			'leading digit' => ['1a'],
			'dash' => ['a-b'],
			'empty' => [''],
			'space' => ['a b'],
			'dollar' => ['$a'],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('invalidNameProvider')]
	public function testInvalidNameThrows(string $name): void
	{
		$control = new TTemplateControl();
		try {
			$control->setTemplateVariable($name, 1);
			$this->fail('TInvalidDataValueException expected');
		} catch (TInvalidDataValueException $e) {
			$this->assertSame('templatecontrol_variable_invalid', $e->getErrorCode());
		}
		$this->assertSame([], $control->getTemplateVariables());
	}

	public function testListKeysAreInvalidNames(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		(new TTemplateControl())->setTemplateVariables(['value']);
	}

	/**
	 * A name with a trailing newline is not a variable name.
	 */
	public function testNameWithTrailingNewlineThrows(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		(new TTemplateControl())->setTemplateVariable("a\n", 1);
	}

	public function testVariablesAreLocalsOfExpressionsAndStatements(): void
	{
		$control = new TTemplateControl();
		$control->setID('Me');
		$control->setTemplateVariables(['a' => 2, 'b' => 'two']);
		$this->assertSame('4two', $control->evaluateExpression('($a * 2) . $b'));
		$this->assertSame('2|Me', $control->evaluateStatements('echo $a, "|", $this->ID;'));
		$this->assertSame($control, $control->evaluateExpression('$this'));
		$this->assertSame(['a', 'b'], $control->evaluateExpression('array_keys(get_defined_vars())'));
	}

	public function testVariableNamesDoNotClashWithTheEvaluator(): void
	{
		$control = new TTemplateControl();
		$control->setTemplateVariables(['expression' => 'E', 'statements' => 'S', 'variables' => 'V', 'content' => 'C', 'e' => 'X']);
		$this->assertSame('ESVCX', $control->evaluateExpression('$expression . $statements . $variables . $content . $e'));
		$this->assertSame('ESVCX', $control->evaluateStatements('echo $expression, $statements, $variables, $content, $e;'));
	}

	public function testVariablesAreNotWrittenBack(): void
	{
		$control = new TTemplateControl();
		$control->setTemplateVariable('a', 1);
		$control->evaluateStatements('$a = 9;');
		$this->assertSame(['a' => 1], $control->getTemplateVariables());
	}

	public function testFailingExpressionStillThrows(): void
	{
		$control = new TTemplateControl();
		$control->setTemplateVariable('a', 1);
		try {
			$control->evaluateExpression('$a->missing()');
			$this->fail('TInvalidOperationException expected');
		} catch (TInvalidOperationException $e) {
			$this->assertSame('component_expression_invalid', $e->getErrorCode());
		}
		$level = ob_get_level();
		try {
			$control->evaluateStatements('echo $a; throw new \Exception("no");');
			$this->fail('TInvalidOperationException expected');
		} catch (TInvalidOperationException $e) {
			$this->assertSame('component_statements_invalid', $e->getErrorCode());
		}
		$this->assertSame($level, ob_get_level());
	}

	public function testStatementsReturningFalseStillThrow(): void
	{
		$control = new TTemplateControl();
		$control->setTemplateVariable('a', false);
		$this->expectException(TInvalidOperationException::class);
		$control->evaluateStatements('return $a;');
	}

	public function testRenderedTemplateBodySeesTheVariables(): void
	{
		$control = new TTemplateControl();
		$control->setTemplateVariable('name', '<n>');
		$this->assertSame(
			'<n>|&lt;n&gt;|(<n>)',
			$this->render($control, '<%= $name %>|<%: $name %>|<%% echo "(", $name, ")"; %>')
		);
	}

	public function testDataBindingInTheBodySeesTheVariables(): void
	{
		$control = new TTemplateControl();
		$control->setTemplateVariable('name', 'bound');
		(new TTemplate('<%# $name %>', sys_get_temp_dir()))->instantiateIn($control);
		$control->dataBind();
		$control->renderControl(new THtmlWriter($writer = new TTextWriter()));
		$this->assertSame('bound', $writer->flush());
	}

	/**
	 * TControl::evaluateBoundProperties() evaluates an attribute expression of a child
	 * control on its template control, so the expression sees the variables.
	 */
	public function testAttributeExpressionOfAChildControlSeesTheVariables(): void
	{
		$control = new TTemplateControl();
		$control->setTemplateVariable('name', 'n');
		$this->assertSame('<span>n</span><span>a-n</span>', $this->render($control, '<com:TLabel Text="<%= $name %>" /><com:TLabel Text="a-<%: $name %>" />'));
	}

	public function testPlainComponentHasNoVariables(): void
	{
		$component = new TComponent();
		$this->assertSame([], PradoUnit::invoke($component, 'getEvaluationVariables'));
		$this->assertSame(3, $component->evaluateExpression('1 + 2'));
		$this->assertSame('x', $component->evaluateStatements('echo "x";'));
	}
}
