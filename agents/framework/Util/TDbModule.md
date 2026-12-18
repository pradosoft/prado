# Util/TDbModule

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TDbModule`**

## Class Info
**Location:** `framework/Util/TDbModule.php`
**Namespace:** `Prado\Util`
**Extends:** [`TModule`](../TModule.md)
**Implements:** [`IDbModule`](IDbModule.md)
**Since:** 4.3.3

## Overview
`TDbModule` is the standard base class for database-backed modules. It combines `TModule` with the `TDbPropertiesTrait` connection helpers and the `IDbModule` interface, so subclasses get a `ConnectionID` property and a `getDbConnection()` method out of the box.

`TDbModule` guards `setConnectionID()` — if the subclass implements `assertUninitialized()`, the property cannot be changed after `init()` completes.

## Relationship to TDbPropertiesTrait / IDbModule

| What | Where it comes from |
|------|---------------------|
| `getConnectionID()` / `setConnectionID()` | `TDbPropertiesTrait` (aliased, guarded) |
| `getDbConnection()` | `TDbPropertiesTrait` |
| `IDbModule` contract | implemented here |

## Configuration

```xml
<modules>
  <module id="db" class="Prado\Data\TDataSourceConfig">
    <database ConnectionString="mysql:host=localhost;dbname=mydb"
      Username="dbuser" Password="dbpass" />
  </module>
  <module id="mydbmodule" class="MyApp\MyDbModule" ConnectionID="db" />
</modules>
```

PHP style:

```php
return [
    'modules' => [
        'db' => ['class' => 'Prado\Data\TDataSourceConfig', ...],
        'mydbmodule' => [
            'class' => 'MyApp\MyDbModule',
            'properties' => ['ConnectionID' => 'db'],
        ],
    ],
];
```

## Key Methods

```php
$module->setConnectionID(string $id): void   // must be set before init()
$module->getConnectionID(): string           // from TDbPropertiesTrait
$module->getDbConnection(): IDataConnection  // from TDbPropertiesTrait; opened on first use
```

## Subclasses

- [`TDbParameterModule`](TDbParameterModule.md) — DB-backed parameter store
- [`TDbCronManager`](Cron/TDbCronManager.md) — DB-backed cron scheduler
- [`TDbPluginModule`](./TDbPluginModule.md) — the equivalent for plugin modules (extends `TPluginModule`, not this class)

## Patterns & Gotchas

- **Call `setConnectionID()` before `init()`** — the guard throws `TInvalidOperationException` if the module has already initialized.
- **No default database** — without a `ConnectionID`, `getDbConnection()` throws `TConfigurationException` (`dbproperties_property_required`) unless the subclass overrides `getSqliteDatabaseName()` (an SQLite file in the runtime path, as [`TDbParameterModule`](./TDbParameterModule.md) does with `app.params`) or `getCustomDbConnection()`; override `getConnectionInvalidExceptionKey()` for a class-specific error message.
- **Post-init guard is automatic** — if a subclass implements `assertUninitialized()`, `setConnectionID()` calls it automatically, so the guard works without any extra wiring.
