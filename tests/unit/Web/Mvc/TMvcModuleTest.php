<?php

namespace Prado\Test\Unit\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Prado;
use Prado\TApplication;
use Prado\Test\Unit\PradoUnit;
use Prado\Web\Mvc\TMvcActionEventParameter;
use Prado\Web\Mvc\TMvcModule;
use Prado\Web\Mvc\TMvcPage;
use Prado\Web\Mvc\TMvcRoute;
use Prado\Web\Mvc\TMvcRoutePattern;
use Prado\Web\Mvc\TMvcTemplateBehavior;

class TMvcModuleTest extends \PHPUnit\Framework\TestCase
{
	use MvcTestTrait;

	protected function setUp(): void
	{
		$this->saveMvcState();
		PradoUnit::setStaticProp(TMvcModule::class, '_instance', null);
	}

	protected function tearDown(): void
	{
		PradoUnit::setStaticProp(TMvcModule::class, '_instance', null);
		$this->restoreMvcState();
	}

	public function testDefaults(): void
	{
		$module = new TMvcModule();
		$this->assertSame('x', $module->getTagPrefix());
		$this->assertSame((string) Prado::getPathOfNamespace('Application.Views'), $module->getViewPath());
		$this->assertNull(TMvcModule::getInstance());
	}

	public function testInitRegistersAndAttachesWithThePrefix(): void
	{
		$module = new TMvcModule();
		$module->setTagPrefix('ui');
		$module->init(null);
		$this->assertSame('ui', $module->getTagPrefix());
		$this->assertSame('ui', TMvcTemplateBehavior::getAttachedTagPrefix());
		$this->assertSame($module, TMvcModule::getInstance());
		$this->assertSame($module, TMvcModule::getInstance(Prado::getApplication()));
		$this->assertNull(TMvcModule::getInstance($this->createStub(TApplication::class)));
	}

	public function testResolveViewPath(): void
	{
		$views = $this->viewsPath();
		$this->assertSame($views, TMvcModule::resolveViewPath($views . '/'));
		$this->assertSame($views, TMvcModule::resolveViewPath($views . '/post/..'));
		Prado::setPathOfAlias('MvcTestViews' . spl_object_id($this), $views);
		$this->assertSame($views . DIRECTORY_SEPARATOR . 'post', TMvcModule::resolveViewPath('MvcTestViews' . spl_object_id($this) . '.post'));
		$module = new TMvcModule();
		$module->setViewPath($views);
		$this->assertSame($views, $module->getViewPath());
	}

	public static function invalidPathProvider(): array
	{
		return [['/no/such/directory'], ['Application.NoViews'], ['NoAlias.Views'], [__FILE__], ['']];
	}

	/**
	 * @dataProvider invalidPathProvider
	 */
	public function testInvalidViewPath(string $path): void
	{
		try {
			TMvcModule::resolveViewPath($path);
			$this->fail('expected an exception');
		} catch (TConfigurationException $e) {
			$this->assertSame('mvcview_viewpath_invalid', $e->getErrorCode());
		}
	}

	public function testPage(): void
	{
		$page = new TMvcPage();
		$this->assertNull($page->getController());
		$controller = new Controllers\HomeController();
		$page->setController($controller);
		$this->assertSame($controller, $page->getController());
	}

	public function testRouteAttribute(): void
	{
		$route = new TMvcRoute();
		$this->assertSame([null, '', [], null, []], [$route->verbs, $route->pattern, $route->parameters, $route->name, $route->query]);
		$route = new TMvcRoute('GET', 'p', ['id' => '\d+'], 'n', ['q' => 'x']);
		$this->assertSame(['GET', 'p', ['id' => '\d+'], 'n', ['q' => 'x']], [$route->verbs, $route->pattern, $route->parameters, $route->name, $route->query]);
	}

	public function testRoutePattern(): void
	{
		$pattern = new TMvcRoutePattern();
		$pattern->setController('C');
		$pattern->setAction('a');
		$this->assertSame(['C', 'C', 'a', 'a'], [$pattern->getController(), $pattern->getResource(), $pattern->getAction(), $pattern->getMethod()]);
		$pattern->setController(null);
		$pattern->setAction(null);
		$this->assertNull($pattern->getController());
		$this->assertNull($pattern->getAction());
	}

	public function testActionEventParameter(): void
	{
		$controller = new Controllers\HomeController();
		$param = new TMvcActionEventParameter($controller, 'index', 'actionIndex');
		$this->assertSame($controller, $param->getController());
		$this->assertSame(['index', 'actionIndex', [], null, false], [$param->getActionID(), $param->getMethod(), $param->getArguments(), $param->getResult(), $param->getCancel()]);
		$param->setArguments([1]);
		$param->setResult('r');
		$param->setCancel('true');
		$this->assertSame([[1], 'r', true], [$param->getArguments(), $param->getResult(), $param->getCancel()]);
		$param->setCancel('false');
		$this->assertFalse($param->getCancel());
	}
}
