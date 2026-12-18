# Util/TDbPluginModule

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TDbPluginModule`**

## Class Info
**Location:** `framework/Util/TDbPluginModule.php`
**Namespace:** `Prado\Util`
**Extends:** [`TPluginModule`](./TPluginModule.md)
**Implements:** [`IDbModule`](./IDbModule.md)
**Uses trait:** [`TDbPropertiesTrait`](../Data/TDbPropertiesTrait.md)
**Since:** 4.2.0

## Overview
`TDbPluginModule` extends [`TPluginModule`](./TPluginModule.md) with standardized database connectivity from `TDbPropertiesTrait`; it is the plugin counterpart of [`TDbModule`](./TDbModule.md), which cannot be a parent here because a plugin must extend `TPluginModule`. `setConnectionID()` calls `assertUninitialized('ConnectionID')` when the class has that method (for example from [`TInitializedTrait`](./Traits/TInitializedTrait.md)), so the property cannot change after `init()`. Every `TDbPluginModule` therefore has the same `ConnectionID` property, and one [`TParameterizeBehavior`](./Behaviors/TParameterizeBehavior.md) can set it for all of them from a single application parameter. A subclass without `ConnectionID` has no database unless it overrides `getSqliteDatabaseName()` or `getCustomDbConnection()`.

## Properties

| Property | Type | Description |
|----------|------|-------------|
| `ConnectionID` | `string` | ID of the `TDataSourceConfig` module that supplies the DB connection. Cannot be changed after `init()`. |
| `DbConnection` | `IDataConnection` | The connection, opened on first use (from the trait). |

## Configuration

**application.xml:**
```xml
<modules>
  <module id="myplugin" class="MyVendor\MyPlugin\MyPluginModule" ConnectionID="db" />
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'myplugin' => [
            'class' => 'MyVendor\MyPlugin\MyPluginModule',
            'properties' => ['ConnectionID' => 'db'],
        ],
    ],
];
```

## See Also

- [`TPluginModule`](./TPluginModule.md) — parent class
- [`TDbModule`](./TDbModule.md) — alternative base for non-plugin DB modules
- [`IDbModule`](./IDbModule.md) — interface defining `getDbConnection()` and `ConnectionID`
