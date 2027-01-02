# Web/Mvc/TMvcActionEventParameter

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TMvcActionEventParameter`**

## Class Info
**Location:** `framework/Web/Mvc/TMvcActionEventParameter.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TEventParameter`
**Since:** 4.4.0

## Overview
Carries `Controller`, `ActionID`, `Method`, `Arguments` (settable), `Result` (settable) and `Cancel` through `onBeforeAction` and `onAfterAction`.

## Gotchas
- `Cancel` is read only after `onBeforeAction`.
