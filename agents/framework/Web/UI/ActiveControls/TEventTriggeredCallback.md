# Web/UI/ActiveControls/TEventTriggeredCallback

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TEventTriggeredCallback`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TEventTriggeredCallback.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Triggers callback requests when a specific DOM event occurs on a control. For example, can fire a callback when a user types in a textbox or moves focus. Optionally prevents the default event action.

## Key Properties/Methods

- `getEventName()` / `setEventName($value)` - Client-side event name to listen for. The client option is the lower-case name without an `on` prefix in any letter case (`online` is a DOM event and keeps it); an unset (empty) name sends no `EventName` option and the client chooses its default event
- `getPreventDefaultAction()` / `setPreventDefaultAction($value)` - Stop default event behavior
- `getClientClassName()` - Returns `Prado.WebUI.TEventTriggeredCallback`

## See Also

- [TTriggeredCallback](./TTriggeredCallback.md), [TTimeTriggeredCallback](./TTimeTriggeredCallback.md), [TValueTriggeredCallback](./TValueTriggeredCallback.md)

## Change Log

- 4.3.3 — An unset `EventName` is left to the client, `online` keeps its name, and an `on` prefix is stripped in any letter case (#1660, #1666).
