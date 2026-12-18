# Data/Common/TDbMetaData

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`TDbMetaData`**

## Class Info
**Location:** `framework/Data/Common/TDbMetaData.php`
**Namespace:** `Prado\Data\Common`
**Extends:** `TComponent`
**Implements:** [`IDbMetaData`](./IDbMetaData.md) (and through it [`IDataMetaData`](./IDataMetaData.md))
**Since:** 3.1

## Overview

`TDbMetaData` is the abstract base class for retrieving schema metadata (tables, columns, keys) from a database connection. It caches `TDbTableInfo` instances per table name to avoid redundant queries.

The static factory `TDbMetaData::getInstance($conn)` selects the right driver-specific subclass and returns an `IDataMetaData`. It raises the `fxDataGetMetaDataClass` global event so third-party code can supply a class name: for a `TDbConnection` with an unsupported driver, and first for any other `IDataConnection`.

## Constructor

```php
new TDbMetaData(IDataConnection $conn)
```

The connection is stored and returned by `getDbConnection()`. All built-in driver subclasses call this via `parent::__construct($conn)`.

## Static Factory

```php
TDbMetaData::getInstance(IDataConnection $conn): ?IDataMetaData
```

1. Calls `$conn->setActive(true)` to ensure the connection is open.
2. Delegates class resolution to `TDbDriverCapabilities::getMetaDataClass($conn)`, which encapsulates the whole `fxDataGetMetaDataClass` flow: **plugin connections** (any `IDataConnection` that is not a `TDbConnection`) raise `fxDataGetMetaDataClass` first and fall back to the built-in class; a **`TDbConnection`** uses the built-in class for its driver and only raises the event for an unknown driver name. Handlers return a fully-qualified class name implementing `IDataMetaData`; the **last returned value** wins (`array_pop`).
3. The resolved class is instantiated with `new $class($conn)`; `getInstance()` throws `TDbException('dbmetadata_not_meta_data')` if the instance does not implement `IDataMetaData`.
4. `TDbDriverCapabilities::getMetaDataClass()` throws `TDbException('dbmetadata_invalid_database_driver')` when neither a built-in class nor a handler supplies one; in that case `getInstance()` never returns — it may only return `null` when the resolved class is null (e.g. resolution made before connection activation).

## Key Methods

```php
$meta->getDbConnection(): IDataConnection       // connection this instance was created for
$meta->getTableInfo(?string $tableName): TDbTableInfo  // cached per-table schema
$meta->clearTableInfo(?string $tableName = null): void  // evict one or all cached entries (@since 4.3.3)
$meta->createCommandBuilder(?string $tableName): TDbCommandBuilder
$meta->findTableNames(string $schema = ''): array
$meta->quoteTableName(string $name, string $lft = '', string $rgt = ''): string
$meta->quoteColumnName(string $name, string $lft = '', string $rgt = ''): string
$meta->quoteColumnAlias(string $name, string $lft = '', string $rgt = ''): string
```

`getTableInfo(null)` uses the connection string as the cache key and returns an empty table-info object of the class named by `getTableInfoClass()` (schema-less introspection stub). Subclasses override `getTableInfoClass()` to return their driver's `TDbTableInfo` subclass and must implement `createTableInfo()` and `findTableNames()`.

The quoting helpers strip any pre-existing quote characters from the `$delimiterIdentifier` set (`` ` ``, `"`, `'`, `[`, `]`) before wrapping the name in the driver-specific delimiters passed as the 2nd/3rd arguments (received via `func_get_args()`); dotted names are quoted segment by segment.

## Subclasses

| Driver string(s) | Class |
|---|---|
| `mysql` | [`TMysqlMetaData`](./Mysql/TMysqlMetaData.md) |
| `pgsql` | [`TPgsqlMetaData`](./Pgsql/TPgsqlMetaData.md) |
| `sqlite`, `sqlite2` | [`TSqliteMetaData`](./Sqlite/TSqliteMetaData.md) |
| `sqlsrv`, `dblib` | [`TSqlSrvMetaData`](./SqlSrv/TSqlSrvMetaData.md) |
| `oci` | [`TOracleMetaData`](./Oracle/TOracleMetaData.md) |
| `ibm` | [`TIbmMetaData`](./Ibm/TIbmMetaData.md) |
| `firebird`, `interbase` | [`TFirebirdMetaData`](./Firebird/TFirebirdMetaData.md) |

The table lists the built-in lookup of `TDbDriverCapabilities::getMetaDataClass()`; the removed `Mssql` driver classes have no entry, and `mysqli` (not a PDO driver) resolves only through an `fxDataGetMetaDataClass` handler.

## Patterns & Gotchas

- **Always use `getInstance()`** — never instantiate a driver subclass directly. The factory handles driver detection and the third-party fallback event.
- **`getTableInfo()` caches** — repeated calls return the same `TDbTableInfo` object. Call `clearTableInfo($tableName)` (or `clearTableInfo()` for all tables) after a DDL change so the next call rebuilds from the live schema.
- **Third-party drivers** — implement [`IDataMetaData`](./IDataMetaData.md) and register via an `fxDataGetMetaDataClass` handler returning your class name (not an instance). The last handler wins, so plugins can override earlier registrations.
- **`$conn` need not be `TDbConnection`** — `getInstance()` accepts any `IDataConnection`, enabling custom connection implementations end-to-end.

## See Also

- [IDbMetaData](./IDbMetaData.md) — SQL discovery interface this class implements (quoting helpers)
- [IDataMetaData](./IDataMetaData.md) — Driver-agnostic parent interface
- [TDbTableInfo](./TDbTableInfo.md) — Returned by `getTableInfo()`
- [TDbCommandBuilder](./TDbCommandBuilder.md) — Returned by `createCommandBuilder()`
- [IDataConnection](../IDataConnection.md) — Connection contract

## Change Log

- 4.3.3 — `getTableInfo()` resolves a fully-qualified `getTableInfoClass()` of a Composer extension through the autoloader; it threw `dbmetadata_tableinfo_class_invalid` (#1513).
