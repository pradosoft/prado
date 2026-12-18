# Data/Common/TDbTableInfo

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`TDbTableInfo`**

## Class Info
**Location:** `framework/Data/Common/TDbTableInfo.php`
**Namespace:** `Prado\Data\Common`
**Extends:** `TComponent`
**Implements:** [`IDataTableInfo`](./IDataTableInfo.md)
**Since:** 3.1

## Overview
`TDbTableInfo` describes the metadata of a single database table or view. Each instance holds a flat info array for table-level attributes and a `TMap` of [`TDbTableColumn`](./TDbTableColumn.md) objects keyed by the bare column ID, plus the primary-key and foreign-key column name lists discovered during introspection. Instances are created by driver-specific [`TDbMetaData`](./TDbMetaData.md) subclasses and returned — cached — by `TDbMetaData::getTableInfo()`.

## Constructor

```php
new TDbTableInfo(array $tableInfo = [], array $primary = [], array $foreign = [])
```

The info array keys recognized by the base class (each with a getter): `TableName`, `IsView`, and `SchemaName` (gated by [`IDataHasSchema`](./IDataHasSchema.md)).

## Properties

- `TableName` - Unqualified name of the table or view (`getTableName()`); null for a stub without a table
- `SchemaName` - Schema/owner name; returns `null` for schema-less drivers (SQLite, Firebird). Non-null only when the concrete subclass implements [`IDataHasSchema`](./IDataHasSchema.md). (@since 4.3.3)
- `Columns` - `TMap` of column IDs to [`TDbTableColumn`](./TDbTableColumn.md) objects (`getColumns()`)
- `PrimaryKeys` - Array of primary key column names
- `ForeignKeys` - Array of foreign key definitions

## Key Methods

```php
$tableInfo->getTableName(): ?string
$tableInfo->getTableFullName(): string        // schema-qualified name where the driver supports it
$tableInfo->getSchemaName(): ?string          // null unless the class implements IDataHasSchema (@since 4.3.3)
$tableInfo->getIsView(): bool
$tableInfo->getColumns(): TMap
$tableInfo->getColumn(string $name): TDbTableColumn  // throws TDbException('dbtableinfo_invalid_column_name') if missing
$tableInfo->getColumnNames(): array           // identifier-quoted column names
$tableInfo->getLowerCaseColumnNames(): array  // strtolower(id) => canonical id, for dynamic-finder matching (@since 4.4.0)
$tableInfo->getPrimaryKeys(): array
$tableInfo->getForeignKeys(): array
$tableInfo->createCommandBuilder($connection): TDbCommandBuilder
```

`createCommandBuilder()` returns a plain [`TDbCommandBuilder`](./TDbCommandBuilder.md) in the base class; driver subclasses override it to return their specialised builder. `getTableFullName()` is overridden by schema-aware subclasses to prepend the quoted schema name.

## See Also

- [IDataHasSchema](./IDataHasSchema.md) - Marker interface controlling `getSchemaName()` behavior
- [IDataSchemalessTableInfo](./IDataSchemalessTableInfo.md) - Related capability: no authoritative column metadata (@since 4.4.0)
- [TDbTableColumn](./TDbTableColumn.md) - Column metadata
- [TDbCommandBuilder](./TDbCommandBuilder.md) - Query builder
- [TDbMetaData](./TDbMetaData.md) - Creates and caches table info
