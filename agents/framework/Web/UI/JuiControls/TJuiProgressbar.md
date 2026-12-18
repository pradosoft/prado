# Web/UI/JuiControls/TJuiProgressbar

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [JuiControls](./INDEX.md) / **`TJuiProgressbar`**

## Class Info
**Location:** `framework/Web/UI/JuiControls/TJuiProgressbar.php`
**Namespace:** `Prado\Web\UI\JuiControls`

## Overview
Progress bar widget based on jQuery UI Progressbar. Extends [TActivePanel](../ActiveControls/TActivePanel.md).

`class TJuiProgressbar extends TActivePanel implements IJuiOptions, ICallbackEventHandler`, since 3.3. The constructor sets a [TJuiControlAdapter](TJuiControlAdapter.md); options are a [TJuiControlOptions](TJuiControlOptions.md) object kept in view state (`Options.<Name>="..."` in templates). `getWidget()` returns `'progressbar'`, `getWidgetID()` the client ID; `addAttributesToRender()` emits the `id` and registers an end script `jQuery('#<ID>').progressbar(<options>)`. `raiseCallbackEvent($param)` delegates to the options object, which raises the matching `on*` event.

## Key Properties/Methods

- `getOptions()` - Progressbar options (disabled, max, value)
- `getValidOptions()` - Valid options: disabled, max, value
- `getValidEvents()` - Events: change, complete, create
- `onChange($params)` - Raises OnChange event
- `onComplete($params)` - Raises OnComplete event
- `onCreate($params)` - Raises OnCreate event

## See Also

- [TJuiSlider](TJuiSlider.md)
