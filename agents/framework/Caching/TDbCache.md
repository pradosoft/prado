# Caching/TDbCache

### Directories
[framework](../INDEX.md) / [Caching](./INDEX.md) / **`TDbCache`**

## Class Info
**Location:** `framework/Caching/TDbCache.php`
**Namespace:** `Prado\Caching`
**Extends:** [`TCache`](./TCache.md)
**Implements:** [`IDbModule`](../Util/IDbModule.md)
**Since:** 3.1.0

## Overview
[TDbCache](./TDbCache.md) stores cached data in a database using PDO. By default uses SQLite for zero-configuration caching.

## Configuration

```xml
<modules>
    <!-- SQLite (default - runtime directory) -->
    <module id="cache" class="Prado\Caching\TDbCache" />

    <!-- MySQL with existing connection -->
    <module id="cache" class="Prado\Caching\TDbCache" ConnectionID="db" />

    <!-- Custom connection -->
    <module id="cache" class="Prado\Caching\TDbCache" 
            ConnectionString="mysql:host=localhost;dbname=app" 
            Username="user" Password="pass" />
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'cache' => [
            'class' => 'Prado\Caching\TDbCache',
            'properties' => ['ConnectionID' => 'db', 'CacheTableName' => 'pradocache'],
        ],
    ],
];
```

## Properties

- `ConnectionID` - ID of TDataSourceConfig module
- `ConnectionString` - PDO DSN
- `Username` / `Password` - Database credentials
- `CacheTableName` - Table name (default: `pradocache`); must be an SQL identifier, else `TInvalidDataValueException` (@since 4.3.3)
- `AutoCreateCacheTable` - Auto-create table (default: true)
- `FlushInterval` - Seconds between expired item cleanup (default: 60, 0=manual)

## Database Schema

```sql
CREATE TABLE pradocache (
    itemkey CHAR(128) PRIMARY KEY,
    value BLOB,
    expire INTEGER
);
CREATE INDEX IX_pradocache_expire ON pradocache (expire);
```

Note: auto-create uses `LONGBLOB` for MySQL, `BYTEA` for PostgreSQL, and `BLOB` for all other drivers. Indices are non-unique. The `expire` index is named `IX_<table>_expire` (`getExpireIndexName()`, each run of non-word characters in the table name becomes `_`), because SQLite and PostgreSQL scope index names to the schema, so two cache tables never collide (@since 4.3.3).

## Storage

- `setValue()` upserts: `REPLACE INTO` for MySQL/MySQLi and SQLite, `INSERT ... ON CONFLICT` for PostgreSQL, and a `MERGE` for IBM, Oracle and SQL Server/dblib. Other drivers insert after deleting the key inside a transaction. `addValue()` is a plain `INSERT` that returns `false` when the key exists.
- Keys and values are bound parameters (`:key`, `:value`); `getValue()` no longer interpolates the key into the SQL.
- Every statement runs through `runCacheCommand($sql, $params, $method)` (@since 4.3.3), which builds and binds a fresh command per attempt and, on failure, calls `initializeCache(true)` (re-creating the table) and tries once more. A second failure makes `setValue()`/`addValue()`/`flush()` return `false` and propagates from `getValue()`/`deleteValue()`.
- Global-state keys (`created`, `flushed`) come from `getTableStateKey($event)`: `TDbCache:<sha1 of connection id | dsn | sqlite file>:<table>:<event>`, so caches with the same table name in different databases keep their own state and a connection string is not written to global state (@since 4.3.3).

## Expiry Boundary Condition

`getValue()` uses `expire >= time()` — the exact moment of expiry is still considered valid (not expired). Items are treated as expired only when `expire < time()`. Similarly, `flushCacheExpired()` deletes rows where `expire < now` (not `<=`), so a row expiring at precisely the current second survives the flush pass.

## Cron Integration

`TDbCache` implements `fxGetCronTaskInfos()`, registering a cron task (`dbcacheflushexpired`) that calls `flushCacheExpired(true)` on demand. This allows scheduled expired-key cleanup instead of relying solely on the automatic `FlushInterval`.

## Subclass Extension Points (@since 4.3.3)

These protected methods are designed for overriding in subclasses:

| Method | Purpose |
|--------|---------|
| `getDbConnectionActivationType()` | Returns `true` — auto-activates the connection on every `getDbConnection()` call |
| `getCustomDbConnection()` | Builds a `TDbConnection` from `ConnectionString`/`Username`/`Password` when set; returns `null` if not configured |
| `getSqliteDatabaseName()` | Returns `'sqlite3.cache'` — the SQLite file name within the runtime path; override to use a different filename |

## See Also

- [TCache](./TCache.md) for full caching documentation

## Change Log

- 4.3.3 — `CacheTableName` is validated as an SQL identifier.
- 4.3.3 — The `expire` index is named after the table, so a second cache table in the same SQLite or PostgreSQL schema no longer fails on `IX_expire`.
- 4.3.3 — Created/flushed state is tracked per connection and table (previously per table name only).
- 4.3.3 — The PostgreSQL upsert binds nothing for `expire` (inlined like the other drivers); a missing-table retry rebinds a fresh command so SQLite recovers.