# Security/Permissions/TPermissionsAction

### Directories
[framework](../../INDEX.md) / [Security](../INDEX.md) / [Permissions](./INDEX.md) / **`TPermissionsAction`**

## Class Info
**Location:** `framework/Security/Permissions/TPermissionsAction.php`
**Namespace:** `Prado\Security\Permissions`

## Overview
Shell action (extends [TShellAction](../../Shell/TShellAction.md), action ID `perm`) for viewing and managing roles and permissions. Provides CLI commands for inspecting and editing the permission database configuration.

## Actions

| Action | Description |
|--------|-------------|
| `index` | Displays roles and permission rules |
| `role` | View/add/remove role children |
| `add-rule` | Add a permission rule to DB |
| `remove-rule` | Remove a permission rule from DB |

Registered by [TPermissionsManager](./TPermissionsManager.md)`::registerShellAction()` with its `PermissionsManager` property when the application is a [TShellApplication](../../Shell/TShellApplication.md) and `dyRegisterShellAction` does not veto it (permission `permissions_shell`). Role and rule edits additionally need `permissions_manage_roles` / `permissions_manage_rules` and a `DbParameter` on the manager.

## Parameters and Options

| Action | Parameters | Optional |
|--------|-----------|----------|
| `index` | none | option `--all` / `-a` (property `All`) |
| `role` | `role-name` | `[+-]child ...` |
| `add-rule` | `permission-name`, `action` | `users`, `roles`, `verb`, `ips`, `priority`, `class` |
| `remove-rule` | `permission-name`, `db-rule-index` | none |

`remove-rule` takes the numeric index of the rule among the permission's DB rules as listed by `index`.

## Usage

```sh
prado-cli perm                    # List all roles and rules
prado-cli perm -a                 # List all (including non-DB) roles and rules
prado-cli perm role editor +author -commenter  # Add/remove children
prado-cli perm/add-rule 'blog.edit' allow '*' 'Editor' '*' '*' 1000
```

## See Also

- [TPermissionsManager](./TPermissionsManager.md) - Manages permissions

## Change Log

- 4.3.3 — `remove-rule` reports "Could not remove permission rule" on failure; it said "add".
