# Security/Permissions/TPermissionsBehavior

### Directories
[framework](../../INDEX.md) / [Security](../INDEX.md) / [Permissions](./INDEX.md) / **`TPermissionsBehavior`**

## Class Info
**Location:** `framework/Security/Permissions/TPermissionsBehavior.php`
**Namespace:** `Prado\Security\Permissions`

## Overview
Class behavior automatically attached to [IPermissions](./IPermissions.md) implementors. Intercepts dynamic events to enforce permission checks on behalf of [TPermissionsManager](./TPermissionsManager.md).

## Interfaces Implemented

- `IDynamicMethods` (implements `__dycall`)
- Extends [TBehavior](../../Util/TBehavior.md)
- Uses [TPermissionsManagerPropertyTrait](./TPermissionsManagerPropertyTrait.md)

## Key Methods

| Method | Description |
|--------|-------------|
| `attach(TComponent $owner)` | When the owner has `getPermissions()` and a manager resolves, registers each returned [TPermissionEvent](./TPermissionEvent.md) with the manager and maps `[event => permission names]`. A [TPermissionsManager](./TPermissionsManager.md) owner other than the behavior's manager registers nothing. |
| `__dycall(string $method, array $args)` | Intercepts `dy*` calls in the event map: for each mapped permission calls `$user->can($permission, $extra)`; returns `true` (blocked) when the chain returns `true` or any check fails. `$extra` is `$args[last]['extra']` when present. Without a `TCallChain` as last argument it returns `$args[0]`. |
| `getPermissionEvents(): TPermissionEvent[]` | Returns registered permission events |
| `dyLogPermissionFailed($permission, $action, $callchain)` | Logs the failure with `Prado::log()` (WARNING); in a [TShellApplication](../../Shell/TShellApplication.md) also writes it to the shell writer, naming the permission only in Debug mode |

## Pattern

```php
// In IPermissions class:
public function doProtectedAction($param) {
    if ($this->dyProtectedAction(false, $param) === true) {
        return; // blocked
    }
    // ... proceed
}
```

## Gotchas

- Only events listed by [TPermissionEvent](./TPermissionEvent.md)`::getEvents()` are checked; other `dy*` calls pass through.
- The check uses `$user->can()` from [TUserPermissionsBehavior](./TUserPermissionsBehavior.md); without a manager the behavior is not attached.
- Serialization and wakeup handling comes from [TPermissionsManagerPropertyTrait](./TPermissionsManagerPropertyTrait.md).

## See Also

- [IPermissions](./IPermissions.md) - Interface for permission declarers
- [TUserPermissionsBehavior](./TUserPermissionsBehavior.md) - User-level permission checks
