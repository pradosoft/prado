# Shell/Actions/TPhpShellAction

### Directories
[framework](../../INDEX.md) / [Shell](../INDEX.md) / [Actions](./INDEX.md) / **`TPhpShellAction`**

## Class Info
**Location:** `framework/Shell/Actions/TPhpShellAction.php`
**Namespace:** `Prado\Shell\Actions`

## Overview
Starts an interactive PHP shell (REPL) with the PRADO application bootstrapped. Extends [TShellAction](../TShellAction.md); `@since 3.0.5`.

## Usage

```bash
prado-cli shell
```

This starts [PsySH](https://psysh.org/), a PHP interactive shell, with the running `TApplication` set as the shell's bound object (`setBoundObject($app)`), so its methods and properties are reachable directly in the REPL. `actionIndex($args)` flushes the writer first and returns `true`.

## Action Definition

| Property | Value |
|----------|-------|
| `action` | `'shell'` |
| `methods` | `['index']` |
| `parameters` | `[null]` |
| `optional` | `[null]` |

## Requirements

Requires the `psy/psysh` package (a `require` dependency of the framework).

## See Also

- [TShellAction](../TShellAction.md) - Base class