# Web/Mvc/TMvcRoutePattern

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TMvcRoutePattern`**

## Class Info
**Location:** `framework/Web/Mvc/TMvcRoutePattern.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TRestRoutePattern`
**Since:** 4.4.0

## Overview
One declared route. `Controller` and `Action` alias the `Resource` and `Method` of the REST route; matching, verbs, reverse routing and authorization rules are inherited.

## Gotchas
- `Action` is the method name, not the action ID; `TController::methodToActionID()` converts.
