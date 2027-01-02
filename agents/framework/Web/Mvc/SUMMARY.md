# Web/Mvc/SUMMARY.md

Model-view-controller layer beside the page service, built on the `TTemplate` parser behaviors. **Since 4.4.0.**

## Classes

- **`TMvcService`** — `TService` that routes a request to a controller action (declared `#[TMvcRoute]` routes, then the `controller.action` convention), merges authorization rules and writes the action result.
- **`TController`** — Base controller: `action<Name>` methods, typed argument binding, `onBeforeAction` / `onAfterAction`, `render()` / `renderPartial()`, `createUrl()`.
- **`TMvcView`** / **`TMvcPage`** — A template view with variables and layout content; rendered without a page, or hosted by `TMvcPage` when it holds `<com:>` controls.
- **`TMvcTemplateBehavior`** / **`TMvcModule`** — Add the `<x:>` element prefix and `@method` controller handlers to every template.
- **`TElement`**, **`TElementHost`**, **`TIf`**, **`TForEach`**, **`TPartial`**, **`TViewContent`** — Render-only template elements.
- **`TMvcRoute`**, **`TMvcRoutePattern`**, **`TMvcActionEventParameter`** — Route attribute, compiled route, action event parameter.
