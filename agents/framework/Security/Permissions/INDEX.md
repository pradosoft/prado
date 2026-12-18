# Security/Permissions/INDEX.md

### Directories
[framework](../../INDEX.md) / [Security](../INDEX.md) / **`Permissions`**

## Purpose

Advanced RBAC (Role-Based Access Control) with named permissions, role hierarchies, dynamic event-level authorization, and page-level permission configuration.

## Classes

### Interfaces & Contracts

- **`IPermissions`** — Implement on any class (module, control, service) that declares its own permissions. Single method: `getPermissions($manager)` — returns an array of [`TPermissionEvent`](TPermissionEvent.md) and/or calls `$manager->registerPermission()` directly.

### Manager

- **`TPermissionsManager`** — [`TModule`](../../TModule.md) subclass; the central permissions registry. Key capabilities:
  - Manages a **role hierarchy** (roles containing other roles/permissions, recursively resolved).
  - Manages **named permissions**, each with a set of [`TAuthorizationRule`](../TAuthorizationRule.md) objects.
  - Auto-attaches three class behaviors in `init()` (through `TComponent::attachClassBehavior()`): [`TPermissionsBehavior`](TPermissionsBehavior.md) to `IPermissions`, [`TUserPermissionsBehavior`](TUserPermissionsBehavior.md) to `IUser`, and [`TPermissionsConfigurationBehavior`](TPermissionsConfigurationBehavior.md) to `TPageConfiguration`; `__destruct()` detaches them only if this instance attached them.
  - Properties: `DefaultRoles` (roles automatically assigned to all users), `SuperRoles` (roles that bypass all permission checks), `PermissionFile`, `DbParameter` (module ID for dynamic roles/permissions from [`TDbParameterModule`](../../Util/TDbParameterModule.md)).
  - Configure in `application.xml`:
    ```xml
<modules>
        <module id="permissions" class="Prado\Security\Permissions\TPermissionsManager"
                DefaultRoles="Default" SuperRoles="Administrator">
            <role name="author" children="post_new,post_read,post_update" />
            <role name="Editor" children="author,post_delete,post_publish" />
           <permissionrule name="post_delete" action="deny" users="*" roles="author" verb="*" IPs="" />
        </module>
</modules>
```

- **[`TPermissionsManagerPropertyTrait`](TPermissionsManagerPropertyTrait.md)** — Shared trait providing the `PermissionsManager` property accessor used by the behaviors below; it zaps the manager on sleep, restores it on wakeup, and detaches the behavior through `dyWakeUp` when no manager exists.

### Behaviors

- **`TPermissionsBehavior`** — Class behavior automatically attached to `IPermissions` implementors. Intercepts dynamic events listed in [`TPermissionEvent::getEvents()`](TPermissionEvent.md) and checks `$user->can()` for each mapped permission before the event proceeds; a failed check blocks the event.

- **`TPermissionsConfigurationBehavior`** — Behavior attached to `TPageConfiguration`. Collects a page configuration's `<permissions>` node (or PHP `permissions` array) and loads it into the manager with `loadPermissionsData()` in `dyApplyConfiguration`.

- **`TUserPermissionsBehavior`** — Behavior attached to `IUser`. Adds `can($permission, $extra = null)`, which evaluates the permission's rules for the user (true when the permission has no rules), and handles `dyDefaultRoles` (manager `DefaultRoles`) and `dyIsInRole` (role hierarchy) of `TUser`.

### Value Objects

- **`TPermissionEvent`** — Defines one permission: `Name`, `Description`, `Events`, `Rules` (array of `dy*` event names that trigger the permission check). Returned from [`IPermissions::getPermissions()`](IPermissions.md).

- **`TUserOwnerRule`** — Special [`TAuthorizationRule`](../TAuthorizationRule.md) subclass: grants access only if the current user "owns" the object being acted on. The rule matches when the `username` entry of the `$extra` data passed to `isUserAllowed()` equals the user name (case-insensitive).

### Shell

- **[`TPermissionsAction`](TPermissionsAction.md)** — [`TShellAction`](../../Shell/TShellAction.md) (`perm`) registered by the manager: lists roles and rules, edits DB role children and rules.

## Permission Naming Convention

Use dot or snake notation, e.g. `blog.post.edit` or `blog_post_edit`. Names are lowercased. A rule name ending in `*` (`blog.*`, `blog_*`) matches every permission that begins with the text before the `*`.

## Patterns & Gotchas

- **`SuperRoles`** bypass all permission checks — use only for super-admin roles.
- **`DefaultRoles`** are merged into every user's role list at check time; they do not modify the user object.
- **`TPermissionsManager` must be registered after `TAuthManager`** in `application.xml` if both are used — auth state must be established before permission checks run.
- **Role hierarchy is recursive** — a role `editor` which contains `commenter` means `editor` users also pass `commenter` permission checks. Avoid circular role definitions.
- **Dynamic role loading from [`TDbParameterModule`](../../Util/TDbParameterModule.md)** — roles stored in the database are merged at runtime; changes through `addRoleChildren()`/`addPermissionRule()` take effect immediately in the current request.
