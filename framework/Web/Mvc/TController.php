<?php

/**
 * TController class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

use Prado\Exceptions\TConfigurationException;
use Prado\Exceptions\THttpException;
use Prado\Exceptions\TInvalidOperationException;
use Prado\Prado;
use Prado\TComponentReflection;

/**
 * TController class
 *
 * TController is the base class of an MVC controller. A controller is a component
 * whose public methods are the actions of {@see TMvcService}: the service resolves
 * the request to a controller and an action, the action reads the model and returns
 * what the service writes.
 *
 * ```php
 * namespace Application\Controllers;
 *
 * class PostController extends \Prado\Web\Mvc\TController
 * {
 *     public function actionIndex(int $page = 1)
 *     {
 *         return $this->render('index', ['posts' => PostRecord::finder()->findAll(), 'page' => $page]);
 *     }
 *
 *     #[TMvcRoute('GET', 'posts/{id:\d+}.json')]
 *     public function show(int $id): array
 *     {
 *         return ['id' => $id];
 *     }
 * }
 * ```
 *
 * ## Actions
 *
 * | Route | Method |
 * |---|---|
 * | convention, `post.index` or `post.view-all` | `actionIndex`, `actionViewAll`: {@see ACTION_PREFIX} and the action ID in PascalCase |
 * | a {@see TMvcRoute} attribute or a configured `<route>` | the method that carries it, of any name |
 *
 * The method is public and not static. A method a behavior adds to the controller
 * is an action as well. Any other public method is out of reach of a URL.
 *
 * ## Arguments
 *
 * Each parameter of the method receives the request value of the same name: a path
 * parameter of the route first, then a value of {@see \Prado\Web\THttpRequest}.
 *
 * | Parameter type | Value |
 * |---|---|
 * | `int`, `float`, `bool` | the value validated as that type |
 * | `string` | the value; an array value is refused |
 * | `array` | the array value; a single value becomes a one-item array |
 * | a backed enum | the case of that value |
 * | `THttpRequest`, `THttpResponse`, `TMvcRoutePattern` | the request, the response, the matched route |
 * | none, `mixed` | the value as it is |
 *
 * A missing value takes the default of the parameter, or `null` for a nullable
 * parameter. A missing required value, or a value that does not fit the type, is a
 * `400` {@see \Prado\Exceptions\THttpException}.
 *
 * ## Result
 *
 * The action returns what {@see TMvcService::sendResult()} writes: a {@see TMvcView}
 * from {@see render()}, a string, an array or `JsonSerializable` for JSON, or
 * `null` after writing to the response itself.
 *
 * ## Filters
 *
 * {@see onBeforeAction()} and {@see onAfterAction()} are raised around the action
 * with a {@see TMvcActionEventParameter}. A filter is an event handler or a
 * behavior of the controller, ordered by priority as any PRADO event handler is. A
 * before-action handler cancels the action and supplies the result in its place.
 *
 * ## Views
 *
 * {@see render()} creates the view `ViewPath/<controller ID>/<view>.tpl` and wraps it
 * in the {@see getLayout() Layout}. {@see renderPartial()} creates it without a
 * layout. A view name with a leading `/` is relative to the view path.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TController extends \Prado\TApplicationComponent
{
	/**
	 * @var string the prefix of the method of a convention action.
	 */
	public const ACTION_PREFIX = 'action';

	/**
	 * @var string the suffix of the class of a convention controller.
	 */
	public const CONTROLLER_SUFFIX = 'Controller';

	/**
	 * @var string the pattern of one segment of a controller ID, and of an action ID:
	 *   lowercase words of letters and digits, each starting with a letter, joined by `-`.
	 */
	public const ID_PATTERN = '/^[a-z][a-z0-9]*(?:-[a-z][a-z0-9]*)*\z/';

	/**
	 * @var ?string the controller ID.
	 */
	private ?string $_id = null;

	/**
	 * @var ?string the ID of the running action.
	 */
	private ?string $_actionID = null;

	/**
	 * @var ?TMvcRoutePattern the declared route serving the request.
	 */
	private ?TMvcRoutePattern $_route = null;

	/**
	 * @var array the parameters of the running action.
	 */
	private array $_parameters = [];

	/**
	 * @var ?string the layout view name.
	 */
	private ?string $_layout = null;

	/**
	 * @var ?string the view path.
	 */
	private ?string $_viewPath = null;

	/**
	 * @var string the class of the views.
	 */
	private string $_viewClass = TMvcView::class;

	// ── Names ─────────────────────────────────────────────────────────────────

	/**
	 * Converts an ID to a PascalCase name: `view-all` is `ViewAll`.
	 * @param string $id the controller ID segment or action ID.
	 * @return string the name.
	 */
	public static function idToName(string $id): string
	{
		return str_replace(' ', '', ucwords(str_replace('-', ' ', $id)));
	}

	/**
	 * Converts a PascalCase or camelCase name to an ID, the reverse of
	 * {@see idToName()}: each capital after the first character starts a word, so
	 * `ViewAll` is `view-all`, `EditANote` is `edit-a-note`, and `HTMLPage` is
	 * `h-t-m-l-page`.
	 * @param string $name the class or method name part.
	 * @return string the ID.
	 */
	public static function nameToID(string $name): string
	{
		return strtolower((string) preg_replace('/(?<!^)(?=[A-Z])/', '-', $name));
	}

	/**
	 * Returns the action ID of a method: `actionViewAll` is `view-all`, and a method
	 * without {@see ACTION_PREFIX} is named as it is, `showAll` is `show-all`.
	 * @param string $method the method name.
	 * @return string the action ID.
	 */
	public static function methodToActionID(string $method): string
	{
		$length = strlen(self::ACTION_PREFIX);
		if (strlen($method) > $length && strncasecmp($method, self::ACTION_PREFIX, $length) === 0) {
			$method = substr($method, $length);
		}
		return self::nameToID($method);
	}

	/**
	 * Returns the routes of the controller from the {@see TMvcRoute} attributes of
	 * its public methods. A method without the attribute takes the attributes of the
	 * method it overrides. Override this method to declare routes as a table.
	 * @return array<string, TMvcRoute|TMvcRoute[]> route declarations keyed by method name.
	 */
	public static function getRouteDeclarations(): array
	{
		$routes = [];
		for ($class = static::class; $class !== false; $class = get_parent_class($class)) {
			foreach (TComponentReflection::getMethodsWithAttributeByType($class, TMvcRoute::class) as $method => $attributes) {
				if (isset($routes[$method])) {
					continue;
				}
				$reflection = TComponentReflection::getReflectionMethodByType($class, $method);
				if ($reflection !== null && $reflection->isPublic() && !$reflection->isStatic()) {
					$routes[$method] = $attributes;
				}
			}
		}
		return $routes;
	}

	/**
	 * Returns the pattern prefix of the controller from the {@see TMvcRoute}
	 * attribute of the class, or of its nearest ancestor that carries one.
	 * @return string the prefix, `''` for none.
	 */
	public static function getRoutePrefix(): string
	{
		foreach (TComponentReflection::getClassAttributesByType(static::class, TMvcRoute::class) as $attribute) {
			return $attribute->pattern;
		}
		return '';
	}

	// ── Request state ─────────────────────────────────────────────────────────

	/**
	 * Returns the controller ID. {@see TMvcService} sets it to the ID of the route;
	 * the default is the class short name without {@see CONTROLLER_SUFFIX}, as an ID.
	 * @return string the controller ID, segments joined by a dot.
	 */
	public function getID(): string
	{
		if ($this->_id === null) {
			$name = substr(static::class, (int) strrpos('\\' . static::class, '\\'));
			$suffix = strlen(self::CONTROLLER_SUFFIX);
			if (strlen($name) > $suffix && substr_compare($name, self::CONTROLLER_SUFFIX, -$suffix) === 0) {
				$name = substr($name, 0, -$suffix);
			}
			$this->_id = self::nameToID($name);
		}
		return $this->_id;
	}

	/**
	 * @param string $value the controller ID, segments joined by a dot.
	 */
	public function setID(string $value): void
	{
		$this->_id = $value;
	}

	/**
	 * @return ?string the ID of the running action, `null` before an action runs.
	 */
	public function getActionID(): ?string
	{
		return $this->_actionID;
	}

	/**
	 * @param ?string $value the ID of the running action.
	 */
	protected function setActionID(?string $value): void
	{
		$this->_actionID = $value;
	}

	/**
	 * @return ?TMvcRoutePattern the declared route serving the request, `null` for a convention route.
	 */
	public function getRoute(): ?TMvcRoutePattern
	{
		return $this->_route;
	}

	/**
	 * @param ?TMvcRoutePattern $value the declared route serving the request.
	 */
	public function setRoute(?TMvcRoutePattern $value): void
	{
		$this->_route = $value;
	}

	/**
	 * @return array the parameters the running action was bound from, keyed by name.
	 */
	public function getParameters(): array
	{
		return $this->_parameters;
	}

	/**
	 * @param array $value the parameters of the running action, keyed by name.
	 */
	protected function setParameters(array $value): void
	{
		$this->_parameters = $value;
	}

	/**
	 * @return ?TMvcService the running service when it is a TMvcService, `null` otherwise.
	 */
	public function getMvcService(): ?TMvcService
	{
		return TMvcService::getInstance($this->getApplication());
	}

	// ── Actions ───────────────────────────────────────────────────────────────

	/**
	 * Returns the method of a convention action: {@see ACTION_PREFIX} and the action
	 * ID in PascalCase, public and not static.
	 * @param string $actionID the action ID.
	 * @return ?string the method name, `null` when the controller has no such action.
	 */
	public function findActionMethod(string $actionID): ?string
	{
		if (preg_match(self::ID_PATTERN, $actionID) !== 1) {
			return null;
		}
		$reflection = TComponentReflection::getReflectionMethodByType($this, self::ACTION_PREFIX . self::idToName($actionID));
		if ($reflection === null || !$reflection->isPublic() || $reflection->isStatic()) {
			return null;
		}
		return $reflection->getName();
	}

	/**
	 * Runs a convention action.
	 * @param string $actionID the action ID.
	 * @param array $parameters the request values keyed by name.
	 * @throws THttpException 404 when the controller has no such action.
	 * @return mixed the result of the action.
	 */
	public function runAction(string $actionID, array $parameters = []): mixed
	{
		$method = $this->findActionMethod($actionID);
		if ($method === null) {
			throw new THttpException(404, 'mvccontroller_action_unknown', $this->getID(), $actionID);
		}
		return $this->runMethod($method, $parameters, $actionID);
	}

	/**
	 * Runs a method as an action: binds its arguments, raises
	 * {@see onBeforeAction()}, calls the method unless a handler cancelled it, and
	 * raises {@see onAfterAction()}.
	 * @param string $method the method name.
	 * @param array $parameters the request values keyed by name.
	 * @param ?string $actionID the action ID, `null` to derive it from the method name.
	 * @throws THttpException 404 when the method is not a public instance method.
	 * @return mixed the result of the action.
	 */
	public function runMethod(string $method, array $parameters = [], ?string $actionID = null): mixed
	{
		$reflection = TComponentReflection::getReflectionMethodByType($this, $method);
		if ($reflection === null || !$reflection->isPublic() || $reflection->isStatic()) {
			throw new THttpException(404, 'mvccontroller_action_unknown', $this->getID(), $method);
		}
		$actionID ??= self::methodToActionID($method);
		$this->setActionID($actionID);
		$this->setParameters($parameters);
		$param = new TMvcActionEventParameter($this, $actionID, $method, $this->bindArguments($reflection, $parameters));
		$this->onBeforeAction($param);
		if ($param->getCancel()) {
			return $param->getResult();
		}
		$param->setResult($this->$method(...$param->getArguments()));
		$this->onAfterAction($param);
		return $param->getResult();
	}

	/**
	 * Builds the arguments of an action method from the request values.
	 * @param \ReflectionFunctionAbstract $reflection the method.
	 * @param array $parameters the request values keyed by name.
	 * @throws THttpException 400 when a required value is missing or does not fit the type.
	 * @return array the arguments in parameter order.
	 */
	protected function bindArguments(\ReflectionFunctionAbstract $reflection, array $parameters): array
	{
		$arguments = [];
		foreach ($reflection->getParameters() as $parameter) {
			if ($parameter->isVariadic()) {
				break;
			}
			$name = $parameter->getName();
			$type = $parameter->getType();
			$typeName = ($type instanceof \ReflectionNamedType) ? $type->getName() : null;
			if ($type instanceof \ReflectionNamedType && !$type->isBuiltin() && !is_subclass_of($type->getName(), \BackedEnum::class)) {
				$arguments[] = $this->resolveObjectArgument($parameter, $type->getName());
			} elseif (isset($parameters[$name])) {
				$arguments[] = $this->castArgument($parameters[$name], $typeName, $name);
			} elseif ($parameter->isDefaultValueAvailable()) {
				$arguments[] = $parameter->getDefaultValue();
			} elseif ($type !== null && $type->allowsNull()) {
				$arguments[] = null;
			} else {
				throw new THttpException(400, 'mvccontroller_parameter_missing', $name);
			}
		}
		return $arguments;
	}

	/**
	 * Resolves a parameter typed as a class: the request, the response, or the
	 * declared route serving the request.
	 * @param \ReflectionParameter $parameter the parameter.
	 * @param string $type the class name of the parameter type.
	 * @throws TConfigurationException when the class is none of these and the parameter has no default.
	 * @return mixed the argument.
	 */
	protected function resolveObjectArgument(\ReflectionParameter $parameter, string $type): mixed
	{
		foreach ([$this->getRequest(), $this->getResponse(), $this->getRoute()] as $candidate) {
			if ($candidate !== null && is_a($candidate, $type)) {
				return $candidate;
			}
		}
		if ($parameter->isDefaultValueAvailable()) {
			return $parameter->getDefaultValue();
		}
		if ($parameter->allowsNull()) {
			return null;
		}
		throw new TConfigurationException('mvccontroller_parameter_unbound', static::class, $parameter->getName(), $type);
	}

	/**
	 * Casts a request value to the type of an action parameter.
	 * @param mixed $value the request value, a string or an array.
	 * @param ?string $type the declared type name, `null` for none.
	 * @param string $name the parameter name.
	 * @throws THttpException 400 when the value does not fit the type.
	 * @return mixed the cast value.
	 */
	protected function castArgument(mixed $value, ?string $type, string $name): mixed
	{
		if ($type === null || $type === 'mixed') {
			return $value;
		}
		if ($type === 'array') {
			return is_array($value) ? $value : [$value];
		}
		if (is_array($value)) {
			throw new THttpException(400, 'mvccontroller_parameter_invalid', $name);
		}
		if (is_subclass_of($type, \BackedEnum::class)) {
			$backing = (string) (new \ReflectionEnum($type))->getBackingType();
			$key = ($backing === 'int') ? filter_var($value, FILTER_VALIDATE_INT) : (string) $value;
			$case = ($key === false) ? null : $type::tryFrom($key);
			if ($case === null) {
				throw new THttpException(400, 'mvccontroller_parameter_invalid', $name);
			}
			return $case;
		}
		$cast = match ($type) {
			'int' => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE),
			'float' => filter_var($value, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE),
			'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
			'string' => (string) $value,
			default => $value,
		};
		if ($cast === null) {
			throw new THttpException(400, 'mvccontroller_parameter_invalid', $name);
		}
		return $cast;
	}

	// ── Events ────────────────────────────────────────────────────────────────

	/**
	 * Raised before the action method is called. A handler changes the arguments,
	 * or sets `Cancel` and a `Result` to answer in place of the action.
	 * @param TMvcActionEventParameter $param the action about to run.
	 */
	public function onBeforeAction(TMvcActionEventParameter $param): void
	{
		$this->raiseEvent('onBeforeAction', $this, $param);
	}

	/**
	 * Raised after the action method returns. A handler reads or replaces the `Result`.
	 * @param TMvcActionEventParameter $param the action that ran.
	 */
	public function onAfterAction(TMvcActionEventParameter $param): void
	{
		$this->raiseEvent('onAfterAction', $this, $param);
	}

	// ── Views ─────────────────────────────────────────────────────────────────

	/**
	 * Returns the layout view name, relative to the view path: the one set, else
	 * the `Layout` of the running {@see TMvcService}.
	 * @return string the layout view name, `''` for no layout.
	 */
	public function getLayout(): string
	{
		return $this->_layout ?? $this->getMvcService()?->getLayout() ?? '';
	}

	/**
	 * @param ?string $value the layout view name, `''` for no layout, `null` for the layout of the service.
	 */
	public function setLayout(?string $value): void
	{
		$this->_layout = $value;
	}

	/**
	 * @return string the directory of the views, {@see TMvcView::getDefaultViewPath()} unless set.
	 */
	public function getViewPath(): string
	{
		return $this->_viewPath ?? TMvcView::getDefaultViewPath();
	}

	/**
	 * @param ?string $value the directory of the views, `null` for the default.
	 */
	public function setViewPath(?string $value): void
	{
		$this->_viewPath = $value;
	}

	/**
	 * @return string the directory of the views of this controller: the view path and the controller ID as a path.
	 */
	public function getViewDirectory(): string
	{
		return rtrim($this->getViewPath(), '/\\') . DIRECTORY_SEPARATOR . strtr($this->getID(), '.', DIRECTORY_SEPARATOR);
	}

	/**
	 * @return string the class of the views, {@see TMvcView} by default.
	 */
	public function getViewClass(): string
	{
		return $this->_viewClass;
	}

	/**
	 * @param string $value the class of the views, a {@see TMvcView}.
	 */
	public function setViewClass(string $value): void
	{
		$this->_viewClass = $value;
	}

	/**
	 * Creates a view of this controller with its template variables.
	 * @param string $view the view name, relative to {@see getViewDirectory()}, or to the view path with a leading `/`.
	 * @param array $variables the template variables keyed by name.
	 * @throws TInvalidOperationException when the view file is not found.
	 * @throws TConfigurationException when {@see getViewClass() ViewClass} is not a TMvcView.
	 * @return TMvcView the view.
	 */
	public function createView(string $view, array $variables = []): TMvcView
	{
		$viewPath = $this->getViewPath();
		$file = TMvcView::findViewFile($view, $viewPath, $this->getViewDirectory());
		if ($file === null) {
			throw new TInvalidOperationException('mvcview_file_unknown', $view, $this->getViewDirectory());
		}
		$object = Prado::createComponent($this->getViewClass());
		if (!($object instanceof TMvcView)) {
			throw new TConfigurationException('mvccontroller_viewclass_invalid', $this->getViewClass());
		}
		$object->setController($this);
		$object->setViewPath($viewPath);
		$object->setViewFile($file);
		$object->setTemplateVariables($variables);
		return $object;
	}

	/**
	 * Creates a view inside the layout. The layout view receives the same template
	 * variables and the view as its content.
	 * @param string $view the view name.
	 * @param array $variables the template variables keyed by name.
	 * @param ?string $layout the layout view name, `''` for none, `null` for {@see getLayout()}.
	 * @return TMvcView the layout view, or the view when there is no layout.
	 */
	public function render(string $view, array $variables = [], ?string $layout = null): TMvcView
	{
		$content = $this->createView($view, $variables);
		$layout ??= $this->getLayout();
		if ($layout === '') {
			return $content;
		}
		$layoutView = $this->createView('/' . ltrim($layout, '/'), $variables);
		$layoutView->setContent($content);
		return $layoutView;
	}

	/**
	 * Creates a view without a layout.
	 * @param string $view the view name.
	 * @param array $variables the template variables keyed by name.
	 * @return TMvcView the view.
	 */
	public function renderPartial(string $view, array $variables = []): TMvcView
	{
		return $this->createView($view, $variables);
	}

	// ── Navigation ────────────────────────────────────────────────────────────

	/**
	 * Returns the URL of a route of the running {@see TMvcService}. A name without
	 * a dot that is not a route name is an action of this controller.
	 * @param string $route the route name, `controller.action`, or an action ID of this controller.
	 * @param array $parameters the route parameters and GET variables.
	 * @throws TInvalidOperationException when the running service is not a TMvcService.
	 * @return string the URL.
	 */
	public function createUrl(string $route, array $parameters = []): string
	{
		$service = $this->getMvcService();
		if ($service === null) {
			throw new TInvalidOperationException('mvcservice_required', 'createUrl');
		}
		if (strpos($route, '.') === false && $service->getRouteByName($route) === null) {
			$route = $this->getID() . '.' . $route;
		}
		return $service->constructUrl($route, $parameters);
	}

	/**
	 * Redirects the browser and ends the request.
	 * @param string $url the URL.
	 */
	public function redirect(string $url): void
	{
		$this->getResponse()->redirect($url);
	}
}
