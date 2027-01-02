# Web/Mvc/TMvcView

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TMvcView`**

## Class Info
**Location:** `framework/Web/Mvc/TMvcView.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TTemplateControl`
**Since:** 4.4.0

## Overview
A view: a template file with template variables. `renderView($writer)` renders as a control when the view is in a page, through a new `PageClass` page when `getRequiresPage()` is true, and through `renderStateless()` otherwise. `getRequiresPage()` reads the parsed template items: an item with `TPL_PROPS` and without `TPL_PREFIX` is a `<com:>` tag; the `Content` view is checked too.

`findViewFile($name, $viewPath, $contextPath)` maps a name to `*.tpl`. `setViewName()` resolves a name against the template directory of the owning template control, which makes `<com:TMvcView ViewName="_form" />` work inside another view. `getDefaultViewPath()` is the running `TMvcService`'s, else the `TMvcModule`'s, else `Application.Views`. `createUrl()` delegates to the controller or the service. `renderToString()` captures `renderView()`.

## Gotchas
- The short name `TView` belongs to `Prado\Web\UI\WebControls\TView` of `TMultiView`; this class is `TMvcView`.
- `renderStateless()` throws `mvcview_page_required` for a control child; `getRequiresPage()` exists to avoid reaching that.
- A view template directive sets view properties, for example `<%@ ViewStateMode="Disabled" %>` or `PageClass`.
- A template class other than `TTemplate` is taken to hold controls, since its items cannot be read.
