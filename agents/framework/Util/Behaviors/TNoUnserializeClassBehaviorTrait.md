# Util/Behaviors/TNoUnserializeClassBehaviorTrait

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TNoUnserializeClassBehaviorTrait`**

## Class Info
**Location:** `framework/Util/Behaviors/TNoUnserializeClassBehaviorTrait.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
This trait prevents a class behavior from persisting across serialization/unserialization. When the owner is unserialized (via `__wakeup` and `dyWakeUp`), this trait removes itself from the owner. This is useful for deprecating class behaviors that should not survive serialization.

`@since 4.3.0`. Use it in an `IClassBehavior`; re-serializing the owner then saves it without the deprecated behavior.

## Key Methods

- `dyWakeUp(object $owner, TCallChain $chain)` - Dynamic event handler that removes the behavior from its owner upon unserialization (finds itself in `getBehaviors()` and calls `detachBehavior()`), then continues the chain

## See Also

- [TClassBehavior](../TClassBehavior.md)
- [TNoUnserializeBehaviorTrait](./TNoUnserializeBehaviorTrait.md)
