# Data/SqlMap/DataMapper/TSqlMapTypeHandler

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TSqlMapTypeHandler`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TSqlMapTypeHandler.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TSqlMapTypeHandler`

Abstract base class for custom type handlers.

## Description

`TSqlMapTypeHandler` is the abstract base class (extends `Prado\TComponent`) for custom type handlers. Implement `getParameter($object)` for PHP → SQL conversion, `getResult($string)` for SQL → PHP conversion and `createNewInstance($row = null)` to create result objects.

## Properties

- `DbType` — database field type, default `'NULL'`.
- `Type` — type the handler serves; defaults to the handler's class name.

## Implementing a Custom Type Handler

```php
class MyDateHandler extends TSqlMapTypeHandler
{
    public function getParameter($object)
    {
        return $object->format('Y-m-d');
    }

    public function getResult($string)
    {
        return new DateTime($string);
    }

    public function createNewInstance($row = null)
    {
        return new DateTime();
    }
}
```

## Key Methods

### `getParameter($object)` (abstract)

Converts a PHP object to a database parameter value.

### `getResult($string)` (abstract)

Converts a database result value to a PHP value.

### `createNewInstance($row = null)` (abstract)

Creates a new result object for this type (used by `TResultMap::createInstanceOfResult()` when the handler is registered for the result class).

## See Also

- [TSqlMapTypeHandlerRegistry](./TSqlMapTypeHandlerRegistry.md)

## Category

SqlMap DataMapper
