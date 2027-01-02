# Web/Mvc/TIf

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TIf`**

## Class Info
**Location:** `framework/Web/Mvc/TIf.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TElement`
**Since:** 4.4.0

## Overview
Renders its body when `Test` is true. A string value is read with `TPropertyValue::ensureBoolean()`; any other value by PHP truth.

## Gotchas
- No else branch. Controls in the body exist and run their lifecycle whatever `Test` is.
