# Web/Mvc/TPartial

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TPartial`**

## Class Info
**Location:** `framework/Web/Mvc/TPartial.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TElement`
**Since:** 4.4.0

## Overview
Renders another view in place without a layout. `View` names it (relative to the directory of the including template, or to the view path with a leading `/`); every other attribute is a template variable of that view, with the written case.

## Gotchas
- The included view must be render-only; a view with controls throws `mvcview_partial_controls` and is included with `<com:TMvcView ViewName="..."/>`.
- The view is created at each render, inside a loop as well.
