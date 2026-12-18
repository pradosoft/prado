# Security/INDEX.md

### Directories
[framework](../INDEX.md) / **`Security`**

## Purpose

Authentication, authorization, user management, and role-based access control (RBAC) for the Prado framework.

## Classes

### Interfaces

- **[`IUser`](IUser.md)** — User object contract: `getName()`, `getIsGuest()`, `getRoles()`.
- **[`IUserManager`](IUserManager.md)** — User repository contract: `getUser($username)`, `validateUser($username, $password)`.

### User & User Management

- **[`TUser`](TUser.md)** — Default user implementation. Properties: `Name`, `Roles` (array), `IsGuest`. State is persisted in the session. Supports dynamic properties for custom user data.

- **[`TUserManager`](TUserManager.md)** — In-memory user store implementing `IUserManager`, loaded from configuration or a `UserFile`. `PasswordMode` is a [`TUserManagerPasswordMode`](TUserManagerPasswordMode.md) value (`Clear`, `MD5` default, `SHA1`); passwords compare with `hash_equals()`. Register in `application.xml` as a module.

- **[`TDbUserManager`](TDbUserManager.md)** — Database-backed user manager ([`TDbModule`](../Util/TDbModule.md)). Queries a factory subclass implementation of [`TDbUser`](TDbUser.md).

- **[`TDbUser`](TDbUser.md)** — Abstract `TUser` subclass; subclasses implement `validateUser()` and `createUser()` against the database through the manager's connection.

### Authentication & Authorization

- **[`TAuthManager`](TAuthManager.md)** — Module that coordinates authentication and authorization. Properties: `UserManager`, `LoginPage`, `AuthExpire`, `AllowAutoLogin`. Manages session-based auth, cookie auto-login, login/logout events, and redirect-to-login on auth failure. Enforces `TAuthorizationRule` collection.

- **[`TAuthorizationRule`](TAuthorizationRule.md)** — Single `allow`/`deny` rule. Matches on HTTP verb, user name (or `*` everyone, `?` guests, `@` authenticated users), roles, and IP address (with `*` wildcards). Priority-ordered.

- **[`TAuthorizationRuleCollection`](TAuthorizationRuleCollection.md)** — Ordered collection of [`TAuthorizationRule`](TAuthorizationRule.md) objects; first matching rule wins.

### Cryptography

- **[`TSecurityManager`](TSecurityManager.md)** — HMAC data signing (`hashData()` / `validateData()`) and encryption (`encrypt()` / `decrypt()`). `EncryptionVersion` selects the format written: `1` (default on 4.3.3, 128-bit cipher key) or `2` (HKDF-derived full-length keys, always authenticated); `decrypt()` reads both. Generated keys are 256 bits. Used for page-state signing and auto-login cookies.

- **[`TUserManagerPasswordMode`](TUserManagerPasswordMode.md)** — Enum: `Clear`, `MD5`, `SHA1`.

## Subdirectory: [Permissions/](Permissions/INDEX.md)

Advanced RBAC with permission hierarchies and dynamic authorization.

- **[`IPermissions`](Permissions/IPermissions.md)** — Interface for classes that declare their own permissions. Method: `getPermissions()` returns array of [`TPermissionEvent`](Permissions/TPermissionEvent.md). Attach [`TPermissionsBehavior`](Permissions/TPermissionsBehavior.md) automatically when registered with [`TPermissionsManager`](Permissions/TPermissionsManager.md).

- **[`TPermissionsManager`](Permissions/TPermissionsManager.md)** — [`TModule`](../TModule.md) subclass. Manages role hierarchy (roles containing other roles, recursively resolved) and named permissions. `SuperRoles` bypass all checks; `DefaultRoles` are silently merged into every user. Supports wildcard matching (`blog.*`, `*`). Loads dynamic roles/permissions from [`TDbParameterModule`](../Util/TDbParameterModule.md). Configure in `application.xml`.

- **[`TPermissionsManagerPropertyTrait`](Permissions/TPermissionsManagerPropertyTrait.md)** — Shared trait providing the `PermissionsManager` property accessor; used by the permission behaviors to hold a reference to [`TPermissionsManager`](Permissions/TPermissionsManager.md).

- **[`TPermissionsBehavior`](Permissions/TPermissionsBehavior.md)** — Behavior automatically attached to `IPermissions` classes. Intercepts specified dynamic events to enforce permissions.

- **[`TPermissionsConfigurationBehavior`](Permissions/TPermissionsConfigurationBehavior.md)** — Loads per-page `<permissions>` configuration into the manager.

- **[`TPermissionEvent`](Permissions/TPermissionEvent.md)** — Defines a permission: `Name`, `Description`, `Events`, `Rules`.

- **[`TUserPermissionsBehavior`](Permissions/TUserPermissionsBehavior.md)** / **[`TUserOwnerRule`](Permissions/TUserOwnerRule.md)** — Behavior and rule for matching object ownership (e.g., "the user who created this record").

- **[`TPermissionsAction`](Permissions/TPermissionsAction.md)** — Shell action: list roles and permissions, debug permission checks.

## Conventions

- **User access via** `Prado::getUser()` — always returns an `IUser` (guest if unauthenticated).
- **Role hierarchy** — Roles can contain other roles; membership is recursive.
- **Permission naming** — Use dot notation: `blog.post.create`, `admin.users.delete`.
- **Wildcard rules** — `blog.*` matches all `blog.` permissions; priority determines evaluation order (lower number = evaluated first).
- **Authorization rule wildcards** — `*` = all users, `?` = guests (unauthenticated) only, `@` = authenticated users only.
- **`TAuthManager`** must be registered as a module before `TPermissionsManager` if both are used.

## Gotchas

- `TAuthManager` redirects unauthenticated requests to `LoginPage` — ensure that page is publicly accessible (exempt from authorization rules).
- Cookie auto-login stores a signed token; configure `ValidationKey`/`EncryptionKey` of `TSecurityManager` explicitly (and consider `EncryptionVersion="2"`, `UseEncryptionHmac="true"`) for it to work securely across nodes.
- `TPermissionsManager` uses `TDbParameterModule` for dynamic roles — that module must be initialized first.
