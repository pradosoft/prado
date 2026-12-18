# Web/UI/ActiveControls/TActiveClientScript

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveClientScript`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveClientScript.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TClientScript. Can render itself during AJAX callbacks, making JavaScript variables and functions available to the page. Scripts execute after DOM modifications are complete when rendered during callback.

## Key Properties/Methods

- `renderCustomScriptFile($writer)` (protected) - When `ScriptUrl` is set: during a callback registers the file once through the page `TClientScriptManager` (id `<ClientID>_custom`); otherwise writes a `<script src>` tag
- `renderCustomScript($writer)` (protected) - When the control has children: during a callback renders them wrapped in CDATA comments and passes them to `getCallbackClient()->appendScriptBlock()`; otherwise writes an inline `<script>` block

Declaration: `class TActiveClientScript extends TClientScript`, since 3.2.

## See Also

- `TClientScript`, [TActivePageAdapter](./TActivePageAdapter.md)
