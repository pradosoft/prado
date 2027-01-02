# Web/Mvc/TController

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TController`**

## Class Info
**Location:** `framework/Web/Mvc/TController.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TApplicationComponent`
**Since:** 4.4.0

## Overview
Base class of a controller. `runAction($actionID, $parameters)` runs a convention action; `runMethod($method, $parameters, $actionID)` runs any public instance method as an action. Both bind arguments, raise `onBeforeAction`, call the method unless a handler set `Cancel`, and raise `onAfterAction`.

Static: `idToName()`, `nameToID()` (a word starts at every capital, so `EditANote` ↔ `edit-a-note` round-trips and `HTMLPage` is `h-t-m-l-page`), `methodToActionID()`, `getRouteDeclarations()` (the `#[TMvcRoute]` attributes up the parent classes, or an override returning a table), `getRoutePrefix()`.

Views: `createView($view, $variables)`, `render($view, $variables, $layout)` (content view inside the layout view), `renderPartial()`; `Layout` (`null` inherits the service's, `''` is none), `ViewPath`, `ViewDirectory`, `ViewClass`. Navigation: `createUrl($route, $parameters)` (a bare action ID is an action of this controller), `redirect($url)`.

## Gotchas
- A cancelled action returns the `Result` a before-action handler set, and `onAfterAction` is not raised.
- `isset()` decides whether a request value is present, so a `null` value counts as missing and an empty string is a value (`400` for `int`).
- A parameter typed as a class other than the request, response or route needs a default or a nullable type; otherwise `mvccontroller_parameter_unbound`.
- `getID()` defaults to the class short name; `TMvcService` sets the namespaced ID (`admin.post`), which is also the view subdirectory.
