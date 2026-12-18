# Security/SUMMARY.md

Authentication, authorization, user management, and role-based access control (RBAC) for the Prado framework.

## Classes

- **`IUser`** — User object contract: `getName()`, `getIsGuest()`, `getRoles()`.

- **`IUserManager`** — User repository contract: `getUser($username)`, `validateUser($username, $password)`.

- **`TUser`** — Default user implementation; properties: `Name`, `Roles`, `IsGuest`; state persisted in session.

- **`TUserManager`** — In-memory user store implementing `IUserManager`; `PasswordMode` `Clear`, `MD5` (default) or `SHA1`.

- **`TDbUserManager`** — Database-backed user manager; queries a factory subclass implementation of TDbUser.

- **`TDbUser`** — Extends `TUser` with database persistence; implements database functions of TDbUserManager.

- **`TAuthManager`** — Module coordinating authentication and authorization; properties: `UserManager`, `LoginPage`, `AuthExpire`, `AllowAutoLogin`; manages session-based auth, cookie auto-login.

- **`TAuthorizationRule`** — Single access control rule; matches on HTTP verb, user name (`*`, `?` guests, `@` authenticated), roles, IP address.

- **`TAuthorizationRuleCollection`** — Ordered collection of `TAuthorizationRule` objects; first matching rule wins.

- **`TSecurityManager`** — HMAC signing (`hashData()`/`validateData()`) and encryption (`encrypt()`/`decrypt()`); `EncryptionVersion` 1 or 2.

- **`TUserManagerPasswordMode`** — Enum: `Clear`, `MD5`, `SHA1`.

## Subdirectory

- **`Permissions/`** — Named permissions, role hierarchy, and dynamic event authorization; see [Permissions/INDEX.md](Permissions/INDEX.md).
