# Web/Mvc/TMvcPage

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TMvcPage`**

## Class Info
**Location:** `framework/Web/Mvc/TMvcPage.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TPage`
**Since:** 4.4.0

## Overview
Hosts a `TMvcView` with controls. It has no template; the view is its only child, and the layout view supplies `<com:THead>` and `<com:TForm>`. `Controller` is the controller that rendered the view, the target of `Page.Controller.method` handlers written `@method` in the template.

## Gotchas
- The page CSRF check of `TPage` applies to post backs of a hosted view independently of `TMvcService.EnableCsrfValidation`.
- The action runs before the page lifecycle on every request, post backs included, so model loading in the action is available to the handlers.
