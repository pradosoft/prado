# Util/Behaviors/TNoUnserializeBehaviorTrait

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TNoUnserializeBehaviorTrait`**

## Class Info
**Location:** `framework/Util/Behaviors/TNoUnserializeBehaviorTrait.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
This trait prevents a behavior from persisting across serialization/unserialization. When the owner is unserialized (via `__wakeup` and `dyWakeUp`), this trait removes itself from the owner. This is useful for deprecating behaviors that should not survive serialization.

`@since 4.3.0`. Use it in an `IBehavior`; re-serializing the owner then saves it without the deprecated behavior.

## Key Methods

- `dyWakeUp(TCallChain $chain)` - Dynamic event handler that removes the behavior from its owner upon unserialization (finds itself in `getBehaviors()` and calls `detachBehavior()`), then continues the chain

## See Also

- [TNoUnserializeClassBehaviorTrait](./TNoUnserializeClassBehaviorTrait.md)
