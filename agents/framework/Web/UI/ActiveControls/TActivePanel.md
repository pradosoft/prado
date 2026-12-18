# Web/UI/ActiveControls/TActivePanel

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActivePanel`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActivePanel.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TPanel. Allows client-side content updates during callback response via the `render()` method. Supports deferred rendering when render() is called before OnPreRender.

## Key Properties/Methods

- `__construct()` - Sets a `TActiveControlAdapter` as the adapter
- `render($writer)` - After pre-render, renders the panel and replaces its client-side content with `getCallbackClient()->replaceContent()`; before pre-render (e.g. called from an `OnCallback` handler with `$param->getNewWriter()`) it registers the panel with the page adapter for deferred rendering and disables `EnableUpdate` on all nested active controls, since the whole content is replaced
- `addAttributesToRender($writer)` (protected) - Always renders the `id` attribute
- `getActiveControl()` - Returns the [TBaseActiveControl](./TBaseActiveControl.md) options

Declaration: `class TActivePanel extends TPanel implements IActiveControl`, since 3.1.

## See Also

- `TPanel`, [TCallbackClientScript](./TCallbackClientScript.md)
