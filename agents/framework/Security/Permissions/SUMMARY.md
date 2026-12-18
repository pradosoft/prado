# Security/Permissions/SUMMARY.md

Advanced RBAC with named permissions, role hierarchies, dynamic event-level authorization, and page-level permission configuration.

## Classes

- **`IPermissions`** — Implement on any class that declares its own permissions; method: `getPermissions($manager)` returns array of `TPermissionEvent`.

- **`TPermissionsManager`** — `TModule` subclass managing role hierarchy and named permissions; auto-attaches `TPermissionsBehavior` to `IPermissions` classes; properties: `DefaultRoles`, `SuperRoles`, `PermissionFile`, `DbParameter`.

- **`TPermissionsManagerPropertyTrait`** — Shared trait providing `PermissionsManager` property accessor.

- **`TPermissionsBehavior`** — Class behavior automatically attached to `IPermissions` implementors; intercepts dynamic events and checks `$user->can()` per mapped permission.

- **`TPermissionsConfigurationBehavior`** — Behavior attached to `TPageConfiguration`; loads a page configuration's `<permissions>` node into the manager.

- **`TUserPermissionsBehavior`** — Behavior attached to `IUser`; adds `can($permission, $extra)` and handles `dyDefaultRoles`/`dyIsInRole`.

- **`TPermissionEvent`** — Defines a permission: `Name`, `Description`, `Events`, `Rules` (`Events` is an array of `dy*` event names triggering permission check).

- **`TUserOwnerRule`** — Special `TAuthorizationRule` subclass; matches only when `$extra['username']` equals the current user name.

- **`TPermissionsAction`** — Shell action: list roles and permissions, debug permission checks.
