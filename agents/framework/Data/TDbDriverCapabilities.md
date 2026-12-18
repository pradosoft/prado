# Data/TDbDriverCapabilities

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`TDbDriverCapabilities`**

## Class Info
**Location:** `framework/Data/TDbDriverCapabilities.php`
**Namespace:** `Prado\Data`
**Since:** 4.3.3 (Data-layer back-port, Issue #1088)

## Overview

`TDbDriverCapabilities` is the single place that holds driver-specific knowledge for the supported PDO drivers. Every method is `public static` (the metadata helpers are `protected static`); the class has no instance state. Driver strings come from [`TDbDriver`](./TDbDriver.md) and charset names from [`TDataCharset`](./TDataCharset.md). It replaces the `switch ($driver)` branching that used to live in [`TDbConnection`](./TDbConnection.md), [`TDbTransaction`](./TDbTransaction.md), and [`TDbMetaData`](./Common/TDbMetaData.md): callers ask a capability question and never compare driver names themselves. Scaffold input selection is not part of this class; it moved with Active Record.

Guidelines when changing driver behavior:
- Add a new capability as a static method here that `match`es on `TDbDriver::DRIVER_*`, with a safe default (`null`, `false`, `[]`), and call it from the consumer. Do not add `if ($driver === ...)` to `TDbConnection`.
- Methods take the driver name as returned by `PDO::ATTR_DRIVER_NAME` (lower case). Only `resolveCharset()` and `unresolveCharset()` call `normalizeDriver()` first; the other lookups compare the raw string, so pass the canonical name.

## Driver Normalization

| Method | Description |
|--------|-------------|
| `normalizeDriver(string $driver): string` | Maps legacy aliases to canonical drivers: `interbase` to `firebird`, `mysqli` to `mysql`, `mssql` to `sqlsrv`. The `mysqli`/`mssql` names are extension names, never `PDO::ATTR_DRIVER_NAME` values; the aliases are historical guards. |

## Charset

| Method | Returns | Meaning |
|--------|---------|---------|
| `resolveCharset(string $charset, string $driver): string` | `string` | Translates a universal name (`'UTF-8'`, `'ISO-8859-1'`, or its canonical key such as `utf8`, `latin1`, `cp1252`) to the driver's name (e.g. mysql `utf8mb4`, oci `AL32UTF8`, pgsql `LATIN1`, dblib `ISO-8859-1`). An unmapped charset passes through unchanged; sqlsrv has an entry only for UTF-8; sqlite maps every non-UTF-16 charset to `UTF-8`; ibm has none. |
| `unresolveCharset(string $dbCharset, string $driver): string` | `string` | Reverse map from a driver-reported name back to the `TDataCharset` value; unknown names pass through. mysql `utf16` reads back as `UTF-16BE`. |
| `canonicalizeCharset($charset)` | `string` | Lower-cases and strips `-`, `_`, and spaces; used to compare charsets (`UTF-8` equals `utf8`). |
| `getCharsetSetSql(string $driver): ?string` | `?string` | Runtime SQL: mysql `SET NAMES ?` (a prepared `?`), pgsql `SET client_encoding TO %s` (a `sprintf` slot for a `quote()`d value, since `SET` cannot bind). `null` otherwise. |
| `getCharsetPragmaSql(string $driver): ?string` | `?string` | sqlite `PRAGMA encoding = %s`; otherwise `null`. |
| `supportsRuntimeCharsetSet(string $driver): bool` | `bool` | True for mysql, sqlite, pgsql. |
| `requiresPostConnectCharset(string $driver): bool` | `bool` | True for pgsql (no DSN parameter; applied after connect). |
| `requiresPostConnectCharsetReadback(string $driver): bool` | `bool` | True for sqlite: after `PRAGMA encoding` the real encoding is read back, because the pragma is ignored once tables exist. |
| `getCharsetDsnParam(string $driver): ?string` | `?string` | DSN parameter name: `charset` for mysql, firebird, interbase, oci, dblib; `CharacterSet` for sqlsrv; else `null`. |
| `getCharsetDsnPattern(string $driver): ?string` | `?string` | Case-insensitive regex that finds an existing charset directive in a DSN and captures its value in group 1. |
| `getDsnAcceptedCharsets(string $driver): ?array` | `?array` | Allow-list of DSN values: `['UTF-8', 'SQLSRV_ENC_CHAR']` for sqlsrv, `null` (any) otherwise. |
| `getCharsetQuerySql(string $driver): ?string` | `?string` | SQL that reports the connection charset (mysql, sqlite, pgsql, firebird, which needs the MONITOR privilege). `null` for oci, sqlsrv, dblib, ibm. |
| `supportsCharset(string $driver): bool` | `bool` | False only for ibm. |

## Unix Socket DSN Rewriting

Used by `TDbConnection::applySocketToDsn()`.

| Method | mysql | pgsql | others |
|--------|-------|-------|--------|
| `getSocketDsnParam()` | `unix_socket` | `host` | `null` (socket unsupported; DSN unchanged) |
| `getSocketDsnConflictParam()` | `unix_socket` (already present, so the DSN wins) | `null` (always rewritten) | `null` |
| `getSocketDsnParamsToRemove()` | `['host', 'port']` | `[]` | `[]` |

## Connection Setup

| Method | Description |
|--------|-------------|
| `getPostConnectAttributes(string $driver): array` | `PDO::ATTR_*` map applied right after opening. mysql: `ATTR_EMULATE_PREPARES = true` (the binary protocol corrupts ZEROFILL and ENUM/SET values) and `ATTR_STRINGIFY_FETCHES = true` (PHP 8.1 emulated prepares otherwise return native `int`/`float`, breaking ZEROFILL and BIGINT UNSIGNED). Others `[]`. |
| `getPostConnectSql(string $driver): array` | Ordered SQL run after opening. oci: `ALTER SESSION` to ISO 8601 `NLS_DATE_FORMAT`, `NLS_TIMESTAMP_FORMAT`, `NLS_TIMESTAMP_TZ_FORMAT`. sqlite/sqlite2: `PRAGMA foreign_keys = ON` (per connection, not persisted). Others `[]`. |
| `getCommandClass(string $driver): string` | `TOracleDbCommand::class` for oci, `TDbCommand::class` otherwise; used by `TDbConnection::createCommand()`. |
| `hasAutoCommitAttribute(string $driver): bool` | False for sqlite, pgsql, sqlsrv, dblib; true otherwise. Backs `TDbConnection::getHasAutoCommit()`. |
| `requiresUntypedParameters(string $driver): bool` | True for ibm: bind with no type token (see `TDbCommand::getColumnTypeFromValue()`). |
| `requiresPreBeginTransactionFlush(string $driver): bool` | True for firebird: commit the implicit transaction before `PDO::beginTransaction()`. |
| `requiresPostTransactionFlush(string $driver): bool` | True for firebird: commit the implicit transaction the driver opens after every commit/rollback, so the next snapshot sees the completed work. |
| `getListTablesSql(string $driver): ?string` | SQL listing user tables (first column is the name) for mysql, sqlite(2), pgsql (schema `public`), firebird/interbase, sqlsrv/dblib, oci, ibm; `null` for unknown drivers. Used by the ActiveRecord code-generation shell action. |

## Metadata Class Resolution

`getMetaDataClass(IDataConnection|string $connection): ?string` returns the [`IDataMetaData`](./Common/IDataMetaData.md) class for a connection or driver name. Built-in classes: mysql `TMysqlMetaData`, sqlite/sqlite2 `TSqliteMetaData`, pgsql `TPgsqlMetaData`, firebird/interbase `TFirebirdMetaData`, sqlsrv/dblib `TSqlSrvMetaData`, oci `TOracleMetaData`, ibm `TIbmMetaData`.

| Argument | Resolution order | When nothing resolves |
|----------|------------------|----------------------|
| driver-name string | built-in only | returns `null` |
| `TDbConnection` | built-in, then the event | throws `TDbException` `dbmetadata_invalid_database_driver` |
| any other `IDataConnection` (plugin) | the event, then built-in | same |

The **`fxDataGetMetaDataClass`** global event is raised on the connection (sender = connection, parameter = lower-cased driver name) by `raiseMetaDataClassEvent()`. The last non-empty handler return wins and must be the name of a class implementing `IDataMetaData`, else `TDbException` `dbmetadata_not_meta_data`. A connection that is not a `TComponent` cannot raise it and uses built-ins only. Plugin connections are asked first because they can report a built-in driver name (for example a `mysqli`-based connection reporting `mysql`) while needing their own metadata class.

```php
// A plugin supplies metadata for a driver PRADO does not know
$app->attachEventHandler('fxDataGetMetaDataClass', function ($conn, $driver) {
    return $driver === 'acme' ? AcmeMetaData::class : null;
});
```

## Patterns & Gotchas

- **Driver names are case-sensitive here**: pass the lower-case PDO name; `getMetaDataClass()` lower-cases for you, the other methods do not.
- **Aliases only affect charsets**: `getCharsetSetSql('mysqli')` is `null`; normalize first when a legacy string can reach you.
- **Adding a driver**: extend the relevant `match` arms, add the metadata class to `getBuiltInMetaDataClass()` (or supply it through `fxDataGetMetaDataClass`), and add rows to the charset tables.
- **SQL Server**: `sqlsrv` and `dblib` share `TSqlSrvMetaData`; the former `Mssql` classes are gone.

## See Also

- [`TDbConnection`](./TDbConnection.md) — main consumer (open sequence, charset, socket, transactions, `createCommand()`)
- [`TDbCommand`](./TDbCommand.md) — `getColumnTypeFromValue()`, `getCommandClass()` target
- [`TDbDriver`](./TDbDriver.md), [`TDataCharset`](./TDataCharset.md) — the constants these methods accept and return
- [`TDbMetaData`](./Common/TDbMetaData.md), [`IDataMetaData`](./Common/IDataMetaData.md) — resolved metadata classes
