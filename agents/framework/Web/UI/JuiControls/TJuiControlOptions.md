# Web/UI/JuiControls/TJuiControlOptions

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [JuiControls](./INDEX.md) / **`TJuiControlOptions`**

## Class Info
**Location:** `framework/Web/UI/JuiControls/TJuiControlOptions.php`
**Namespace:** `Prado\Web\UI\JuiControls`

## Overview
Helper class that collects jQuery UI widget options for a control. The control must implement IJuiOptions. Options are validated against the control's getValidOptions() array. Options and event handlers are serialized to JavaScript for the jQuery UI widget; only the options array is serialized into viewstate (`__sleep()`).

## Key Properties/Methods

- `__construct($control)` / `setControl($control)` - Bind to the owning [IJuiOptions](IJuiOptions.md) control
- `__set($name, $value)` / `__get($name)` - Set or read an option by name (case-insensitive); an option that is not in `getValidOptions()` throws `TConfigurationException` (`juioptions_option_invalid`). A string value, as a template gives it, is converted: `null`, `true`, and `false` in any case become those values, a numeric string becomes a number, and a string starting with `function` becomes a `TJavaScriptLiteral`. Any other value (an array, null) is stored as is
- `toArray()` - Returns the options plus a `Prado.JuiCallback(...)` handler for each valid event that has an `on<Event>` handler
- `raiseCallbackEvent($param)` - Raises the control's `On<Event>` with a [TJuiEventParameter](TJuiEventParameter.md). Only an event in the control's `getValidEvents()` is raised; the client-supplied event name is otherwise ignored

## See Also

- [IJuiOptions](IJuiOptions.md)
- [TJuiControlAdapter](TJuiControlAdapter.md)

## Change Log

- 4.3.3 — `raiseCallbackEvent()` raises only an event of the control's `getValidEvents()`; a forged callback could raise any `On*` event with a handler, such as `OnLoad` (#1671).
- 4.3.3 — `__set()` stores an option value that is not a string as is; an array or null value raised an error (#1668).
