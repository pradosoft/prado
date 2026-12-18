# Util/Behaviors/TForkable

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TForkable`**

## Class Info
**Location:** `framework/Util/Behaviors/TForkable.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
[`TBehavior`](../TBehavior.md) that attaches the owner component's `fxPrepareForFork` and `fxRestoreAfterFork` methods as handlers for the PRADO global events of the same name. This enables components to participate in process forking via `TProcessHelper::fork()`.

## Key Properties/Methods

- `attachEventHandlers(TComponent $component): bool` - Attaches `fxPrepareForFork` and `fxRestoreAfterFork` of the owner as handlers (at the behavior priority) for each of those methods the owner has
- `detachEventHandlers(TComponent $component): bool` - Detaches the fork handlers it attached

## See Also

- [TProcessHelper](../Helpers/TProcessHelper.md)
- [TCaptureForkLog](./TCaptureForkLog.md)
