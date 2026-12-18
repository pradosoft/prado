# Web/UI/JuiControls/TJuiCallbackPageStateTracker

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [JuiControls](./INDEX.md) / **`TJuiCallbackPageStateTracker`**

## Class Info
**Location:** `framework/Web/UI/JuiControls/TJuiCallbackPageStateTracker.php`
**Namespace:** `Prado\Web\UI\JuiControls`

## Overview
Extends TCallbackPageStateTracker to track changes to JuiOptions during callbacks. When options change server-side, registers JavaScript to update the jQuery UI widget options on the client.

## Key Properties/Methods

- `addStatesToTrack()` - Adds JuiOptions to tracked states
- `updateJuiOptions($options)` - Updates widget options via JavaScript. Each value is encoded with `TJavaScript::encode()`: a string is quoted and escaped, an array becomes a JavaScript array or object, a `TJavaScriptLiteral` stays code, and `null` (an option the [diff](../ActiveControls/TMapCollectionDiff.md) reports as removed) is sent as `null`

## See Also

- [TJuiControlAdapter](TJuiControlAdapter.md)
- [TJuiControlOptions](TJuiControlOptions.md)

## Change Log

- 4.3.3 — `updateJuiOptions()` encodes each changed option with `TJavaScript::encode()`; an array option threw and a quote in a string broke the script (#1550).
- 4.3.3 — An option removed server-side is sent to the client as `null` (#1668).
