# Security/TUserManager

### Directories
[framework](../INDEX.md) / [Security](./INDEX.md) / **`TUserManager`**

## Class Info
**Location:** `framework/Security/TUserManager.php`
**Namespace:** `Prado\Security`

## Overview
`TUserManager` is a static, in-memory user store. User and role information is declared directly in the application configuration (XML or PHP) or loaded from an external file. It is the simplest [IUserManager](./IUserManager.md) implementation, suitable for small applications or demos. For production database-backed user management, use [TDbUserManager](./TDbUserManager.md) instead.

## Interfaces Implemented

- [IUserManager](./IUserManager.md)
- Extends [TModule](../TModule.md)

## Key Properties

| Property | Type | Default | Notes |
|---|---|---|---|
| `GuestName` | `string` | `'Guest'` | Name used for unauthenticated users |
| `PasswordMode` | [`TUserManagerPasswordMode`](./TUserManagerPasswordMode.md) | `MD5` | How passwords are stored: `Clear`, `MD5`, `SHA1`. Accepts a string or enum value. |
| `UserFile` | `string` | `null` | Namespace-format path to external XML/PHP file with user/role data (format follows the application configuration type). Read-only after `init()`; an unresolvable path throws `usermanager_userfile_invalid`. |

## Key Methods

```php
public function validateUser($username, #[\SensitiveParameter] $password)
```
Hashes the password per `PasswordMode`, then looks up the lowercased username in `$_users`. Returns `true` when the stored and given values match under `hash_equals()` (constant-time comparison); `false` for an unknown user.

```php
public function getUser($username = null): ?TUser
```
Returns a new [TUser](./TUser.md) instance. If `$username` is `null`, returns a guest. If the username is not in `$_users`, returns `null`. Roles from both `<user roles="...">` and `<role users="...">` elements are merged and applied.

```php
public function getUsers(): array
```
Returns `['lowercased_username' => 'stored_password', ...]`.

```php
public function getRoles(): array
```
Returns `['lowercased_username' => ['Role1', 'Role2'], ...]`.

```php
public function getUserFromCookie([THttpCookie](../Web/THttpCookie.md) $cookie): ?TUser
```
Verifies a cookie containing `[username, md5(username . password)]`. Returns a user on match, `null` otherwise.

```php
public function saveUserToCookie([THttpCookie](../Web/THttpCookie.md) $cookie): void
```
Stores `serialize([username, md5(username . password)])` in the cookie for auto-login.

## Configuration (XML)

```xml
<modules>
    <module id="users" class="Prado\Security\TUserManager" PasswordMode="Clear">
        <user name="Joe"   password="demo" />
        <user name="John"  password="demo" />
        <user name="Jerry" password="demo" roles="Writer,Administrator" />
        <role name="Administrator" users="John" />
        <role name="Writer"        users="Joe,John" />
    </module>
</modules>
```

PHP array format:
```php
'users' => [
    'class' => 'Prado\Security\TUserManager',
    'properties' => ['PasswordMode' => 'Clear'],
    'users' => [
        ['name' => 'Joe',   'password' => 'demo'],
        ['name' => 'John',  'password' => 'demo'],
        ['name' => 'Jerry', 'password' => 'demo', 'roles' => 'Administrator,Writer'],
    ],
    'roles' => [
        ['name' => 'Administrator', 'users' => 'John'],
        ['name' => 'Writer',        'users' => 'Joe,John'],
    ],
],
```

External user file (set `UserFile` to a namespace path matching the config format above):
```xml
<modules>
    <module id="users" class="Prado\Security\TUserManager" UserFile="Application.config.users" />
</modules>
```

## Patterns & Gotchas

- **A `<user>` (or PHP `users` entry) without a name is skipped** during load, in both the configuration and `UserFile`.
- **Usernames are normalized to lowercase** during load and lookup — `Joe` and `joe` are the same user.
- **`UserFile` cannot be changed after `init()`** — throws [TInvalidOperationException](../Exceptions/TInvalidOperationException.md).
- **Roles can be declared on `<user>` elements AND on `<role>` elements** — both are merged into the same per-user role list.
- **Cookie auto-login token is `md5(username . storedPassword)`** — if the stored password changes, all existing cookies are immediately invalidated. This is intentional.
- **`PasswordMode::MD5` is the default** — applications that require stronger hashing should use [TDbUserManager](./TDbUserManager.md) with bcrypt/Argon2 in the custom `TDbUser`.
- **Not suitable for large user bases** — the entire user list is loaded into memory on every request.
- **`validateUser()` uses `#[\SensitiveParameter]`** on the password argument, so it is redacted from stack traces.

## Change Log

- 4.3.3 — `validateUser()` compares passwords with `hash_equals()`; users without a name are skipped on load.
