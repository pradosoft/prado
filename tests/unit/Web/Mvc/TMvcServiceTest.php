<?php

namespace Prado\Test\Unit\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\THttpException;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Prado;
use Prado\TApplicationMode;
use Prado\Test\Unit\Harness\Web\TTestRecordingResponse;
use Prado\Test\Unit\PradoUnit;
use Prado\Test\Unit\Web\Mvc\Controllers\BlogPostController;
use Prado\Test\Unit\Web\Mvc\Controllers\HomeController;
use Prado\Test\Unit\Web\Mvc\Controllers\PostController;
use Prado\Test\Unit\Web\Mvc\Controllers\RoutedController;
use Prado\Web\Mvc\TMvcModule;
use Prado\Web\Mvc\TMvcService;
use Prado\Web\Mvc\TMvcTemplateBehavior;
use Prado\Web\THttpRequestUrlFormat;
use Prado\Web\UI\IRenderable;
use Prado\Xml\TXmlDocument;

class TMvcServiceTest extends \PHPUnit\Framework\TestCase
{
	use MvcTestTrait;

	private const NS = 'Prado\\Test\\Unit\\Web\\Mvc\\Controllers\\';

	protected function setUp(): void
	{
		$this->saveMvcState();
		$this->setRequest('GET');
		$_SERVER['SCRIPT_NAME'] = '/app/index.php';
		PradoUnit::setProp(Prado::getApplication()->getRequest(), '_urlFormat', THttpRequestUrlFormat::Get);
		PradoUnit::setProp(Prado::getApplication(), '_authRules', null);
	}

	protected function tearDown(): void
	{
		$this->restoreMvcState();
	}

	private function service(array $config = [], string $id = 'mvc'): TestMvcService
	{
		$service = $this->newService($id);
		$this->useService($service);
		$service->call('loadConfig', $config);
		return $service;
	}

	private function routed(array $config = []): TestMvcService
	{
		return $this->service($config + ['controllers' => [['class' => RoutedController::class]]]);
	}

	private function resolve(TestMvcService $service, string $verb, string $path, string $param = ''): TestMvcService
	{
		$this->setRequest($verb, $path, $param);
		$service->call('setRoute', null);
		$service->call('setResolvedAction', null, null, null);
		$service->call('setPathParameters', []);
		$service->call('resolveRoute');
		return $service;
	}

	// ── Configuration ─────────────────────────────────────────────────────────

	public function testDefaults(): void
	{
		$service = new TMvcService();
		$this->assertSame('Application\\Controllers', $service->getControllerNamespace());
		$this->assertSame('home', $service->getDefaultController());
		$this->assertSame('index', $service->getDefaultAction());
		$this->assertTrue($service->getConventionRouting());
		$this->assertSame('', $service->getLayout());
		$this->assertSame('', $service->getBasePath());
		$this->assertSame([], $service->getRoutes());
		$this->assertSame([], $service->getAuthorizationRules());
		$this->assertSame([], $service->getPathMatches());
		$this->assertSame([], $service->getPathParameters());
		foreach (['getRoute', 'getControllerClass', 'getControllerID', 'getActionID', 'getController'] as $getter) {
			$this->assertNull($service->$getter(), $getter);
		}
	}

	public function testProperties(): void
	{
		$service = new TMvcService();
		$service->setControllerNamespace('.My.Controllers.');
		$this->assertSame('My\\Controllers', $service->getControllerNamespace());
		$service->setDefaultController('a');
		$service->setDefaultAction('b');
		$service->setConventionRouting('false');
		$service->setLayout('l');
		$service->setBasePath('/api/v1/');
		$this->assertSame(['a', 'b', false, 'l', 'api/v1'], [$service->getDefaultController(), $service->getDefaultAction(), $service->getConventionRouting(), $service->getLayout(), $service->getBasePath()]);
		$this->expectException(TConfigurationException::class);
		$service->setViewPath('/no/such/directory');
	}

	public function testViewPathFallbacks(): void
	{
		PradoUnit::setStaticProp(TMvcModule::class, '_instance', null);
		$service = new TMvcService();
		$this->assertSame((string) Prado::getPathOfNamespace('Application.Views'), $service->getViewPath());
		$module = new TMvcModule();
		$module->setViewPath($this->viewsPath());
		$module->init(null);
		$this->assertSame($this->viewsPath(), $service->getViewPath());
		$service->setViewPath($this->viewsPath() . '/post');
		$this->assertSame(realpath($this->viewsPath() . '/post'), $service->getViewPath());
		unset($module);
		PradoUnit::setStaticProp(TMvcModule::class, '_instance', null);
	}

	public function testXmlToArray(): void
	{
		$xml = new TXmlDocument();
		$xml->loadFromString(
			'<service><authorization><deny users="?" verb="POST"/></authorization>'
			. '<controller class="A" prefix="p"><authorization><allow roles="editor"/><deny users="*"/></authorization>'
			. '<route pattern="x" method="m"/></controller>'
			. '<route pattern="a/{id}" class="B" method="n" parameters.id="\d+" query.q="y"/><ignored/></service>'
		);
		$this->assertSame([
			'authorization' => [['action' => 'deny', 'users' => '?', 'verb' => 'POST']],
			'controllers' => [[
				'class' => 'A',
				'prefix' => 'p',
				'authorization' => [['action' => 'allow', 'roles' => 'editor'], ['action' => 'deny', 'users' => '*']],
				'routes' => [['pattern' => 'x', 'method' => 'm']],
			]],
			'routes' => [['pattern' => 'a/{id}', 'class' => 'B', 'method' => 'n', 'parameters' => ['id' => '\d+'], 'query' => ['q' => 'y']]],
		], (new TestMvcService())->call('xmlToArray', $xml));
	}

	public function testXmlConfigurationRegistersRoutes(): void
	{
		$xml = new TXmlDocument();
		$xml->loadFromString('<service><controller class="' . RoutedController::class . '" prefix="things"/>'
			. '<route verbs="GET" pattern="about/{id}" class="' . HomeController::class . '" method="actionIndex" name="about" parameters.id="\d+"/></service>');
		$service = $this->newService();
		$service->call('loadConfig', $xml);
		$this->assertSame('things/{id}', $service->getRouteByName('routed.show')->getPattern());
		$about = $service->getRouteByName('about');
		$this->assertSame('about/{id}', $about->getPattern());
		$this->assertSame(HomeController::class, $about->getController());
		$this->assertSame('actionIndex', $about->getAction());
	}

	public function testNonArrayConfigurationIsIgnored(): void
	{
		$service = $this->newService();
		$service->call('loadConfig', null);
		$this->assertSame([], $service->getRoutes());
	}

	public function testRouteTable(): void
	{
		$service = $this->newService();
		$service->setBasePath('api');
		$service->call('loadConfig', ['controllers' => [['class' => RoutedController::class, 'routes' => [['pattern' => 'extra', 'method' => 'show']]]]]);
		$table = array_map(fn ($r) => [$r->getName(), $r->getPattern(), $r->getVerbs(), $r->getAction()], $service->getRoutes());
		$this->assertSame([
			['routed.index', 'api/items', ['GET'], 'actionIndex'],
			['routed.show', 'api/items/{id}', ['GET'], 'show'],
			['items.save', 'api/items/{id}', ['POST'], 'actionSave'],
			['routed.save', 'api/items/{id}/replace', ['PUT'], 'actionSave'],
			['routed.show', 'api/items/extra', null, 'show'],
		], $table);
		$this->assertSame('mvc', $service->getRoutes()[0]->getServiceID());
		$this->assertNull($service->getRouteByName('nothing'));
	}

	public static function configurationErrorProvider(): array
	{
		return [
			'no class' => [['controllers' => [[]]], 'mvcservice_class_required'],
			'not a controller' => [['controllers' => [['class' => self::NS . 'PlainController']]], 'mvcservice_controller_invalid'],
			'route without class' => [['routes' => [['pattern' => 'a', 'method' => 'm']]], 'mvcservice_class_required'],
			'route of non controller' => [['routes' => [['class' => 'Prado\\TComponent']]], 'mvcservice_controller_invalid'],
			'no method' => [['routes' => [['class' => self::NS . 'PostController', 'pattern' => 'a']]], 'mvcservice_route_method_required'],
			'no pattern' => [['routes' => [['class' => self::NS . 'PostController', 'method' => 'actionView']]], 'mvcservice_route_pattern_required'],
		];
	}

	/**
	 * @dataProvider configurationErrorProvider
	 */
	public function testConfigurationError(array $config, string $code): void
	{
		try {
			$this->newService()->call('loadConfig', $config);
			$this->fail('expected an exception');
		} catch (TConfigurationException $e) {
			$this->assertSame($code, $e->getErrorCode());
		}
	}

	public function testDeclarationThatIsNotARouteIsRefused(): void
	{
		$controller = new class () extends \Prado\Web\Mvc\TController {
			public static function getRouteDeclarations(): array
			{
				return ['actionIndex' => new \stdClass()];
			}
		};
		$service = new class () extends TestMvcService {
			protected function resolveControllerClass(string $class): string
			{
				return $class;
			}
		};
		try {
			$service->call('registerController', ['class' => $controller::class]);
			$this->fail('expected an exception');
		} catch (TConfigurationException $e) {
			$this->assertSame('mvcservice_route_invalid', $e->getErrorCode());
		}
	}

	public static function enabledProvider(): array
	{
		return [
			[true, TApplicationMode::Normal, 1],
			['false', TApplicationMode::Debug, 0],
			[false, TApplicationMode::Debug, 0],
			['Debug', TApplicationMode::Debug, 1],
			['debug', TApplicationMode::Normal, 0],
		];
	}

	/**
	 * @dataProvider enabledProvider
	 */
	public function testEnabled(mixed $enabled, string|TApplicationMode $mode, int $count): void
	{
		Prado::getApplication()->setMode($mode);
		$service = $this->newService();
		$route = ['class' => PostController::class, 'method' => 'actionView', 'pattern' => 'a'];
		$service->call('loadConfig', ['routes' => [$route + ['enabled' => $enabled]]]);
		$this->assertCount($count, $service->getRoutes());
		$service = $this->newService();
		$service->call('loadConfig', ['controllers' => [['class' => PostController::class, 'enabled' => $enabled, 'routes' => [$route]]]]);
		$this->assertCount($count, $service->getRoutes());
	}

	// ── Routing ───────────────────────────────────────────────────────────────

	public static function declaredProvider(): array
	{
		return [
			['GET', '/mvc/items', 'actionIndex', 'index', []],
			['GET', '/mvc/items/5', 'show', 'show', ['id' => '5']],
			['get', 'items/5/', 'show', 'show', ['id' => '5']],
			['HEAD', '/mvc/items/5', 'show', 'show', ['id' => '5']],
			['POST', '/mvc/items/5', 'actionSave', 'save', ['id' => '5']],
			['PUT', '/mvc/items/5/replace', 'actionSave', 'save', ['id' => '5']],
		];
	}

	/**
	 * @dataProvider declaredProvider
	 */
	public function testDeclaredRoute(string $verb, string $path, string $method, string $action, array $parameters): void
	{
		$service = $this->resolve($this->routed(), $verb, $path);
		$this->assertSame($method, $service->getRoute()?->getAction());
		$this->assertSame(RoutedController::class, $service->getControllerClass());
		$this->assertSame('routed', $service->getControllerID());
		$this->assertSame($action, $service->getActionID());
		$this->assertSame($parameters, $service->getPathParameters());
	}

	public function testExplicitHeadRouteWinsOverGet(): void
	{
		$service = $this->service(['routes' => [
			['class' => PostController::class, 'method' => 'actionIndex', 'pattern' => 'p', 'verbs' => 'GET'],
			['class' => PostController::class, 'method' => 'actionView', 'pattern' => 'p', 'verbs' => 'HEAD'],
		]]);
		$this->assertSame('actionView', $this->resolve($service, 'HEAD', 'p')->getRoute()->getAction());
	}

	public function testVerbMismatchDoesNotFallThroughToConvention(): void
	{
		$service = $this->service(['routes' => [['class' => PostController::class, 'method' => 'actionIndex', 'pattern' => 'post/view', 'verbs' => 'GET']]]);
		$this->resolve($service, 'DELETE', 'post/view');
		$this->assertNull($service->getControllerClass());
		$this->assertNull($service->getRoute());
		$this->assertCount(1, $service->getPathMatches());
		$this->assertSame(['GET', 'HEAD'], $service->getAllowedVerbs());
	}

	public static function allowedProvider(): array
	{
		return [
			'order and HEAD' => [['POST', 'GET,PUT'], ['GET', 'HEAD', 'POST', 'PUT']],
			'no HEAD without GET' => [['post'], ['POST']],
			'any verb' => [[null], TMvcService::STANDARD_VERBS],
		];
	}

	/**
	 * @dataProvider allowedProvider
	 */
	public function testAllowedVerbs(array $verbs, array $expected): void
	{
		$routes = array_map(fn ($v) => ['class' => PostController::class, 'method' => 'actionIndex', 'pattern' => 'p', 'verbs' => $v], $verbs);
		$this->assertSame($expected, $this->resolve($this->service(['routes' => $routes]), 'BREW', 'p')->getAllowedVerbs());
	}

	public static function conventionProvider(): array
	{
		return [
			'nothing' => ['', '', 'HomeController', 'home', 'index'],
			'service id only' => ['/mvc', '', 'HomeController', 'home', 'index'],
			'controller' => ['', 'post', 'PostController', 'post', 'index'],
			'action' => ['', 'post.view', 'PostController', 'post', 'view'],
			'dashed' => ['', 'blog-post.view-all', 'BlogPostController', 'blog-post', 'view-all'],
			'nested' => ['', 'admin.post.edit', 'Admin\\PostController', 'admin.post', 'edit'],
			'path form' => ['/mvc/admin/post/edit/', '', 'Admin\\PostController', 'admin.post', 'edit'],
			'slash parameter' => ['', 'post/view', 'PostController', 'post', 'view'],
			'parameter over path' => ['/mvc/x/y', 'post.view', 'PostController', 'post', 'view'],
			'unknown action resolves' => ['', 'post.nothing', 'PostController', 'post', 'nothing'],
		];
	}

	/**
	 * @dataProvider conventionProvider
	 */
	public function testConventionRoute(string $path, string $param, string $class, string $controller, string $action): void
	{
		$service = $this->resolve($this->service(), 'GET', $path, $param);
		$this->assertSame(self::NS . $class, $service->getControllerClass());
		$this->assertSame($controller, $service->getControllerID());
		$this->assertSame($action, $service->getActionID());
		$this->assertNull($service->getRoute());
	}

	public static function rejectedRouteProvider(): array
	{
		return [
			['Post.view'], ['post.View'], ['post..view'], ['.post'], ['post.'], ['..'], ['post\\view'], ['Admin\\Post'],
			['post.view_all'], ['post.-view'], ["post\n"], ['nothing'], ['nothing.index'], ['plain.index'], ['abstract-thing.index'], ['post.view.extra'],
		];
	}

	/**
	 * @dataProvider rejectedRouteProvider
	 */
	public function testRejectedConventionRoute(string $route): void
	{
		$service = $this->resolve($this->service(), 'GET', '', $route);
		$this->assertNull($service->getControllerClass());
		$this->assertNull($service->getActionID());
	}

	public function testConventionRoutingCanBeOff(): void
	{
		$service = $this->service();
		$service->setConventionRouting(false);
		$this->assertNull($this->resolve($service, 'GET', '', 'post.view')->getControllerClass());
	}

	public function testDefaultControllerAndAction(): void
	{
		$service = $this->service();
		$service->setDefaultController('post');
		$service->setDefaultAction('view');
		$this->resolve($service, 'GET', '');
		$this->assertSame([PostController::class, 'view'], [$service->getControllerClass(), $service->getActionID()]);
	}

	public static function routePathProvider(): array
	{
		return [
			['/mvc/posts/4/', '', 'posts/4'],
			['/mvc', '', ''],
			['/mvcx/a', '', 'mvcx/a'],
			['posts/4', 'ignored', 'posts/4'],
			['', '/posts/4/', 'posts/4'],
			['', '', ''],
		];
	}

	/**
	 * @dataProvider routePathProvider
	 */
	public function testRoutePath(string $path, string $param, string $expected): void
	{
		$this->setRequest('GET', $path, $param);
		$this->assertSame($expected, $this->newService()->getRoutePath());
	}

	public static function controllerIDProvider(): array
	{
		return [['home', 'HomeController'], ['blog-post', 'BlogPostController'], ['admin.blog-post', 'Admin\\BlogPostController']];
	}

	/**
	 * @dataProvider controllerIDProvider
	 */
	public function testControllerClassAndIDRoundTrip(string $id, string $class): void
	{
		$service = $this->newService();
		$this->assertSame(self::NS . $class, $service->getControllerClassOf($id));
		$this->assertSame($id, $service->getControllerIDOf(self::NS . $class));
		$this->assertSame($id, $service->getControllerIDOf('\\' . self::NS . $class));
	}

	public function testControllerIDOfAForeignClassAndEmptyNamespace(): void
	{
		$service = $this->newService();
		$this->assertSame('blog-post', $service->getControllerIDOf('Other\\Space\\BlogPostController'));
		$this->assertSame('plain', $service->getControllerIDOf('Plain'));
		$this->assertSame('controller', $service->getControllerIDOf('Controller'));
		$service->setControllerNamespace('');
		$this->assertSame('PostController', $service->getControllerClassOf('post'));
	}

	public function testControllerIDRoundTripOfSingleLetterSegments(): void
	{
		$service = $this->newService();
		$this->assertSame('edit-a-note', $service->getControllerIDOf($service->getControllerClassOf('edit-a-note')));
	}

	/**
	 * A spelling of a controller ID other than its own must not reach the controller
	 * without its authorization rules.
	 */
	public static function aliasProvider(): array
	{
		return ['extra dash' => ['po-st.view'], 'missing dash' => ['blogpost.view-all']];
	}

	/**
	 * @dataProvider aliasProvider
	 */
	public function testControllerRulesApplyToEverySpellingThatResolves(string $route): void
	{
		$rules = [['action' => 'deny', 'users' => '*']];
		$service = $this->service(['controllers' => [
			['class' => PostController::class, 'authorization' => $rules],
			['class' => BlogPostController::class, 'authorization' => $rules],
		]]);
		$this->resolve($service, 'GET', '', $route);
		$class = $service->getControllerClass();
		$this->assertContains($class, [null, PostController::class, BlogPostController::class]);
		$this->assertCount($class === null ? 0 : 1, $service->getRequestAuthorizationRules());
	}

	// ── Authorization ─────────────────────────────────────────────────────────

	private function rulesConfig(): array
	{
		return [
			'authorization' => [['action' => 'deny', 'users' => 'service']],
			'controllers' => [[
				'class' => RoutedController::class,
				'authorization' => [['action' => 'deny', 'users' => 'controller']],
				'routes' => [['pattern' => 'guarded', 'method' => 'show', 'authorization' => [['action' => 'deny', 'users' => 'route']]]],
			]],
		];
	}

	public static function rulesProvider(): array
	{
		return [
			'route' => ['items/guarded', '', ['service', 'controller', 'route']],
			'controller action' => ['', 'routed.index', ['service', 'controller']],
			'other controller' => ['', 'post.index', ['service']],
			'unresolved' => ['', 'nothing', ['service']],
		];
	}

	/**
	 * @dataProvider rulesProvider
	 */
	public function testRequestAuthorizationRules(string $path, string $param, array $users): void
	{
		$service = $this->resolve($this->service($this->rulesConfig()), 'GET', $path, $param);
		$this->assertSame($users, array_map(fn ($r) => $r->getUsers()[0], $service->getRequestAuthorizationRules()));
	}

	public function testControllerRulesAccumulate(): void
	{
		$item = ['class' => PostController::class, 'authorization' => [['action' => 'deny', 'users' => '?']]];
		$service = $this->service(['controllers' => [$item, $item]]);
		$this->assertCount(2, $service->getControllerRules(PostController::class));
		$this->assertSame([], $service->getControllerRules(HomeController::class));
	}

	public function testInitAttachesResolvesAndMergesTheRules(): void
	{
		$app = Prado::getApplication();
		$this->setRequest('GET', 'items/guarded');
		$service = $this->newService();
		$this->useService($service);
		$service->init($this->rulesConfig());
		$this->assertSame('x', TMvcTemplateBehavior::getAttachedTagPrefix());
		$this->assertSame('show', $service->getRoute()->getAction());
		$this->assertSame(3, $app->getAuthorizationRules()->getCount());
	}

	public function testInitKeepsAnAttachedPrefix(): void
	{
		TMvcTemplateBehavior::attachToTemplates('y');
		$service = $this->newService();
		$this->useService($service);
		$service->init(null);
		$this->assertSame('y', TMvcTemplateBehavior::getAttachedTagPrefix());
	}

	// ── URLs ──────────────────────────────────────────────────────────────────

	public static function urlProvider(): array
	{
		$get = THttpRequestUrlFormat::Get;
		$path = THttpRequestUrlFormat::Path;
		$hidden = THttpRequestUrlFormat::HiddenPath;
		return [
			'get' => [$get, 'routed.show', ['id' => 4], false, '/app/index.php?mvc=items/4'],
			'get query' => [$get, 'routed.show', ['id' => 4, 'q' => 'a b', 'z' => 1], false, '/app/index.php?mvc=items/4&q=a%20b&z=1'],
			'get amp' => [$get, 'routed.show', ['id' => 4, 'q' => 'x', 'z' => 1], true, '/app/index.php?mvc=items/4&amp;q=x&amp;z=1'],
			'get no placeholder' => [$get, 'routed.index', [], false, '/app/index.php?mvc=items'],
			'encoded placeholder' => [$get, 'routed.show', ['id' => 'a&b'], false, '/app/index.php?mvc=items/a%26b'],
			'path' => [$path, 'routed.show', ['id' => 4], false, '/app/index.php/mvc/items/4'],
			'path query' => [$path, 'routed.show', ['id' => 4, 'q' => 'x'], false, '/app/index.php/mvc/items/4?q=x'],
			'hidden' => [$hidden, 'routed.show', ['id' => 4], false, '/app/mvc/items/4'],
			'hidden query' => [$hidden, 'routed.show', ['id' => 4, 'q' => 'x'], false, '/app/mvc/items/4?q=x'],
		];
	}

	/**
	 * @dataProvider urlProvider
	 */
	public function testConstructUrlOfANamedRoute(THttpRequestUrlFormat|string $format, string $route, array $parameters, bool $amp, string $expected): void
	{
		$service = $this->routed();
		PradoUnit::setProp(Prado::getApplication()->getRequest(), '_urlFormat', $format);
		$this->assertSame($expected, $service->constructUrl($route, $parameters, $amp));
	}

	public function testConstructUrlWithAMissingPlaceholder(): void
	{
		$this->expectException(TInvalidDataValueException::class);
		$this->routed()->constructUrl('routed.show', ['q' => 'x']);
	}

	public function testConstructUrlOfAConventionRoute(): void
	{
		$service = $this->service();
		$request = Prado::getApplication()->getRequest();
		$this->assertSame($request->constructUrl('mvc', 'post.view', null, false), $service->constructUrl('post.view'));
		$this->assertSame('/app/index.php?mvc=post.view', $service->constructUrl('post.view'));
		$this->assertSame('/app/index.php?mvc=post.view&id=3', $service->constructUrl('post.view', ['id' => 3]));
		$this->assertSame('/app/index.php?mvc=post.view&amp;id=3', $service->constructUrl('post.view', ['id' => 3], true));
	}

	// ── Running ───────────────────────────────────────────────────────────────

	private function runRequest(TestMvcService $service, string $verb, string $path, string $param = '', array $items = []): TTestRecordingResponse
	{
		$this->resolve($service, $verb, $path, $param);
		PradoUnit::setProp(Prado::getApplication()->getRequest(), '_items', $items);
		$response = $this->useResponse();
		$service->run();
		return $response;
	}

	public function testRunConventionAction(): void
	{
		$service = $this->service();
		$response = $this->runRequest($service, 'GET', '', 'post.view', ['id' => '8']);
		$this->assertSame('post.view:8', $response->written);
		$this->assertInstanceOf(PostController::class, $service->getController());
		$this->assertSame('post', $service->getController()->getID());
		$this->assertSame('view', $service->getController()->getActionID());
		$this->assertNull($service->getController()->getRoute());
	}

	public function testRunDeclaredRoutePathParametersWin(): void
	{
		$service = $this->routed();
		$response = $this->runRequest($service, 'GET', 'items/7', '', ['id' => '99', 'q' => 'z']);
		$this->assertSame('show:7:z', $response->written);
		$this->assertSame($service->getRoute(), $service->getController()->getRoute());
	}

	public function testOnPreRunController(): void
	{
		$service = $this->service();
		$seen = [];
		$service->attachEventHandler('onPreRunController', function ($sender, $controller) use (&$seen) {
			$seen = [$sender, $controller::class, $controller->getActionID()];
		});
		$this->runRequest($service, 'GET', '', 'post.index');
		$this->assertSame([$service, PostController::class, null], $seen);
	}

	public static function declaredOnlyProvider(): array
	{
		return [
			'the action of a POST and PUT route, by GET' => ['GET', 'routed.save'],
			'the same action, by its own verb' => ['POST', 'routed.save'],
			'the action of a GET route' => ['GET', 'routed.index'],
			'the default action' => ['GET', 'routed'],
		];
	}

	/**
	 * @dataProvider declaredOnlyProvider
	 */
	public function testRunRefusesTheConventionRouteOfADeclaredAction(string $verb, string $route): void
	{
		$service = $this->routed();
		$this->assertTrue($service->getHasDeclaredRoute(RoutedController::class, 'actionSave'));
		$this->assertTrue($service->getHasDeclaredRoute(RoutedController::class, 'ACTIONSAVE'));
		$this->assertFalse($service->getHasDeclaredRoute(RoutedController::class, 'nothing'));
		$this->assertFalse($service->getHasDeclaredRoute(PostController::class, 'actionSave'));
		try {
			$this->runRequest($service, $verb, '', $route, ['id' => '7']);
			$this->fail('expected an exception');
		} catch (THttpException $e) {
			$this->assertSame(404, $e->getStatusCode());
			$this->assertSame('mvcservice_route_unknown', $e->getErrorCode());
		}
		$this->assertSame('', Prado::getApplication()->getResponse()->written);
	}

	public function testRunDeclaredActionByItsRoute(): void
	{
		$this->assertSame('save:7', $this->runRequest($this->routed(), 'POST', 'items/7')->written);
		$this->assertSame('list', $this->runRequest($this->routed(), 'GET', 'items')->written);
	}

	public static function notFoundProvider(): array
	{
		return [['nothing', 'mvcservice_route_unknown'], ['post.nothing', 'mvccontroller_action_unknown']];
	}

	/**
	 * @dataProvider notFoundProvider
	 */
	public function testRunNotFound(string $route, string $code): void
	{
		try {
			$this->runRequest($this->service(), 'GET', '', $route);
			$this->fail('expected an exception');
		} catch (THttpException $e) {
			$this->assertSame(404, $e->getStatusCode());
			$this->assertSame($code, $e->getErrorCode());
		}
	}

	public function testRunMethodNotAllowed(): void
	{
		$this->resolve($this->routed(), 'DELETE', 'items/7');
		$response = $this->useResponse();
		$service = Prado::getApplication()->getService();
		try {
			$service->run();
			$this->fail('expected an exception');
		} catch (THttpException $e) {
			$this->assertSame(405, $e->getStatusCode());
			$this->assertSame('mvcservice_verb_refused', $e->getErrorCode());
		}
		$this->assertSame('Allow: GET, HEAD, POST', $response->headers[0][0]);
	}

	public function testRunRefusesAPostWithoutCsrfToken(): void
	{
		$service = $this->routed();
		$service->setEnableCsrfValidation(true);
		try {
			$this->runRequest($service, 'POST', 'items/7');
			$this->fail('expected an exception');
		} catch (THttpException $e) {
			$this->assertSame(400, $e->getStatusCode());
			$this->assertSame('service_csrf_token_invalid', $e->getErrorCode());
		}
		$this->assertNull($service->getController());
		$this->assertSame('show:7:-', $this->runRequest($service, 'GET', 'items/7')->written);
	}

	public static function resultProvider(): array
	{
		return [
			'null' => [null, '', null],
			'string' => ['<s>', '<s>', null],
			'int' => [5, '5', null],
			'float' => [1.5, '1.5', null],
			'stringable' => [new class () implements \Stringable {
				public function __toString(): string
				{
					return 'str';
				}
			}, 'str', null],
			'array' => [['a' => 1], '{"a":1}', 'application/json'],
			'list' => [[1, 2], '[1,2]', 'application/json'],
			'stdClass' => [(object) ['b' => 2], '{"b":2}', 'application/json'],
			'JsonSerializable' => [new class () implements \JsonSerializable {
				public function jsonSerialize(): mixed
				{
					return ['j' => true];
				}
			}, '{"j":true}', 'application/json'],
			'renderable' => [new class () implements IRenderable {
				public function render($writer)
				{
					$writer->write('drawn');
				}
			}, 'drawn', null],
		];
	}

	/**
	 * @dataProvider resultProvider
	 */
	public function testSendResult(mixed $result, string $written, ?string $type): void
	{
		$response = $this->useResponse();
		$before = $response->getContentType();
		$this->newService()->sendResult($result);
		$this->assertSame($written, $response->written);
		$this->assertSame($type ?? $before, $response->getContentType());
		if ($type !== null) {
			$this->assertSame('UTF-8', $response->getCharset());
		}
	}

	public function testSendView(): void
	{
		TMvcTemplateBehavior::attachToTemplates();
		$response = $this->useResponse();
		$this->newService()->sendResult($this->sourceView('v<%= 1 %>'));
		$this->assertSame('v1', $response->written);
	}

	public static function invalidResultProvider(): array
	{
		return [[true, 'bool'], [new \ArrayIterator([]), 'ArrayIterator']];
	}

	/**
	 * @dataProvider invalidResultProvider
	 */
	public function testSendInvalidResult(mixed $result, string $type): void
	{
		$this->useResponse();
		$this->expectException(TInvalidDataTypeException::class);
		$this->expectExceptionMessage($type);
		$this->newService()->sendResult($result);
	}

	public function testSendUnencodableData(): void
	{
		$this->useResponse();
		$this->expectException(\JsonException::class);
		$this->newService()->sendResult(["\xff"]);
	}
}
