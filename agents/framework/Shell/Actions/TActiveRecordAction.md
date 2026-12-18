# Shell/Actions/TActiveRecordAction

### Directories
[framework](../../INDEX.md) / [Shell](../INDEX.md) / [Actions](./INDEX.md) / **`TActiveRecordAction`**

## Class Info
**Location:** `framework/Shell/Actions/TActiveRecordAction.php`
**Namespace:** `Prado\Shell\Actions`

## Overview
Generates [`TActiveRecord`](../../Data/ActiveRecord/TActiveRecord.md) class skeletons from database tables.

## Availability

This action is only registered by `TShellApplication::installShellActions()` when a `TActiveRecordConfig` module is present (`hasActiveRecordConfig()` returns true).

## Usage

```bash
# Generate for single table
php prado-cli.php activerecord/generate table_name App.Models.User

# Generate with SOAP properties
php prado-cli.php activerecord/generate table_name App.Models.User soap

# Overwrite existing files
php prado-cli.php activerecord/generate table_name App.Models.User soap overwrite

# Generate for ALL tables
php prado-cli.php activerecord/generate-all App.Records

# With soap and overwrite flags, and prefix/suffix
php prado-cli.php activerecord/generate-all App.Records soap overwrite MyPrefix MySuffix

# Suffix only (soap and overwrite are positional — use empty or omit)
php prado-cli.php activerecord/generate-all App.Records soap false "" MySuffix
```

## Action Definition

| Property | Value |
|----------|-------|
| `action` | `'activerecord'` |
| `methods` | `['generate', 'generate-all']` |
| `parameters` | `generate`: `[table, output]`; `generate-all`: `[output]` |
| `optional` | `generate`: `[soap, overwrite]`; `generate-all`: `[soap, overwrite, prefix, suffix]` |

## Subcommands

### `activerecord/generate <table> <output> [soap] [overwrite]`

Generates a single record class for `<table>`. `<output>` is a Prado namespace path (e.g., `App.Models.User`). The output file must resolve to a path inside the application base directory. Skips generation if the file already exists and `overwrite` is not set. A table or view without columns, or one the database does not know (`TDbException`), writes an error and generates nothing. The class header carries a 24-hour (`H:i:s`) timestamp. `generate($line)` is a public helper that runs `actionGenerate()` from a space-separated command line (at most `generate <table> <output> soap overwrite`).

### `activerecord/generate-all <output> [soap] [overwrite] [prefix] [suffix]`

Queries the database for all base tables (driver-specific SQL) and calls `actionGenerate()` for each. `<output>` is the base namespace directory. Generated class names are `prefix . ucfirst(table_name) . suffix`, with every character outside `[A-Za-z0-9_\x80-\xff]` replaced by `_`. All arguments are positional (not flags); `soap` and `overwrite` accept the literal word or `true`, anything else (e.g. `false`) is off. The connection is activated for the query and restored to its previous active state afterwards, also for an unsupported driver. An unsupported driver or a missing connection writes an error and the action still returns handled.

## Output File Constraint

`getOutputFile()` enforces that the resolved output path is within the application `BasePath`. The check compares canonical (`realpath`) paths on a directory boundary, so a sibling directory such as `<BasePath>-other` or a symbolic link out of the base path is rejected. Files outside the app directory are rejected with an error.

## Supported Databases

MySQL, MySQLi, SQLite, PostgreSQL, MSSQL, SQLSRV, DBLIB, Oracle, IBM DB2, Firebird/Interbase

## See Also

- [TShellAction](../TShellAction.md) - Base class
- [TActiveRecord](../../Data/ActiveRecord/TActiveRecord.md) - Active Record base class
- [TShellApplication](../TShellApplication.md) - `hasActiveRecordConfig()` gate

## Change Log

- 4.3.3 — `generate-all` generates every table with the given `soap`/`overwrite` flags; it passed flags `actionGenerate()` ignored and read the wrong argument positions.
- 4.3.3 — `getOutputFile()` compares canonical paths on a directory boundary; a string prefix check accepted sibling directories and symbolic links outside `BasePath`.
- 4.3.3 — A missing database connection or unknown table writes an error instead of throwing; `generate-all` restores the connection's active state and sanitizes class names.
