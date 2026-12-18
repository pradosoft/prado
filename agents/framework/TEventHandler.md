# TEventHandler

### Directories
[framework](./INDEX.md) / **`TEventHandler`**

## Class Info
**Location:** `framework/TEventHandler.php`
**Namespace:** `Prado`

## Overview
TEventHandler is a helper class for passing specific data along with an event handler. It's invokable and will pass invoked method arguments forward to the managed handler with the specified data.

## Key Features
- Supports data injection into event handlers
- Implements IPriorityProperty and IWeakRetainable interfaces
- Supports ArrayAccess and Countable interfaces
- Uses WeakReference for better PHP garbage collection
- Allows nested TEventHandlers with data combining

## Usage Example
```php
$handler = new TEventHandler([$object, 'myHandler'], ['key' => 'data']);
$handler($sender, $param); // Invokable
$component->attachEventHandler('onMyEvent', $handler, $priority);
```

## Constructor
```php
public function __construct(mixed $handler, mixed $data = null)
```
- Accepts a callable handler and optional data
- Converts objects to WeakReference except for Closure and IWeakRetainable

## Methods
- `__invoke($sender = null, $param = null, $data = null, ...$argv)` - Calls the handler with `($sender, $param, $data, ...$argv)`. A null `$data` is replaced by the handler's data. Throws `TApplicationException` (`eventhandler_lost_weak_ref`) when the weakly held object has been freed.
- `getHandler(bool $weak = false)` - Gets the managed handler; `$weak = true` returns the `WeakReference` form. A nested `TEventHandler` is returned as itself.
- `getData(bool $withHandlerData = false)` / `setData($data)` - The associated data. `$withHandlerData` merges the data of nested handlers (children take precedence) when all are arrays.
- `hasHandler()` - Checks if the managed handler is still valid (for a nested handler, the innermost one).
- `isSameHandler($item, bool $weak = false)` - Checks if the item is the same as the handler, recursing into a nested `TEventHandler`.
- `getHandlerObject(bool $weak = false)` - Gets the object of the event handler if there is one; for nested handlers, the innermost callable's object.
- `hasWeakObject()` - Checks if the object contains any WeakReference objects.
- `count()` / `getCount()` - Countable: 3 for an array callable, otherwise 2 (handler and data).

## ArrayAccess

The handler is addressable as an array. `resolveOffset()` (@since 4.3.3) maps an offset to an item; a numeric offset (int, float or numeric string) is truncated to its integer part, so `$h['2']` and `$h[2.0]` are `$h[2]`.

| Offset | Item |
|---|---|
| `null` | the handler (`getHandler()`) |
| `0` | the handler, or the object (first element) of an array callable |
| `1` | the method (second element) of an array callable; exists only for an array callable, and reads as `null` otherwise |
| `2` | the data (`getData()`) |
| anything else (NAN, INF, out-of-range, non-numeric string, bool) | no item |

`offsetExists` is true for `null`, 0, 2, and 1 for an array callable. `offsetGet` and `offsetSet`/`offsetUnset` on an offset addressing no item throw `TInvalidDataValueException` (`eventhandler_bad_offset`). Only the data (offset 2) can be set or unset; setting or unsetting `null`, 0 or 1 throws `TInvalidOperationException`.

## Special Features
- When TEventHandler data is an array and the 3rd parameter $data of __invoke is also an array, an `array_replace` combines the data
- Supports nesting of TEventHandlers with children taking precedence in data combining
- `TComponent` resolves the object of a handler (including a `TEventHandler`) with `getHandlerObject()` when it scrubs behavior handlers on `__clone()`.

## Change Log

- 4.3.3 — ArrayAccess offsets are resolved consistently (numeric strings and floats truncate; unsupported offsets throw instead of falling through).
