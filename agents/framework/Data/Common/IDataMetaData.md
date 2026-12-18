# Data/Common/IDataMetaData

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`IDataMetaData`**

## Interface Info
**Location:** `framework/Data/Common/IDataMetaData.php`
**Namespace:** `Prado\Data\Common`
**Extended by:** [`IDbMetaData`](./IDbMetaData.md) (SQL identifier quoting)
**Since:** 4.3.3

## Overview

`IDataMetaData` defines the contract for a database metadata handler — an object that can introspect a data store's schema (tables, columns, keys) and produce command builders for CRUD operations.

All built-in driver-specific metadata classes implement this interface by extending [`TDbMetaData`](./TDbMetaData.md), which implements the [`IDbMetaData`](./IDbMetaData.md) sub-interface (`quoteTableName()`, `quoteColumnName()`, `quoteColumnAlias()`). Third-party driver implementations may implement `IDataMetaData` directly without extending `TDbMetaData`; the quoting methods are documented through `@method` tags only.

## When This Interface Matters

`TDbMetaData::getInstance()` resolves its class through `TDbDriverCapabilities::getMetaDataClass()`, which raises the **`fxDataGetMetaDataClass`** global event on the connection, with the driver name as the parameter. A `TDbConnection` raises it when its PDO driver has no built-in Prado metadata class; any other `IDataConnection` (a Prado Data plugin connection) raises it before the built-in lookup, so a plugin reporting `mysqli` or `sqlsrv` supplies its own class. Event handlers must return the fully-qualified class name of a class implementing `IDataMetaData`. The returned class is then instantiated with the connection as the sole constructor argument.

## Methods

```php
$meta->getDbConnection(): IDataConnection   // the connection this instance was created for
$meta->getTableInfo(?string $tableName = null): IDataTableInfo  // table/column schema; null describes the current database
$meta->createCommandBuilder(?string $tableName = null): IDataCommandBuilder  // CRUD builder for a table
$meta->findTableNames(string $schema = ''): array  // all table names in the database/schema
```

## Implementing for a Custom Driver

```php
class MyDriverMetaData implements IDataMetaData
{
    public function __construct(private IDataConnection $conn) {}
    public function getDbConnection() { return $this->conn; }
    public function getTableInfo($tableName = null) { /* ... */ }
    public function createCommandBuilder($tableName = null) { /* ... */ }
    public function findTableNames($schema = '') { /* ... */ }
}

// Register via global fx event:
TComponent::attachClassBehavior('MyDriverBehavior', new TClassBehavior(), TDbConnection::class);
// or handle fxDataGetMetaDataClass on the connection object directly.
```

## See Also

- [IDbMetaData](./IDbMetaData.md) — SQL sub-interface adding the quoting helpers
- [TDbMetaData](./TDbMetaData.md) — Abstract base class implementing `IDbMetaData`
- [IDataConnection](../IDataConnection.md) — Connection interface used in `getDbConnection()`
