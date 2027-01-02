# Web/Mvc/TMvcRoute

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TMvcRoute`**

## Class Info
**Location:** `framework/Web/Mvc/TMvcRoute.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** final PHP attribute, `TARGET_CLASS | TARGET_METHOD | IS_REPEATABLE`
**Since:** 4.4.0

## Overview
Declares the route of a controller method: `verbs`, `pattern`, `parameters`, `name`, `query`, with the meaning of `TRestRoute`. On a class, `pattern` is the prefix of its method patterns. The default name is `controllerID.actionID`.

## Gotchas
- Only a registered `<controller>` has its attributes read; convention routing needs no registration.
- Inheritance is resolved by `TController::getRouteDeclarations()` and `getRoutePrefix()`.
