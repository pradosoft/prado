# Data/SqlMap/DataMapper/TLazyLoadList

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TLazyLoadList`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TLazyLoadList.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TLazyLoadList`

Proxy list that defers loading of nested collections until first access.

## Description

`TLazyLoadList` is a transparent proxy list that defers loading of a nested collection until first access. It holds the statement, parameters, and target object/property. `newInstance()` returns a `TObjectProxy` that wraps the statement's list class and triggers the load on the first method call.

## Usage

```php
// In XML mapping
<result property="orders" column="customer_id" 
        select="GetOrdersByCustomer" resultMap="OrderResult"/>
```

The `orders` property returns a `TLazyLoadList` that loads the orders only when accessed.

## Key Methods

```php
public static function newInstance($mappedStatement, $param, $target, $propertyName)
public function hasMethod($method)
public function intercept($method, $arguments)
```

- `newInstance()` — creates the lazy proxy; throws `TSqlMapExecutionException` (`sqlmap_invalid_lazyload_list`) when the statement's list class does not produce an object.
- `hasMethod()` — loads the data on first call and reports whether the underlying collection has the method.
- `intercept()` — relays the call to the underlying collection.

## See Also

- [TObjectProxy](./TObjectProxy.md)

## Category

SqlMap DataMapper
