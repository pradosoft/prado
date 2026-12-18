# Web/UI/JuiControls/SUMMARY.md

jQuery UI widget wrappers for the Prado framework; each JuiControl configures and initializes a jQuery UI widget with optional AJAX callback support.

## Classes

- **`IJuiOptions`** — Interface: `getOptions()`, `getValidOptions()`, `getValidEvents()`, `getWidget()`, `getWidgetID()`.

- **`TJuiControlAdapter`** — Extends `TActiveControlAdapter`; publishes jQuery UI CSS/JS assets; sets up `TJuiCallbackPageStateTracker`.

- **`TJuiControlOptions`** — Holds validated jQuery widget options (`__set`/`__get`); `toArray()` adds callback handlers; `raiseCallbackEvent()` raises only valid events.

- **`TJuiCallbackPageStateTracker`** — Tracks changes to `JuiOptions` during callbacks.

- **`TJuiDatePicker`** — Extends `TActiveTextBox`; culture-aware date format; no callback events.

- **`TJuiDialog`** — Modal/non-modal popup; `OnOpen`, `OnClose`, `OnBeforeClose`, and other dialog events; content set via child controls.

- **`TJuiSlider`** — Range or single-value slider; `OnSlide`, `OnStop` callbacks.

- **`TJuiAutoComplete`** — Text input with server-provided suggestions; `OnSuggest` sets the suggestion data source.

- **`TJuiDraggable`** — Makes child controls draggable; `OnStop` callback with position.

- **`TJuiDroppable`** — Drop target; `OnDrop` callback with dragged control info.

- **`TJuiSortable`** — Reorderable list; `OnUpdate` callback with new order.

- **`TJuiSelectable`** — Multi-select lasso; `OnStop` callback with selected items.

- **`TJuiResizable`** — Resizable container; `OnStop` callback with new dimensions.

- **`TJuiProgressbar`** — Progress display; `Value` and `Max` properties; `OnComplete` callback.

- **`TJuiEventParameter`**, **`TJuiDialogButton`**, **`TJuiAutoCompleteEventParameter`**, **`TJuiAutoCompleteTemplate`**, **`TJuiSortableTemplate`**, **`TJuiSelectableTemplate`** — Event parameter, dialog button, and repeater item templates.
