# Data/TDbConnection

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`TDbConnection`**

## Class Info
**Location:** `framework/Data/TDbConnection.php`
**Namespace:** `Prado\Data`
**Extends:** [`TComponent`](../TComponent.md)
**Implements:** [`IDbConnection`](./IDbConnection.md) (which extends [`IDataConnection`](./IDataConnection.md))

## Overview
`TDbConnection` is the PDO connection wrapper of the Data layer. It owns the `PDO` handle and creates the objects that work against it: [`TDbCommand`](./TDbCommand.md) (via `createCommand()`; the subclass is picked per driver), [`TDbDataReader`](./TDbDataReader.md) (returned by `TDbCommand::query()`), and [`TDbTransaction`](./TDbTransaction.md) (via `beginTransaction()`). All driver-specific knowledge (charset SQL, DSN parameters, post-connect setup, command class, metadata class) is looked up in [`TDbDriverCapabilities`](./TDbDriverCapabilities.md); `TDbConnection` contains no per-driver branching of its own.

The connection is not opened until `Active` is set to `true`. It is also a module-style component: [`TDataSourceConfig`](./TDataSourceConfig.md) configures one from application configuration.

```php
$conn = new TDbConnection('mysql:host=localhost;dbname=myapp', 'user', 'pass', TDataCharset::UTF8);
$conn->Active = true;   // opens the PDO connection; $conn->Active = false closes it
```

## Properties

| Property | Description |
|----------|-------------|
| `ConnectionString` | PDO DSN, e.g. `mysql:host=localhost;dbname=mydb`, `pgsql:host=...;dbname=...`, `sqlite:/path/to/db.sqlite`. Never mutated by the connection (see Socket and Charset). |
| `Username`, `Password` | Credentials. The constructor and `setPassword()` mark the password `#[\SensitiveParameter]`. |
| `Charset` | Connection charset as a universal IANA-style name (`UTF-8`, `ISO-8859-1`; see [`TDataCharset`](./TDataCharset.md)); `''` means the server default. @since 4.3.3 |
| `Socket` | Unix domain socket path for MySQL (path to the socket file) and PostgreSQL (directory holding it); ignored by other drivers. @since 4.3.3 |
| `Active` | Opens (`true`) or closes (`false`) the connection. Closing while a transaction is still held by the database rolls it back and raises `OnRollback` after the close. |
| `Attributes` | PDO options. Before the connection opens they are stored and passed to the `PDO` constructor; afterwards `setAttribute()` applies them directly. `getAttribute()` falls back to the stored value while closed. |
| `ColumnCase` | [`TDbColumnCaseMode`](./TDbColumnCaseMode.md): `Preserved`, `LowerCase`, `UpperCase` (`PDO::ATTR_CASE`). |
| `NullConversion` | [`TDbNullConversionMode`](./TDbNullConversionMode.md): `Preserved`, `EmptyStringToNull`, `NullToEmptyString` (`PDO::ATTR_ORACLE_NULLS`). |
| `TransactionClass` | Class name that `beginTransaction()` instantiates; default `DEFAULT_TRANSACTION_CLASS` (`TDbTransaction`). `null` or `''` resets to the default. Must extend `TDbTransaction`. @since 3.1.7 |
| `AutoCommit` | Reads/writes `PDO::ATTR_AUTOCOMMIT`. Reads `false` and writes are a no-op when `HasAutoCommit` is `false`. |
| `HasAutoCommit` | Read-only; whether the driver exposes `ATTR_AUTOCOMMIT` (`TDbDriverCapabilities::hasAutoCommitAttribute()`; false for sqlite, pgsql, sqlsrv, dblib). @since 4.3.3 |
| `Persistent` | `PDO::ATTR_PERSISTENT`; unsupported by some DBMS (sqlite). |
| `DatabaseCharset` | Read-only; the charset the live connection reports (see Charset). @since 4.3.3 |
| `CurrentTransaction`, `LastTransaction` | See Transactions. |
| `PdoInstance` | The `PDO` object, `null` until opened. |
| `DriverName` | `PDO::ATTR_DRIVER_NAME` while open; before opening, parsed (lower-cased) from the DSN prefix, and `TDbException` `dbconnection_connection_inactive` when the DSN has none. |
| `ClientVersion`, `ConnectionStatus`, `Prefetch`, `ServerInfo`, `ServerVersion`, `Timeout` | Read-only wrappers over the matching `PDO::ATTR_*` attributes. |
| `DbMetaData` | The cached [`IDbMetaData`](./Common/IDbMetaData.md) helper (a [`TDbMetaData`](./Common/TDbMetaData.md) subclass), created on first use from `TDbMetaData::getInstance($this)`; throws `dbmetadata_not_meta_data` if the driver's handler is not an `IDbMetaData`. |

`TDbConnection::getAvailableDrivers()` (static) returns `PDO::getAvailableDrivers()`. The constants `PARAM_NULL`, `PARAM_INT`, `PARAM_STR`, `PARAM_LOB`, `PARAM_BOOL` bind the [`IDataConnection`](./IDataConnection.md) tokens to the `PDO::PARAM_*` values.

## Key Methods

```php
$cmd = $conn->createCommand($sql);           // TDbCommand (driver subclass); throws if inactive
$tx  = $conn->beginTransaction();            // TDbTransaction
$conn->commit();  $conn->rollback();         // act on the current transaction without its object
$conn->quoteString($s);                      // PDO::quote(); null becomes the SQL literal NULL
$conn->quoteTableName($n);                   // via DbMetaData
$conn->quoteColumnName($n);
$conn->quoteColumnAlias($n);
$conn->getLastInsertID($sequence = '');      // '' passes null to PDO, so pgsql uses LASTVAL()
$conn->getPdoInstance();                     // raw PDO, or null while closed
$conn->assertActive();                       // throws dbconnection_connection_inactive; @since 4.3.3
```

`createCommand()`, `quoteString()`, and `getLastInsertID()` call `assertActive()`. `getAttribute()` calls it only when a PDO instance exists. Protected hooks: `open()`, `close()` (both reached through `setActive()`), `createTransaction()` (@since 4.3.3), `completeTransaction()`, `setConnectionCharset()`, `applyCharsetToDsn()`, `applySocketToDsn()` (@since 4.3.3), `extractCharsetFromDsn()` and `extractDriverFromDsn()` (@since 4.3.3).

### Opening sequence

`open()` does nothing when a PDO exists. Otherwise: (1) `applySocketToDsn()`, then read any charset embedded in the result; (2) `new PDO(applyCharsetToDsn($dsn), user, pass, Attributes)`; (3) force `ATTR_ERRMODE = ERRMODE_EXCEPTION`; (4) apply `TDbDriverCapabilities::getPostConnectAttributes()` (MySQL: emulated prepares and stringified fetches); (5) reconcile the `Charset` property with the DSN or the server (below); (6) run `TDbDriverCapabilities::getPostConnectSql()` (Oracle NLS date formats, SQLite `PRAGMA foreign_keys = ON`). A `PDOException` becomes `TDbException` `dbconnection_open_failed`.

## Charset (@since 4.3.3)

`Charset` takes a universal name; `TDbDriverCapabilities::resolveCharset()` translates it per driver and `unresolveCharset()` translates back.

| Driver | How the charset is applied |
|--------|----------------------------|
| mysql | Injected into the DSN (`charset=`) before opening; a charset already in the DSN wins. A later `setCharset()` on the open connection runs `SET NAMES ?` (prepared). |
| pgsql | After connect, unconditionally: `SET client_encoding TO <quoted>`. |
| sqlite | After connect: `PRAGMA encoding = <quoted>`; only effective on a database with no tables, failures are ignored. The property is then read back from `PRAGMA encoding` so it reflects the real encoding. |
| firebird, oci, dblib | Injected into the DSN (`charset=`) before opening; cannot change afterwards. |
| sqlsrv | Injected as `CharacterSet=`, but only `UTF-8` and `SQLSRV_ENC_CHAR` are accepted; any other value is silently omitted and `Charset` is cleared on open. |
| ibm | No charset support; ignored. |

- **DSN wins**: a charset already in the DSN is kept, and the `Charset` property is reset to its unresolved value on open.
- **`setCharset()` on an open connection** throws `dbconnection_charset_unchangeable` for drivers that do not support runtime change (everything except mysql, pgsql, sqlite).
- **`getDatabaseCharset()`** asks the live connection (`TDbDriverCapabilities::getCharsetQuerySql()`: mysql `SELECT @@character_set_connection`, sqlite `PRAGMA encoding`, pgsql `SELECT pg_client_encoding()`, firebird `MON$ATTACHMENTS` join). For oci, sqlsrv, dblib, and ibm it returns the resolved `Charset` value. It returns the stored `Charset` when inactive or when the query fails.

## Unix Socket (@since 4.3.3)

When `Socket` is non-empty, `open()` rewrites a temporary copy of the DSN: MySQL removes `host=` and `port=` and prepends `unix_socket=<path>` (a DSN that already has `unix_socket=` is left alone); PostgreSQL replaces or injects `host=<directory>` (libpq treats a leading `/` as a socket directory). Other drivers ignore it. Changing `Socket` while open takes effect on the next open.

## Transactions

```php
$tx = $conn->beginTransaction();
try {
    $conn->createCommand($sql1)->execute();
    $conn->createCommand($sql2)->execute();
    $tx->commit();
} catch (Exception $e) {
    if ($tx->getActive()) {
        $tx->rollback();
    }
    throw $e;
}
```

- `beginTransaction()` throws `dbconnection_active_transaction` while a transaction is open (no nesting; use SAVEPOINTs by hand), and `dbconnection_transaction_class_invalid` when `TransactionClass` does not produce a `TDbTransaction`. The token is created before `PDO::beginTransaction()`, so a bad class never leaves a database transaction open. pdo_firebird gets a pre-begin `PDO::commit()` flush (`requiresPreBeginTransactionFlush`).
- `getCurrentTransaction()` returns the token only while it is active; `getLastTransaction()` returns the most recently begun token, active or not (@since 4.3.3).
- `commit()` / `rollback()` (@since 4.3.3) do the PDO call, then `completeTransaction()` (deactivates the token and, for pdo_firebird, commits the implicit transaction the driver reopens), then raise the token's `OnCommit` / `OnRollback`. They return `true`, `false` when no transaction is active, or `null` when the connection is closed. A failed commit leaves the token active; a failed rollback with the database no longer holding the transaction deactivates it. Events and their guarantees are specified in [`TDbTransaction`](./TDbTransaction.md#events-since-440).
- `TDbTransaction::commit()`/`rollback()` simply call these methods on their connection.

## Patterns & Gotchas

- **Always bind parameters** — never interpolate user input into SQL; use `bindValue()`/`bindParameter()` on the command.
- **Depend on `IDataConnection`** for driver-agnostic code; test `instanceof IDbConnection` before using `getPdoInstance()`.
- **Serialization** (@since 4.3.3) — `_pdo`, `_active`, and `_transaction` are excluded; a wakened connection is closed and must be reopened. `_dbMeta` is kept only when already populated.
- **Charset cannot change after opening** for DSN-only drivers; check `TDbDriverCapabilities::supportsRuntimeCharsetSet()` or catch the exception.
- **`getDbMetaData()`** selects the driver subclass by `getDriverName()`; an unsupported driver throws `dbmetadata_invalid_database_driver` unless a handler answers `fxDataGetMetaDataClass` (see [`TDbDriverCapabilities`](./TDbDriverCapabilities.md#metadata-class-resolution)).
- **No events** — `TDbConnection` raises none itself; transaction events belong to the token.

## Change Log

- 4.3.3 — `getLastInsertID()` with no sequence name works on PostgreSQL (`LASTVAL()`); `CURRVAL('')` failed.

## See Also

- [`IDataConnection`](./IDataConnection.md), [`IDbConnection`](./IDbConnection.md) — interfaces implemented
- [`TDbCommand`](./TDbCommand.md), [`TDbDataReader`](./TDbDataReader.md), [`TDbTransaction`](./TDbTransaction.md) / [`TDataTransaction`](./TDataTransaction.md) — objects the connection creates
- [`TDbDriverCapabilities`](./TDbDriverCapabilities.md), [`TDbDriver`](./TDbDriver.md), [`TDataCharset`](./TDataCharset.md) — driver names, capabilities, charsets
- [`TDataSourceConfig`](./TDataSourceConfig.md), [`TDbPropertiesTrait`](./TDbPropertiesTrait.md) — configuring and sharing connections
