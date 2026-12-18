# Data/Common/IDataCommandBuilder

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`IDataCommandBuilder`**

## Interface Info
**Location:** `framework/Data/Common/IDataCommandBuilder.php`
**Namespace:** `Prado\Data\Common`
**Extends:** [`IDataCriteriaBuilder`](./IDataCriteriaBuilder.md)
**Since:** 4.3.3

## Overview

`IDataCommandBuilder` defines the contract for building CRUD commands against a specific table. Implementations are returned by [`IDataMetaData::createCommandBuilder()`](./IDataMetaData.md) and are consumed by the Active Record and DataGateway layers.

The interface is shaped after [`TDbCommandBuilder`](./TDbCommandBuilder.md) (the canonical SQL implementation) but is intentionally decoupled from it, so application code and third-party PRADO plugins can supply entirely custom builders — e.g. for NoSQL or time-series stores — without inheriting the SQL class hierarchy. Method signatures are SQL-centric (WHERE clause strings, column → value parameter arrays, column → direction ordering arrays, integer limit/offset, and a column-select descriptor); the portable criteria methods taking an `IDataCriteria` are inherited from [`IDataCriteriaBuilder`](./IDataCriteriaBuilder.md), and the SQL-string composition helpers live on the [`IDbCommandBuilder`](./IDbCommandBuilder.md) sub-interface.

## Interface Methods

| Method | Description |
|--------|-------------|
| `getDbConnection()` | Returns the [`IDataConnection`](../IDataConnection.md) this builder operates against. |
| `setDbConnection($value)` | Binds the connection the builder creates its commands on; the ActiveRecord gateway calls it before every command, so a builder cached per connection string follows the record's current connection object. (@since 4.3.3) |
| `getTableInfo()` | Returns the [`IDataTableInfo`](./IDataTableInfo.md) this builder is bound to. |
| `setTableInfo($value)` | Binds the table metadata; called by the ActiveRecord gateway to re-point a cached builder at the current record's table. (@since 4.3.3) |
| `getLastInsertID()` | Last inserted ID (using any sequence column in the table metadata); null when the table has no sequence column. |
| `createFindCommand($where, $params, $ordering, $limit, $offset, $select)` | Creates a `SELECT` command; defaults `'1=1'`, no ordering, no limit/offset, `'*'` columns. |
| `createCountCommand($where, $params, $ordering, $limit, $offset)` | Creates a `SELECT COUNT(*)` command. |
| `createInsertCommand($data)` | Creates an `INSERT` command; `$data` is a column → value map. |
| `createInsertOrIgnoreCommand(array $data): IDataCommand` | Creates an INSERT OR IGNORE command; base implementation throws `TDbException` — supporting drivers must override. |
| `createUpsertCommand(array $data, ?array $updateData, ?array $conflictColumns): IDataCommand` | Creates an UPSERT (INSERT … ON CONFLICT … UPDATE) command; base throws `TDbException`. `$updateData` null means all non-key columns of `$data`; `$conflictColumns` null means the table's primary key. |
| `createUpdateCommand($data, $where, $params)` | Creates an `UPDATE` command. |
| `createDeleteCommand($where, $params)` | Creates a `DELETE` command. |
| `createCommand($sql)` | Creates a raw SQL command on the underlying connection. |
| `bindColumnValues($command, $values)` | Binds column-name → value pairs using each column's native type. |
| `bindArrayValues($command, $values)` | Binds positional or named value arrays to a command. |
| `tableExists()` | Whether the builder's table (collection) exists in the underlying store. (@since 4.3.3) |

All command methods return an [`IDataCommand`](../IDataCommand.md).

## See Also

- [`TDbCommandBuilder`](./TDbCommandBuilder.md) — SQL/PDO implementation
- [`IDbCommandBuilder`](./IDbCommandBuilder.md) — SQL-string composition sub-interface
- [`IDataCriteriaBuilder`](./IDataCriteriaBuilder.md) — portable criteria methods inherited by this interface
- [`IDataMetaData`](./IDataMetaData.md) — factory that returns builders via `createCommandBuilder()`
- [`IDataTableInfo`](./IDataTableInfo.md) — table schema bound to this builder
- [`IDataConnection`](../IDataConnection.md) — connection used to execute commands
