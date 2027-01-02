# Web/Mvc/TMvcModule

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TMvcModule`**

## Class Info
**Location:** `framework/Web/Mvc/TMvcModule.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TModule`
**Since:** 4.4.0

## Overview
Attaches `TMvcTemplateBehavior` with `TagPrefix` at `init()`, so page templates accept `<x:>` elements. `ViewPath` (a directory or a namespace such as `Application.Views`) is the default view directory of `TMvcService` and of views created outside a controller. `getInstance()` returns the module of the running application; `resolveViewPath()` validates a view path.

## Gotchas
- Optional for an application that runs only `TMvcService`.
- `getInstance()` is backed by a static weak reference set in `init()`.
