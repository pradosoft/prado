# Security/TAuthManager

### Directories
[framework](../INDEX.md) / [Security](./INDEX.md) / **`TAuthManager`**

## Class Info
**Location:** `framework/Security/TAuthManager.php`
**Namespace:** `Prado\Security`

## Overview
Prado's security layer has four main concerns: user identity, authentication (session-based + cookie), authorization (rules), and cryptography. The `Permissions/` subdirectory adds RBAC on top.

---

## User Identity

### IUser / TUser

```php
// Access anywhere:
$user = Prado::getUser();          // returns IUser (TUser or guest)

$user->getName();                  // string username
$user->getIsGuest();               // bool
$user->getRoles();                 // array of role strings
$user->isInRole('admin');          // bool (recursive with TPermissionsManager)
```

`TUser` stores state in the session. Dynamic properties (stored on the user object) persist across requests via the session.

### TUserManager / TDbUserManager

- `TUserManager` — in-memory user store; users defined in XML config.
- `TDbUserManager` — database-backed; queries a user table. Both implement `IUserManager`.

```php
$mgr->getUser($username);                        // returns IUser or null
$mgr->validateUser($username, $password);        // bool
```

Password modes: `TUserManagerPasswordMode::Clear`, `MD5`, `SHA1`.

---

## TAuthManager

Module that handles authentication and authorization flow. Registered in `application.xml`.

### Key Properties

| Property | Description |
|----------|-------------|
| `UserManager` | Module ID or `IUserManager` instance (read-only after init) |
| `LoginPage` | Page path to redirect to when auth fails |
| `AuthExpire` | Session timeout in seconds (0 = never) |
| `AllowAutoLogin` | Enable cookie-based remember-me; the cookie is HttpOnly, Secure over HTTPS, and signed by `TSecurityManager::hashCookieData()` |
| `ReturnUrlVarName` | Session key for the post-login redirect URL (defaults to `AppID:ReturnUrl`) |

### Auth Flow

1. On `OnAuthentication` application event: reads session/cookie → sets `$app->setUser()`.
2. On `OnAuthorization` application event: checks `TAuthorizationRuleCollection` → redirects to `LoginPage` if denied.

### Return URL

The return URL is where the login page sends the user after login.

| Source | Set by | Read by |
|---|---|---|
| `ReturnUrl` request parameter (`RETURN_URL_VAR`) | `constructLoginUrl($returnUrl)`, for a "Sign in" link (@since 4.4.0) | `getRequestReturnUrl()` (@since 4.4.0) |
| Session key `ReturnUrlVarName` | `leave()` on a 401, or `setReturnUrl()` | `getReturnUrl()` |

`getReturnUrl()` returns the request parameter when it is local, otherwise the session value. The parameter needs no session, so a page with a "Sign in" link does not start one. A login form that posts to a URL without the query string carries the parameter in a hidden `ReturnUrl` field.

`isLocalReturnUrl()` (@since 4.4.0) accepts a path that starts with one `/`, and an `http` or `https` URL on the server's host. It rejects `//host`, other schemes such as `javascript:`, relative paths, backslashes, whitespace, and control characters, so the parameter cannot redirect to another site. `THttpUtility::isLocalUrl()` treats `//host` and `javascript:` as relative and is not used alone.

`constructLoginUrl()` requires `LoginPage` and a running `TPageService`, and drops a return URL that is not local. Its `&` is not HTML-encoded; encode the URL when writing it into HTML.

### Authorization Rules

```xml
<authorization>
    <allow users="admin" />
    <allow roles="editor" />
    <deny users="?" />  <!-- deny unauthenticated -->
    <allow users="*" />
</authorization>
```

Rules evaluated in order; first match wins. Wildcards: `*` = all users, `?` = authenticated users only.

`TAuthorizationRule` properties: `Action` (allow/deny), `Users`, `Roles`, `Verb` (HTTP method), `IPRules`.

---

## TSecurityManager

Cryptographic utilities. Used internally for page-state signing and cookie token validation.

```php
$manager = $app->getSecurityManager();
$hash   = $manager->computeHash($data);           // HMAC hash
$enc    = $manager->encrypt($data);               // encrypt string
$dec    = $manager->decrypt($encData);            // decrypt string
$valid  = $manager->validateData($data, $token);  // verify HMAC
```

Properties: `ValidationKey`, `EncryptionKey`, `Algorithm` (hash algorithm).

---

## Permissions (RBAC) — TPermissionsManager

See `Security/Permissions/` for full detail. Quick summary:

```xml
<modules>
    <!-- application.xml -->
    <module id="permissions" class="Prado\Security\Permissions\TPermissionsManager"
            DefaultRoles="Default" SuperRoles="Administrator">
        <role name="Editor" children="author,commenter" />
        <permissionrule name="blog.post.edit" action="allow" roles="Editor" />
    </module>
</modules>
```

- `SuperRoles` bypass all checks.
- `DefaultRoles` silently merged into every user.
- Wildcard: `blog.*` matches all blog permissions.
- Role hierarchy is recursive — `Editor` automatically passes `author` and `commenter` checks.
- Classes implementing `IPermissions` have `TPermissionsBehavior` auto-attached.

```php
// Check permission in code:
$manager->isPermissionAllowed('blog.post.edit');  // uses current user
$user->can('blog.post.edit');  // via TUserPermissionsBehavior
```

---

## Configuration Pattern

```xml
<!-- application.xml -->
<modules>
    <module id="users" class="Prado\Security\TUserManager">
        <user name="admin" password="secret" roles="Administrator" />
    </module>
    <module id="auth" class="Prado\Security\TAuthManager"
            UserManager="users" LoginPage="Login" AllowAutoLogin="true" />
    <module id="security" class="Prado\Security\TSecurityManager"
            ValidationKey="my-secret-key" />
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'auth' => [
            'class' => 'Prado\Security\TAuthManager',
            'properties' => ['UserManager' => 'users', 'LoginPage' => 'Login'],
        ],
    ],
];
```

## Events

| Event | Parameter | Description |
|-------|-----------|-------------|
| `onLogin` | `TUser` | Raised after a successful `login()` call |
| `onLoginFailed` | `string $username` | Raised when `login()` fails validation |
| `onLogout` | `TUser` | Raised at the start of `logout()`, before session destruction |
| `onAuthExpire` | mixed | Raised when an auth session expires; default handler calls `logout()` |
| `onAuthenticate` | mixed (pass-through `$param`) | Raised after the session/cookie pass so behaviors (e.g., `Behaviors\THttpAuthBehavior`) can authenticate by other means |

## Dynamic (`dy-`) Seams (4.4.0)

| Seam | Called from | Behavior returns `true` to… |
|------|-------------|------------------------------|
| `dyHandleUnauthorized(bool $handled)` | `leave()` when response is 401 | suppress the login-page redirect (keep 401 + `WWW-Authenticate`) |
| `dySkipSessionUpdate(bool $skip, IUser $user)` | `updateSessionUser()` before the session write | skip the session write + ID regeneration (stateless HTTP auth) |

`Behaviors\THttpAuthBehavior` implements both; behaviors must forward through the trailing `TCallChain`.

## Gotchas

- `TAuthManager` must be registered **before** `TPermissionsManager` in `application.xml`.
- `LoginPage` must be publicly accessible — it is exempted from authorization checks.
- A `ReturnUrl` request parameter takes precedence over the session return URL in `getReturnUrl()` (@since 4.4.0); the session value set by `leave()` applies when the parameter is absent or not local.
- Cookie auto-login requires a stable `ValidationKey` (or `CookieValidationKey`) in `TSecurityManager`. `createUserCookie()`, `signUserCookie()`, and `validateUserCookie()` (protected, @since 4.4.0) build, sign, and check the cookie whether or not `EnableCookieValidation` is on; a cookie with a bad HMAC is ignored.
- `TDbUserManager` needs a DB connection module ID in `ConnectionID` property.
- `UserManager` cannot be changed after `init()`.
- `updateSessionUser()` calls `$session->regenerate(true)` on every login to prevent session fixation.
- `login()` and `logout()` call `THttpRequest::getCsrfToken(true)`, so a CSRF token issued before either stops validating (@since 4.4.0).
