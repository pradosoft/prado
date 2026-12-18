# Util/Behaviors/TGlobalClassAware

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TGlobalClassAware`**

## Class Info
**Location:** `framework/Util/Behaviors/TGlobalClassAware.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
`TGlobalClassAware` extends [TBehavior](../TBehavior.md) (`@since 4.3.0`). This behavior registers the `fxAttachClassBehavior` and `fxDetachClassBehavior` handlers of the owner to listen for dynamic changes to its class behaviors after instantiation. Without this behavior (or `listen()`), an instanced [TComponent](../../TComponent.md) will not update its class behaviors when there is a change in the global class behaviors. Use it only when the component is not already listening (`TComponent::listen()` or `getAutoGlobalListen()` returning true), or the handlers are added twice.

## Key Methods

- `protected attachEventHandlers(TComponent $component): bool` - After the parent attaches, attaches the owner's own `fxAttachClassBehavior` and `fxDetachClassBehavior` methods as handlers of the same-named global events, at the behavior's priority
- `protected detachEventHandlers(TComponent $component): bool` - Detaches those handlers

## See Also

- [TComponent](../../TComponent.md)
- [TClassBehavior](../TClassBehavior.md)
