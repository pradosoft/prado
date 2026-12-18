# Data/ActiveRecord/TActiveRecordConfig

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [ActiveRecord](./INDEX.md) / **`TActiveRecordConfig`**

## Class Info
**Location:** `framework/Data/ActiveRecord/TActiveRecordConfig.php`
**Namespace:** `Prado\Data\ActiveRecord`
**Extends:** [`TDataSourceConfig`](../TDataSourceConfig.md)

## Overview
`TActiveRecordConfig` is the application module that configures the shared [`TActiveRecordManager`](./TActiveRecordManager.md) from `application.xml`/`.php`. In `init()` it creates (or reuses) the manager, installs the module's database connection (inherited `ConnectionID` or inline `<database>`), optionally the application cache, the invalid-finder behavior and the gateway class.

## Configuration

```xml
<modules>
    <module id="ar" class="Prado\Data\ActiveRecord\TActiveRecordConfig" EnableCache="true">
        <database ConnectionString="mysql:host=localhost;dbname=test"
            Username="dbuser" Password="dbpass" />
    </module>
</modules>
```

```php
'modules' => [
    'ar' => [
        'class' => 'Prado\Data\ActiveRecord\TActiveRecordConfig',
        'properties' => ['ConnectionID' => 'db'],
    ],
],
```

## Properties

| Property | Default | Notes |
|---|---|---|
| `ConnectionID`, `database` | none | Inherited from `TDataSourceConfig`; the connection module id or an inline `<database>` definition. |
| `EnableCache` | `false` | When true, `init()` gives the manager the application cache for table metadata. |
| `ManagerClass` | `DEFAULT_MANAGER_CLASS` (`TActiveRecordManager`) | Class created for the manager. |
| `GatewayClass` | `DEFAULT_GATEWAY_CLASS` (`TActiveRecordGateway`) | Passed to the manager. |
| `InvalidFinderResult` | `Null` | A [`TActiveRecordInvalidFinderResult`](./TActiveRecordInvalidFinderResult.md) value (`getInvalidFinderResult()` returns the string); passed to the manager. `@since 3.1.5` |

`getManager()` returns the manager and registers it as the global instance (`TActiveRecordManager::getInstance($manager)`).

## See Also

- [TActiveRecordManager](./TActiveRecordManager.md)
- [TActiveRecordGateway](./TActiveRecordGateway.md)
