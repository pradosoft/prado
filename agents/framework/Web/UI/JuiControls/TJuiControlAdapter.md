# Web/UI/JuiControls/TJuiControlAdapter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [JuiControls](./INDEX.md) / **`TJuiControlAdapter`**

## Class Info
**Location:** `framework/Web/UI/JuiControls/TJuiControlAdapter.php`
**Namespace:** `Prado\Web\UI\JuiControls`

## Overview
`class TJuiControlAdapter extends TActiveControlAdapter`, since 3.3. Base adapter class for jQuery UI widget controls. Publishes jQuery UI CSS/JS assets and sets up TJuiCallbackPageStateTracker to track JuiOptions changes during callbacks.

## Key Properties/Methods

- Constants: `CSS_PATH = 'themes'`, `BASE_CSS_FILENAME = 'jquery-ui.css'`
- `setJuiBaseStyle($value)` / `getJuiBaseStyle()` - jQuery UI theme name, kept in the control's view state under `JuiBaseStyle` (default `'base'`)
- `publishJuiStyle($file)` - Registers `themes/<JuiBaseStyle>/<file>` from the `jquery-ui` Prado script asset as a style sheet (once) and returns its URL
- `getAssetUrl($file = '')` (protected) - Joins the `jquery-ui` script asset URL with `$file`
- `onInit($param)` - Replaces the default state tracker with `TJuiCallbackPageStateTracker` (`setStateTracker('TJuiCallbackPageStateTracker')`)
- `onPreRender($param)` - Registers the `jqueryui` Prado script and publishes `jquery-ui.css`
- `loadState()` - Calls the parent, then re-attaches the control to its `TJuiControlOptions` because the options do not keep the control across view state serialization

## See Also

- [TJuiCallbackPageStateTracker](TJuiCallbackPageStateTracker.md)
- [TJuiControlOptions](TJuiControlOptions.md)
