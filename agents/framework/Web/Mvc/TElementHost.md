# Web/Mvc/TElementHost

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TElementHost`**

## Class Info
**Location:** `framework/Web/Mvc/TElementHost.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TControl`
**Since:** 4.4.0

## Overview
Stands in the control tree for an element whose body holds `<com:>` controls. The body items are its child controls; `render()` delegates to the element, and the element's `renderBody()` renders the children. It is not a naming container.

## Gotchas
- Created only by `TMvcTemplateBehavior` for items marked `TPL_HAS_COMPONENTS`.
