# Web/Mvc/INDEX.md

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / **`Mvc`**

## Purpose

A model-view-controller layer beside the page service. `TMvcService` resolves a request to a `TController` action; the action returns a `TMvcView`, text, or JSON data. Views are PRADO templates, so one template mixes render-only `<x:>` elements with stateful `<com:>` controls, and each view runs with or without a page. **Since 4.4.0.** Everything here is built on the `TTemplate` parser behaviors, template variables and `TControl.ViewStateMode`; `TTemplate` itself has no MVC code.

## Participation levels

| Template tag | Lifecycle | Events | View state |
|---|---|---|---|
| `<x:Type>` (`TElement`) | none, renders only | no | no |
| `<com:Type>` under `ViewStateMode="Disabled"` | full | yes | no |
| `<com:Type>` | full | yes | yes |

A view whose templates hold no `<com:>` tag renders without a page (`TMvcView::renderStateless()`). A view with one is hosted by a `TMvcPage` and runs the page lifecycle. The choice is per view, and inside a hosted view per control.

## Classes

- **[TMvcService](TMvcService.md)** — The `TService`. Reads `<controller>`, `<route>` and `<authorization>` configuration, matches declared routes (path first, verb second), falls back to the `controller.action` convention under `ControllerNamespace`, merges authorization rules at `init()`, runs the action and writes its result. `constructUrl()` is reverse routing. Raises `onPreRunController`.
- **[TController](TController.md)** — Base controller (`TApplicationComponent`). Convention actions are `action<Name>` methods; a `#[TMvcRoute]` method of any name is an action. Binds typed arguments from path parameters and request values, raises `onBeforeAction` / `onAfterAction`, creates views with `render()` / `renderPartial()`.
- **[TMvcRoute](TMvcRoute.md)** — The PHP attribute declaring verbs, pattern, constraints and route name of a controller method; on a class, the pattern prefix.
- **[TMvcRoutePattern](TMvcRoutePattern.md)** — One declared route, a `TRestRoutePattern` with `Controller` and `Action` accessors.
- **[TMvcActionEventParameter](TMvcActionEventParameter.md)** — Parameter of the action events: `Arguments`, `Result`, `Cancel`.
- **[TMvcView](TMvcView.md)** — A view (`TTemplateControl`): a template file, template variables, an optional content view for layouts. `renderView()` picks stateless or hosted rendering by `getRequiresPage()`. Also usable as `<com:TMvcView ViewName="..."/>`.
- **[TMvcPage](TMvcPage.md)** — The `TPage` that hosts a view with controls; `Controller` is the target of `OnClick="@method"` handlers.
- **[TMvcTemplateBehavior](TMvcTemplateBehavior.md)** — The `TTemplate` class behavior: adds the `x` tag prefix, validates and instantiates elements, rewrites `@method` event handlers to `Page.Controller.method`.
- **[TMvcModule](TMvcModule.md)** — Application module that attaches the template behavior for every service and holds the default `ViewPath` and `TagPrefix`.
- **[TElement](TElement.md)** — Base class of a render-only element. Attributes are properties; expression attributes are re-evaluated at each render; the body is rendered by `renderBody()`.
- **[TElementHost](TElementHost.md)** — The `TControl` standing in the tree for an element whose body holds `<com:>` controls.
- **[TIf](TIf.md)**, **[TForEach](TForEach.md)**, **[TPartial](TPartial.md)**, **[TViewContent](TViewContent.md)** — Built-in elements: conditional body, repeated body with item and key template variables, an included render-only view, the layout placeholder of the content view.

## Conventions

- **Routing order.** Declared routes first, in declaration order. Convention routing runs only when no declared path matched; a declared path matched by another verb is `405` with `Allow` and does not fall through.
- **Convention route grammar.** `''` → default controller and action; one segment → controller with the default action; two or more → the last segment is the action and the rest is the controller path (`admin.post.edit` → `Admin\PostController::actionEdit`). Each segment matches `TController::ID_PATTERN` (lowercase words of letters and digits, each starting with a letter, joined by `-`). `nameToID()` starts a word at every capital, so IDs and names round-trip (`edit-a-note` ↔ `EditANote`); an acronym is written `HtmlPage`. The class must exist under `ControllerNamespace`, extend `TController` and not be abstract.
- **Only marked methods are actions.** A URL reaches an `action`-prefixed method or a method with a declared route. Event handlers and helpers of a controller are plain public methods.
- **Authorization levels.** Service rules apply to every request, controller rules to every action of the class, route rules to that declared route.
- **Declared routes are exclusive.** A method that a declared route names is a `404` by its convention route, so the verbs and rules of the declaration cannot be passed by.
- **Route names.** A declared route is named `controllerID.actionID` unless its attribute names it, so `constructUrl('post.view', ...)` returns the declared URL when one exists and the convention URL otherwise.
- **The route path** is `TMvcService::getRoutePath()`, the same rule as `TRestService`. The convention route is the service parameter, or the route path with `/` read as `.`.
- **Arguments.** Path parameters win over request values of the same name. A missing or ill-typed value is a `400` `THttpException`.
- **Errors** go to the application error handler as for pages; the service writes no error body of its own.
- **Views.** `ViewPath/<controller ID as path>/<view>.tpl`; a leading `/` is relative to `ViewPath`. View names match `TMvcView::VIEW_NAME_PATTERN`, which admits no dot and no `..`.
- **Layouts.** The layout view gets the same variables as the content view and the content view as `Content`; `<x:TViewContent />` places it, inside the layout's `<com:TForm>` when the view has controls.
- **Expression timing.** In a stateless view and in any element, `<%= %>` and `<%: %>` are evaluated at render. In a hosted view, top-level expression tags are evaluated at PreRender as in any page; a control attribute written `<%= %>` is applied at PreRender and overwrites posted input, so an initial value of an input is written `<%! %>`.
- **Post backs in a hosted view** are requests to the URL of the action: the action runs again, renders the view again, and the page raises the events. `OnClick="@save"` calls `save($sender, $param)` on the controller.
- **The template behavior is process-wide.** `TMvcModule::init()` or `TMvcService::init()` attaches it to the `TTemplate` class. The template cache holds parsed templates with its results; clear the cache after changing `TagPrefix`. Tests detach it with `TMvcTemplateBehavior::detachFromTemplates()`.
- **Tests** live in `tests/unit/Web/Mvc/`, with fixture views under `views/` and convention controllers under `Controllers/`.

## Open points

- `TAuthManager` redirects an unauthorized page request to the login page; an unauthorized MVC request ends with `401` and no redirect. A `LoginRoute` is not implemented.
- A layout cannot have a layout.
- `TIf` has no else branch, and elements have no data binding (`<%# %>`).
- Running a controller action inside a page (a view component) is not implemented; a page includes views with `<x:TPartial>` and `<com:TMvcView>`.
- Live updates over `belisoful/prado-websocket` are not wired; nothing here needs a persistent connection.
