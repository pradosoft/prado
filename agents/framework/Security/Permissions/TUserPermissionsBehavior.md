# Security/Permissions/TUserPermissionsBehavior

### Directories
[framework](../../INDEX.md) / [Security](../INDEX.md) / [Permissions](./INDEX.md) / **`TUserPermissionsBehavior`**

## Class Info
**Location:** `framework/Security/Permissions/TUserPermissionsBehavior.php`
**Namespace:** `Prado\Security\Permissions`

## Overview
Class behavior that [TPermissionsManager](./TPermissionsManager.md) attaches to [IUser](../IUser.md) (priority -10, so [TUser](../TUser.md) gets it). Adds `can()` permission checking and extends role checks with the role hierarchy kept by [TPermissionsManager](./TPermissionsManager.md).

## Interfaces Implemented

- Extends [TBehavior](../../Util/TBehavior.md)
- Uses [TPermissionsManagerPropertyTrait](./TPermissionsManagerPropertyTrait.md)

## Key Methods

| Method | Description |
|--------|-------------|
| `can($permission, $extraData = null): bool` | Looks up the permission's rules in the manager and evaluates them against the owner user, request type and client IP. Returns `true` when the permission has no rules. |
| `dyDefaultRoles($roles, $callchain)` | Merges the manager's `DefaultRoles` into the roles |
| `dyIsInRole($return, $role, $callchain)` | Returns true if the chain result is true or the user's roles contain `$role` in the manager's hierarchy |

## Usage

```php
$user->can('blog.post.edit');          // Check permission
$user->can('blog.post.edit', ['username' => 'owner']);  // With extra data
```

## See Also

- [TPermissionsManager](./TPermissionsManager.md) - Central permission manager
- [TUser](../TUser.md) - User class this attaches to
- [TPermissionsBehavior](./TPermissionsBehavior.md) - Event-side permission enforcement
