# Util/Behaviors/TMapLazyLoadBehavior

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TMapLazyLoadBehavior`**

## Class Info
**Location:** `framework/Util/Behaviors/TMapLazyLoadBehavior.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
`TMapLazyLoadBehavior` extends [TBehavior](../TBehavior.md) (`@since 4.2.0`). It handles Application Parameters when there is no parameter key found. This allows for lazy loading of parameters. When a key is not found in the [TMap](../../Collections/TMap.md) or [TPriorityMap](../../Collections/TPriorityMap.md), the behavior calls a handler callback to provide the value on-demand.

## Key Properties/Methods

- `__construct($handler)` - Constructor takes a callable handler that receives the key and returns the value; a non-callable handler throws `TInvalidDataTypeException` (`maplazyloadbehavior_handler_not_callable`)
- `dyNoItem($value, $key, $callchain)` - Handler for the `dyNoItem` event that `TMap::itemAt()` (and `TPriorityMap`) raise for a missing key; calls the handler with the key; a non-null result replaces the value, which is returned through the chain

## Example

```php
Prado::getApplication()->getParameters()->attachBehavior('lazy', new TMapLazyLoadBehavior([$obj, 'getParam']));
```

## See Also

- [TMapRouteBehavior](./TMapRouteBehavior.md)
- [TMap](../../Collections/TMap.md)
