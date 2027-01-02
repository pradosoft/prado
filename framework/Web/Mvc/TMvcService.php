<?php

/**
 * TMvcService class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\THttpException;
use Prado\Exceptions\TInvalidDataTypeException;
use Prado\Exceptions\TInvalidDataValueException;
use Prado\Prado;
use Prado\Security\TAuthorizationRule;
use Prado\TApplicationMode;
use Prado\TPropertyValue;
use Prado\Web\THttpHeaderName;
use Prado\Web\THttpRequestUrlFormat;
use Prado\Web\TMediaType;
use Prado\Web\UI\IRenderable;
use Prado\Xml\TXmlElement;

/**
 * TMvcService class
 *
 * TMvcService serves requests through {@see TController} classes and {@see TMvcView}
 * templates. It stands beside {@see \Prado\Web\Services\TPageService}: an
 * application runs either or both, and the two share the template format, the
 * controls and the `<x:>` elements.
 *
 * ## Request lifecycle
 *
 * | Step | What happens |
 * |---|---|
 * | `init()` | {@see TMvcTemplateBehavior} is attached to the templates, the configuration is read, the request is resolved to a controller and an action (see *Routing*), and the `<authorization>` rules that apply join the application rules |
 * | `onAuthorization` | {@see \Prado\Security\TAuthManager} applies the rules |
 * | `run()` | {@see \Prado\TService::ensureCsrfToken()} when `EnableCsrfValidation` is on; `404` when nothing resolved, `405` with an `Allow` header when a declared path matched another verb; otherwise the controller is created, {@see onPreRunController()} is raised, the action runs, and {@see sendResult()} writes what it returns |
 * | an exception | the application error handler answers, as for a page |
 *
 * ## Routing
 *
 * Declared routes are tried first, in declaration order: the {@see TMvcRoute}
 * attributes of each registered `<controller>`, and each `<route>`. Their patterns
 * are matched against {@see getRoutePath()} as the routes of
 * {@see \Prado\Web\Services\Rest\TRestService} are.
 *
 * When no declared route matches and {@see getConventionRouting() ConventionRouting}
 * is on, the request is read as `controller.action`:
 *
 * | Route | Controller class | Method |
 * |---|---|---|
 * | `''` | `DefaultController`, `HomeController` | `DefaultAction`, `actionIndex` |
 * | `post` | `PostController` | `actionIndex` |
 * | `post.view` | `PostController` | `actionView` |
 * | `blog-post.view-all` | `BlogPostController` | `actionViewAll` |
 * | `admin.post.edit` | `Admin\PostController` | `actionEdit` |
 *
 * The class is looked up under {@see getControllerNamespace() ControllerNamespace}.
 * Each segment matches {@see TController::ID_PATTERN}. A method that a declared
 * route names is not a convention action. The route is the service
 * parameter, `index.php?mvc=post.view&id=3`, or the route path with `/` read as
 * `.`, `index.php/mvc/post/view?id=3`. A {@see \Prado\Web\TUrlMapping} rule gives a
 * convention route a URL of its own:
 * `<url ServiceID="mvc" ServiceParameter="post.view" pattern="posts/{id}" parameters.id="\d+" />`.
 *
 * {@see constructUrl()} is the reverse of both: the URL of a named declared route,
 * or of a convention route through the URL manager.
 *
 * ## Configuration
 *
 * ```xml
 * <service id="mvc" class="Prado\Web\Mvc\TMvcService"
 *          ControllerNamespace="Application\Controllers" ViewPath="Application.Views" Layout="layouts/main">
 *   <authorization>
 *     <deny users="?" verb="POST" />
 *   </authorization>
 *   <controller class="Application\Controllers\PostController" prefix="posts">
 *     <authorization><allow roles="editor" /><deny users="*" /></authorization>
 *   </controller>
 *   <route verbs="GET" pattern="about" class="Application\Controllers\SiteController" method="about" name="about" />
 * </service>
 * ```
 *
 * | Element | Meaning |
 * |---|---|
 * | `<controller class prefix enabled>` | registers the {@see TMvcRoute} routes of a controller; `prefix` replaces the class attribute prefix |
 * | `<route verbs pattern class method name parameters.x query.x enabled>` | one route declared in the configuration |
 * | `<authorization>` | `<allow>` and `<deny>` rules of {@see \Prado\Security\TAuthorizationRule}: under the service for every request, under a controller for every action of that class, under a route for that route |
 *
 * `enabled` takes a boolean or `Debug`. The PHP configuration uses the keys
 * `controllers`, `routes` and `authorization` with the same attribute names.
 *
 * A method with a declared route is reached through its declared routes only: its
 * convention route is a `404`, so the verbs and the `<authorization>` rules of the
 * declaration cannot be passed by. `constructUrl('post.view')` still names it, since
 * that is the default name of its declared route.
 *
 * ## Results
 *
 * | The action returns | {@see sendResult()} writes |
 * |---|---|
 * | a {@see TMvcView} | {@see TMvcView::renderView()}: without a page, or through a host page when the view holds controls |
 * | another {@see \Prado\Web\UI\IRenderable} | its `render()` |
 * | a string, a number, a `Stringable` | the text |
 * | an array, a `JsonSerializable`, a `stdClass` | JSON with the `application/json` media type |
 * | `null` | nothing; the action wrote the response |
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TMvcService extends \Prado\TService
{
	/**
	 * @var string[] the verbs an `Allow` header lists for a route without `Verbs`.
	 */
	public const STANDARD_VERBS = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

	/**
	 * @var string the namespace of the convention controllers.
	 */
	private string $_controllerNamespace = 'Application\\Controllers';

	/**
	 * @var string the controller ID of a request without one.
	 */
	private string $_defaultController = 'home';

	/**
	 * @var string the action ID of a request without one.
	 */
	private string $_defaultAction = 'index';

	/**
	 * @var bool whether a request without a declared route is read as `controller.action`.
	 */
	private bool $_conventionRouting = true;

	/**
	 * @var ?string the directory of the views.
	 */
	private ?string $_viewPath = null;

	/**
	 * @var string the layout view name.
	 */
	private string $_layout = '';

	/**
	 * @var string the path prefix of every declared route.
	 */
	private string $_basePath = '';

	/**
	 * @var TMvcRoutePattern[] the declared routes in declaration order.
	 */
	private array $_routes = [];

	/**
	 * @var TAuthorizationRule[] the authorization rules of every request.
	 */
	private array $_authorizationRules = [];

	/**
	 * @var array<string, TAuthorizationRule[]> the authorization rules of a controller, keyed by class name.
	 */
	private array $_controllerRules = [];

	/**
	 * @var array<int, array{0:TMvcRoutePattern,1:array}> the declared routes whose path matched the request.
	 */
	private array $_pathMatches = [];

	/**
	 * @var ?TMvcRoutePattern the declared route serving the request.
	 */
	private ?TMvcRoutePattern $_route = null;

	/**
	 * @var ?string the class of the controller serving the request.
	 */
	private ?string $_controllerClass = null;

	/**
	 * @var ?string the ID of the controller serving the request.
	 */
	private ?string $_controllerID = null;

	/**
	 * @var ?string the ID of the action serving the request.
	 */
	private ?string $_actionID = null;

	/**
	 * @var array the path parameters of the declared route serving the request.
	 */
	private array $_pathParameters = [];

	/**
	 * @var ?TController the controller serving the request, once created.
	 */
	private ?TController $_controller = null;

	// ── Initialization ────────────────────────────────────────────────────────

	/**
	 * Attaches the template behavior, reads the configuration, resolves the request,
	 * and merges the authorization rules that apply into the application rules.
	 * @param null|array|TXmlElement $config the service configuration.
	 * @throws TConfigurationException when a controller or route is invalid.
	 */
	public function init($config): void
	{
		if (TMvcTemplateBehavior::getAttachedTagPrefix() === null) {
			TMvcTemplateBehavior::attachToTemplates();
		}
		$this->loadConfig($config);
		$this->resolveRoute();
		$this->getApplication()->getAuthorizationRules()->mergeWith($this->getRequestAuthorizationRules());
		parent::init($config);
	}

	/**
	 * Loads the authorization rules, controllers and routes of a configuration.
	 * @param null|array|TXmlElement $config the service configuration.
	 */
	protected function loadConfig(mixed $config): void
	{
		if ($config instanceof TXmlElement) {
			$config = $this->xmlToArray($config);
		}
		if (!is_array($config)) {
			return;
		}
		$this->setAuthorizationRules($this->createAuthorizationRules($config['authorization'] ?? []));
		foreach ($config['controllers'] ?? [] as $item) {
			$this->registerController($item);
		}
		foreach ($config['routes'] ?? [] as $item) {
			$this->registerRoute($item, '', []);
		}
	}

	/**
	 * Converts a configuration element to the array form: attributes become keys,
	 * `parameters.x` and `query.x` nest, and the `controller`, `route` and
	 * `authorization` children become the `controllers`, `routes` and
	 * `authorization` lists.
	 * @param TXmlElement $element the element.
	 * @return array the configuration array.
	 */
	protected function xmlToArray(TXmlElement $element): array
	{
		$config = [];
		foreach ($element->getAttributes()->toArray() as $key => $value) {
			if (str_starts_with($key, 'parameters.')) {
				$config['parameters'][substr($key, 11)] = $value;
			} elseif (str_starts_with($key, 'query.')) {
				$config['query'][substr($key, 6)] = $value;
			} else {
				$config[$key] = $value;
			}
		}
		foreach ($element->getElements() as $child) {
			switch (strtolower($child->getTagName())) {
				case 'controller':
					$config['controllers'][] = $this->xmlToArray($child);
					break;
				case 'route':
					$config['routes'][] = $this->xmlToArray($child);
					break;
				case 'authorization':
					foreach ($child->getElements() as $rule) {
						$config['authorization'][] = ['action' => $rule->getTagName()] + $rule->getAttributes()->toArray();
					}
					break;
			}
		}
		return $config;
	}

	/**
	 * Registers a controller: adds a route for each declaration of
	 * {@see TController::getRouteDeclarations()} and each `routes` entry, and keeps
	 * its authorization rules for every action of the class.
	 * @param array $item the controller configuration: `class`, and optionally `prefix`, `enabled`, `authorization`, `routes`.
	 * @throws TConfigurationException when `class` is absent or not a TController, or a declaration is not a TMvcRoute.
	 */
	protected function registerController(array $item): void
	{
		if (!$this->isEnabled($item['enabled'] ?? true)) {
			return;
		}
		$class = $this->resolveControllerClass((string) ($item['class'] ?? ''));
		$rules = $this->createAuthorizationRules($item['authorization'] ?? []);
		if ($rules !== []) {
			$this->addControllerRules($class, $rules);
		}
		$prefix = array_key_exists('prefix', $item) ? (string) $item['prefix'] : $class::getRoutePrefix();
		foreach ($class::getRouteDeclarations() as $method => $declarations) {
			foreach (is_array($declarations) ? $declarations : [$declarations] as $declaration) {
				if (!($declaration instanceof TMvcRoute)) {
					throw new TConfigurationException('mvcservice_route_invalid', $class, $method);
				}
				$this->addRoute(
					$this->joinPath($prefix, $declaration->pattern),
					$class,
					(string) $method,
					$declaration->verbs,
					$declaration->parameters,
					$declaration->query,
					$declaration->name,
					[],
				);
			}
		}
		foreach ($item['routes'] ?? [] as $route) {
			$this->registerRoute(['class' => $class] + $route, $prefix, []);
		}
	}

	/**
	 * Registers a route declared in the configuration.
	 * @param array $item the route configuration: `class`, `method`, `pattern`, and optionally `verbs`, `name`, `parameters`, `query`, `enabled`, `authorization`.
	 * @param string $prefix the pattern prefix of the controller that holds the route.
	 * @param TAuthorizationRule[] $rules the inherited authorization rules.
	 * @throws TConfigurationException when `class`, `method` or `pattern` is absent.
	 */
	protected function registerRoute(array $item, string $prefix, array $rules): void
	{
		if (!$this->isEnabled($item['enabled'] ?? true)) {
			return;
		}
		$class = $this->resolveControllerClass((string) ($item['class'] ?? ''));
		$method = (string) ($item['method'] ?? '');
		if ($method === '') {
			throw new TConfigurationException('mvcservice_route_method_required', $class);
		}
		if (!array_key_exists('pattern', $item)) {
			throw new TConfigurationException('mvcservice_route_pattern_required', $class, $method);
		}
		$this->addRoute(
			$this->joinPath($prefix, (string) $item['pattern']),
			$class,
			$method,
			$item['verbs'] ?? null,
			(array) ($item['parameters'] ?? []),
			(array) ($item['query'] ?? []),
			isset($item['name']) ? (string) $item['name'] : null,
			array_merge($rules, $this->createAuthorizationRules($item['authorization'] ?? [])),
		);
	}

	/**
	 * Creates a declared route and appends it to the route table.
	 * @param string $pattern the pattern under `BasePath`.
	 * @param string $class the controller class.
	 * @param string $method the controller method.
	 * @param null|array|string $verbs the verbs, `null` for every verb.
	 * @param array $parameters placeholder constraints keyed by name.
	 * @param array $query GET variable constraints keyed by name.
	 * @param ?string $name the route name, `null` for the controller ID and action ID joined by a dot.
	 * @param TAuthorizationRule[] $rules the authorization rules of the route.
	 * @return TMvcRoutePattern the route.
	 */
	protected function addRoute(string $pattern, string $class, string $method, null|array|string $verbs, array $parameters, array $query, ?string $name, array $rules): TMvcRoutePattern
	{
		$route = new TMvcRoutePattern();
		$route->setServiceID($this->getID());
		$route->setPattern($this->joinPath($this->getBasePath(), $pattern));
		$route->setVerbs($verbs);
		$route->setName($name ?? $this->getControllerIDOf($class) . '.' . TController::methodToActionID($method));
		$route->setController($class);
		$route->setAction($method);
		foreach ($parameters as $key => $value) {
			$route->getParameters()->add($key, $value);
		}
		foreach ($query as $key => $value) {
			$route->getQuery()->add($key, $value);
		}
		foreach ($rules as $rule) {
			$route->addAuthorizationRule($rule);
		}
		$route->init([]);
		$this->addRouteDirect($route);
		return $route;
	}

	/**
	 * Resolves a configured controller class name to the name of the class itself,
	 * which an alias does not change, so the authorization rules of a class apply
	 * under each of its names.
	 * @param string $class the class, in namespace or dot notation.
	 * @throws TConfigurationException when the name is empty or the class is not a TController.
	 * @return string the class name.
	 */
	protected function resolveControllerClass(string $class): string
	{
		if ($class === '') {
			throw new TConfigurationException('mvcservice_class_required');
		}
		$name = Prado::usingClass($class);
		if (!is_string($name) || !is_subclass_of($name, TController::class)) {
			throw new TConfigurationException('mvcservice_controller_invalid', $class);
		}
		return (new \ReflectionClass($name))->getName();
	}

	/**
	 * Builds the {@see TAuthorizationRule} objects of an `authorization` list.
	 * @param array $items rules as `action`, `users`, `roles`, `verb`, `ips`, `priority` keys.
	 * @return TAuthorizationRule[] the rules.
	 */
	protected function createAuthorizationRules(array $items): array
	{
		$rules = [];
		foreach ($items as $item) {
			$rules[] = new TAuthorizationRule(
				(string) ($item['action'] ?? 'allow'),
				(string) ($item['users'] ?? ''),
				(string) ($item['roles'] ?? ''),
				(string) ($item['verb'] ?? ''),
				(string) ($item['ips'] ?? ''),
				$item['priority'] ?? null,
			);
		}
		return $rules;
	}

	/**
	 * Resolves an `enabled` value: a boolean, or `Debug` for Debug mode only.
	 * @param mixed $value the configured value.
	 * @return bool whether the element is enabled.
	 */
	protected function isEnabled(mixed $value): bool
	{
		if (is_string($value) && strcasecmp($value, 'Debug') === 0) {
			return $this->getApplication()->getMode() === TApplicationMode::Debug;
		}
		return TPropertyValue::ensureBoolean($value);
	}

	/**
	 * Joins two pattern parts with one slash, ignoring an empty part.
	 * @param string $prefix the first part.
	 * @param string $pattern the second part.
	 * @return string the joined pattern without leading or trailing slash.
	 */
	protected function joinPath(string $prefix, string $pattern): string
	{
		$prefix = trim($prefix, '/');
		$pattern = trim($pattern, '/');
		if ($prefix === '') {
			return $pattern;
		}
		return ($pattern === '') ? $prefix : $prefix . '/' . $pattern;
	}

	// ── Routing ───────────────────────────────────────────────────────────────

	/**
	 * Resolves the request: a declared route by path and verb, else a convention
	 * route. A `HEAD` request takes a `GET` route when none names `HEAD`.
	 */
	protected function resolveRoute(): void
	{
		$request = $this->getRequest();
		$verb = strtoupper((string) ($request->getRequestType() ?? 'GET'));
		$path = $this->getRoutePath();
		$matches = [];
		$route = null;
		$parameters = [];
		foreach ($this->getRoutes() as $candidate) {
			$values = $candidate->matchPath($request, $path);
			if ($values === null) {
				continue;
			}
			$matches[] = [$candidate, $values];
			if ($route === null && $candidate->acceptsVerb($verb)) {
				$route = $candidate;
				$parameters = $values;
			}
		}
		if ($route === null && $verb === 'HEAD') {
			foreach ($matches as [$candidate, $values]) {
				if ($candidate->acceptsVerb('GET')) {
					$route = $candidate;
					$parameters = $values;
					break;
				}
			}
		}
		$this->setPathMatches($matches);
		if ($route !== null) {
			$class = (string) $route->getController();
			$this->setRoute($route);
			$this->setPathParameters($parameters);
			$this->setResolvedAction($class, $this->getControllerIDOf($class), TController::methodToActionID((string) $route->getAction()));
		} elseif ($matches === [] && $this->getConventionRouting()) {
			$this->resolveConventionRoute($this->getConventionRoute());
		}
	}

	/**
	 * Resolves a `controller.action` route to a controller class under
	 * {@see getControllerNamespace() ControllerNamespace}. The class is stored under
	 * its own name, which an alias does not change. The action is looked up when
	 * the controller runs.
	 * @param string $route the route, `''` for the default controller and action.
	 * @return bool whether a controller class was found.
	 */
	protected function resolveConventionRoute(string $route): bool
	{
		$segments = ($route === '') ? [] : explode('.', $route);
		foreach ($segments as $segment) {
			if (preg_match(TController::ID_PATTERN, $segment) !== 1) {
				return false;
			}
		}
		$action = (count($segments) > 1) ? array_pop($segments) : $this->getDefaultAction();
		$controllerID = ($segments === []) ? $this->getDefaultController() : implode('.', $segments);
		$class = $this->getControllerClassOf($controllerID);
		if (!class_exists($class) || !is_subclass_of($class, TController::class)) {
			return false;
		}
		$reflection = new \ReflectionClass($class);
		if ($reflection->isAbstract()) {
			return false;
		}
		$this->setResolvedAction($reflection->getName(), $controllerID, $action);
		return true;
	}

	/**
	 * Returns the convention route of the request: the service parameter, or the
	 * route path with `/` read as `.`.
	 * @return string the route, `''` for none.
	 */
	public function getConventionRoute(): string
	{
		$route = trim((string) $this->getRequest()->getServiceParameter(), '/');
		if ($route === '') {
			$route = $this->getRoutePath();
		}
		return strtr($route, '/', '.');
	}

	/**
	 * Returns the class name of a controller ID under `ControllerNamespace`:
	 * `admin.blog-post` is `Admin\BlogPostController`.
	 * @param string $controllerID the controller ID, segments joined by a dot.
	 * @return string the class name.
	 */
	public function getControllerClassOf(string $controllerID): string
	{
		$names = array_map([TController::class, 'idToName'], explode('.', $controllerID));
		$namespace = trim($this->getControllerNamespace(), '\\');
		return (($namespace === '') ? '' : $namespace . '\\') . implode('\\', $names) . TController::CONTROLLER_SUFFIX;
	}

	/**
	 * Returns the controller ID of a class: its path under `ControllerNamespace` as
	 * an ID, or the ID of its short name for a class outside that namespace.
	 * @param string $class the controller class name.
	 * @return string the controller ID, segments joined by a dot.
	 */
	public function getControllerIDOf(string $class): string
	{
		$class = ltrim($class, '\\');
		$namespace = trim($this->getControllerNamespace(), '\\');
		if ($namespace !== '' && strncasecmp($class, $namespace . '\\', strlen($namespace) + 1) === 0) {
			$class = substr($class, strlen($namespace) + 1);
		} else {
			$class = substr($class, (int) strrpos('\\' . $class, '\\'));
		}
		$suffix = strlen(TController::CONTROLLER_SUFFIX);
		if (strlen($class) > $suffix && substr_compare($class, TController::CONTROLLER_SUFFIX, -$suffix) === 0) {
			$class = substr($class, 0, -$suffix);
		}
		return implode('.', array_map([TController::class, 'nameToID'], explode('\\', $class)));
	}

	/**
	 * Returns the path the declared routes are matched against: `PathInfo` without
	 * the leading service ID segment, so `index.php/mvc/posts/42` gives `posts/42`;
	 * without a `PathInfo`, the service parameter, `index.php?mvc=posts/42`. The
	 * `PathInfo` a {@see \Prado\Web\TUrlMapping} rule leaves is matched as it is.
	 * @return string the path, without leading or trailing slashes.
	 */
	public function getRoutePath(): string
	{
		$request = $this->getRequest();
		$path = trim((string) $request->getPathInfo(), '/');
		if ($path === '') {
			return trim((string) $request->getServiceParameter(), '/');
		}
		$id = (string) $this->getID();
		if ($id !== '' && ($path === $id || str_starts_with($path, $id . '/'))) {
			$path = (string) substr($path, strlen($id) + 1);
		}
		return $path;
	}

	/**
	 * Returns the authorization rules of the request: those of the service, of the
	 * controller class, and of the declared route.
	 * @return TAuthorizationRule[] the rules.
	 */
	public function getRequestAuthorizationRules(): array
	{
		$rules = $this->getAuthorizationRules();
		$class = $this->getControllerClass();
		if ($class !== null) {
			$rules = array_merge($rules, $this->getControllerRules($class));
		}
		if (($route = $this->getRoute()) !== null) {
			$rules = array_merge($rules, $route->getAuthorizationRules());
		}
		return $rules;
	}

	/**
	 * Returns the verbs the declared routes matching the request path serve, for
	 * the `Allow` header. A route without `Verbs` serves {@see STANDARD_VERBS};
	 * `HEAD` accompanies `GET`.
	 * @return string[] the verbs in {@see STANDARD_VERBS} order.
	 */
	public function getAllowedVerbs(): array
	{
		$allowed = [];
		foreach ($this->getPathMatches() as [$route]) {
			$verbs = $route->getVerbs();
			if ($verbs === null) {
				return self::STANDARD_VERBS;
			}
			foreach ($verbs as $verb) {
				if (!str_starts_with($verb, '!') && !str_starts_with($verb, '~')) {
					$allowed[strtoupper($verb)] = true;
				}
			}
		}
		if (isset($allowed['GET'])) {
			$allowed['HEAD'] = true;
		}
		return array_values(array_filter(self::STANDARD_VERBS, fn ($verb) => isset($allowed[$verb])));
	}

	/**
	 * Returns the URL of a route. A name of a declared route gives its pattern with
	 * the placeholders filled and the other parameters as the query string, in the
	 * URL format of the request. Any other name is a convention route, built by
	 * {@see \Prado\Web\THttpRequest::constructUrl()} so a `TUrlMapping` rule applies.
	 * @param string $route the route name, or `controller.action`.
	 * @param array $parameters placeholder values and GET variables keyed by name.
	 * @param bool $encodeAmpersand whether `&amp;` separates the GET variables.
	 * @throws TInvalidDataValueException when a placeholder of a declared route has no value.
	 * @return string the URL, from the application entry script.
	 */
	public function constructUrl(string $route, array $parameters = [], bool $encodeAmpersand = false): string
	{
		$request = $this->getRequest();
		$pattern = $this->getRouteByName($route);
		if ($pattern === null) {
			return $request->constructUrl($this->getID(), $route, ($parameters === []) ? null : $parameters, $encodeAmpersand);
		}
		$names = array_flip($pattern->getParameterNames());
		$path = $pattern->constructPath(array_intersect_key($parameters, $names));
		$getItems = array_diff_key($parameters, $names);
		$amp = $encodeAmpersand ? '&amp;' : '&';
		$query = ($getItems === []) ? '' : http_build_query($getItems, '', $amp, PHP_QUERY_RFC3986);
		$application = (string) $request->getApplicationUrl();
		switch ($request->getUrlFormat()) {
			case THttpRequestUrlFormat::Path:
				$url = $application . '/' . $this->getID() . '/' . $path;
				return ($query === '') ? $url : $url . '?' . $query;
			case THttpRequestUrlFormat::HiddenPath:
				$url = rtrim(str_replace('\\', '/', dirname($application)), '/') . '/' . $this->getID() . '/' . $path;
				return ($query === '') ? $url : $url . '?' . $query;
			default:
				$url = $application . '?' . $this->getID() . '=' . $path;
				return ($query === '') ? $url : $url . $amp . $query;
		}
	}

	/**
	 * @param string $class the controller class name.
	 * @param string $method the controller method.
	 * @return bool whether a declared route names the method of the class.
	 */
	public function getHasDeclaredRoute(string $class, string $method): bool
	{
		foreach ($this->getRoutes() as $route) {
			if (strcasecmp((string) $route->getController(), $class) === 0 && strcasecmp((string) $route->getAction(), $method) === 0) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param string $name the route name.
	 * @return ?TMvcRoutePattern the first declared route of the name, `null` for none.
	 */
	public function getRouteByName(string $name): ?TMvcRoutePattern
	{
		foreach ($this->getRoutes() as $route) {
			if ($route->getName() === $name) {
				return $route;
			}
		}
		return null;
	}

	// ── Request handling ──────────────────────────────────────────────────────

	/**
	 * Runs the service: refuses a request that resolved to nothing, or creates the
	 * controller, runs the action and writes its result.
	 * @throws THttpException 404 when nothing resolved or the convention action has a declared route, 405 when a declared path matched another verb.
	 */
	public function run(): void
	{
		Prado::trace('Running MVC service', self::class);
		$this->ensureCsrfToken();
		$class = $this->getControllerClass();
		if ($class === null) {
			if ($this->getPathMatches() !== []) {
				$this->getResponse()->appendHeader(THttpHeaderName::Allow . ': ' . implode(', ', $this->getAllowedVerbs()));
				throw new THttpException(405, 'mvcservice_verb_refused', (string) $this->getRequest()->getRequestType(), $this->getRoutePath());
			}
			throw new THttpException(404, 'mvcservice_route_unknown', $this->getConventionRoute());
		}
		$controller = $this->createController($class);
		$this->setController($controller);
		$this->onPreRunController($controller);
		$parameters = $this->getPathParameters() + $this->getRequest()->toArray();
		$route = $this->getRoute();
		if ($route !== null) {
			$result = $controller->runMethod((string) $route->getAction(), $parameters, $this->getActionID());
		} else {
			$actionID = (string) $this->getActionID();
			$method = $controller->findActionMethod($actionID);
			if ($method !== null && $this->getHasDeclaredRoute($class, $method)) {
				throw new THttpException(404, 'mvcservice_route_unknown', $this->getConventionRoute());
			}
			$result = $controller->runAction($actionID, $parameters);
		}
		$this->sendResult($result);
	}

	/**
	 * Creates the controller of the request and gives it its ID and route.
	 * @param string $class the controller class.
	 * @return TController the controller.
	 */
	protected function createController(string $class): TController
	{
		/** @var TController $controller */
		$controller = Prado::createComponent($class);
		$controller->setID((string) $this->getControllerID());
		$controller->setRoute($this->getRoute());
		return $controller;
	}

	/**
	 * Writes the result of an action to the response.
	 * @param mixed $result a TMvcView, an IRenderable, text, JSON data, or `null`.
	 * @throws TInvalidDataTypeException when the result is of no supported type.
	 * @throws \JsonException when JSON data cannot be encoded.
	 */
	public function sendResult(mixed $result): void
	{
		if ($result === null) {
			return;
		}
		$response = $this->getResponse();
		if ($result instanceof TMvcView) {
			$result->renderView($response->createHtmlWriter());
		} elseif ($result instanceof IRenderable) {
			$result->render($response->createHtmlWriter());
		} elseif (is_string($result) || is_int($result) || is_float($result) || $result instanceof \Stringable) {
			$response->write((string) $result);
		} elseif (is_array($result) || $result instanceof \JsonSerializable || $result instanceof \stdClass) {
			$body = json_encode($result, JSON_THROW_ON_ERROR);
			$response->setContentType(TMediaType::JSON);
			$response->setCharset('UTF-8');
			$response->write($body);
		} else {
			throw new TInvalidDataTypeException('mvcservice_result_invalid', get_debug_type($result));
		}
	}

	/**
	 * Raised after the controller is created and before its action runs, with the
	 * controller as the parameter. A module attaches here to reach every controller.
	 * @param TController $controller the controller about to run.
	 */
	public function onPreRunController(TController $controller): void
	{
		$this->raiseEvent('onPreRunController', $this, $controller);
	}

	// ── Resolved request ──────────────────────────────────────────────────────

	/**
	 * @return TAuthorizationRule[] the authorization rules of every request of the service.
	 */
	public function getAuthorizationRules(): array
	{
		return $this->_authorizationRules;
	}

	/**
	 * @param TAuthorizationRule[] $value the authorization rules of every request of the service.
	 */
	protected function setAuthorizationRules(array $value): void
	{
		$this->_authorizationRules = $value;
	}

	/**
	 * @param string $class the controller class name.
	 * @return TAuthorizationRule[] the authorization rules of every action of the class.
	 */
	public function getControllerRules(string $class): array
	{
		return $this->_controllerRules[$class] ?? [];
	}

	/**
	 * Adds authorization rules to every action of a controller class.
	 * @param string $class the controller class name.
	 * @param TAuthorizationRule[] $rules the rules.
	 */
	protected function addControllerRules(string $class, array $rules): void
	{
		$this->_controllerRules[$class] = array_merge($this->getControllerRules($class), $rules);
	}

	/**
	 * @param TMvcRoutePattern $route a declared route to append.
	 */
	protected function addRouteDirect(TMvcRoutePattern $route): void
	{
		$this->_routes[] = $route;
	}

	/**
	 * @param array<int, array{0:TMvcRoutePattern,1:array}> $value the declared routes whose path matched the request.
	 */
	protected function setPathMatches(array $value): void
	{
		$this->_pathMatches = $value;
	}

	/**
	 * @param ?TMvcRoutePattern $value the declared route serving the request.
	 */
	protected function setRoute(?TMvcRoutePattern $value): void
	{
		$this->_route = $value;
	}

	/**
	 * @param array $value the path parameters of the declared route serving the request.
	 */
	protected function setPathParameters(array $value): void
	{
		$this->_pathParameters = $value;
	}

	/**
	 * Stores what the request resolved to.
	 * @param ?string $class the controller class.
	 * @param ?string $controllerID the controller ID.
	 * @param ?string $actionID the action ID.
	 */
	protected function setResolvedAction(?string $class, ?string $controllerID, ?string $actionID): void
	{
		$this->_controllerClass = $class;
		$this->_controllerID = $controllerID;
		$this->_actionID = $actionID;
	}

	/**
	 * @param ?TController $value the controller serving the request.
	 */
	protected function setController(?TController $value): void
	{
		$this->_controller = $value;
	}

	/**
	 * @return ?string the ID of the controller serving the request, `null` when nothing resolved.
	 */
	public function getControllerID(): ?string
	{
		return $this->_controllerID;
	}

	// ── Properties ────────────────────────────────────────────────────────────

	/**
	 * @return string the namespace of the convention controllers, `Application\Controllers` by default.
	 */
	public function getControllerNamespace(): string
	{
		return $this->_controllerNamespace;
	}

	/**
	 * @param string $value the namespace of the convention controllers, in namespace or dot notation.
	 */
	public function setControllerNamespace(string $value): void
	{
		$this->_controllerNamespace = trim(str_replace('.', '\\', $value), '\\');
	}

	/**
	 * @return string the controller ID of a request without one, `home` by default.
	 */
	public function getDefaultController(): string
	{
		return $this->_defaultController;
	}

	/**
	 * @param string $value the controller ID of a request without one.
	 */
	public function setDefaultController(string $value): void
	{
		$this->_defaultController = $value;
	}

	/**
	 * @return string the action ID of a request without one, `index` by default.
	 */
	public function getDefaultAction(): string
	{
		return $this->_defaultAction;
	}

	/**
	 * @param string $value the action ID of a request without one.
	 */
	public function setDefaultAction(string $value): void
	{
		$this->_defaultAction = $value;
	}

	/**
	 * @return bool whether a request without a declared route is read as `controller.action`, `true` by default.
	 */
	public function getConventionRouting(): bool
	{
		return $this->_conventionRouting;
	}

	/**
	 * @param bool|string $value whether a request without a declared route is read as `controller.action`.
	 */
	public function setConventionRouting(bool|string $value): void
	{
		$this->_conventionRouting = TPropertyValue::ensureBoolean($value);
	}

	/**
	 * Returns the directory of the views: the one set, else that of the
	 * {@see TMvcModule}, else the directory of {@see TMvcView::DEFAULT_VIEW_NAMESPACE}.
	 * @return string the directory, without a trailing separator.
	 */
	public function getViewPath(): string
	{
		if ($this->_viewPath !== null) {
			return $this->_viewPath;
		}
		if (($module = TMvcModule::getInstance()) !== null) {
			return $module->getViewPath();
		}
		return (string) Prado::getPathOfNamespace(TMvcView::DEFAULT_VIEW_NAMESPACE);
	}

	/**
	 * @param string $value the directory of the views, as a path or in namespace format.
	 * @throws TConfigurationException when the directory does not exist.
	 */
	public function setViewPath(string $value): void
	{
		$this->_viewPath = TMvcModule::resolveViewPath($value);
	}

	/**
	 * @return string the layout view name of controllers without one, `''` for no layout.
	 */
	public function getLayout(): string
	{
		return $this->_layout;
	}

	/**
	 * @param string $value the layout view name, relative to the view path.
	 */
	public function setLayout(string $value): void
	{
		$this->_layout = $value;
	}

	/**
	 * @return string the path prefix of every declared route, `''` by default.
	 */
	public function getBasePath(): string
	{
		return $this->_basePath;
	}

	/**
	 * @param string $value the path prefix of every declared route, with or without slashes.
	 */
	public function setBasePath(string $value): void
	{
		$this->_basePath = trim($value, '/');
	}

	/**
	 * @return TMvcRoutePattern[] the declared routes in declaration order.
	 */
	public function getRoutes(): array
	{
		return $this->_routes;
	}

	/**
	 * @return array<int, array{0:TMvcRoutePattern,1:array}> the declared routes whose path matched the request, with their parameters.
	 */
	public function getPathMatches(): array
	{
		return $this->_pathMatches;
	}

	/**
	 * @return ?TMvcRoutePattern the declared route serving the request, `null` for a convention route or none.
	 */
	public function getRoute(): ?TMvcRoutePattern
	{
		return $this->_route;
	}

	/**
	 * @return array the path parameters of the declared route serving the request.
	 */
	public function getPathParameters(): array
	{
		return $this->_pathParameters;
	}

	/**
	 * @return ?string the class of the controller serving the request, `null` when nothing resolved.
	 */
	public function getControllerClass(): ?string
	{
		return $this->_controllerClass;
	}

	/**
	 * @return ?string the ID of the action serving the request, `null` when nothing resolved.
	 */
	public function getActionID(): ?string
	{
		return $this->_actionID;
	}

	/**
	 * @return ?TController the controller serving the request, `null` before {@see run()} creates it.
	 */
	public function getController(): ?TController
	{
		return $this->_controller;
	}
}
