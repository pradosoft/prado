# Web/UI/JuiControls/TJuiSlider

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [JuiControls](./INDEX.md) / **`TJuiSlider`**

## Class Info
**Location:** `framework/Web/UI/JuiControls/TJuiSlider.php`
**Namespace:** `Prado\Web\UI\JuiControls`

## Overview
Slider widget based on jQuery UI Slider. Extends [TActivePanel](../ActiveControls/TActivePanel.md). Can be used for single or range values.

`class TJuiSlider extends TActivePanel implements IJuiOptions, ICallbackEventHandler`, since 4.0. The constructor sets a [TJuiControlAdapter](TJuiControlAdapter.md); options are a [TJuiControlOptions](TJuiControlOptions.md) object kept in view state (`Options.<Name>="..."` in templates). `getWidget()` returns `'slider'`, `getWidgetID()` the client ID; `addAttributesToRender()` emits the `id` and registers an end script `jQuery('#<ID>').slider(<options>)`. `raiseCallbackEvent($param)` delegates to the options object, which raises the matching `on*` event.

## Key Properties/Methods

- `getOptions()` - Slider options (min, max, step, value, orientation, etc.)
- `getValidOptions()` - Valid options: animate, classes, disabled, max, min, orientation, range, step, value, values
- `getValidEvents()` - Events: change, create, slide, start, stop
- `onChange($params)` - Raises OnChange event
- `onSlide($params)` - Raises OnSlide event
- `onStart($params)` - Raises OnStart event
- `onStop($params)` - Raises OnStop event
- `onCreate($params)` - Raises OnCreate event

The current value is read in a handler from `$param->getCallbackParameter()->value` (a [TJuiEventParameter](TJuiEventParameter.md)).

## See Also

- [TJuiEventParameter](TJuiEventParameter.md)
