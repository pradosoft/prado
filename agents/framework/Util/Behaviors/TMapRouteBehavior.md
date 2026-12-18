# Util/Behaviors/TMapRouteBehavior

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TMapRouteBehavior`**

## Class Info
**Location:** `framework/Util/Behaviors/TMapRouteBehavior.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
TMapRouteBehavior routes changes to Application Parameters to actual functions to affect change. When a specific parameter changes (or any parameter if no specific key is set), the behavior calls a handler callback. Useful for reacting to parameter changes in real-time.

## Key Properties/Methods

Extends [`TBehavior`](../TBehavior.md). Attach it to a [TMap](../../Collections/TMap.md) (typically the application parameters).

- `__construct($parameter, $handler)` - takes the parameter key (null for every key) and a callable handler; a non-callable handler throws `TInvalidDataTypeException` (`maproutebehavior_handler_not_callable`)
- `dyAddItem(?string $key, $value, $callchain)` - with a parameter, calls `handler($value)` when the key equals it; with a null parameter, calls `handler($key, $value)`
- `dyRemoveItem(?string $key, $value, $callchain)` - with a parameter, calls `handler(null)` when the key equals it; with a null parameter, calls `handler($key, null)`
- `getParameter()` / `setParameter($param)` - Gets/sets the parameter key to route (re-keys a live route)

Both dynamic events pass the call on through the chain and return its result.

## See Also

- [TMapLazyLoadBehavior](./TMapLazyLoadBehavior.md)
- [TMap](../../Collections/TMap.md)
