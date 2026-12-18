# Security/Permissions/TPermissionEvent

### Directories
[framework](../../INDEX.md) / [Security](../INDEX.md) / [Permissions](./INDEX.md) / **`TPermissionEvent`**

## Class Info
**Location:** `framework/Security/Permissions/TPermissionEvent.php`
**Namespace:** `Prado\Security\Permissions`

## Overview
Data container (extends `TComponent`) linking a permission name to dynamic events and optional preset [TAuthorizationRule](../TAuthorizationRule.md) objects.

## Constructor

```php
public function __construct(
    $permissionName = '',
    $description = '',
    $events = [],   // string (comma-separated), array or null
    $rules = null   // TAuthorizationRule, array or null
)
```

## Key Properties

| Property | Type | Description |
|----------|------|-------------|
| `Name` | `string` | Permission name (forced lowercase) |
| `Description` | `string` | Short human-readable description |
| `Events` | `string[]` | Dynamic event names (e.g. `'dyEditPost'`) that trigger the permission check. Accepts a comma-separated string (trimmed) or array (or `null`); empty entries are dropped and names are forced lowercase. Other types throw `TConfigurationException` `permissions_events_invalid`. |
| `Rules` | `TAuthorizationRule[]` | Preset rules applied at registration (subject to `AutoPresetRules`). A single rule is wrapped in an array; `null` becomes `[]`; other non-array types throw `TConfigurationException` `permissions_rules_invalid`. Array elements are not type-checked. |

## Usage

```php
public function getPermissions($manager) {
    return [
        new TPermissionEvent(
            'blog_post_edit',
            'Edit blog posts.',
            ['dyEditPost', 'dyDeletePost'],
            [new TAuthorizationRule('allow', '*', 'blog_editor')]
        ),
    ];
}
```

## See Also

- [TPermissionsBehavior](./TPermissionsBehavior.md) - Uses TPermissionEvent to enforce permissions
- [TPermissionsManager](./TPermissionsManager.md) - Registers permissions
