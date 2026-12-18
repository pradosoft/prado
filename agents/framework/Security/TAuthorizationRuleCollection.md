# Security/TAuthorizationRuleCollection

### Directories
[framework](../INDEX.md) / [Security](./INDEX.md) / **`TAuthorizationRuleCollection`**

## Class Info
**Location:** `framework/Security/TAuthorizationRuleCollection.php`
**Namespace:** `Prado\Security`

## Overview
An ordered collection of [TAuthorizationRule](./TAuthorizationRule.md) objects. Evaluates rules in priority order; first matching rule wins.

Extends [TPriorityList](../Collections/TPriorityList.md) - rules are sorted by priority.

## Key Methods

| Method | Description |
|--------|-------------|
| `isUserAllowed($user, $verb, $ip, $extra = null): bool` | Lowercases and trims `$verb`, then asks each rule in order; the first rule returning non-zero decides (`> 0` allows). Returns `true` when no rule matches, and `false` when `$user` is not an `IUser`. |
| `insertAt($index, $item)` | Inserts the rule by priority (`insertAtIndexInPriority`) and returns the rule's priority. Throws `TInvalidDataTypeException` (`authorizationrulecollection_authorizationrule_required`) when `$item` is not a `TAuthorizationRule`. |

## See Also

- [TAuthorizationRule](./TAuthorizationRule.md) - Individual rule
- [TAuthManager](./TAuthManager.md) - Uses rule collections
