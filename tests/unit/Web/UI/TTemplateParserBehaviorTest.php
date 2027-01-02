<?php

namespace Prado\Test\Unit\Web\UI;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TTemplateException;
use Prado\IO\TTextWriter;
use Prado\TComponent;
use Prado\Test\Unit\Harness\Traits\TTempDirectoryTrait;
use Prado\Test\Unit\PradoUnit;
use Prado\Util\TBehavior;
use Prado\Util\TCallChain;
use Prado\Web\UI\IRenderable;
use Prado\Web\UI\TCompositeLiteral;
use Prado\Web\UI\TControl;
use Prado\Web\UI\THtmlWriter;
use Prado\Web\UI\TTemplate;
use Prado\Web\UI\TTemplateControl;
use Prado\Web\UI\TTemplateParseContext;
use Prado\Web\UI\WebControls\TLabel;
use Prado\Web\UI\WebControls\TPanel;
use Prado\Web\UI\WebControls\TRepeater;

/**
 * Parser behavior whose results each test sets in static properties.
 */
class TTemplateParserBehaviorTestBehavior extends TBehavior
{
	public static array $prefixes = [];
	public static mixed $types = '';
	public static ?\Closure $validate = null;
	public static ?\Closure $instantiate = null;
	public static ?\Closure $expression = null;
	public static ?\Closure $attribute = null;
	public static array $calls = [];

	public static function reset(): void
	{
		self::$prefixes = [];
		self::$types = '';
		self::$validate = self::$instantiate = self::$expression = self::$attribute = null;
		self::$calls = [];
	}

	public static function snapshot(TTemplateParseContext $context): array
	{
		return [
			'Template' => $context->getTemplate(),
			'TemplateFile' => $context->getTemplateFile(),
			'ContextPath' => $context->getContextPath(),
			'IsSourceTemplate' => $context->getIsSourceTemplate(),
			'Directive' => $context->getDirective(),
			'Line' => $context->getLine(),
			'Offset' => $context->getOffset(),
			'IsAttribute' => $context->getIsAttribute(),
			'AttributeName' => $context->getAttributeName(),
			'TagPrefix' => $context->getTagPrefix(),
			'TagType' => $context->getTagType(),
			'ContainerPrefix' => $context->getContainerPrefix(),
			'ContainerType' => $context->getContainerType(),
			'ContainerAttributes' => $context->getContainerAttributes(),
			'Ancestors' => $context->getAncestors(),
		];
	}

	public function dyTagPrefixes($prefixes, $context, TCallChain $chain)
	{
		return $chain->dyTagPrefixes(array_merge($prefixes, self::$prefixes), $context);
	}

	public function dyValidateTag($type, $prefix, $tag, $attributes, $context, TCallChain $chain)
	{
		self::$calls[] = ['validate', $prefix, $tag, array_keys($attributes), self::snapshot($context)];
		$type = self::$validate ? (self::$validate)($prefix, $tag, $attributes) : $tag;
		return $chain->dyValidateTag($type, $prefix, $tag, $attributes, $context);
	}

	public function dyInstantiateTag($object, $item, $key, $tplControl, $parent, TCallChain $chain)
	{
		self::$calls[] = ['instantiate', $item, $key, $tplControl, $parent];
		$object = self::$instantiate ? (self::$instantiate)($item) : new TTemplateParserBehaviorTestNode($item);
		return $chain->dyInstantiateTag($object, $item, $key, $tplControl, $parent);
	}

	public function dyExpressionTypes($types, $context, TCallChain $chain)
	{
		return $chain->dyExpressionTypes($types . self::$types, $context);
	}

	public function dyParseExpression($info, $type, $literal, $context, TCallChain $chain)
	{
		self::$calls[] = ['expression', $type, $literal, $info, self::snapshot($context)];
		if (self::$expression) {
			$info = (self::$expression)($info, $type, $literal, $context);
		}
		return $chain->dyParseExpression($info, $type, $literal, $context);
	}

	public function dyParseAttribute($propInfo, $name, $value, $context, TCallChain $chain)
	{
		self::$calls[] = ['attribute', $name, $value, $propInfo, self::snapshot($context)];
		if (self::$attribute) {
			$propInfo = (self::$attribute)($propInfo, $name, $value);
		}
		return $chain->dyParseAttribute($propInfo, $name, $value, $context);
	}
}

/**
 * Object of a prefixed tag that collects its content.
 */
class TTemplateParserBehaviorTestNode implements IRenderable
{
	public array $children = [];

	public function __construct(public array $item = [])
	{
	}

	public function addParsedObject($object)
	{
		$this->children[] = $object;
	}

	public function render($writer)
	{
		$writer->write('[' . $this->item[TTemplate::TPL_TYPE] . ']');
	}
}

/**
 * Object of a prefixed tag that takes no content.
 */
class TTemplateParserBehaviorTestLeaf implements IRenderable
{
	public function render($writer)
	{
		$writer->write('[leaf]');
	}
}

class TTemplateParserBehaviorTest extends \PHPUnit\Framework\TestCase
{
	use TTempDirectoryTrait;

	private const NAME = 'TTemplateParserBehaviorTest';

	private bool $_attached = false;

	protected function setUp(): void
	{
		TTemplateParserBehaviorTestBehavior::reset();
	}

	protected function tearDown(): void
	{
		if ($this->_attached) {
			TComponent::detachClassBehavior(self::NAME, TTemplate::class);
			$this->_attached = false;
		}
		TTemplateParserBehaviorTestBehavior::reset();
		$this->removeTempDirectories();
	}

	private function attach(array $prefixes = [], string $types = ''): void
	{
		TTemplateParserBehaviorTestBehavior::$prefixes = $prefixes;
		TTemplateParserBehaviorTestBehavior::$types = $types;
		TComponent::attachClassBehavior(self::NAME, TTemplateParserBehaviorTestBehavior::class, TTemplate::class);
		$this->_attached = true;
	}

	private function newTemplate(string $template, ?string $tplFile = null, int $startingLine = 0): TTemplate
	{
		return new TTemplate($template, sys_get_temp_dir(), $tplFile, $startingLine);
	}

	private function calls(string $kind): array
	{
		return array_values(array_filter(TTemplateParserBehaviorTestBehavior::$calls, fn ($c) => $c[0] === $kind));
	}

	private function prefixedItems(TTemplate $template): array
	{
		return array_values(array_filter($template->getItems(), fn ($i) => isset($i[TTemplate::TPL_PREFIX])));
	}

	private function instantiate(string $template): TTemplateControl
	{
		$control = new TTemplateControl();
		$this->newTemplate($template)->instantiateIn($control);
		return $control;
	}

	private function controlsOf(TControl $control): array
	{
		return iterator_to_array($control->getControls(), false);
	}

	/**
	 * Returns the strings, node markers and composite markers of a list of children.
	 */
	private function describe(array $children): array
	{
		return array_map(fn ($c) => match (true) {
			is_string($c) => $c,
			$c instanceof TTemplateParserBehaviorTestNode => 'node:' . $c->item[TTemplate::TPL_TYPE],
			$c instanceof TCompositeLiteral => 'literal',
			default => $c::class,
		}, $children);
	}

	private function assertParseError(string $template, string $needle): TTemplateException
	{
		try {
			$this->newTemplate($template);
		} catch (TTemplateException $e) {
			$this->assertSame('template_format_invalid', $e->getErrorCode());
			$this->assertStringContainsString($needle, $e->getMessage());
			return $e;
		}
		$this->fail('TTemplateException expected for ' . $template);
	}

	// -----------------------------------------------------------------------
	// Without behaviors
	// -----------------------------------------------------------------------

	public function testWithoutBehaviorsTheRegexIsTheConstant(): void
	{
		$template = $this->newTemplate('text');
		$this->assertSame(TTemplate::REGEX_RULES, PradoUnit::invoke($template, 'getParseRegex'));
	}

	public function testWithoutBehaviorsAPrefixedTagIsText(): void
	{
		$text = '<x:Foo/><x:Bar a="1">body</x:Bar><%& 1 %>';
		$template = $this->newTemplate($text);
		$items = $template->getItems();
		$this->assertCount(1, $items);
		$this->assertSame($text, reset($items)[TTemplate::TPL_TYPE]);
		$this->assertArrayNotHasKey(TTemplate::TPL_PREFIX, reset($items));
	}

	public function testWithoutBehaviorsComItemsHaveNoPrefix(): void
	{
		$template = $this->newTemplate('<com:TPanel><com:TLabel/></com:TPanel>');
		foreach ($template->getItems() as $item) {
			$this->assertArrayNotHasKey(TTemplate::TPL_PREFIX, $item);
			$this->assertArrayNotHasKey(TTemplate::TPL_HAS_COMPONENTS, $item);
		}
	}

	public function testParseContextIsReleasedAfterConstruction(): void
	{
		$this->attach(['x']);
		$template = $this->newTemplate('<x:A/>');
		$this->assertNull(PradoUnit::getProp($template, '_parseContext'));
		$this->assertNotNull($template->asa(self::NAME));
	}

	// -----------------------------------------------------------------------
	// dyTagPrefixes and dyValidateTag
	// -----------------------------------------------------------------------

	public function testAddedPrefixParsesOpenAndSelfClosingTags(): void
	{
		$this->attach(['x']);
		TTemplateParserBehaviorTestBehavior::$validate = fn ($prefix, $tag) => 'Resolved' . $tag;
		$template = $this->newTemplate('<x:Type Attr="v">in</x:Type><x:Self.Closed-no /><x:S b="2"/>');
		// A dash is not part of a type, so the middle tag is text.
		$items = $this->prefixedItems($template);
		$this->assertCount(2, $items);
		$this->assertSame('x', $items[0][TTemplate::TPL_PREFIX]);
		$this->assertSame('ResolvedType', $items[0][TTemplate::TPL_TYPE]);
		$this->assertSame('v', $items[0][TTemplate::TPL_PROPS]['attr'][TTemplate::PROP_VALUE]);
		$this->assertSame('Attr', $items[0][TTemplate::TPL_PROPS]['attr'][TTemplate::PROP_NAME]);
		$this->assertSame('ResolvedS', $items[1][TTemplate::TPL_TYPE]);
		$this->assertSame('2', $items[1][TTemplate::TPL_PROPS]['b'][TTemplate::PROP_VALUE]);
	}

	public function testTwoPrefixesAndDuplicatesAreAccepted(): void
	{
		$this->attach(['x', 'y2', 'x']);
		$items = $this->prefixedItems($this->newTemplate('<x:A><y2:B/></x:A><y2:C></y2:C>'));
		$this->assertSame(['x', 'y2', 'y2'], array_column($items, TTemplate::TPL_PREFIX));
		$this->assertSame(['A', 'B', 'C'], array_column($items, TTemplate::TPL_TYPE));
		$this->assertSame(0, $items[1][TTemplate::TPL_PARENT_INDEX]);
	}

	public function testAPrefixNotAddedStaysText(): void
	{
		$this->attach(['x']);
		$template = $this->newTemplate('<y:A/><xx:B/>');
		$this->assertSame([], $this->prefixedItems($template));
	}

	public static function invalidPrefixProvider(): array
	{
		return [
			'com' => ['com', 'com'],
			'prop' => ['prop', 'prop'],
			'upper case' => ['X', 'X'],
			'leading digit' => ['1a', '1a'],
			'dash' => ['a-b', 'a-b'],
			'empty' => ['', "''"],
			'integer' => [5, 'integer'],
			'null' => [null, 'NULL'],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('invalidPrefixProvider')]
	public function testInvalidPrefixThrows(mixed $prefix, string $shown): void
	{
		$this->attach([$prefix]);
		try {
			$this->newTemplate('text');
			$this->fail('TConfigurationException expected');
		} catch (TConfigurationException $e) {
			$this->assertSame('template_tagprefix_invalid', $e->getErrorCode());
			if ($prefix !== '') {
				$this->assertStringContainsString("'$shown'", $e->getMessage());
			}
		}
	}

	/**
	 * A prefix with a trailing newline is not a prefix.
	 */
	public function testPrefixWithTrailingNewlineThrows(): void
	{
		$this->attach(["x\n"]);
		$this->expectException(TConfigurationException::class);
		$this->newTemplate('text');
	}

	public function testUnacceptedTagThrows(): void
	{
		$this->attach(['x']);
		TTemplateParserBehaviorTestBehavior::$validate = fn () => null;
		$this->assertParseError('<x:Foo/>', "No behavior of the template handles the tag '<x:Foo>'");
	}

	public function testValidationRunsForPropertyTags(): void
	{
		$this->attach(['x']);
		$template = $this->newTemplate('<x:A><prop:Name>val</prop:Name><prop:Main Sub="v" Other="w" /></x:A>');
		$calls = $this->calls('validate');
		$this->assertSame([[], ['Name'], ['main.sub', 'main.other']], array_column($calls, 3));
		$this->assertSame(['A', 'A', 'A'], array_column($calls, 2));
		$props = $this->prefixedItems($template)[0][TTemplate::TPL_PROPS];
		$this->assertSame('val', $props['name'][TTemplate::PROP_VALUE]);
		$this->assertSame('Main.Sub', $props['main.sub'][TTemplate::PROP_NAME]);
		$this->assertSame('w', $props['main.other'][TTemplate::PROP_VALUE]);
	}

	public static function rejectedPropertyProvider(): array
	{
		return [
			'property body' => ['<x:A><prop:Name>val</prop:Name></x:A>'],
			'grouped subproperties' => ['<x:A><prop:Main Sub="v" /></x:A>'],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('rejectedPropertyProvider')]
	public function testPropertyOfAPrefixedTagCanBeRejected(string $text): void
	{
		$this->attach(['x']);
		TTemplateParserBehaviorTestBehavior::$validate = fn ($prefix, $tag, $attributes) => $attributes ? null : $tag;
		$this->assertParseError($text, "'<x:A>'");
	}

	public function testDuplicatedPropertyOfAPrefixedTagThrows(): void
	{
		$this->attach(['x']);
		$this->assertParseError('<x:A Name="1"><prop:Name>val</prop:Name></x:A>', 'name');
	}

	public static function mismatchProvider(): array
	{
		return [
			'other type' => ['<x:A></x:B>', "Closing tag '</x:A>' is expected, found '</x:B>'"],
			'com closes prefixed' => ['<x:A></com:A>', "Closing tag '</x:A>' is expected, found '</com:A>'"],
			'prefixed closes com' => ['<com:TPanel></x:TPanel>', "Closing tag '</com:TPanel>' is expected, found '</x:TPanel>'"],
			'unclosed' => ['<x:A>', "Closing tag '</x:A>' is expected, found 'nothing'"],
			'unexpected' => ['</x:A>', "Unexpected closing tag '</x:A>'"],
			'property closes prefixed' => ['<x:A></prop:B>', "Closing tag '</x:A>' is expected, found '</prop:B>'"],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('mismatchProvider')]
	public function testClosingTagMismatch(string $text, string $message): void
	{
		$this->attach(['x']);
		$this->assertParseError($text, $message);
	}

	public function testHasComponentsMarksPrefixedContainersOfComTags(): void
	{
		$this->attach(['x']);
		$items = $this->prefixedItems($this->newTemplate(
			'<x:Outer><x:Inner><com:TPanel/></x:Inner><x:Plain>text <%= 1 %><x:Leaf/></x:Plain></x:Outer>'
			. '<com:TPanel><x:InCom>t</x:InCom></com:TPanel>'
			. '<x:Deep><com:TPanel><x:Mid><com:TLabel/></x:Mid></com:TPanel></x:Deep>'
			. '<x:Second><com:TLabel/><com:TLabel/></x:Second>'
		));
		$marked = [];
		foreach ($items as $item) {
			$marked[$item[TTemplate::TPL_TYPE]] = $item[TTemplate::TPL_HAS_COMPONENTS] ?? false;
		}
		$this->assertSame([
			'Outer' => true,
			'Inner' => true,
			'Plain' => false,
			'Leaf' => false,
			'InCom' => false,
			'Deep' => true,
			'Mid' => true,
			'Second' => true,
		], $marked);
	}

	// -----------------------------------------------------------------------
	// dyInstantiateTag
	// -----------------------------------------------------------------------

	public function testInstantiatedObjectKeepsDocumentOrder(): void
	{
		$this->attach(['x']);
		$control = $this->instantiate('a<x:One/>b<com:TLabel/>c<x:Two>d</x:Two>e');
		$children = $this->controlsOf($control);
		$this->assertSame(['a', 'node:One', 'b', TLabel::class, 'c', 'node:Two', 'e'], $this->describe($children));
		$this->assertSame(['d'], $children[5]->children);
		$call = $this->calls('instantiate')[0];
		$this->assertSame($control, $call[3]);
		$this->assertSame($control, $call[4]);
		$this->assertSame('x', $call[1][TTemplate::TPL_PREFIX]);
		$this->assertIsInt($call[2]);
	}

	public function testInstantiatedObjectNestedInAComControl(): void
	{
		$this->attach(['x']);
		$control = $this->instantiate('<com:TPanel>a<x:One>b</x:One>c</com:TPanel>');
		$panel = $this->controlsOf($control)[0];
		$this->assertInstanceOf(TPanel::class, $panel);
		$children = $this->controlsOf($panel);
		$this->assertSame(['a', 'node:One', 'c'], $this->describe($children));
		$this->assertSame(['b'], $children[1]->children);
		$this->assertSame($panel, $this->calls('instantiate')[0][4]);
	}

	public function testObjectReceivesItsContent(): void
	{
		$this->attach(['x']);
		$control = $this->instantiate('<x:Root>t<%= 1 %><x:Child>c</x:Child><com:TLabel ID="inner"/></x:Root>');
		$root = $this->controlsOf($control)[0];
		// Adjacent text and expressions are one composite literal.
		$this->assertSame(['literal', 'node:Child', TLabel::class], $this->describe($root->children));
		$this->assertSame(['c'], $root->children[1]->children);
		$this->assertSame($root->children[2], $control->getRegisteredObject('inner'));
		$this->assertSame($control, $root->children[2]->getTemplateControl());
	}

	public function testContentOfAnObjectWithoutAddParsedObjectIsSkipped(): void
	{
		$this->attach(['x']);
		TTemplateParserBehaviorTestBehavior::$instantiate = fn ($item) => new TTemplateParserBehaviorTestLeaf();
		$control = $this->instantiate('a<x:Root>t<x:Child>c</x:Child><com:TLabel ID="skipped"/></x:Root>b');
		$this->assertSame(['a', TTemplateParserBehaviorTestLeaf::class, 'b'], $this->describe($this->controlsOf($control)));
		$this->assertCount(1, $this->calls('instantiate'));
		$this->assertNull($control->findControl('skipped'));
	}

	public function testStringResultAddsTextAndSkipsContent(): void
	{
		$this->attach(['x']);
		TTemplateParserBehaviorTestBehavior::$instantiate = fn ($item) => 'S:' . $item[TTemplate::TPL_TYPE];
		$control = $this->instantiate('a<x:A>skipped</x:A><com:TPanel><x:B/></com:TPanel>');
		$children = $this->controlsOf($control);
		$this->assertSame(['a', 'S:A', TPanel::class], $this->describe($children));
		$this->assertSame(['S:B'], $this->controlsOf($children[2]));
	}

	public function testStringResultNestedInAnObject(): void
	{
		$this->attach(['x']);
		TTemplateParserBehaviorTestBehavior::$instantiate = fn ($item) => $item[TTemplate::TPL_TYPE] === 'B' ? 'bee' : new TTemplateParserBehaviorTestNode($item);
		$root = $this->controlsOf($this->instantiate('<x:A><x:B/></x:A>'))[0];
		$this->assertSame(['bee'], $root->children);
	}

	public static function unhandledProvider(): array
	{
		return [
			'null' => [null],
			'integer' => [5],
			'array' => [[]],
			'bool' => [false],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('unhandledProvider')]
	public function testUnhandledInstantiationThrows(mixed $result): void
	{
		$this->attach(['x']);
		TTemplateParserBehaviorTestBehavior::$instantiate = fn () => $result;
		try {
			$this->instantiate('<x:Foo/>');
			$this->fail('TConfigurationException expected');
		} catch (TConfigurationException $e) {
			$this->assertSame('template_tag_unhandled', $e->getErrorCode());
			$this->assertStringContainsString("'<x:Foo>'", $e->getMessage());
		}
	}

	public function testControlResultIsAChildControlAndReceivesContent(): void
	{
		$this->attach(['x']);
		TTemplateParserBehaviorTestBehavior::$instantiate = fn () => new TPanel();
		$control = $this->instantiate('<x:A>t<x:B/></x:A>');
		$outer = $this->controlsOf($control)[0];
		$this->assertInstanceOf(TPanel::class, $outer);
		$this->assertSame($control, $outer->getParent());
		$children = $this->controlsOf($outer);
		$this->assertSame(['t', TPanel::class], $this->describe($children));
		$this->assertSame($outer, $children[1]->getParent());
	}

	public function testControlWithoutChildControlsSkipsContent(): void
	{
		$this->attach(['x']);
		TTemplateParserBehaviorTestBehavior::$instantiate = fn () => new TTemplateParserBehaviorTestNoChildren();
		$control = $this->instantiate('<x:A>t<x:B/></x:A>');
		$this->assertCount(1, $this->controlsOf($control));
		$this->assertCount(1, $this->calls('instantiate'));
	}

	public function testRenderOfInstantiatedObjects(): void
	{
		$this->attach(['x']);
		$control = $this->instantiate('a<x:One/>b');
		PradoUnit::invoke($control, 'preRenderRecursive');
		$control->renderControl(new THtmlWriter($writer = new TTextWriter()));
		$this->assertSame('a[One]b', $writer->flush());
	}

	// -----------------------------------------------------------------------
	// dyExpressionTypes
	// -----------------------------------------------------------------------

	private function addedType(string $type): \Closure
	{
		return fn ($info, $t, $literal) => $t === $type ? [TCompositeLiteral::TYPE_EXPRESSION, "strtoupper($literal)"] : $info;
	}

	private function render(string $template): string
	{
		$control = $this->instantiate($template);
		PradoUnit::invoke($control, 'preRenderRecursive');
		$control->renderControl(new THtmlWriter($writer = new TTextWriter()));
		return $writer->flush();
	}

	public static function typeProvider(): array
	{
		$types = ['&', '!', '?', '^', '-', ']', '\\', '*', '.', '|', '`', '+'];
		return array_combine($types, array_map(fn ($t) => [$t], $types));
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('typeProvider')]
	public function testAddedExpressionTypeInTheBody(string $type): void
	{
		$this->attach([], $type);
		TTemplateParserBehaviorTestBehavior::$expression = $this->addedType($type);
		$this->assertSame('<b>AB</b>', $this->render("<b><%{$type} 'ab' %></b>"));
	}

	public function testAddedExpressionTypeInAnAttributeMixedWithText(): void
	{
		$this->attach([], '&');
		TTemplateParserBehaviorTestBehavior::$expression = $this->addedType('&');
		$template = $this->newTemplate('<com:TLabel Text="a <%& \'b\' %> c" ToolTip="<%& \'d\' %>" />');
		$props = $template->getItems()[0][TTemplate::TPL_PROPS];
		$this->assertSame(TTemplate::CONFIG_EXPRESSION, $props['text'][TTemplate::PROP_TYPE]);
		$this->assertSame("'a '.(strtoupper('b')).' c'", $props['text'][TTemplate::PROP_VALUE]);
		$this->assertSame("(strtoupper('d'))", $props['tooltip'][TTemplate::PROP_VALUE]);
	}

	public function testAddedExpressionTypeWithoutAResultThrowsInTheBody(): void
	{
		$this->attach([], '&');
		$this->assertParseError('<%& x %>', 'expression-type: &');
	}

	public function testAddedExpressionTypeWithoutAResultThrowsInAnAttribute(): void
	{
		$this->attach([], '&');
		$this->assertParseError('<com:TLabel Text="a <%& x %>" />', 'expression-type: &');
	}

	public static function invalidTypeProvider(): array
	{
		return [
			'at' => ['@'],
			'less than' => ['<'],
			'greater than' => ['>'],
			'letter' => ['a'],
			'digit' => ['1'],
			'space' => [' '],
			'newline' => ["\n"],
			'second character' => ['&x'],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('invalidTypeProvider')]
	public function testInvalidExpressionTypeThrows(string $type): void
	{
		$this->attach([], $type);
		try {
			$this->newTemplate('text');
			$this->fail('TConfigurationException expected');
		} catch (TConfigurationException $e) {
			$this->assertSame('template_expressiontype_invalid', $e->getErrorCode());
		}
	}

	public function testBuiltInTypesAreIgnored(): void
	{
		$this->attach([], TTemplate::EXPRESSION_TYPES . '&&=');
		$template = $this->newTemplate('<%= 1 %>');
		$this->assertSame('&', PradoUnit::getProp($template, '_expressionTypes'));
		$this->assertSame('1', $this->render('<%= 1 %>'));
	}

	// -----------------------------------------------------------------------
	// dyParseExpression
	// -----------------------------------------------------------------------

	public function testParseExpressionChangesBodyAndAttributeSeparately(): void
	{
		$this->attach();
		TTemplateParserBehaviorTestBehavior::$expression = function ($info, $type, $literal, TTemplateParseContext $context) {
			if ($type === '=') {
				$info[1] = ($context->getIsAttribute() ? 'strrev(' : 'htmlspecialchars(') . $info[1] . ')';
			}
			return $info;
		};
		$this->assertSame('&lt;i&gt;', $this->render("<%= '<i>' %>"));
		$template = $this->newTemplate('<com:TLabel Text="x<%= \'ab\' %>" />');
		$this->assertSame("'x'.(strrev( 'ab' ))", $template->getItems()[0][TTemplate::TPL_PROPS]['text'][TTemplate::PROP_VALUE]);
		$calls = $this->calls('expression');
		$this->assertFalse($calls[0][4]['IsAttribute']);
		$this->assertNull($calls[0][4]['AttributeName']);
		$this->assertTrue($calls[1][4]['IsAttribute']);
		$this->assertSame('Text', $calls[1][4]['AttributeName']);
	}

	public function testParseExpressionSeesEveryBodyTag(): void
	{
		$this->attach();
		$this->newTemplate('<%= a %><%: b %><%% c; %><%# d %><%$ e %><%~ f.png %><%/ g %><%[ h ]%>');
		$calls = $this->calls('expression');
		$this->assertSame(
			[['=', 'a'], [':', 'b'], ['%', 'c;'], ['#', 'd'], ['$', 'e'], ['~', 'f.png'], ['/', 'g'], ['[', 'h ]']],
			array_map(fn ($c) => [$c[1], $c[2]], $calls)
		);
		$this->assertSame([TCompositeLiteral::TYPE_EXPRESSION, '\Prado\Web\THttpUtility::htmlEscape(b)'], $calls[1][3]);
		$this->assertSame([TCompositeLiteral::TYPE_STATEMENTS, 'c;'], $calls[2][3]);
		$this->assertSame([TCompositeLiteral::TYPE_DATABINDING, 'd'], $calls[3][3]);
	}

	public function testParseExpressionSeesEveryTagOfAMixedAttribute(): void
	{
		$this->attach();
		$this->newTemplate('<com:TLabel Text="1<%= a %><%! b %><%: c %><%# d %><%$ e %><%~ f %><%/ g %><%[ h ]%>" />');
		$this->assertSame(
			[['=', 'a'], ['!', 'b'], [':', 'c'], ['#', 'd'], ['$', 'e'], ['~', 'f'], ['/', 'g'], ['[', 'h ]']],
			array_map(fn ($c) => [$c[1], $c[2]], $this->calls('expression'))
		);
	}

	/**
	 * A value that is exactly one `<%~ %>`, `<%$ %>`, `<%[ ]%>` or `<%/ %>` tag becomes
	 * a CONFIG_* property without passing dyParseExpression. A lone `<%: %>` or `<%= %>`
	 * tag does pass it. dyParseAttribute sees all of them.
	 */
	public function testSingleTagAttributeValuesReachParseAttributeOnly(): void
	{
		$this->attach();
		$this->newTemplate('<com:TLabel Text="<%~ f %>" ToolTip="<%$ e %>" AccessKey="<%[ h ]%>" CssClass="<%/ g %>" />');
		$this->assertSame([], $this->calls('expression'));
		$this->assertSame(
			[TTemplate::CONFIG_ASSET, TTemplate::CONFIG_PARAMETER, TTemplate::CONFIG_LOCALIZATION, TTemplate::CONFIG_EXPRESSION],
			array_map(fn ($c) => $c[3][TTemplate::PROP_TYPE], $this->calls('attribute'))
		);
		TTemplateParserBehaviorTestBehavior::$calls = [];
		$this->newTemplate('<com:TLabel Text="<%: a %>" ToolTip="<%= b %>" />');
		$this->assertSame([':', '='], array_column($this->calls('expression'), 1));
	}

	public function testParseExpressionReturningNullKeepsTheBuiltInResult(): void
	{
		$this->attach();
		TTemplateParserBehaviorTestBehavior::$expression = fn () => null;
		$this->assertSame('5', $this->render('<%= 5 %>'));
	}

	// -----------------------------------------------------------------------
	// dyParseAttribute
	// -----------------------------------------------------------------------

	public function testParseAttributeReceivesAndChangesTheProperty(): void
	{
		$this->attach();
		TTemplateParserBehaviorTestBehavior::$attribute = function ($info, $name, $value) {
			$info[TTemplate::PROP_VALUE] = $name . '=' . $value;
			if ($name === 'Text') {
				$info[TTemplate::PROP_TYPE] = TTemplate::CONFIG_VALUE;
			}
			return $info;
		};
		$template = $this->newTemplate('<com:TLabel Text="<%= 1 %>" ToolTip="<%~ f %>"><prop:CssClass>c</prop:CssClass></com:TLabel>');
		$props = $template->getItems()[0][TTemplate::TPL_PROPS];
		$this->assertSame([TTemplate::CONFIG_VALUE, 'Text', 'Text=<%= 1 %>'], [$props['text'][TTemplate::PROP_TYPE], $props['text'][TTemplate::PROP_NAME], $props['text'][TTemplate::PROP_VALUE]]);
		$this->assertSame(TTemplate::CONFIG_ASSET, $props['tooltip'][TTemplate::PROP_TYPE]);
		$this->assertSame('ToolTip=<%~ f %>', $props['tooltip'][TTemplate::PROP_VALUE]);
		$this->assertSame('CssClass=c', $props['cssclass'][TTemplate::PROP_VALUE]);
		$this->assertSame([['Text', '<%= 1 %>'], ['ToolTip', '<%~ f %>'], ['CssClass', 'c']], array_map(fn ($c) => [$c[1], $c[2]], $this->calls('attribute')));
	}

	// -----------------------------------------------------------------------
	// TTemplateParseContext values
	// -----------------------------------------------------------------------

	public function testContextDescribesTheTemplate(): void
	{
		$this->attach();
		$template = $this->newTemplate('<%= 1 %>');
		$seen = $this->calls('expression')[0][4];
		$this->assertSame($template, $seen['Template']);
		$this->assertNull($seen['TemplateFile']);
		$this->assertSame(sys_get_temp_dir(), $seen['ContextPath']);
		$this->assertTrue($seen['IsSourceTemplate']);
		$this->assertSame([], $seen['Directive']);

		TTemplateParserBehaviorTestBehavior::$calls = [];
		$file = $this->makeTempDirectory() . DIRECTORY_SEPARATOR . 'a.tpl';
		file_put_contents($file, '<%= 1 %>');
		$this->newTemplate('<%= 1 %>', $file);
		$this->assertSame($file, $this->calls('expression')[0][4]['TemplateFile']);
	}

	public function testContextOfANestedTemplate(): void
	{
		$this->attach();
		$this->newTemplate("<com:TRepeater>\n<prop:ItemTemplate><%= 1 %></prop:ItemTemplate>\n</com:TRepeater><%= 2 %>");
		$calls = $this->calls('expression');
		$this->assertFalse($calls[0][4]['IsSourceTemplate']);
		$this->assertNull($calls[0][4]['ContainerType']);
		$this->assertSame([], $calls[0][4]['Ancestors']);
		$this->assertSame(2, $calls[0][4]['Line']);
		$this->assertTrue($calls[1][4]['IsSourceTemplate']);
		$this->assertSame(3, $calls[1][4]['Line']);
	}

	public function testContextDirective(): void
	{
		$this->attach();
		$this->newTemplate('<%@ A="b" %><%= 1 %>');
		$attribute = $this->calls('attribute')[0][4];
		$this->assertSame([], $attribute['Directive']);
		$this->assertNull($attribute['TagPrefix']);
		$this->assertNull($attribute['TagType']);
		$this->assertSame('A', $attribute['AttributeName']);
		$this->assertSame(['A' => 'b'], $this->calls('expression')[0][4]['Directive']);
	}

	public function testContextLineAndOffset(): void
	{
		$this->attach();
		$this->newTemplate("<%= 1 %>\n<%= 2 %>\n\n<%= 3 %>");
		$seen = array_column($this->calls('expression'), 4);
		$this->assertSame([1, 2, 4], array_column($seen, 'Line'));
		$this->assertSame([0, 9, 19], array_column($seen, 'Offset'));

		TTemplateParserBehaviorTestBehavior::$calls = [];
		$this->newTemplate("<%= 1 %>\n<%= 2 %>", null, 10);
		$this->assertSame([11, 12], array_column(array_column($this->calls('expression'), 4), 'Line'));
	}

	public function testContextInTheBodyAndInTagAttributes(): void
	{
		$this->attach(['x']);
		$this->newTemplate('<com:TLabel Text="1" /><x:B c="2" /><com:TPanel><prop:Font Bold="true" /></com:TPanel><%= 3 %>');
		$attributes = array_column($this->calls('attribute'), 4);
		$this->assertSame(
			[['com', 'TLabel', 'Text'], ['x', 'B', 'c'], ['prop', 'Font', 'Bold']],
			array_map(fn ($s) => [$s['TagPrefix'], $s['TagType'], $s['AttributeName']], $attributes)
		);
		$this->assertSame([true, true, true], array_column($attributes, 'IsAttribute'));
		$body = $this->calls('expression')[0][4];
		$this->assertNull($body['TagPrefix']);
		$this->assertNull($body['TagType']);
		$this->assertNull($body['AttributeName']);
		$this->assertFalse($body['IsAttribute']);
	}

	/**
	 * The `<prop:Name>value</prop:Name>` form names the attribute and no owning tag.
	 */
	public function testContextOfAPropertyBody(): void
	{
		$this->attach();
		$this->newTemplate("<com:TLabel>\n<prop:Text>\nv</prop:Text></com:TLabel>");
		$seen = $this->calls('attribute')[0][4];
		$this->assertSame('Text', $seen['AttributeName']);
		$this->assertNull($seen['TagPrefix']);
		$this->assertNull($seen['TagType']);
		$this->assertSame('com', $seen['ContainerPrefix']);
		$this->assertSame(TLabel::class, $seen['ContainerType']);
		// The position is that of the closing property tag.
		$this->assertSame(3, $seen['Line']);
	}

	/**
	 * dyValidateTag sees the tag it validates and no attribute.
	 */
	public function testContextDuringTagValidation(): void
	{
		$this->attach(['x']);
		$this->newTemplate('<x:A first="1" last="2" /><x:B/>');
		$calls = $this->calls('validate');
		$this->assertSame(['x', 'A'], [$calls[0][4]['TagPrefix'], $calls[0][4]['TagType']]);
		$this->assertNull($calls[0][4]['AttributeName']);
		$this->assertFalse($calls[0][4]['IsAttribute']);
		$this->assertSame(['x', 'B'], [$calls[1][4]['TagPrefix'], $calls[1][4]['TagType']]);
		$this->assertNull($calls[1][4]['AttributeName']);
	}

	public function testContextContainerAndAncestors(): void
	{
		$this->attach(['x']);
		$this->newTemplate('<%= 0 %><com:TPanel CssClass="outer"><x:Box a="1"><com:TPanel CssClass="inner"><%= 1 %></com:TPanel></x:Box></com:TPanel>');
		[$root, $deep] = array_column($this->calls('expression'), 4);
		$this->assertNull($root['ContainerPrefix']);
		$this->assertNull($root['ContainerType']);
		$this->assertSame([], $root['ContainerAttributes']);
		$this->assertSame([], $root['Ancestors']);

		$this->assertSame('com', $deep['ContainerPrefix']);
		$this->assertSame(TPanel::class, $deep['ContainerType']);
		$this->assertSame('inner', $deep['ContainerAttributes']['cssclass'][TTemplate::PROP_VALUE]);
		$ancestors = $deep['Ancestors'];
		$this->assertSame(['com', 'x', 'com'], array_column($ancestors, TTemplate::TPL_PREFIX));
		$this->assertSame([TPanel::class, 'Box', TPanel::class], array_column($ancestors, TTemplate::TPL_TYPE));
		$this->assertSame('inner', $ancestors[0][TTemplate::TPL_PROPS]['cssclass'][TTemplate::PROP_VALUE]);
		$this->assertSame('1', $ancestors[1][TTemplate::TPL_PROPS]['a'][TTemplate::PROP_VALUE]);
		$this->assertSame('outer', $ancestors[2][TTemplate::TPL_PROPS]['cssclass'][TTemplate::PROP_VALUE]);
	}

	public function testContextContainerOfAPrefixedTag(): void
	{
		$this->attach(['x']);
		$this->newTemplate('<x:Box><%= 1 %></x:Box><%= 2 %>');
		[$inside, $after] = array_column($this->calls('expression'), 4);
		$this->assertSame('x', $inside['ContainerPrefix']);
		$this->assertSame('Box', $inside['ContainerType']);
		$this->assertSame([], $inside['ContainerAttributes']);
		$this->assertNull($after['ContainerPrefix']);
	}

	public function testContextAccessorsDirectly(): void
	{
		$template = $this->newTemplate('abc', '/tmp/x.tpl');
		$context = new TTemplateParseContext($template, "a\nb\nc", 4);
		$this->assertSame($template, $context->getTemplate());
		$this->assertSame('/tmp/x.tpl', $context->getTemplateFile());
		$this->assertSame(sys_get_temp_dir(), $context->getContextPath());
		$this->assertTrue($context->getIsSourceTemplate());
		$this->assertSame([], $context->getDirective());
		$this->assertSame(0, $context->getOffset());
		$this->assertSame(5, $context->getLine());
		$this->assertFalse($context->getIsAttribute());
		$this->assertNull($context->getTagPrefix());
		$this->assertNull($context->getTagType());
		$this->assertNull($context->getContainerPrefix());
		$this->assertNull($context->getContainerType());
		$this->assertSame([], $context->getContainerAttributes());
		$this->assertSame([], $context->getAncestors());

		$context->setDirective(['a' => 'b']);
		$this->assertSame(['a' => 'b'], $context->getDirective());
		$context->setTag('com', 'TLabel');
		$context->setAttributeName('Text');
		$this->assertSame(['com', 'TLabel', 'Text'], [$context->getTagPrefix(), $context->getTagType(), $context->getAttributeName()]);
		$this->assertTrue($context->getIsAttribute());

		$context->setPosition(100, -1);
		$this->assertSame(100, $context->getOffset());
		$this->assertSame(7, $context->getLine());
		$this->assertNull($context->getTagPrefix());
		$this->assertNull($context->getTagType());
		$this->assertFalse($context->getIsAttribute());

		$context->setTag(null, null);
		$context->setAttributeName(null);
		$this->assertNull($context->getTagPrefix());

		$context->setPosition(0, 99);
		$this->assertNull($context->getContainerPrefix());
		$this->assertNull($context->getContainerType());
		$this->assertSame([], $context->getAncestors());
	}

	public function testContextDefaultConstructorArguments(): void
	{
		$context = new TTemplateParseContext($this->newTemplate(''));
		$this->assertSame(1, $context->getLine());
		$this->assertNull($context->getTemplateFile());
	}
}

/**
 * TControl that takes no child controls.
 */
class TTemplateParserBehaviorTestNoChildren extends TControl
{
	public function getAllowChildControls()
	{
		return false;
	}
}
