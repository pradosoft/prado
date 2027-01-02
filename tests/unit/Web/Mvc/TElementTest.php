<?php

namespace Prado\Test\Unit\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Web\Mvc\TElement;
use Prado\Web\Mvc\TForEach;
use Prado\Web\Mvc\TIf;
use Prado\Web\Mvc\TMvcTemplateBehavior;
use Prado\Web\Mvc\TPartial;
use Prado\Web\Mvc\TViewContent;
use Prado\Web\UI\TTemplate;
use Prado\Web\UI\TTemplateControl;

class TElementTestPanel extends TElement
{
	private ?\stdClass $_style = null;

	public function getStyle(): \stdClass
	{
		return $this->_style ??= new \stdClass();
	}

	protected function renderElement($writer): void
	{
		$this->renderBody($writer);
		$this->renderBody($writer);
	}
}

class TElementTest extends \PHPUnit\Framework\TestCase
{
	use MvcTestTrait;

	protected function setUp(): void
	{
		$this->saveMvcState();
		TMvcTemplateBehavior::attachToTemplates();
	}

	protected function tearDown(): void
	{
		$this->restoreMvcState();
	}

	public function testAcceptsAttribute(): void
	{
		$this->assertTrue(TIf::acceptsAttribute('Test'));
		$this->assertTrue(TElementTestPanel::acceptsAttribute('Style.Color'));
		$this->assertFalse(TElementTestPanel::acceptsAttribute('Nothing.Color'));
		$this->assertFalse(TIf::acceptsAttribute('Nothing'));
		// the methods of TElement and TComponent are not attributes
		foreach (['Host', 'TemplateControl', 'ElementProperty', 'SubProperty', 'Host.Visible', 'TemplateControl.ID', 'Behaviors.a', 'Body.0'] as $name) {
			$this->assertFalse(TIf::acceptsAttribute($name), $name);
			$this->assertFalse(TElementTestPanel::acceptsAttribute($name), $name);
		}
		$this->assertTrue(TPartial::acceptsAttribute('anything_1'));
		$this->assertFalse(TPartial::acceptsAttribute('this'));
		$this->assertFalse(TPartial::acceptsAttribute('1a'));
		$this->assertFalse(TPartial::acceptsAttribute("a\n"));
	}

	public function testDefaults(): void
	{
		$element = new TElementTestPanel();
		$this->assertTrue($element->getAllowControls());
		$this->assertSame($element, $element->getTemplateObject());
		$this->assertSame([], $element->getBody());
		$this->assertSame([], $element->getBindings());
		$this->assertNull($element->getHost());
		$this->assertNull($element->getTemplateControl());
		$this->assertFalse((new TForEach())->getAllowControls());
		$this->assertFalse((new TPartial())->getAllowControls());
		$this->assertSame('item', (new TForEach())->getAs());
		$this->assertSame('', (new TForEach())->getKeyAs());
		$this->assertSame('', (new TPartial())->getView());
		$this->assertFalse((new TIf())->getTest());
	}

	public function testBindingWithoutTemplateControlIsEvaluatedOnTheElement(): void
	{
		$element = new TIf();
		$element->bindProperty('Test', '$this instanceof \Prado\Web\Mvc\TIf');
		$element->addParsedObject('shown');
		$writer = new \Prado\IO\TTextWriter();
		$element->render($writer);
		$this->assertSame('shown', $writer->flush());
	}

	public function testBodyRendersTextExpressionsAndNestedElementsMoreThanOnce(): void
	{
		$class = TElementTestPanel::class;
		$view = $this->sourceView("<x:$class>t<%= \$v %><x:TIf Test=\"<%= \$v > 1 %>\">+</x:TIf>;</x:$class>", ['v' => 1]);
		$this->assertSame('t1;t1;', $view->renderToString());
		$view->setTemplateVariable('v', 2);
		$this->assertSame('t2+;t2+;', $view->renderToString());
	}

	public static function truthProvider(): array
	{
		return [
			['true', true], ['TRUE', true], ['false', false], ['0', false], ['1', true], ['', false], ['yes', false],
			[true, true], [false, false], [0, false], [1, true], [null, false], [[], false], [[0], true], [new \stdClass(), true],
		];
	}

	/**
	 * @dataProvider truthProvider
	 */
	public function testIfTruth(mixed $value, bool $expected): void
	{
		$element = new TIf();
		$element->setTest($value);
		$this->assertSame($expected, $element->getTest());
		$this->assertSame($expected ? 'y' : '', $this->renderSource('<x:TIf Test="<%= $v %>">y</x:TIf>', ['v' => $value]));
	}

	public function testForEachSetsItemAndKey(): void
	{
		$source = '<x:TForEach Items="<%= $list %>" As="p" KeyAs="k"><%= $k %>=<%= $p %>;</x:TForEach>';
		$this->assertSame('a=1;b=2;', $this->renderSource($source, ['list' => ['a' => 1, 'b' => 2]]));
	}

	public static function itemsProvider(): array
	{
		return [
			'empty' => [[], ''],
			'null' => [null, ''],
			'iterator' => [new \ArrayIterator([1, 2]), '12'],
		];
	}

	/**
	 * @dataProvider itemsProvider
	 */
	public function testForEachItems(mixed $items, string $expected): void
	{
		$this->assertSame($expected, $this->renderSource('<x:TForEach Items="<%= $list %>"><%= $item %></x:TForEach>', ['list' => $items]));
	}

	public static function traversableProvider(): array
	{
		return [
			'generator' => [fn () => (function () {
				yield 'g';
				yield 'h';
			})()],
			'IteratorAggregate' => [fn () => new class () implements \IteratorAggregate {
				public function getIterator(): \Traversable
				{
					return new \ArrayIterator(['g', 'h']);
				}
			}],
			'TList' => [fn () => new \Prado\Collections\TList(['g', 'h'])],
		];
	}

	/**
	 * @dataProvider traversableProvider
	 */
	public function testForEachTraversableItems(\Closure $items): void
	{
		$this->assertSame('gh', $this->renderSource('<x:TForEach Items="<%= $list %>"><%= $item %></x:TForEach>', ['list' => $items()]));
	}

	public function testForEachRestoresTheVariables(): void
	{
		$variables = ['list' => [1], 'item' => 'before'];
		$view = $this->sourceView('<x:TForEach Items="<%= $list %>" KeyAs="key"><%= $item %></x:TForEach>|<%= $item %>', $variables);
		$this->assertSame('1|before', $view->renderToString());
		$this->assertSame($variables, $view->getTemplateVariables());
	}

	public function testForEachRestoresTheVariablesWhenTheBodyThrows(): void
	{
		$variables = ['list' => [1]];
		$view = $this->sourceView('<x:TForEach Items="<%= $list %>"><%= throw new \RuntimeException("boom") %></x:TForEach>', $variables);
		try {
			$view->renderToString();
			$this->fail('expected an exception');
		} catch (\Exception $e) {
			$this->assertStringContainsString('boom', $e->getMessage());
		}
		$this->assertSame($variables, $view->getTemplateVariables());
	}

	public function testNestedForEach(): void
	{
		$source = '<x:TForEach Items="<%= $rows %>" As="row" KeyAs="r"><x:TForEach Items="<%= $row %>" As="cell"><%= $r . $cell %> </x:TForEach>|</x:TForEach>';
		$this->assertSame('0a 0b |1c |', $this->renderSource($source, ['rows' => [['a', 'b'], ['c']]]));
	}

	public function testForEachNeedsATemplateControl(): void
	{
		$element = new TForEach();
		$element->setItems([1]);
		$this->expectException(TInvalidOperationException::class);
		$this->expectExceptionMessage('requires a template owned by a TTemplateControl');
		$element->render(new \Prado\IO\TTextWriter());
	}

	public static function partialNameProvider(): array
	{
		return [
			'relative' => ['_item', '<b>&lt;v&gt;</b>'],
			'root relative' => ['/post/_item', '<b>&lt;v&gt;</b>'],
		];
	}

	/**
	 * @dataProvider partialNameProvider
	 */
	public function testPartial(string $name, string $expected): void
	{
		$this->assertSame($expected, $this->renderSource('<x:TPartial View="' . $name . '" post="<%= $p %>" />', ['p' => '<v>']));
	}

	public function testPartialVariablesKeepTheirCaseAndAreRebound(): void
	{
		$this->assertSame('<footer>2027</footer>', $this->renderSource('<x:TPartial view="/shared/foot" Year="2027" />'));
		$source = '<x:TForEach Items="<%= $list %>" As="w"><x:TPartial View="_outer" word="<%= $w %>" /></x:TForEach>';
		$this->assertSame('[<b>a</b>][<b>b</b>]', $this->renderSource($source, ['list' => ['a', 'b']]));
	}

	public function testPartialDoesNotInheritVariables(): void
	{
		$this->expectException(\Exception::class);
		$this->expectExceptionMessage('Year');
		$this->renderSource('<x:TPartial View="/shared/foot" />', ['Year' => 1]);
	}

	public function testPartialUnknownView(): void
	{
		try {
			$this->renderSource('<x:TPartial View="_nothing" />');
			$this->fail('expected an exception');
		} catch (TInvalidOperationException $e) {
			$this->assertSame('mvcview_file_unknown', $e->getErrorCode());
		}
	}

	public static function invalidNameProvider(): array
	{
		return [[''], ['../x'], ['a/../b'], ['a.b'], ['_item.tpl'], ['a\\b'], ['//x'], ['x/'], ['/'], ['a b'], ["_item\n"]];
	}

	/**
	 * @dataProvider invalidNameProvider
	 */
	public function testPartialInvalidName(string $name): void
	{
		$element = new TPartial();
		$element->setTemplateControl($this->sourceView(''));
		$element->setView($name);
		try {
			$element->render(new \Prado\IO\TTextWriter());
			$this->fail('expected an exception');
		} catch (TInvalidDataValueException $e) {
			$this->assertSame('mvcview_name_invalid', $e->getErrorCode());
		}
	}

	public function testPartialHoldingControlsIsRefused(): void
	{
		try {
			$this->renderSource('<x:TPartial View="_controls" />');
			$this->fail('expected an exception');
		} catch (TInvalidOperationException $e) {
			$this->assertSame('mvcview_partial_controls', $e->getErrorCode());
		}
	}

	public function testPartialInAPlainTemplateControlUsesTheDefaultViewPath(): void
	{
		$service = $this->newService();
		$this->useService($service);
		$control = new TTemplateControl();
		$control->setTemplate(new TTemplate('', $this->viewsPath() . '/shared'));
		$element = new TPartial();
		$element->setTemplateControl($control);
		$element->setElementProperty('View', '/post/plain');
		$element->setElementProperty('title', 't');
		$element->setElementProperty('extra', 'e');
		$this->assertSame(['extra' => 'e', 'title' => 't'], $element->getVariables());
		$writer = new \Prado\IO\TTextWriter();
		$element->render($writer);
		$this->assertSame('<p>t</p>', $writer->flush());
	}

	public function testViewContentOfAView(): void
	{
		$content = $this->sourceView('inner <%= $v %>', ['v' => 1]);
		$layout = $this->sourceView('[<x:TViewContent />]');
		$layout->setContent($content);
		$this->assertSame('[inner 1]', $layout->renderToString());
		$this->assertSame($layout, $content->getParent());
	}

	public function testViewContentString(): void
	{
		$layout = $this->sourceView('[<x:TViewContent />]');
		$layout->setContent('<raw>');
		$this->assertSame('[<raw>]', $layout->renderToString());
	}

	public function testViewContentWithoutContentOrView(): void
	{
		$this->assertSame('[]', $this->renderSource('[<x:TViewContent />]'));
		$element = new TViewContent();
		$element->setTemplateControl(new TTemplateControl());
		$this->assertSame('', $element->getTemplateObject());
		$writer = new \Prado\IO\TTextWriter();
		$element->render($writer);
		$this->assertSame('', $writer->flush());
	}

	public function testViewContentInsideAnElement(): void
	{
		$layout = $this->sourceView('[<x:TIf Test="true"><x:TViewContent /></x:TIf>]');
		$layout->setContent($this->sourceView('inner <%: $v %>', ['v' => '<1>']));
		$this->assertSame('[inner &lt;1&gt;]', $layout->renderToString());
	}

	public function testViewContentInsideALoopRendersForEachItem(): void
	{
		$layout = $this->sourceView('<x:TForEach Items="<%= [1, 2] %>" As="n">(<%= $n %>:<x:TViewContent />)</x:TForEach>');
		$layout->setContent($this->sourceView('c'));
		$this->assertSame('(1:c)(2:c)', $layout->renderToString());
	}

	public function testViewContentWithControlsInsideAnElementIsHosted(): void
	{
		$layout = $this->sourceView('<com:TForm ID="Form"><x:TIf Test="<%= $on %>"><b><x:TViewContent /></b></x:TIf><x:TIf Test="true"><u>plain</u></x:TIf></com:TForm>', ['on' => true]);
		$layout->setContent($this->sourceView('<com:TLabel ID="Inner" Text="inside" />'));
		$this->assertTrue($layout->getRequiresPage());
		$html = $this->runHosted($layout);
		$this->assertMatchesRegularExpression('#<b><span id="[^"]*Inner">inside</span></b><u>plain</u>#', $html);
		$form = $layout->findControl('Form');
		$this->assertInstanceOf(\Prado\Web\Mvc\TElementHost::class, $form->getControls()->itemAt(0));
		$this->assertInstanceOf(TIf::class, $form->getControls()->itemAt(1), 'an element without controls is not hosted');

		$hidden = $this->sourceView('<com:TForm ID="Form"><x:TIf Test="<%= $on %>"><b><x:TViewContent /></b></x:TIf></com:TForm>', ['on' => false]);
		$hidden->setContent($this->sourceView('<com:TLabel ID="Inner" Text="inside" />'));
		$this->assertStringNotContainsString('inside', $this->runHosted($hidden));
	}

	public function testViewContentWithControlsInsideALoopIsRefused(): void
	{
		$layout = $this->sourceView('<x:TForEach Items="<%= [1] %>"><x:TViewContent /></x:TForEach>');
		$layout->setContent($this->sourceView('<com:TLabel Text="inside" />'));
		try {
			$this->runHosted($layout);
			$this->fail('expected an exception');
		} catch (\Prado\Exceptions\TConfigurationException $e) {
			$this->assertSame('mvcelement_controls_forbidden', $e->getErrorCode());
		}
	}
}
