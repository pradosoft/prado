# Data/ActiveRecord/TActiveRecordManager

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [ActiveRecord](./INDEX.md) / **`TActiveRecordManager`**

## Class Info
**Location:** `framework/Data/ActiveRecord/TActiveRecordManager.php`
**Namespace:** `Prado\Data\ActiveRecord`
**Extends:** [`TComponent`](../../TComponent.md)

## Overview
`TActiveRecordManager` holds the defaults shared by all [`TActiveRecord`](./TActiveRecord.md) classes: the default database connection, the optional metadata cache, the [`TActiveRecordGateway`](./TActiveRecordGateway.md) and the invalid-finder behavior. `TActiveRecordManager::getInstance()` returns the process-wide instance (created on first use); [`TActiveRecordConfig`](./TActiveRecordConfig.md) installs a configured one with `getInstance($manager)`.

## Constants
- `DEFAULT_GATEWAY_CLASS` - `TActiveRecordGateway::class`.

## Properties

| Property | Notes |
|---|---|
| `DbConnection` | Default [`TDbConnection`](../TDbConnection.md) for records without their own. |
| `Cache` | `ICache` used by the gateway to cache table metadata; `null` disables it. |
| `GatewayClass` | Gateway implementation; setting it discards the current gateway. Default `DEFAULT_GATEWAY_CLASS`. |
| `InvalidFinderResult` | `Null` (default) or `Exception`; what an unknown dynamic finder does. The getter returns the string value. `@since 3.1.5` |

`getRecordGateway()` creates the gateway lazily (`createRecordGateway()`, passing the manager).

## Usage

```php
$manager = TActiveRecordManager::getInstance();
$manager->setDbConnection(new TDbConnection($dsn, $user, $pass));
$manager->setCache($app->getCache());          // optional metadata cache
$user = UserRecord::finder()->findByPk(1);
```

## Patterns & Gotchas

- One manager serves every record class. A record that needs another database calls `setDbConnection()` on itself, or overrides `getRecordManager()`.
- `TActiveRecord::getActiveDbConnection()` activates the manager connection on demand.

## See Also

- [TActiveRecord](./TActiveRecord.md)
- [TActiveRecordConfig](./TActiveRecordConfig.md)
- [TActiveRecordGateway](./TActiveRecordGateway.md)
