# Web/UI/ActiveControls/TCallbackPageStateTracker

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TCallbackPageStateTracker`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TCallbackPageStateTracker.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Tracks viewstate changes during callback to enable fine-grained client-side updates. Tracks properties like Visible, Enabled, Attributes, Style, TabIndex, ToolTip, and AccessKey, then calls corresponding client-side update handlers when changes are detected.

## Key Properties/Methods

- `trackChanges()` - Captures current viewstate values
- `respondToChanges()` - Calls handlers for detected changes
- `getStatesToTrack()` - Returns TMap of states being tracked
- `updateVisible($visible)`, `updateEnabled($enable)` - Client update handlers
- `updateStyle($style)`, `updateAttributes($attributes)` - Client update handlers; `updateAttributes()` sets each attribute and removes one whose value is null (the diff reports a removed attribute as null)

## See Also

- [TViewStateDiff](./TViewStateDiff.md), [TActiveControlAdapter](./TActiveControlAdapter.md)

## Change Log

- 4.3.3 — An attribute removed from a control in a callback is removed on the client (#1666).
