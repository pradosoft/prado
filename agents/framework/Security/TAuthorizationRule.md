# Security/TAuthorizationRule

### Directories
[framework](../INDEX.md) / [Security](./INDEX.md) / **`TAuthorizationRule`**

## Class Info
**Location:** `framework/Security/TAuthorizationRule.php`
**Namespace:** `Prado\Security`

## Overview
Represents a single authorization rule: an action (`allow`/`deny`) that applies when the HTTP verb, IP address, user, and role all match. Implements `IPriorityItem`; [TAuthorizationRuleCollection](./TAuthorizationRuleCollection.md) orders rules by priority. Extends [TComponent](../TComponent.md).

## Special User Identifiers

- `*` - All users (including guests); other user entries are then ignored
- `?` - Guest/unauthenticated users only
- `@` - Authenticated users only

Users, roles, and verb are lowercased and trimmed; an empty `$users`, `$roles`, `$verb`, or `$ipRules` means `*`. A named user, `?`, and `@` may be combined in one list.

## Constructor

```php
public function __construct(
    string $action = 'allow',   // 'allow' or 'deny'
    string $users = '',          // comma-separated user list
    string $roles = '',          // comma-separated role list
    string $verb = '',           // 'get', 'post', '*', or '' for both
    string $ipRules = '',       // comma-separated IP patterns (supports wildcards)
    ?numeric $priority = null   // lower = evaluated first; non-numeric becomes null
)
```

Throws `TInvalidDataValueException` with `authorizationrule_action_invalid` for an action other than `allow`/`deny`, and `authorizationrule_verb_invalid` for a verb other than `get`/`post`/`*`.

## Key Methods

| Method | Description |
|--------|-------------|
| `getAction(): string` | Returns 'allow' or 'deny' |
| `getUsers(): string[]` | List of user IDs |
| `getRoles(): string[]` | List of roles |
| `getVerb(): string` | HTTP verb ('*', 'get', or 'post') |
| `getIPRules(): array` | IP patterns. @since 3.1.1 |
| `getPriority(): numeric\|null` | Rule priority; `null` when not set. @since 4.2.0 |
| `getGuestApplied(): bool` | Rule applies to guests (`?` or `*`) |
| `getEveryoneApplied(): bool` | Rule applies to everyone (`*`) |
| `getAuthenticatedApplied(): bool` | Rule applies to authenticated users (`@` or `*`) |
| `isUserAllowed(IUser $user, string $verb, string $ip, mixed $extra = null): int` | Returns 1 (allow), -1 (deny), or 0 (not applicable). All of verb, IP, user, and role must match; roles match when any listed role is `*` or `$user->isInRole()`. `$extra` is unused. |

An IP pattern matches when it is `*`, equals the IP, or its text before the first `*` is a prefix of the IP (`192.122.*.*`). Verb comparison is case-insensitive.

`_getZappableSleepProps()` omits default-valued fields from serialized (cached) rules.

## See Also

- [TAuthorizationRuleCollection](./TAuthorizationRuleCollection.md) - Collection of rules
- [TAuthManager](./TAuthManager.md) - Evaluates rules
