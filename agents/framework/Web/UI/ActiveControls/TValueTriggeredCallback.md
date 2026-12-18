# Web/UI/ActiveControls/TValueTriggeredCallback

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TValueTriggeredCallback`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TValueTriggeredCallback.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Triggers callback requests when a control property value changes. Polls the property every specified interval seconds and fires a callback when the value differs from the previous check. Supports decay rate to increase polling interval linearly when no changes are observed.

## Key Properties/Methods

- `getPropertyName()` / `setPropertyName($value)` - Property to observe (default `''`)
- `getInterval()` / `setInterval($value)` - Polling interval in seconds, float (default 1)
- `getDecayRate()` / `setDecayRate($value)` - Linear interval increase when no changes are observed, float (default 0); a negative value throws `TConfigurationException` (`callback_decay_be_not_negative`)
- `getTriggerOptions()` (protected) - Adds `PropertyName`, `Interval` and `Decay` to the parent options
- `render($writer)` - Renders the parent, then registers the callback client script with the trigger options
- `getClientClassName()` (protected) - Returns `Prado.WebUI.TValueTriggeredCallback`

Declaration: `class TValueTriggeredCallback extends TTriggeredCallback`, since 3.1.

## See Also

- [TTriggeredCallback](./TTriggeredCallback.md), [TTimeTriggeredCallback](./TTimeTriggeredCallback.md), [TEventTriggeredCallback](./TEventTriggeredCallback.md)
