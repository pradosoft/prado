<?php

namespace Prado\Test\Unit\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TTemplateException;
use Prado\Prado;
use Prado\Test\Unit\Harness\Web\TTestUrlAssetManager;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\Mvc\TElement;
use Prado\Web\Mvc\TElementHost;
use Prado\Web\Mvc\TForEach;
use Prado\Web\Mvc\TIf;
use Prado\Web\Mvc\TMvcTemplateBehavior;
use Prado\Web\UI\TTemplate;
use Prado\Web\UI\WebControls\TLabel;

class TBehaviorTestBadge extends TElement
{
	private string $_color = 'gray';

	public function getColor(): string
	{
		return $this->_color;
	}

	public function setColor(string $value): void
	{
		$this->_color = $value;
	}

	protected function renderElement($writer): void
	{
		$writer->write('<span class="' . $this->getColor() . '">');
		$this->renderBody($writer);
		$writer->write('</span>');
	}
}

class TMvcTemplateBehaviorTest extends \PHPUnit\Framework\TestCase
{
	use MvcTestTrait;

	private const BADGE = TBehaviorTestBadge::class;

	protected function setUp(): void
	{
		$this->saveMvcState();
		TMvcTemplateBehavior::attachToTemplates();
	}

	protected function tearDown(): void
	{
		Prado::getApplication()->getParameters()->remove('MvcTestColor');
		$this->restoreMvcState();
	}

	private function badge(string $color): string
	{
		return '<x:' . self::BADGE . ' Color="' . $color . '">b</x:' . self::BADGE . '>';
	}

	public function testAttachAndDetachAreIdempotent(): void
	{
		TMvcTemplateBehavior::attachToTemplates();
		$this->assertSame('x', TMvcTemplateBehavior::getAttachedTagPrefix());
		TMvcTemplateBehavior::detachFromTemplates();
		TMvcTemplateBehavior::detachFromTemplates();
		$this->assertNull(TMvcTemplateBehavior::getAttachedTagPrefix());
		$this->assertSame('<x:TIf Test="true">a</x:TIf>', $this->renderSource('<x:TIf Test="true">a</x:TIf>'));
	}

	public function testAnotherPrefixReplacesTheBehavior(): void
	{
		TMvcTemplateBehavior::attachToTemplates('mvc');
		$this->assertSame('mvc', TMvcTemplateBehavior::getAttachedTagPrefix());
		$this->assertSame('a<x:TIf Test="true">b</x:TIf>', $this->renderSource('<mvc:TIf Test="true">a</mvc:TIf><x:TIf Test="true">b</x:TIf>'));
		$behavior = (new TTemplate('', ''))->asa(TMvcTemplateBehavior::BEHAVIOR_NAME);
		$this->assertSame('mvc', $behavior->getTagPrefix());
	}

	public function testShortAndFullClassNamesResolve(): void
	{
		$source = '<x:TIf Test="true">a</x:TIf><x:' . TIf::class . ' Test="true">b</x:' . TIf::class . '>' . $this->badge('red');
		$this->assertSame('ab<span class="red">b</span>', $this->renderSource($source));
	}

	public static function parseErrorProvider(): array
	{
		return [
			'not an element' => ['<x:TLabel />', 'requires a class that extends Prado\\Web\\Mvc\\TElement'],
			'unknown class' => ['<x:TNoSuchElement />', 'TNoSuchElement'],
			'unknown attribute' => ['<x:TIf Nope="1" />', 'has no attribute'],
			'data binding' => ['<x:TIf Test="<%# true %>" />', 'An element has no data binding'],
			'partial this' => ['<x:TPartial this="1" />', 'has no attribute'],
			'partial dotted' => ['<x:TPartial a.b="1" />', 'has no attribute'],
		];
	}

	/**
	 * @dataProvider parseErrorProvider
	 */
	public function testInvalidTagFailsAtParseTime(string $source, string $message): void
	{
		$this->expectException(TConfigurationException::class);
		$this->expectExceptionMessage($message);
		new TTemplate($source, '');
	}

	public function testLiteralAttribute(): void
	{
		$this->assertSame('<span class="blue">b</span>', $this->renderSource($this->badge('blue')));
	}

	public function testRenderExpressionIsEvaluatedAtEachRender(): void
	{
		$view = $this->sourceView($this->badge('<%= $color %>'), ['color' => 'one']);
		$this->assertSame('<span class="one">b</span>', $view->renderToString());
		$view->setTemplateVariable('color', 'two');
		$this->assertSame('<span class="two">b</span>', $view->renderToString());
	}

	public function testInitExpressionIsEvaluatedAtInstantiation(): void
	{
		$view = $this->sourceView($this->badge('<%! $color %>'), ['color' => 'one']);
		$this->assertSame('<span class="one">b</span>', $view->renderToString());
		$view->setTemplateVariable('color', 'two');
		$this->assertSame('<span class="one">b</span>', $view->renderToString());
	}

	public function testMixedTextAndExpression(): void
	{
		$view = $this->sourceView($this->badge('a-<%= $color %>-z'), ['color' => 'm']);
		$this->assertSame('<span class="a-m-z">b</span>', $view->renderToString());
		$view->setTemplateVariable('color', 'n');
		$this->assertSame('<span class="a-n-z">b</span>', $view->renderToString());
	}

	public function testApplicationParameterAndLocalization(): void
	{
		Prado::getApplication()->getParameters()->add('MvcTestColor', 'teal');
		$this->assertSame('<span class="teal">b</span>', $this->renderSource($this->badge('<%$ MvcTestColor %>')));
		$this->assertSame('<span class="Hello">b</span>', $this->renderSource($this->badge('<%[Hello]%>')));
	}

	public function testAssetAttributeIsPublished(): void
	{
		PradoUnit::setProp(Prado::getApplication(), '_assetManager', new TTestUrlAssetManager());
		$this->assertSame('<span class="/assets/foot.tpl">b</span>', $this->renderSource($this->badge('<%~ ../shared/foot.tpl %>')));
	}

	public static function handlerProvider(): array
	{
		return [
			'controller handler' => ['<com:TButton OnClick="@save" />', 'onclick', 'Page.Controller.save'],
			'lowercase event' => ['<com:TButton onclick="@save" />', 'onclick', 'Page.Controller.save'],
			'at alone' => ['<com:TButton OnClick="@" />', 'onclick', '@'],
			'plain handler' => ['<com:TButton OnClick="save" />', 'onclick', 'save'],
			'not an event' => ['<com:TButton Text="@save" />', 'text', '@save'],
		];
	}

	/**
	 * @dataProvider handlerProvider
	 */
	public function testControllerHandlerRewrite(string $source, string $attribute, string $expected): void
	{
		$items = (new TTemplate($source, ''))->getItems();
		$item = reset($items);
		$this->assertSame($expected, $item[TTemplate::TPL_PROPS][$attribute][TTemplate::PROP_VALUE]);
	}

	public function testHandlerOfAnElementTagIsNotRewritten(): void
	{
		$this->expectException(TConfigurationException::class);
		$this->expectExceptionMessage('has no attribute');
		new TTemplate('<x:TIf OnClick="@save" />', '');
	}

	public function testElementWithControlsGetsAHost(): void
	{
		$view = $this->sourceView('<x:TIf Test="true">a<com:TLabel Text="l" />b</x:TIf>');
		$view->ensureChildControls();
		$host = null;
		foreach ($view->getControls() as $child) {
			if ($child instanceof TElementHost) {
				$host = $child;
			}
		}
		$this->assertNotNull($host);
		$this->assertInstanceOf(TIf::class, $host->getElement());
		$this->assertSame($host, $host->getElement()->getHost());
		$this->assertSame($view, $host->getElement()->getTemplateControl());
		$controls = iterator_to_array($host->getControls());
		$this->assertSame('a', $controls[0]);
		$this->assertInstanceOf(TLabel::class, $controls[1]);
		$this->assertSame('b', $controls[2]);
		$this->assertTrue($view->getRequiresPage());
	}

	public static function forbiddenControlsProvider(): array
	{
		return [
			'for each' => ['<x:TForEach><com:TLabel /></x:TForEach>', TForEach::class],
			'nested in if' => ['<x:TForEach><x:TIf Test="true"><com:TLabel /></x:TIf></x:TForEach>', TForEach::class],
			'partial' => ['<x:TPartial View="_item"><com:TLabel /></x:TPartial>', \Prado\Web\Mvc\TPartial::class],
		];
	}

	/**
	 * @dataProvider forbiddenControlsProvider
	 */
	public function testElementRefusingControls(string $source, string $class): void
	{
		$view = $this->sourceView($source);
		try {
			$view->ensureChildControls();
			$this->fail('expected an exception');
		} catch (TConfigurationException $e) {
			$this->assertSame('mvcelement_controls_forbidden', $e->getErrorCode());
			$this->assertStringContainsString($class, $e->getMessage());
		}
	}
}
