# Data/DataGateway/TSqlCriteria

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [DataGateway](./INDEX.md) / **`TSqlCriteria`**

## Class Info
**Location:** `framework/Data/DataGateway/TSqlCriteria.php`
**Namespace:** `Prado\Data\DataGateway`
**Extends:** [`TComponent`](../../TComponent.md)
**Implements:** [`IDataCriteria`](./IDataCriteria.md)

## Overview
`TSqlCriteria` is the SQL criteria value object for [`TTableGateway`](./TTableGateway.md) finders, `count()`, `update()`, and `deleteAll()`. It holds a `WHERE` condition with its bound parameters, an `ORDER BY` map, `Limit`, `Offset`, and the select list. Because it implements [`IDataCriteria`](./IDataCriteria.md), the portable `IDataCriteriaBuilder` methods and [`TDataGatewayCommand`](./TDataGatewayCommand.md) accept it; `TActiveRecordCriteria` extends it.

## Properties

| Property | Type | Description |
|----------|------|-------------|
| `Condition` | `?string` | Text placed after `WHERE`. `null`/`''` resets it; `'0'` and other numeric values are kept as conditions. |
| `Parameters` | `TAttributeCollection` | Case-sensitive bind values, named (`:name`) or positional (`0, 1, ...`). `setParameters()` copies from an array or `ArrayAccess`, else throws `TInvalidDataTypeException` `sqlcriteria_parameters_invalid`. |
| `IsNamedParameters` | `bool` | Whether the first parameter key is a string. |
| `OrdersBy` | `TAttributeCollection` | `column => 'asc'\|'desc'`. Assigning a string such as `'a DESC, b'` parses it (direction defaults to `asc`); an array/`Traversable` is copied. |
| `Limit`, `Offset` | `?int` | Rows to return / skip; `null` until set (a builder treats `null` and negatives as unset). |
| `Select` | `mixed` | Select list; default `'*'` (@since 3.1.7). A string is used as is; `null` expands to all quoted table columns; an array quotes names and supports aliases (`['alias' => 'col']`), scalar/`NULL` literals, and `'*'` as an expand-all entry (see `TDbCommandBuilder::getSelectFieldList()`). |

## Construction

```php
new TSqlCriteria();                                              // matches everything
new TSqlCriteria('active = 1');
new TSqlCriteria('name = :name', [':name' => 'Alice']);          // named
new TSqlCriteria('id = ?', [42]);                                // positional array
new TSqlCriteria('a = ? AND b = ?', 1, 2);                       // scalar varargs collected into a list
new TSqlCriteria('active = 1 ORDER BY name ASC LIMIT 10 OFFSET 20');
```

A non-array second argument starts varargs collection, so `null` becomes the first bound parameter; pass `[]` or omit for no parameters.

## Condition Parsing

`setCondition()` moves a trailing `ORDER BY ...`, `LIMIT [offset,] count`, and `OFFSET n` out of the text into `OrdersBy`, `Limit`, and `Offset`. Only clauses outside quoted text (`'...'`, `"..."`, `` `...` ``, doubled quote = escape) and outside parentheses move, so a string literal or subquery containing those words stays in the condition. `maskNestedText()` (protected, @since 4.3.3) builds the masked copy used to find them. An unclosed quote or parenthesis masks the remainder.

## Usage

```php
$criteria = new TSqlCriteria('username = :name AND active = :active');
$criteria->Parameters[':name'] = 'admin';
$criteria->Parameters[':active'] = 1;
$criteria->OrdersBy['created'] = 'desc';
$criteria->Limit = 10;
$criteria->Offset = 20;
$rows = $gateway->findAll($criteria)->readAll();
```

`__toString()` returns a debug rendering of condition, parameters, ordering, limit, and offset.

## Change Log

- 4.3.3 — A condition of `'0'` is kept as a `WHERE` clause (it was dropped, so update/delete hit every row).
- 4.3.3 — `setCondition()` keeps `ORDER BY`, `LIMIT`, and `OFFSET` that sit in quoted or parenthesized text.
- 4.3.3 — `setParameters()` throws `TInvalidDataTypeException` (`sqlcriteria_parameters_invalid`), a subclass of the former `TException`.

## See Also

- [IDataCriteria](./IDataCriteria.md) - Portable interface this class implements
- [TTableGateway](./TTableGateway.md) - Table gateway
- [TDataGatewayCommand](./TDataGatewayCommand.md) - Executes criteria
