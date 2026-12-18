# Util/Helpers/TProcessWindowsPriority

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Helpers](./INDEX.md) / **`TProcessWindowsPriority`**

## Class Info
**Location:** `framework/Util/Helpers/TProcessWindowsPriority.php`
**Namespace:** `Prado\Util\Helpers`

## Overview
Enumerable ([`TEnumerable`](../../TEnumerable.md), @since 4.3.0) of the Windows base priority numbers (the numbers Windows reports for a process's priority class). [`TProcessHelper::getProcessPriority()`](TProcessHelper.md) maps the PowerShell priority class names onto these values and then onto its Linux-style `WINDOWS_*_PRIORITY` values.

## Constants

| Constant | Value |
|----------|-------|
| `Idle` | 4 |
| `BelowNormal` | 6 |
| `Normal` | 8 |
| `AboveNormal` | 10 |
| `HighPriority` | 13 |
| `Realtime` | 24 |

## See Also

- [`TProcessHelper`](TProcessHelper.md) - Process utilities
- [`TProcessWindowsPriorityName`](TProcessWindowsPriorityName.md) - Priority name mappings
