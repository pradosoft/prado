<?php

namespace Prado\Test\Unit\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\IO\TTextWriter;
use Prado\Prado;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\Mvc\TController;
use Prado\Web\Mvc\TMvcModule;
use Prado\Web\Mvc\TMvcPage;
use Prado\Web\Mvc\TMvcTemplateBehavior;
use Prado\Web\Mvc\TMvcView;
use Prado\Web\UI\TPage;
use Prado\Web\UI\WebControls\TLabel;

class TViewTestController extends TController
{
	public array $log = [];

	public function save($sender, $param): void
	{
		$label = $sender->getTemplateControl()->findControl('Status');
		$this->log[] = [$sender->getID(), $sender->getTemplateControl()->findControl('Title')->getText(), $label->getText()];
		$label->setText('saved');
	}
}

class TViewTestView extends TMvcView
{
	public function host(): TPage
	{
		return $this->createPage();
	}
}

class TMvcViewTest extends \PHPUnit\Framework\TestCase
{
	use MvcTestTrait;

	protected function setUp(): void
	{
		$this->saveMvcState();
		PradoUnit::setProp(Prado::getApplication(), '_service', null);
		TMvcTemplateBehavior::attachToTemplates();
	}

	protected function tearDown(): void
	{
		$this->restoreMvcState();
	}

	private function fileView(string $name, array $variables = [], ?TController $controller = null): TMvcView
	{
		$view = new TMvcView();
		$view->setController($controller);
		$view->setViewPath($this->viewsPath());
		$view->setViewFile(TMvcView::findViewFile($name, $this->viewsPath()));
		$view->setTemplateVariables($variables);
		return $view;
	}

	public function testFindViewFile(): void
	{
		$root = $this->viewsPath();
		$sep = DIRECTORY_SEPARATOR;
		$item = $root . $sep . 'post' . $sep . '_item.tpl';
		$this->assertSame($item, TMvcView::findViewFile('post/_item', $root));
		$this->assertSame($item, TMvcView::findViewFile('post/_item', $root . '/'));
		$this->assertSame($item, TMvcView::findViewFile('_item', $root, $root . $sep . 'post'));
		$this->assertSame($item, TMvcView::findViewFile('/post/_item', $root, $root . $sep . 'shared'));
		$this->assertNull(TMvcView::findViewFile('_item', $root));
		$this->assertNull(TMvcView::findViewFile('post', $root));
	}

	public static function invalidNameProvider(): array
	{
		return [[''], ['/'], ['..'], ['../post/_item'], ['post/../post/_item'], ['post//_item'], ['post\\_item'], ['post/_item.tpl'], ['post/_item/'], ["post/_item\n"]];
	}

	/**
	 * @dataProvider invalidNameProvider
	 */
	public function testFindViewFileRefusesName(string $name): void
	{
		$this->expectException(TInvalidDataValueException::class);
		$this->expectExceptionMessage('is not a view name');
		TMvcView::findViewFile($name, $this->viewsPath());
	}

	public function testViewPathFallbacks(): void
	{
		PradoUnit::setStaticProp(TMvcModule::class, '_instance', null);
		$view = new TMvcView();
		$default = (string) Prado::getPathOfNamespace('Application.Views');
		$this->assertSame($default, TMvcView::getDefaultViewPath());
		$this->assertSame($default, $view->getViewPath());

		$module = new TMvcModule();
		$module->setViewPath($this->viewsPath() . '/shared');
		$module->init(null);
		$this->assertSame(realpath($this->viewsPath() . '/shared'), $view->getViewPath());

		$service = $this->newService();
		$this->useService($service);
		$this->assertSame($this->viewsPath(), $view->getViewPath());

		$outer = new TMvcView();
		$outer->setViewPath('/outer');
		$view->setTemplateControl($outer);
		$this->assertSame('/outer', $view->getViewPath());
		$view->setViewPath('/own');
		$this->assertSame('/own', $view->getViewPath());
		unset($module);
		PradoUnit::setStaticProp(TMvcModule::class, '_instance', null);
	}

	public function testSetViewName(): void
	{
		$view = new TMvcView();
		$view->setViewPath($this->viewsPath());
		$this->assertNull($view->getViewName());
		$view->setViewName('post/plain');
		$this->assertSame('post/plain', $view->getViewName());
		$view->setTemplateVariables(['title' => 'n']);
		$this->assertSame('<p>n</p>', $view->renderToString());
	}

	public function testSetViewNameIsRelativeToTheOwnerTemplate(): void
	{
		$owner = $this->sourceView('');
		$view = new TMvcView();
		$view->setTemplateControl($owner);
		$view->setViewName('_item');
		$view->setTemplateVariables(['post' => 'p']);
		$this->assertSame('<b>p</b>', $view->renderToString());
	}

	public function testSetViewNameAndFileErrors(): void
	{
		$view = new TMvcView();
		$view->setViewPath($this->viewsPath());
		foreach ([fn () => $view->setViewName('nothing'), fn () => $view->setViewFile($this->viewsPath() . '/nothing.tpl')] as $call) {
			try {
				$call();
				$this->fail('expected an exception');
			} catch (TConfigurationException $e) {
				$this->assertSame('mvcview_file_unknown', $e->getErrorCode());
			}
		}
		$this->assertNull($view->getViewName());
	}

	public static function requiresPageProvider(): array
	{
		return [
			'text' => ['text', false],
			'elements' => ['<x:TIf Test="true">a</x:TIf><%= 1 %>', false],
			'control' => ['<com:TLabel />', true],
			'control inside element' => ['<x:TIf Test="true"><com:TLabel /></x:TIf>', true],
			'view control' => ['<com:Prado\Web\Mvc\TMvcView />', true],
		];
	}

	/**
	 * @dataProvider requiresPageProvider
	 */
	public function testRequiresPage(string $source, bool $expected): void
	{
		$this->assertSame($expected, $this->sourceView($source)->getRequiresPage());
	}

	public function testRequiresPageWithoutATemplateAndThroughTheContent(): void
	{
		$view = new TViewTestView();
		$view->setTemplate(null);
		$this->assertFalse($view->getRequiresPage());

		$layout = $this->sourceView('<x:TViewContent />');
		$layout->setContent('string');
		$this->assertFalse($layout->getRequiresPage());
		$layout->setContent($this->sourceView('<com:TLabel />'));
		$this->assertTrue($layout->getRequiresPage());
	}

	public function testRequiresPageOfAForeignTemplate(): void
	{
		$view = new TMvcView();
		$view->setTemplate(new class () implements \Prado\Web\UI\ITemplate {
			public function instantiateIn($parent)
			{
			}

			public function getIncludedFiles()
			{
				return [];
			}
		});
		$this->assertTrue($view->getRequiresPage());
	}

	public function testStatelessOutput(): void
	{
		$view = $this->sourceView('<h1><%: $t %></h1><%= $t %>|<%= get_class($this) %>', ['t' => '<a&"b">']);
		$this->assertSame('<h1>&lt;a&amp;&quot;b&quot;&gt;</h1><a&"b">|' . TMvcView::class, $view->renderToString());
	}

	public function testStatelessWritesAnotherRenderableAndNestedViews(): void
	{
		$view = $this->sourceView('a');
		$view->ensureChildControls();
		$view->getControls()->add($this->sourceView('b'));
		$view->getControls()->add(new class () implements \Prado\Web\UI\IRenderable {
			public function render($writer)
			{
				$writer->write('c');
			}
		});
		$writer = new TTextWriter();
		$view->renderStateless($writer);
		$this->assertSame('abc', $writer->flush());
	}

	public function testStatelessRefusesAControl(): void
	{
		try {
			$this->sourceView('<com:TLabel />')->renderStateless(new TTextWriter());
			$this->fail('expected an exception');
		} catch (TInvalidOperationException $e) {
			$this->assertSame('mvcview_page_required', $e->getErrorCode());
			$this->assertStringContainsString(TLabel::class, $e->getMessage());
		}
	}

	public function testLayoutAndContentStateless(): void
	{
		$variables = ['title' => 'T&', 'posts' => ['x', '<y>']];
		$layout = $this->fileView('layouts/main', $variables);
		$layout->setContent($this->fileView('post/index', $variables));
		$this->assertSame($layout->getContent(), PradoUnit::getProp($layout, '_content'));
		$this->assertFalse($layout->getRequiresPage());
		$this->assertSame(
			'<main><h1>T&amp;</h1><ul><li class="r0"><b>x</b></li><li class="r1"><b>&lt;y&gt;</b></li></ul><footer>2027</footer></main>',
			$layout->renderToString()
		);
	}

	public function testCreateUrl(): void
	{
		$view = new TMvcView();
		try {
			$view->createUrl('post.view');
			$this->fail('expected an exception');
		} catch (TInvalidOperationException $e) {
			$this->assertSame('mvcservice_required', $e->getErrorCode());
		}
		$service = $this->newService();
		$this->useService($service);
		$this->assertSame($service->constructUrl('post.view', ['id' => 1]), $view->createUrl('post.view', ['id' => 1]));
		$controller = new TViewTestController();
		$controller->setID('post');
		$view->setController($controller);
		$this->assertSame($controller, $view->getController());
		$this->assertSame($service->constructUrl('post.edit'), $view->createUrl('edit'));
	}

	public function testPageClass(): void
	{
		$view = new TViewTestView();
		$this->assertSame(TMvcPage::class, $view->getPageClass());
		$controller = new TViewTestController();
		$view->setController($controller);
		$page = $view->host();
		$this->assertInstanceOf(TMvcPage::class, $page);
		$this->assertSame($controller, $page->getController());
		$this->assertSame($page, $view->getPage());

		$view = new TViewTestView();
		$view->setPageClass(TPage::class);
		$this->assertSame(TPage::class, $view->host()::class);

		$view = new TViewTestView();
		$view->setPageClass(TLabel::class);
		$this->expectException(TConfigurationException::class);
		$this->expectExceptionMessage('must extend Prado\\Web\\UI\\TPage');
		$view->host();
	}

	public function testHostPagePathIsTheRouteOfTheRunningAction(): void
	{
		$controller = new TViewTestController();
		$controller->setID('post');
		PradoUnit::invoke($controller, 'setActionID', 'edit');
		$view = new TViewTestView();
		$view->setController($controller);
		$this->assertSame('post.edit', $view->host()->getPagePath());
	}

	private function formView(string $name, TViewTestController $controller): TMvcView
	{
		$layout = $this->fileView('layouts/form', [], $controller);
		$layout->setContent($this->fileView($name, ['title' => 'first'], $controller));
		return $layout;
	}

	public static function viewStateProvider(): array
	{
		return [
			'view state kept' => ['post/edit', 'saved'],
			'view state disabled by directive' => ['post/nostate', 'initial'],
		];
	}

	/**
	 * @dataProvider viewStateProvider
	 */
	public function testHostedPostBackRunsTheControllerHandler(string $name, string $restored): void
	{
		$controller = new TViewTestController();
		$view = $this->formView($name, $controller);
		$this->assertTrue($view->getRequiresPage());
		$html = $this->runHosted($view);
		$this->assertStringStartsWith('<div><form ', $html);
		$this->assertStringContainsString('value="first"', $html);
		$this->assertStringContainsString('>initial</span>', $html);
		$this->assertSame([], $controller->log);

		$html = $this->runHosted($this->formView($name, $controller), $this->postBackData($html, 'typed'));
		$this->assertCount(1, $controller->log);
		$this->assertSame(['typed', 'initial'], array_slice($controller->log[0], 1));
		$this->assertStringContainsString('>saved</span>', $html);
		$this->assertStringContainsString('value="typed"', $html);

		$this->runHosted($this->formView($name, $controller), $this->postBackData($html));
		$this->assertSame($restored, $controller->log[1][2]);
	}

	public function testHostedViewRendersAnElementAroundItsControls(): void
	{
		$shown = $this->fileView('post/hosted', ['show' => true, 'title' => '<t>']);
		$html = $this->runHosted($shown);
		$this->assertMatchesRegularExpression('#<i>note <span id="[^"]*">lbl</span> &lt;t&gt;</i>#', $html);
		$hidden = $this->runHosted($this->fileView('post/hosted', ['show' => false, 'title' => 't']));
		$this->assertStringNotContainsString('note', $hidden);
		$this->assertStringNotContainsString('lbl', $hidden);
	}

	public function testIncludedViewControlRendersInItsParent(): void
	{
		$html = $this->runHosted($this->fileView('post/include'));
		$this->assertMatchesRegularExpression('#^<div><span( id="[^"]*")?>x</span></div>$#', trim($html));
	}

	public function testRenderViewInsideAPageRendersAsControl(): void
	{
		$view = new TViewTestView();
		$view->setViewPath($this->viewsPath());
		$view->setViewName('post/plain');
		$view->setTemplateVariables(['title' => 'in']);
		$view->host();
		$view->ensureChildControls();
		PradoUnit::invoke($view, 'preRenderRecursive');
		$writer = new \Prado\Web\UI\THtmlWriter($text = new TTextWriter());
		$view->renderView($writer);
		$this->assertSame('<p>in</p>', $text->flush());
	}
}
