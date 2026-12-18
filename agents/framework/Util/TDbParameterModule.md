# Util/TDbParameterModule

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TDbParameterModule`**

## Class Info
**Location:** `framework/Util/TDbParameterModule.php`
**Namespace:** `Prado\Util`
**Extends:** [`TDbModule`](./TDbModule.md)
**Implements:** [`IPermissions`](../Security/Permissions/IPermissions.md)
**Uses trait:** [`TInitializedTrait`](./Traits/TInitializedTrait.md)
**Since:** 4.2.0

## Overview
`TDbParameterModule` stores application parameters in a database table. At `init()` it loads the auto-load rows into `TApplication::getParameters()`, loads the other rows lazily on first access, and, by default, writes later changes to the parameter map back to the table. It supports a custom table layout (for example a WordPress `wp_options` table), creates its table when missing, and registers the `param` shell action. [`TDbModule`](./TDbModule.md) and [`TDbPropertiesTrait`](../Data/TDbPropertiesTrait.md) provide `ConnectionID` and `getDbConnection()`; without a `ConnectionID`, the module uses an SQLite database `app.params` in the runtime path.

The module differs from [`TParameterModule`](./TParameterModule.md): it does not read `<parameter>` elements.

## Constants

| Constant | Value |
|----------|-------|
| `SERIALIZE_PHP` | `'php'` (default) |
| `SERIALIZE_JSON` | `'json'` |
| `PERM_PARAM_SHELL` | `'param_shell'` |
| `APP_PARAMETER_LAZY_BEHAVIOR` | `'lazyTDbParameter'` |
| `APP_PARAMETER_SET_BEHAVIOR` | `'setTDbParameter'` |

## Properties

All setters call `assertUninitialized()` and throw `TInvalidOperationException` after `init()`, except `CaptureParameterChanges`.

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `ConnectionID` | `string` | `''` | `TDataSourceConfig` module ID; invalid ID throws `TConfigurationException` `dbparametermodule_connectionid_invalid`. |
| `TableName` | `string` | `'parameters'` | Table; validated as an SQL identifier (@since 4.3.3). |
| `KeyField` | `string` | `'param_key'` | Key column (`VARCHAR(128)`); SQL identifier. |
| `ValueField` | `string` | `'param_value'` | Value column; SQL identifier. |
| `AutoLoadField` | `string` | `'autoload'` | Flag column; `''` disables auto-load and the lazy behavior; otherwise an SQL identifier. |
| `AutoLoadValue` | `string` | `'1'` | Flag value for rows to load at `init()`. |
| `AutoLoadValueFalse` | `string` | `'0'` | Flag value written for `$autoLoad = false`. |
| `AutoCreateParamTable` | `bool` | `true` | Creates the table in `ensureTable()` when the probe `SELECT ... WHERE 0=1` fails; otherwise `TConfigurationException` `dbparametermodule_table_nonexistent`. |
| `Serializer` | `string\|callable` | `'php'` | `'php'`, `'json'`, or `function ($data, bool $encode)` (true to text, false from text); anything else throws `TInvalidDataTypeException` `dbparametermodule_serializer_not_callable`. |
| `CaptureParameterChanges` | `bool` | `true` | Persists later changes to the parameter map (below). |

An identifier is one to three parts, plain or quoted; any other text throws `TInvalidDataValueException` `dbproperties_identifier_invalid`. The auto-load values are bound as query parameters, and a value quoted as an SQL string literal, such as `AutoLoadValue="'yes'"`, is bound without its quotes (@since 4.3.3), so `yes` and `'yes'` are equal.

## Methods

```php
$module->get($key, $checkParameter = true, $setParameter = true): mixed   // null when absent; blank key throws TInvalidOperationException
$module->set($key, $value, $autoLoad = true, $setParameter = true): void  // upsert; a null or '' key throws TInvalidOperationException
$module->exists($key): bool
$module->remove($key): mixed                                            // returns the removed value
$module->getFromBehavior($key) / setFromBehavior($key, $value)           // the behavior callbacks; a null value removes
$module->getPermissions($manager): array                                // one TPermissionEvent for PERM_PARAM_SHELL
```

- `get()` returns the application parameter first when `$checkParameter`, then reads the table, deserializes, and stores the value in the parameter map when `$setParameter`.
- `set()` serializes arrays and objects only (scalars are stored as is), and uses `INSERT ... ON DUPLICATE KEY UPDATE` on MySQL, and `remove()` then `INSERT` on other drivers.
- Deserialization keeps the raw text when the text does not unserialize (`@unserialize() === false`, `json_decode() === null`, or a callable returning null).

## Behaviors and Events

- **Lazy load** — with `AutoLoadField` set, `init()` attaches a [`TMapLazyLoadBehavior`](./Behaviors/TMapLazyLoadBehavior.md) named `APP_PARAMETER_LAZY_BEHAVIOR` to the parameter map; a read of a missing key calls `getFromBehavior()`.
- **Capture** — with `CaptureParameterChanges`, `onBeginRequest` attaches `attachTPageServiceHandler()`, which hooks `onPreRunPage` of the service when the service has it (a `TPageService`). That handler attaches a [`TMapRouteBehavior`](./Behaviors/TMapRouteBehavior.md) named `APP_PARAMETER_SET_BEHAVIOR`, so assignments to `$app->getParameters()` made by the page afterward are saved with `setFromBehavior()` (autoload true), and assigning null removes the row. Changes made before the page runs, such as module initialization, are not captured.
- **Shell** — `onAuthenticationComplete` calls `registerShellAction()`, which adds [`TDbParameterAction`](../Shell/Actions/TDbParameterAction.md) (`param` list/get/set) to a `TShellApplication` unless a behavior's `dyRegisterShellAction` returns true. [`TPermissionsManager`](../Security/Permissions/TPermissionsManager.md) can restrict it with the `param_shell` permission:

```xml
<permissionrule name="param_shell" action="allow" roles="Administrators" />
```

## Table

`createDbTable()` creates one statement at a time (@since 4.3.3): the table with `param_id` (primary key, autoincrement per driver), the key (`VARCHAR(128) NOT NULL`), the value (`MEDIUMTEXT`; `TEXT` on PostgreSQL), and, with an `AutoLoadField`, `BOOLEAN NOT NULL DEFAULT 1` (`TRUE` on PostgreSQL); then a unique index on the key column, and an index on the flag column. Index names are `<table>_tkey` and `<table>_tauto` with non-word characters replaced by `_` (`getIndexName()`), so two parameter tables can share one SQLite or PostgreSQL database.

## Configuration

```xml
<modules>
  <module id="dbparams" class="Prado\Util\TDbParameterModule"
      ConnectionID="db" TableName="prado_params" Serializer="json" />
</modules>
```

A WordPress options table:

```xml
<module id="dbparams" class="Prado\Util\TDbParameterModule" ConnectionID="wp"
    TableName="wp_options" KeyField="option_name" ValueField="option_value"
    AutoLoadField="autoload" AutoLoadValue="yes" AutoLoadValueFalse="no" Serializer="php" />
```

```php
return [
    'modules' => [
        'dbparams' => [
            'class' => 'Prado\Util\TDbParameterModule',
            'properties' => ['ConnectionID' => 'db', 'TableName' => 'prado_params'],
        ],
    ],
];
```

## Patterns & Gotchas

- Declare the module before modules that read the parameters, because `init()` loads the auto-load rows into the parameter map.
- Capture is on by default and costs a behavior on the parameter map for page requests; set `CaptureParameterChanges="false"` and call `set()` explicitly to avoid it.
- A scalar is stored as its string, so a value written as `5` reads back as `'5'`.
- `set()` rejects only a null or `''` key; the key `'0'` is accepted.

## Change Log

- 4.3.3 — `AutoLoadValue` and `AutoLoadValueFalse` are bound as query parameters, not written into SQL.
- 4.3.3 — The table and field names are validated as SQL identifiers.
- 4.3.3 — The table is created and read on PostgreSQL: `TEXT` value, `TRUE` default, one statement at a time, lower-case result aliases, and per-table index names (#1587).
- 4.3.3 — `set()` accepts the key `'0'`.
