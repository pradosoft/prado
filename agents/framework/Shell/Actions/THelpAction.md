# Shell/Actions/THelpAction

### Directories
[framework](../../INDEX.md) / [Shell](../INDEX.md) / [Actions](./INDEX.md) / **`THelpAction`**

## Class Info
**Location:** `framework/Shell/Actions/THelpAction.php`
**Namespace:** `Prado\Shell\Actions`

## Overview
Displays help information for shell commands.

## Usage

```bash
# List all commands
php prado-cli.php help

# Get help for specific command
php prado-cli.php help cache
php prado-cli.php help activerecord/generate
```

## Behavior

`actionIndex()` returns false unless the application is a [TShellApplication](../TShellApplication.md). Without a command it prints the general help (`TShellApplication::printHelp()`). With a command, the part before any `/<method>` suffix must equal an action name (case-insensitive, whole name; `cachex` does not match `cache`), and that action's `renderHelpCommand()` prints the help. An unknown command returns false.

## Action Definition

| Property | Value |
|----------|-------|
| `action` | `'help'` |
| `methods` | `['index']` |
| `parameters` | `[null]` |
| `optional` | `['command']` |

## See Also

- [TShellAction](../TShellAction.md) - Base class
- [TShellApplication](../TShellApplication.md) - Registers this action automatically

## Change Log

- 4.3.3 — A command matches an action name exactly (case-insensitive); it matched any command that began with an action name.
