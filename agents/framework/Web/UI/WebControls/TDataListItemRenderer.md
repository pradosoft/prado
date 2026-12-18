# Web/UI/WebControls/TDataListItemRenderer

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TDataListItemRenderer`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TDataListItemRenderer.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TDataListItemRenderer is a convenient base class for item renderers in TDataList. Extends `TItemDataRenderer` and implements `IStyleable` (since 3.1.0). It renders as a `span` by default (override the protected `getTagName()`; an empty tag name renders only the contents), and the style is a `TTableItemStyle` created on demand.

## Key Properties/Methods

- Extends TItemDataRenderer
- `createStyle()` - Creates TTableItemStyle
- `getStyle()` / `clearStyle()` - Style management
- `getHasStyle()` - Whether a style has been created
- `bubbleEvent()` - Wraps command events in a `TDataListCommandEventParameter` (this renderer as item) and bubbles them
- `render()` / `renderBeginTag()` / `renderContents()` / `renderEndTag()` - Rendering

## See Also

- [TDataList](./TDataList.md)
- [TItemDataRenderer](./TItemDataRenderer.md)
