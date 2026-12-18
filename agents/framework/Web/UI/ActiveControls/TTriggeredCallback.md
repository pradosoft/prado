# Web/UI/ActiveControls/TTriggeredCallback

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TTriggeredCallback`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TTriggeredCallback.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Abstract base class for triggered callback controls. Observes a server control and triggers callback requests when specific events or conditions occur on that control.

## Key Properties/Methods

- `getControlID()` / `setControlID($value)` - ID of the control to observe (view state; default `''`)
- `getTargetControl()` (protected) - Returns the client ID of the control found by `findControl()`; if none is found it returns the raw ID as an HTML element ID, and throws `TConfigurationException` (`ttriggeredcallback_invalid_controlid`) when the ID is empty
- `getTriggerOptions()` (protected) - Returns `['ID' => ClientID, 'EventTarget' => UniqueID, 'ControlID' => target client ID]`; subclasses extend it

Declaration: `abstract class TTriggeredCallback extends TCallback`, since 3.1.

## See Also

- [TTimeTriggeredCallback](./TTimeTriggeredCallback.md), [TValueTriggeredCallback](./TValueTriggeredCallback.md), [TEventTriggeredCallback](./TEventTriggeredCallback.md)
