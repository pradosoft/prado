# Web/Mvc/TMvcService

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TMvcService`**

## Class Info
**Location:** `framework/Web/Mvc/TMvcService.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TService`
**Since:** 4.4.0

## Overview
Serves requests through controllers and views. `init()` attaches `TMvcTemplateBehavior` when nothing attached it, loads the configuration, resolves the request, and merges the authorization rules of the service, the controller class and the declared route into the application rules. `run()` checks the CSRF token when `EnableCsrfValidation` is on, throws `404` or `405`, creates the controller, raises `onPreRunController`, runs the action with `PathParameters + request items`, and calls `sendResult()`.

| Property | Default | Meaning |
|---|---|---|
| `ControllerNamespace` | `Application\Controllers` | namespace of convention controllers |
| `DefaultController` / `DefaultAction` | `home` / `index` | IDs of a request without them |
| `ConventionRouting` | `true` | read an unmatched request as `controller.action` |
| `ViewPath` | module's, else `Application.Views` | directory of views |
| `Layout` | `''` | layout view name of controllers without one |
| `BasePath` | `''` | path prefix of declared routes |

A method that a declared route names is a `404` by its convention route (`getHasDeclaredRoute($class, $method)`), so the verbs and rules of a declaration cannot be passed by.

Key methods: `getRoutePath()`, `getConventionRoute()`, `getControllerClassOf($id)`, `getControllerIDOf($class)`, `constructUrl($route, $parameters)`, `getRouteByName()`, `getAllowedVerbs()`, `sendResult()`.

## Gotchas
- Resolution happens in `init()`, before authorization; the controller object is created in `run()`. A convention action is looked up when the controller runs, so an unknown action of an existing controller is a `404` from `TController::runAction()`.
- `class_exists()` autoloads a class named from the URL; `TController::ID_PATTERN` and `ControllerNamespace` bound the name. The class is stored under its reflected name, so controller rules follow the class under an alias.
- `sendResult()` writes JSON for arrays, `JsonSerializable` and `stdClass`; any other object that is not `IRenderable` or `Stringable` throws `mvcservice_result_invalid`.
- The `Allow` header of a `405` is appended before the exception is thrown; the error handler decides whether it survives.
