# Web/Mvc/TViewContent

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [Mvc](INDEX.md) / **`TViewContent`**

## Class Info
**Location:** `framework/Web/Mvc/TViewContent.php`
**Namespace:** `Prado\Web\Mvc`
**Kind:** `TElement`
**Since:** 4.4.0

## Overview
The layout placeholder. `getTemplateObject()` returns `TMvcView::getContent()` of the layout view, so the content view itself is added to the parent of the tag: as a nested view in stateless rendering, as a child control in a hosted page.

## Gotchas
- Stands for an empty string without a content or outside a `TMvcView` template.
- Inside another element the content view is a body item of that element. `TMvcTemplateBehavior::enclosesContentControls()` hosts the element when the content view holds controls; `TForEach` refuses such a content.
