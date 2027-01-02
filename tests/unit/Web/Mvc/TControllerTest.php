<?php

namespace Prado\Test\Unit\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\THttpException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\Test\Unit\Harness\Web\TTestRecordingResponse;
use Prado\Test\Unit\PradoUnit;
use Prado\Util\TBehavior;
use Prado\Web\Mvc\TController;
use Prado\Web\Mvc\TMvcActionEventParameter;
use Prado\Web\Mvc\TMvcRoute;
use Prado\Web\Mvc\TMvcRoutePattern;
use Prado\Web\Mvc\TMvcTemplateBehavior;
use Prado\Web\Mvc\TMvcView;
use Prado\Web\THttpRequest;
use Prado\Web\THttpResponse;

enum ControllerTestColor: string
{
	case Red = 'red';
	case Blue = 'blue';
}

enum ControllerTestLevel: int
{
	case Low = 1;
	case High = 2;
}

enum ControllerTestPure
{
	case One;
}

class TControllerTestActions extends TController
{
	public array $calls = [];

	public function actionInt(int $v)
	{
		return $v;
	}

	public function actionFloat(float $v)
	{
		return $v;
	}

	public function actionBool(bool $v)
	{
		return $v;
	}

	public function actionString(string $v)
	{
		return $v;
	}

	public function actionArray(array $v)
	{
		return $v;
	}

	public function actionColor(ControllerTestColor $v)
	{
		return $v;
	}

	public function actionLevel(ControllerTestLevel $v)
	{
		return $v;
	}

	public function actionUntyped($v)
	{
		return $v;
	}

	public function actionMixed(mixed $v)
	{
		return $v;
	}

	public function actionNullable(?int $v)
	{
		return $v;
	}

	public function actionDefault(int $v = 7)
	{
		return $v;
	}

	public function actionNullableColor(?ControllerTestColor $v)
	{
		return $v;
	}

	public function actionObjects(THttpRequest $request, THttpResponse $response, ?TMvcRoutePattern $route, int $v)
	{
		return [$request, $response, $route, $v];
	}

	public function actionUnbound(\stdClass $thing)
	{
		return $thing;
	}

	public function actionOptionalUnbound(?\stdClass $thing, \ArrayObject $other = new \ArrayObject([1]))
	{
		return [$thing, $other->getArrayCopy()];
	}

	public function actionPure(ControllerTestPure $v)
	{
		return $v;
	}

	public function actionVariadic(int $v, string ...$rest)
	{
		return [$v, $rest];
	}

	public function actionViewAll()
	{
		$this->calls[] = 'viewAll';
		return [$this->getActionID(), $this->getParameters()];
	}

	public function anyName(int $v = 1)
	{
		return $v;
	}

	public static function actionStatic()
	{
		return 'static';
	}

	protected function actionHidden()
	{
		return 'hidden';
	}
}

class TControllerTestBehavior extends TBehavior
{
	public function actionExtra(int $v = 5)
	{
		return 'extra' . $v;
	}
}

#[TMvcRoute(pattern: 'things')]
class TControllerTestRoutes extends TController
{
	#[TMvcRoute('GET')]
	public function actionIndex()
	{
	}

	#[TMvcRoute('GET', '{id}')]
	#[TMvcRoute('PUT', '{id}')]
	public function twice()
	{
	}

	#[TMvcRoute('GET', 'hidden')]
	protected function hidden()
	{
	}

	#[TMvcRoute('GET', 'static')]
	public static function fixed()
	{
	}
}

class TControllerTestSubRoutes extends TControllerTestRoutes
{
	public function actionIndex()
	{
	}
}

#[TMvcRoute(pattern: 'other')]
class TControllerTestPrefixedSubRoutes extends TControllerTestRoutes
{
	#[TMvcRoute('POST', 'new')]
	public function actionIndex()
	{
	}
}

class TControllerTestRedirect extends TTestRecordingResponse
{
	public array $redirects = [];

	public function redirect($url)
	{
		$this->redirects[] = $url;
	}
}

class TControllerTest extends \PHPUnit\Framework\TestCase
{
	use MvcTestTrait;

	protected function setUp(): void
	{
		$this->saveMvcState();
		PradoUnit::setProp(Prado::getApplication(), '_service', null);
		TMvcTemplateBehavior::attachToTemplates();
		$this->setRequest('GET');
		$this->useResponse();
	}

	protected function tearDown(): void
	{
		$this->restoreMvcState();
	}

	public static function nameProvider(): array
	{
		return [['post', 'Post'], ['view-all', 'ViewAll'], ['a-b-c', 'ABC'], ['v2-api', 'V2Api']];
	}

	/**
	 * @dataProvider nameProvider
	 */
	public function testIdToName(string $id, string $name): void
	{
		$this->assertSame($name, TController::idToName($id));
	}

	public static function idProvider(): array
	{
		return [['ViewAll', 'view-all'], ['viewAll', 'view-all'], ['Post', 'post'], ['V2Api', 'v2-api'], ['EditANote', 'edit-a-note'], ['HTML', 'h-t-m-l']];
	}

	/**
	 * @dataProvider idProvider
	 */
	public function testNameToID(string $name, string $id): void
	{
		$this->assertSame($id, TController::nameToID($name));
	}

	public function testActionIDOfAMethodWithASingleLetterWord(): void
	{
		$this->assertSame('edit-a-note', TController::methodToActionID('action' . TController::idToName('edit-a-note')));
	}

	public static function methodProvider(): array
	{
		return [['actionViewAll', 'view-all'], ['ActionIndex', 'index'], ['showAll', 'show-all'], ['action', 'action'], ['show', 'show']];
	}

	/**
	 * @dataProvider methodProvider
	 */
	public function testMethodToActionID(string $method, string $id): void
	{
		$this->assertSame($id, TController::methodToActionID($method));
	}

	public function testID(): void
	{
		$this->assertSame('t-controller-test-actions', (new TControllerTestActions())->getID());
		$this->assertSame('blog-post', (new Controllers\BlogPostController())->getID());
		$controller = new TControllerTestActions();
		$controller->setID('admin.post');
		$this->assertSame('admin.post', $controller->getID());
	}

	public function testStateDefaults(): void
	{
		$controller = new TControllerTestActions();
		$this->assertNull($controller->getActionID());
		$this->assertNull($controller->getRoute());
		$this->assertSame([], $controller->getParameters());
		$this->assertNull($controller->getMvcService());
		$this->assertSame('', $controller->getLayout());
		$this->assertSame(TMvcView::class, $controller->getViewClass());
	}

	public function testRouteDeclarationsAndPrefix(): void
	{
		$routes = TControllerTestRoutes::getRouteDeclarations();
		$this->assertSame(['actionIndex', 'twice'], array_keys($routes));
		$this->assertCount(2, $routes['twice']);
		$this->assertSame('things', TControllerTestRoutes::getRoutePrefix());

		$sub = TControllerTestSubRoutes::getRouteDeclarations();
		$this->assertSame('GET', $sub['actionIndex'][0]->verbs);
		$this->assertArrayHasKey('twice', $sub);
		$this->assertSame('things', TControllerTestSubRoutes::getRoutePrefix());

		$prefixed = TControllerTestPrefixedSubRoutes::getRouteDeclarations();
		$this->assertCount(1, $prefixed['actionIndex']);
		$this->assertSame('POST', $prefixed['actionIndex'][0]->verbs);
		$this->assertSame('other', TControllerTestPrefixedSubRoutes::getRoutePrefix());
		$this->assertSame('', TControllerTestActions::getRoutePrefix());
	}

	public static function findProvider(): array
	{
		return [
			['view-all', 'actionViewAll'],
			['int', 'actionInt'],
			['static', null],
			['hidden', null],
			['none', null],
			['ViewAll', null],
			['view_all', null],
			['', null],
			['../int', null],
			["int\n", null],
		];
	}

	/**
	 * @dataProvider findProvider
	 */
	public function testFindActionMethod(string $id, ?string $method): void
	{
		$this->assertSame($method, (new TControllerTestActions())->findActionMethod($id));
	}

	public function testBehaviorMethodIsAnAction(): void
	{
		$controller = new TControllerTestActions();
		$controller->attachBehavior('extra', new TControllerTestBehavior());
		$this->assertSame('actionExtra', $controller->findActionMethod('extra'));
		$this->assertSame('extra9', $controller->runAction('extra', ['v' => '9']));
	}

	public function testRunActionUnknown(): void
	{
		$controller = new TControllerTestActions();
		$controller->setID('post');
		try {
			$controller->runAction('hidden');
			$this->fail('expected an exception');
		} catch (THttpException $e) {
			$this->assertSame(404, $e->getStatusCode());
			$this->assertSame('mvccontroller_action_unknown', $e->getErrorCode());
		}
	}

	public static function notAnActionProvider(): array
	{
		return [['nothing'], ['actionStatic'], ['actionHidden']];
	}

	/**
	 * @dataProvider notAnActionProvider
	 */
	public function testRunMethodUnknown(string $method): void
	{
		try {
			(new TControllerTestActions())->runMethod($method);
			$this->fail('expected an exception');
		} catch (THttpException $e) {
			$this->assertSame(404, $e->getStatusCode());
		}
	}

	public function testRunSetsActionIDAndParameters(): void
	{
		$controller = new TControllerTestActions();
		$this->assertSame(['view-all', ['a' => 'b']], $controller->runAction('view-all', ['a' => 'b']));
		$this->assertSame(3, $controller->runMethod('anyName', ['v' => '3']));
		$this->assertSame('any-name', $controller->getActionID());
		$controller->runMethod('anyName', [], 'given');
		$this->assertSame('given', $controller->getActionID());
	}

	public static function bindProvider(): array
	{
		return [
			'int' => ['actionInt', '12', 12],
			'negative int' => ['actionInt', '-3', -3],
			'zero int' => ['actionInt', '0', 0],
			'float' => ['actionFloat', '1.5', 1.5],
			'zero float' => ['actionFloat', '0', 0.0],
			'bool true' => ['actionBool', 'true', true],
			'bool false' => ['actionBool', 'false', false],
			'bool 0' => ['actionBool', '0', false],
			'bool on' => ['actionBool', 'on', true],
			'string' => ['actionString', 'abc', 'abc'],
			'empty string' => ['actionString', '', ''],
			'array' => ['actionArray', ['a', 'b'], ['a', 'b']],
			'scalar to array' => ['actionArray', 'a', ['a']],
			'string enum' => ['actionColor', 'blue', ControllerTestColor::Blue],
			'int enum' => ['actionLevel', '2', ControllerTestLevel::High],
			'untyped array' => ['actionUntyped', ['k' => 'v'], ['k' => 'v']],
			'mixed' => ['actionMixed', '007', '007'],
			'nullable' => ['actionNullable', '4', 4],
			'nullable enum' => ['actionNullableColor', 'red', ControllerTestColor::Red],
		];
	}

	/**
	 * @dataProvider bindProvider
	 */
	public function testArgumentBinding(string $method, mixed $value, mixed $expected): void
	{
		$this->assertSame($expected, (new TControllerTestActions())->runMethod($method, ['v' => $value]));
	}

	public static function missingProvider(): array
	{
		return [['actionNullable', null], ['actionDefault', 7], ['actionNullableColor', null]];
	}

	/**
	 * @dataProvider missingProvider
	 */
	public function testMissingArgumentTakesDefaultOrNull(string $method, mixed $expected): void
	{
		$this->assertSame($expected, (new TControllerTestActions())->runMethod($method));
	}

	public static function badRequestProvider(): array
	{
		return [
			'missing int' => ['actionInt', [], 'mvccontroller_parameter_missing'],
			'missing untyped' => ['actionString', [], 'mvccontroller_parameter_missing'],
			'int text' => ['actionInt', ['v' => 'a'], 'mvccontroller_parameter_invalid'],
			'int fraction' => ['actionInt', ['v' => '1.5'], 'mvccontroller_parameter_invalid'],
			'int empty' => ['actionInt', ['v' => ''], 'mvccontroller_parameter_invalid'],
			'int array' => ['actionInt', ['v' => ['1']], 'mvccontroller_parameter_invalid'],
			'float text' => ['actionFloat', ['v' => 'x'], 'mvccontroller_parameter_invalid'],
			'bool text' => ['actionBool', ['v' => 'maybe'], 'mvccontroller_parameter_invalid'],
			'string array' => ['actionString', ['v' => ['a']], 'mvccontroller_parameter_invalid'],
			'enum unknown' => ['actionColor', ['v' => 'green'], 'mvccontroller_parameter_invalid'],
			'enum array' => ['actionColor', ['v' => ['red']], 'mvccontroller_parameter_invalid'],
			'int enum text' => ['actionLevel', ['v' => 'Low'], 'mvccontroller_parameter_invalid'],
			'int enum unknown' => ['actionLevel', ['v' => '3'], 'mvccontroller_parameter_invalid'],
			'default invalid' => ['actionDefault', ['v' => 'q'], 'mvccontroller_parameter_invalid'],
		];
	}

	/**
	 * @dataProvider badRequestProvider
	 */
	public function testBadRequest(string $method, array $parameters, string $code): void
	{
		try {
			(new TControllerTestActions())->runMethod($method, $parameters);
			$this->fail('expected an exception');
		} catch (THttpException $e) {
			$this->assertSame(400, $e->getStatusCode());
			$this->assertSame($code, $e->getErrorCode());
		}
	}

	public function testObjectArguments(): void
	{
		$app = Prado::getApplication();
		$controller = new TControllerTestActions();
		$this->assertSame([$app->getRequest(), $app->getResponse(), null, 1], $controller->runMethod('actionObjects', ['v' => '1', 'request' => 'x']));
		$route = new TMvcRoutePattern();
		$controller->setRoute($route);
		$this->assertSame($route, $controller->runMethod('actionObjects', ['v' => '1'])[2]);
		$this->assertSame([null, [1]], $controller->runMethod('actionOptionalUnbound', ['thing' => 'x']));
	}

	public static function unboundProvider(): array
	{
		return [['actionUnbound', 'stdClass'], ['actionPure', ControllerTestPure::class]];
	}

	/**
	 * @dataProvider unboundProvider
	 */
	public function testUnboundClassType(string $method, string $type): void
	{
		$this->expectException(TConfigurationException::class);
		$this->expectExceptionMessage($type);
		(new TControllerTestActions())->runMethod($method, ['v' => 'One', 'thing' => 'x']);
	}

	public function testVariadicIsNotBound(): void
	{
		$this->assertSame([1, []], (new TControllerTestActions())->runMethod('actionVariadic', ['v' => '1', 'rest' => 'a']));
	}

	public function testBeforeActionChangesArguments(): void
	{
		$controller = new TControllerTestActions();
		$seen = [];
		$controller->attachEventHandler('onBeforeAction', function ($sender, TMvcActionEventParameter $param) use (&$seen) {
			$seen = [$sender, $param->getController(), $param->getActionID(), $param->getMethod(), $param->getArguments()];
			$param->setArguments([99]);
		});
		$this->assertSame(99, $controller->runAction('int', ['v' => '1']));
		$this->assertSame([$controller, $controller, 'int', 'actionInt', [1]], $seen);
	}

	public function testBeforeActionCancels(): void
	{
		$controller = new TControllerTestActions();
		$after = false;
		$controller->attachEventHandler('onBeforeAction', function ($sender, $param) {
			$param->setCancel(true);
			$param->setResult('instead');
		});
		$controller->attachEventHandler('onAfterAction', function () use (&$after) {
			$after = true;
		});
		$this->assertSame('instead', $controller->runAction('view-all'));
		$this->assertSame([], $controller->calls);
		$this->assertFalse($after);
	}

	public function testAfterActionReplacesTheResultAndPriorityOrdersHandlers(): void
	{
		$controller = new TControllerTestActions();
		$controller->attachEventHandler('onAfterAction', fn ($s, $p) => $p->setResult($p->getResult() . 'b'), 20);
		$controller->attachEventHandler('onAfterAction', fn ($s, $p) => $p->setResult($p->getResult() . 'a'), 5);
		$this->assertSame('sab', $controller->runAction('string', ['v' => 's']));
	}

	public function testLayoutAndViewPathFallbacks(): void
	{
		$controller = new TControllerTestActions();
		$this->assertSame(TMvcView::getDefaultViewPath(), $controller->getViewPath());
		$service = $this->newService();
		$service->setLayout('layouts/main');
		$this->useService($service);
		$this->assertSame($service, $controller->getMvcService());
		$this->assertSame('layouts/main', $controller->getLayout());
		$this->assertSame($this->viewsPath(), $controller->getViewPath());
		$controller->setLayout('');
		$this->assertSame('', $controller->getLayout());
		$controller->setLayout('layouts/other');
		$this->assertSame('layouts/other', $controller->getLayout());
		$controller->setLayout(null);
		$this->assertSame('layouts/main', $controller->getLayout());
		$controller->setViewPath('/v/');
		$controller->setID('admin.post');
		$this->assertSame('/v' . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'post', $controller->getViewDirectory());
		$controller->setViewPath(null);
		$this->assertSame($this->viewsPath(), $controller->getViewPath());
	}

	private function viewController(): TControllerTestActions
	{
		$controller = new TControllerTestActions();
		$controller->setID('post');
		$controller->setViewPath($this->viewsPath());
		return $controller;
	}

	public function testRenderWithAndWithoutLayout(): void
	{
		$controller = $this->viewController();
		$view = $controller->render('plain', ['title' => 'T']);
		$this->assertSame('<p>T</p>', $view->renderToString());
		$this->assertSame($controller, $view->getController());
		$this->assertSame($this->viewsPath(), $view->getViewPath());

		$controller->setLayout('layouts/main');
		$this->assertSame('<main><h1>T</h1><p>T</p></main>', $controller->render('plain', ['title' => 'T'])->renderToString());
		$this->assertSame('<aside><p>T</p></aside>', $controller->render('/post/plain', ['title' => 'T'], '/layouts/other')->renderToString());
		$this->assertSame('<p>T</p>', $controller->render('plain', ['title' => 'T'], '')->renderToString());
		$partial = $controller->renderPartial('plain', ['title' => 'P']);
		$this->assertNull($partial->getContent());
		$this->assertSame('<p>P</p>', $partial->renderToString());
	}

	public function testCreateViewErrors(): void
	{
		$controller = $this->viewController();
		try {
			$controller->createView('nothing');
			$this->fail('expected an exception');
		} catch (TInvalidOperationException $e) {
			$this->assertSame('mvcview_file_unknown', $e->getErrorCode());
		}
		$controller->setViewClass(\Prado\Web\UI\TTemplateControl::class);
		try {
			$controller->createView('plain');
			$this->fail('expected an exception');
		} catch (TConfigurationException $e) {
			$this->assertSame('mvccontroller_viewclass_invalid', $e->getErrorCode());
		}
	}

	public function testCreateUrl(): void
	{
		$controller = $this->viewController();
		try {
			$controller->createUrl('view');
			$this->fail('expected an exception');
		} catch (TInvalidOperationException $e) {
			$this->assertSame('mvcservice_required', $e->getErrorCode());
		}
		$service = $this->newService();
		$service->call('registerRoute', ['class' => Controllers\PostController::class, 'method' => 'actionIndex', 'pattern' => 'about', 'name' => 'about'], '', []);
		$this->useService($service);
		$this->assertSame($service->constructUrl('post.view', ['id' => 2]), $controller->createUrl('view', ['id' => 2]));
		$this->assertSame($service->constructUrl('about'), $controller->createUrl('about'));
		$this->assertSame($service->constructUrl('home.index'), $controller->createUrl('home.index'));
		$this->assertStringEndsWith('?mvc=about', $controller->createUrl('about'));
	}

	public function testRedirect(): void
	{
		$response = new TControllerTestRedirect();
		PradoUnit::setProp(Prado::getApplication(), '_response', $response);
		(new TControllerTestActions())->redirect('/there');
		$this->assertSame(['/there'], $response->redirects);
	}
}
