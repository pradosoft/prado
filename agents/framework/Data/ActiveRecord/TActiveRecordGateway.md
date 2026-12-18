# Data/ActiveRecord/TActiveRecordGateway

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [ActiveRecord](./INDEX.md) / **`TActiveRecordGateway`**

## Class Info
**Location:** `framework/Data/ActiveRecord/TActiveRecordGateway.php`
**Namespace:** `Prado\Data\ActiveRecord`
**Extends:** [`TComponent`](../../TComponent.md)

## Overview
`TActiveRecordGateway` executes the commands behind [`TActiveRecord`](./TActiveRecord.md) operations and returns raw row data (arrays or readers) that the finder turns into records. It resolves a record's table name, reads and caches the table metadata, builds one [`TDataGatewayCommand`](../DataGateway/TDataGatewayCommand.md) per connection string, and forwards the command events to the calling record. Application code does not call it directly; it is created lazily by [`TActiveRecordManager`](./TActiveRecordManager.md) from `GatewayClass`.

## Constants
- `TABLE_CONST = 'TABLE'`, `TABLE_METHOD = 'table'` - the names looked up on a record class.
- `DEFAULT_DATA_GATEWAY_CLASS` - class used for `DataGatewayClass`.

## Table Metadata

`getRecordTableName($record)` (protected): the `TABLE` constant, else the `table()` method, else the lower-cased class name without its namespace; an empty constant or method result throws `ar_invalid_tablename_property` / `ar_invalid_tablename_method`.

`getRecordTableInfo($record)` and `getTableInfo(IDataConnection $connection, $tableName): TDbTableInfo`:
- The in-memory table-info cache and the metadata reader are kept **per connection object** in `WeakMap`s. Two connections with an identical connection string (for example two `sqlite::memory:` databases) read their own tables, and the entries are released with the connection.
- The metadata reader comes from `$connection->getDbMetaData()` (driver specific; see [`TDbMetaData`](../Common/TDbMetaData.md) and [`IDataMetaData`](../Common/IDataMetaData.md)).
- If the manager has a `Cache`, the table info is also stored there under the key `connectionString . tableName` (`driverName:objectId` for connections that are not a `TDbConnection`) and read back on a miss.

## Commands

`getCommand($record)` returns the `TDataGatewayCommand` for the record's connection string, creating it with `$tableInfo->createCommandBuilder($connection)` on first use. Because connections with equal connection strings share one command, each call re-points the builder at the record's own connection and table info before returning it, so SQL runs on the connection of the record being processed (`@since 4.3.3`). The gateway also remembers the current record so that `onCreateCommand()`/`onExecuteCommand()` raise the same event on the gateway and on that record.

`DataGatewayClass` (`setDataGatewayClass`/`getDataGatewayClass`) selects the command class.

## Operations

All take the `TActiveRecord` first: `findRecordByPK`, `findRecordsByPks` (reader), `findRecordsByCriteria($record, $criteria, $iterator = false)`, `findRecordBySql`, `findRecordsBySql` (reader), `findRecordsByIndex`, `countRecords`, `insert`, `update`, `delete`, `deleteRecordsByPk`, `deleteRecordsByCriteria`.

- `insert()` writes the record's values, then copies the generated sequence/auto-increment value into the sequence column property (`updatePostInsert()`).
- `update()` and `delete()` locate the row by the primary key values. The protected `updateAssociatedRecords()` helper exists, but `insert()`/`update()` do not call it (the calls are commented out), so saving a record does not save its related objects; call the relation handlers' `updateAssociatedRecords()` explicitly.
- Insert and update values (`getInsertValues()`, `getUpdateValues()`) are taken from the table metadata columns (skipping excluded columns, mapping through `getColumnValue()`). For a **schemaless** table (an `IDataSchemalessTableInfo` whose `isSchemaless()` is true, such as a MongoDB collection) the record's own public properties from [`getRecordColumnValues()`](./TActiveRecord.md) are used instead, with null values skipped on insert and the declared primary keys split off on update (`@since 4.3.3`).

## Patterns & Gotchas

- **Custom connections work** - `getTableInfo()` accepts any `IDataConnection`, so third-party drivers take part by supplying their metadata class (`fxDataGetMetaDataClass`).
- **Shared command** - do not hold a `TDataGatewayCommand` returned by `getCommand()` across other record operations; its builder is re-pointed on every call.
- **Cache scope** - the in-memory cache lives as long as the gateway (the manager's, per request); the application cache is what survives requests.

## Change Log
- 4.3.3 — Table info and metadata are cached per connection object, not per connection string.
- 4.3.3 — A shared command runs its SQL on the connection of the record being processed.
- 4.3.3 — The default table name is the lower-cased short class name.

## See Also

- [TActiveRecord](./TActiveRecord.md)
- [TActiveRecordManager](./TActiveRecordManager.md) - owns the gateway
- [IDataConnection](../IDataConnection.md)
