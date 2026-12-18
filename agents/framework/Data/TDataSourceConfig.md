# Data/TDataSourceConfig

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`TDataSourceConfig`**

## Class Info
**Location:** `framework/Data/TDataSourceConfig.php`
**Namespace:** `Prado\Data`
**Extends:** [`TModule`](../TModule.md)
**Uses:** [`TDbPropertiesTrait`](./TDbPropertiesTrait.md)

## Overview
`TDataSourceConfig` is a [`TModule`](../TModule.md) that builds a database connection from application configuration so other modules can share it by ID. It uses [`TDbPropertiesTrait`](./TDbPropertiesTrait.md) for the `ConnectionID` property and the cached [`TTableGateway`](./DataGateway/TTableGateway.md) helper, but overrides `getDbConnection()` itself.

## Configuration

The attributes (XML) or array keys (PHP) of the nested `database` element are applied to the connection with `setSubProperty()` in `init()`, so any [`TDbConnection`](./TDbConnection.md) property can be set (`ConnectionString`, `Username`, `Password`, `Charset`, `Socket`, `Attributes`, ...).

```xml
<modules>
    <module id="db1" class="Prado\Data\TDataSourceConfig">
        <database ConnectionString="mysql:host=localhost;dbname=test"
            Username="dbuser" Password="dbpass" Charset="UTF-8" />
    </module>
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'db1' => [
            'class' => 'Prado\Data\TDataSourceConfig',
            'database' => [
                'ConnectionString' => 'mysql:host=localhost;dbname=mydb',
                'Username' => 'dbuser',
                'Password' => 'secret',
            ],
        ],
    ],
];
```

## Usage

```php
$db = $this->Application->Modules['db1']->DbConnection;
$db->createCommand('SELECT * FROM users');
```

## Properties

| Property | Description |
|----------|-------------|
| `DbConnection` (alias `Database`) | The connection, created lazily. With `ConnectionID` set it is taken from another module: a `TDbConnection` module directly, or the `DbConnection` of another `TDataSourceConfig`; otherwise `Prado::createComponent(ConnectionClass)`. Any other module type throws `datasource_dbconnection_invalid`. |
| `ConnectionClass` | Class to create when no `ConnectionID` is set; defaults to `DEFAULT_CONNECTION_CLASS`. Setting it after the connection exists throws `datasource_dbconnection_exists`. |
| `ConnectionID` | From the trait: ID of the module that supplies the connection. |

`DEFAULT_CONNECTION_CLASS` (`TDbConnection::class`, @since 4.3.3) is read by the constructor (@since 4.3.3); a subclass overrides the constant to default to a different connection class, for example a non-SQL driver.

## See Also

- [TDbPropertiesTrait](./TDbPropertiesTrait.md) - Connection management trait used by this class
- [TDbConnection](./TDbConnection.md) - Database connection class
