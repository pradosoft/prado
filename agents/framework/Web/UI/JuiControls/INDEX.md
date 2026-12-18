# Web/UI/JuiControls/INDEX.md

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / **`JuiControls`**

## Purpose

jQuery UI widget wrappers for the Prado framework. Each JuiControl is a thin PHP class that configures and initializes a jQuery UI widget, with optional AJAX callback support via the `ActiveControls` mechanism.

## Core Infrastructure

- **[`IJuiOptions`](IJuiOptions.md)** — Interface: `getOptions()`, `getValidOptions()`, `getValidEvents()`, `getWidget()`, `getWidgetID()`.

- **[`TJuiControlAdapter`](TJuiControlAdapter.md)** — Extends `TActiveControlAdapter`. Registers the `jqueryui` script package and publishes the jQuery UI CSS (`JuiBaseStyle`). Replaces the state tracker with `TJuiCallbackPageStateTracker` to watch `JuiOptions` changes during callbacks.

- **[`TJuiControlOptions`](TJuiControlOptions.md)** — Holds the widget options of a control (`$control->getOptions()`; `Options.Name` in templates). `__set()`/`__get()` validate names against `getValidOptions()` (`TConfigurationException` otherwise) and convert template strings (`null`, `true`, `false`, numbers, `function...` literals). `toArray()` adds a `Prado.JuiCallback(...)` handler for each valid event that has a handler. `raiseCallbackEvent()` raises only events in `getValidEvents()` (@since 4.3.3).

- **[`TJuiCallbackPageStateTracker`](TJuiCallbackPageStateTracker.md)** — Tracks changes to `JuiOptions` during callbacks so only changed widget options are sent to the client, each encoded with `TJavaScript::encode()`; a removed option is sent as `null`.

- **[`TJuiEventParameter`](TJuiEventParameter.md)** — Callback parameter for Jui events; `$param->DraggableControl`-style properties return the control named by the client ID.

## Controls

| Class | jQuery UI Widget | Notes |
|---|---|---|
| [`TJuiDatePicker`](TJuiDatePicker.md) | `$.datepicker` | Extends `TActiveTextBox`; culture-aware date format; no callback events; the first picker of a page registers the regional defaults |
| [`TJuiDialog`](TJuiDialog.md) | `$.dialog` | Modal/non-modal popup; `OnOpen`, `OnClose`, `OnBeforeClose`, `OnCreate`, `OnFocus`, `OnDrag*`, `OnResize*` callbacks (@since 4.3.3 except `OnOpen`); content set via child controls; buttons are [`TJuiDialogButton`](TJuiDialogButton.md) |
| [`TJuiSlider`](TJuiSlider.md) | `$.slider` | Range or single-value slider; `OnChange`, `OnSlide`, `OnStart`, `OnStop`, `OnCreate` |
| [`TJuiAutoComplete`](TJuiAutoComplete.md) | `$.autocomplete` | Text input with server-provided suggestions; `OnSuggest` fills the data source, `OnSuggestionSelected`; item template [`TJuiAutoCompleteTemplate`](TJuiAutoCompleteTemplate.md), parameter [`TJuiAutoCompleteEventParameter`](TJuiAutoCompleteEventParameter.md) |
| [`TJuiDraggable`](TJuiDraggable.md) | `$.draggable` | Makes the control draggable; `OnCreate`, `OnDrag`, `OnStart`, `OnStop` |
| [`TJuiDroppable`](TJuiDroppable.md) | `$.droppable` | Drop target; `OnDrop` with the dragged control (`DraggableControl`), `OnActivate`, `OnDeactivate`, `OnOut`, `OnOver`, `OnCreate` |
| [`TJuiSortable`](TJuiSortable.md) | `$.sortable` | Reorderable list rendered by a repeater ([`TJuiSortableTemplate`](TJuiSortableTemplate.md)); `OnUpdate`, `OnSort`, `OnReceive`, and other sortable events |
| [`TJuiSelectable`](TJuiSelectable.md) | `$.selectable` | Multi-select lasso list ([`TJuiSelectableTemplate`](TJuiSelectableTemplate.md)); `OnSelected`, `OnUnselected`, `OnStop`, and other events |
| [`TJuiResizable`](TJuiResizable.md) | `$.resizable` | Resizable container; `OnCreate`, `OnResize`, `OnStart`, `OnStop` |
| [`TJuiProgressbar`](TJuiProgressbar.md) | `$.progressbar` | Progress display; `Value` option; `OnChange`, `OnComplete`, `OnCreate` |

## Conventions

- **`ValidOptions`** — Each control defines `getValidOptions()` returning the set of jQuery UI options it accepts. Adding an unknown option throws an exception. When wrapping a new jQuery UI widget, populate this list from the jQuery UI docs.
- **`ValidEvents`** — Each control defines `getValidEvents()` for jQuery UI events that trigger AJAX callbacks (e.g., `slide`, `stop`, `selected`). A callback raises `On<Event>` only for a valid event, and a control needs an `on<Event>` method for each (`TJuiDialog` has them for all of its events since 4.3.3).
- **Option passing** — PHP options are serialized to JavaScript and injected into the jQuery widget initialization call. Set `$control->getOptions()->Key = $value` in PHP or `Options.Key` in `.page`/`.tpl` templates.
- **Client-side class** — The JavaScript side is handled by jQuery UI directly; `ajax3.js` wraps callbacks via `Prado.JuiCallback(id, eventType, event, ui, target)`.

## Gotchas

- JuiControls require jQuery UI CSS to be published — `TJuiControlAdapter` does this automatically, but the theme must be configured.
- `TJuiDatePicker` uses a different date format syntax from `TDatePicker` — jQuery UI uses `yy-mm-dd` style tokens, not ICU patterns. `getValidationPropertyValue()` returns the timestamp (0 included) when the text parses, else the text.
- `TJuiAutoComplete`'s `OnSuggest` handler sets the data source (`setDataSource()`) that the suggestion repeater renders.
- `TJuiDialog` content is rendered server-side; use `TActivePanel` inside the dialog for dynamic content updates.
