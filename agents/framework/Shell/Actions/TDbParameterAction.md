# Shell/Actions/TDbParameterAction

### Directories
[framework](../../INDEX.md) / [Shell](../INDEX.md) / [Actions](./INDEX.md) / **`TDbParameterAction`**

## Class Info
**Location:** `framework/Shell/Actions/TDbParameterAction.php`
**Namespace:** `Prado\Shell\Actions`

## Overview
Manages `TDbParameterModule` database parameters from the command line.

## Usage

```bash
# List all parameters
php prado-cli.php param

# List all including non-DB
php prado-cli.php param --all

# Get specific parameter
php prado-cli.php param/get mykey

# Set parameter
php prado-cli.php param/set mykey myvalue
```

## Action Definition

| Property | Value |
|----------|-------|
| `action` | `'param'` |
| `methods` | `['index', 'get', 'set']` |

## Subcommands

### `param` (index)
Lists parameter keys and values from `TDbParameterModule` in a `Parameter Key` / `Value` table. Object values print as `(object)`, array values as `(array)`, other values as strings.

### `param/get <param-key>`
Displays a specific parameter's value. Any key except the empty string is valid, `0` included; a missing key writes `Get Parameter needs a key`.

### `param/set <param-key> <param-value>`
Sets a parameter value in the database. Any key except the empty string is valid, and any string is a valid value, `0` and `''` included; a missing key writes `Set Parameter needs a key`, a missing value `Set Parameter needs a key and Value`. An optional third argument is the autoload flag (default true).

## Options

| Option | Alias | Description |
|--------|-------|-------------|
| `--all` | `-a` | Show all parameters, not just DB ones |

## See Also

- [TShellAction](../TShellAction.md) - Base class
- [TDbParameterModule](../../Util/TDbParameterModule.md) - Parameter storage module

## Change Log

- 4.3.3 — `param/set` and `param/get` accept the key or value `0` (and an empty value); the index table headed its value column `Parameter Key`; the missing-key error of `set` named `Get`.
