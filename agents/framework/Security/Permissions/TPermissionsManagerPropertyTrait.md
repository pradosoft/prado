# Security/Permissions/TPermissionsManagerPropertyTrait

### Directories
[framework](../../INDEX.md) / [Security](../INDEX.md) / [Permissions](./INDEX.md) / **`TPermissionsManagerPropertyTrait`**

## Class Info
**Location:** `framework/Security/Permissions/TPermissionsManagerPropertyTrait.php`
**Namespace:** `Prado\Security\Permissions`
**@since:** 4.3.0

## Overview
Shared trait providing the `PermissionsManager` property accessor and the serialization handling that goes with it. Used by behaviors that need a reference to [TPermissionsManager](./TPermissionsManager.md). The reference is not serialized (`_getZappableSleepProps()` zaps it); on wakeup it is reset to the application's current manager.

## Methods

| Method | Description |
|--------|-------------|
| `__construct($manager = null)` | Sets the manager when given, then calls `parent::__construct()` |
| `getPermissionsManager(): ?TPermissionsManager` | Gets the permissions manager |
| `setPermissionsManager(null\|TPermissionsManager\|WeakReference $manager)` | Sets the permissions manager; a `WeakReference` is dereferenced (the manager attaches its behaviors with a weak reference) |
| `__wakeup()` | Sets the manager to `TPermissionsManager::getManager()`, then `parent::__wakeup()` |
| `dyWakeUp(TCallChain $chain)` | Detaches the behavior from its owner when the application has no manager. @since 4.3.3 |
| `_getZappableSleepProps(&$exprops)` | Excludes the manager from serialization |

`dyWakeUp()` runs because the owner raises `dyWakeUp` after it re-attaches its behaviors in `TComponent::__wakeup()`. The behavior is not attached to the owner yet during its own `__wakeup()`, so the detach cannot happen there; it finds its name with `array_search($this, $owner->getBehaviors(), true)`.

## Used By

- [TPermissionsBehavior](./TPermissionsBehavior.md)
- [TPermissionsConfigurationBehavior](./TPermissionsConfigurationBehavior.md)
- [TUserPermissionsBehavior](./TUserPermissionsBehavior.md)

## See Also

- [TPermissionsManager](./TPermissionsManager.md) - The singleton manager

## Change Log

- 4.3.3 — A behavior without a manager detaches from its unserialized owner through `dyWakeUp()`; `__wakeup()` detached too early, before the owner re-attached its behaviors.
