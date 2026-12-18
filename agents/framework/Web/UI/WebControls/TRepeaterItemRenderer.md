# Web/UI/WebControls/TRepeaterItemRenderer

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TRepeaterItemRenderer`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TRepeaterItemRenderer.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TRepeaterItemRenderer is a convenient base class for defining item renderers specific to TRepeater. It extends TItemDataRenderer and implements event bubbling for the OnCommand event, wrapping command parameters with item information.

## Key Properties/Methods

- `bubbleEvent($sender, $param)` - For a `TCommandEventParameter`, raises a bubble event carrying a `TRepeaterCommandEventParameter` (this renderer as the item, `$sender` as the command source) and returns `true`; otherwise returns `false` so the event keeps bubbling. `@since 3.1.0`

## See Also

- [TItemDataRenderer](./TItemDataRenderer.md)
- [TRepeater](./TRepeater.md)
- [TRepeaterCommandEventParameter](./TRepeaterCommandEventParameter.md)
