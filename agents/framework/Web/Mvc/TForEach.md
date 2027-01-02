# Web/Mvc/TForEach

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TForEach`**

## Class Info
**Location:** `framework/Web/Mvc/TForEach.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TElement`
**Since:** 4.4.0

## Overview
Renders its body once per item of `Items`, setting the template variables named by `As` (default `item`) and `KeyAs` on the template control, and restoring the previous variables afterwards, also when the body throws.

## Gotchas
- `getAllowControls()` is false: a control cannot repeat; use `TRepeater`.
- Requires a template owned by a `TTemplateControl`.
