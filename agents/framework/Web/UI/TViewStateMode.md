# Web/UI/TViewStateMode

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TViewStateMode`**

**Location:** `framework/Web/UI/TViewStateMode.php`
**Namespace:** `Prado\Web\UI`
**Since:** 4.4.0

## Overview
The `TEnumerable` for [TControl](./TControl.md)`::ViewStateMode`: whether a control and its descendants keep view state.

| Value | View state of the control |
|---|---|
| `Inherit` | as its parent (default); a control without a parent keeps view state |
| `Enabled` | kept, whatever its ancestors say |
| `Disabled` | not kept |

## Rules
- The nearest of a control and its ancestors that is `Enabled` or `Disabled`, or has `EnableViewState` off, decides.
- `EnableViewState="false"` on a control turns off its own view state in every mode. A descendant set to `Enabled` keeps view state again.
- Control state (`setControlState()`) is kept in every mode.
- Set the mode in the template or before the page state loads; the same mode must hold when the state is saved and when it is loaded.

## Stateless page, stateful control
```
<%@ ViewStateMode="Disabled" %>
<com:TForm>
	<com:TTextBox ID="Search" />                           <!--- posts its text, keeps no view state --->
	<com:TDataGrid ID="Grid" ViewStateMode="Enabled" />    <!--- keeps its view state --->
</com:TForm>
```
Every control still runs its lifecycle, loads posted data, and raises events. Only the persisted view state changes.
