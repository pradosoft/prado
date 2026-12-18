# Security/Permissions/TPermissionsConfigurationBehavior

### Directories
[framework](../../INDEX.md) / [Security](../INDEX.md) / [Permissions](./INDEX.md) / **`TPermissionsConfigurationBehavior`**

## Class Info
**Location:** `framework/Security/Permissions/TPermissionsConfigurationBehavior.php`
**Namespace:** `Prado\Security\Permissions`

## Overview
Class behavior that [TPermissionsManager](./TPermissionsManager.md) attaches to [TPageConfiguration](../../Web/Services/TPageConfiguration.md) (priority -10). It collects `permissions` sections from page configuration files (PHP or XML) and loads them into the manager with `loadPermissionsData()` when the configuration is applied.

## Key Methods

| Method | Description |
|--------|-------------|
| `dyLoadPageConfigurationFromPhp($config, $configPath, $configPagePath, $callchain)` | Stores `$config['permissions']` when it is an array |
| `dyLoadPageConfigurationFromXml($dom, $configPath, $configPagePath, $callchain)` | Stores the `<permissions>` element when present |
| `dyApplyConfiguration($callchain)` | Calls `loadPermissionsData()` on the manager for each stored section |

## Configuration Example

```xml
<permissions>
    <role name="pageRole" children="otherRole, permission_name" />
    <permissionrule name="permission_name" action="allow" roles="manager"/>
</permissions>
```

The PHP form uses the keys `roles` and `permissionrules` inside `permissions` (see [TPermissionsManager](./TPermissionsManager.md)).

## See Also

- [TPermissionsManager](./TPermissionsManager.md) - Applies the loaded permissions
- [TPageConfiguration](../../Web/Services/TPageConfiguration.md) - Page configuration
