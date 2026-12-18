# Util/IDbModule

### Directories
[framework](../INDEX.md) / [Util](INDEX.md) / **`IDbModule`**

**Location:** `framework/Util/IDbModule.php`
**Namespace:** `Prado\Util`
**Extends:** [`IModule`](../IModule.md)
**Since:** 4.2.0

## Overview
Contract for modules that own a database connection chosen by the `ConnectionID` of a [`TDataSourceConfig`](../Data/TDataSourceConfig.md) module. Because every implementor has the same property, a [`TParameterizeBehavior`](./Behaviors/TParameterizeBehavior.md) can set `ConnectionID` on all of them from one application parameter.

## Methods

| Method | Description |
|--------|-------------|
| `getDbConnection()` | Returns the database connection (a `TDbConnection` in the doc block; the trait returns `IDataConnection`). |
| `getConnectionID()` | Returns the `TDataSourceConfig` module ID, `''` when not set. |
| `setConnectionID($value)` | Sets the module ID. |

## See Also

- [`TDbModule`](./TDbModule.md) — base class implementing it with [`TDbPropertiesTrait`](../Data/TDbPropertiesTrait.md)
- [`TDbPluginModule`](./TDbPluginModule.md) — plugin module implementing it
- [`TDbParameterModule`](./TDbParameterModule.md) — implements it through `TDbModule`
