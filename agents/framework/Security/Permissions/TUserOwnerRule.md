# Security/Permissions/TUserOwnerRule

### Directories
[framework](../../INDEX.md) / [Security](../INDEX.md) / [Permissions](./INDEX.md) / **`TUserOwnerRule`**

## Class Info
**Location:** `framework/Security/Permissions/TUserOwnerRule.php`
**Namespace:** `Prado\Security\Permissions`

## Overview
Extends [TAuthorizationRule](../TAuthorizationRule.md) to check object ownership. Allows access only when the current user matches the username in the `extra` data.

## Key Method

```php
public function isUserAllowed(IUser $user, $verb, $ip, $extra = null)
```

Returns 1 (action `allow`) or -1 (otherwise) when the parent rule applies (parent result is not 0) AND `$extra['username']` equals the user's name (case-insensitive, `strcasecmp`); returns 0 when the parent rule does not apply, the username differs, or `$extra['username']` is absent. Use it in XML with `class="Prado\Security\Permissions\TUserOwnerRule"` on a `<permissionrule>`.

## See Also

- [TAuthorizationRule](../TAuthorizationRule.md) - Parent class
