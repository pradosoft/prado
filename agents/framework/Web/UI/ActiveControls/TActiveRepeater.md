# Web/UI/ActiveControls/TActiveRepeater

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveRepeater`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveRepeater.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TRepeater for data-bound lists using callbacks instead of postbacks. Supports surrounding container tag configuration and automatic pager rendering when data source changes.

## Key Properties/Methods

- `__construct()` - Sets a `TActiveControlAdapter` as the adapter
- `getActiveControl()` - Returns the [TBaseActiveControl](./TBaseActiveControl.md) options
- `setDataSource($value)` - Sets the data source; when the client side can be updated it also registers every `TActivePager` whose `ControlToPaginate` is this repeater's ID (private `renderPager()`) and registers the repeater for rendering
- `getSurroundingTag()` / `setSurroundingTag($value)` - Container tag (default `'div'`, stored in the protected `$_surroundingTag`)
- `getSurroundingTagID()` - Returns `<ClientID>_Container`
- `render($writer)` - After pre-render, renders the surrounding tag with the repeater (private `renderRepeater()`) and replaces the container content on the client; before pre-render it registers with the page adapter for deferred rendering

Declaration: `class TActiveRepeater extends TRepeater implements IActiveControl, ISurroundable`, since 3.1.9.

## See Also

- `TRepeater`, [TActivePager](./TActivePager.md), `ISurroundable`
