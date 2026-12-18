# Data/SqlMap/DataMapper/TPropertyAccess

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [DataMapper](./INDEX.md) / **`TPropertyAccess`**

## Class Info
**Location:** `framework/Data/SqlMap/DataMapper/TPropertyAccess.php`
**Namespace:** `Prado\Data\SqlMap\DataMapper`

## Overview
`Prado\Data\SqlMap\DataMapper\TPropertyAccess`

Static utility for reading/writing object and array properties.

## Description

`TPropertyAccess` provides uniform property access using dot notation. It handles `getXxx()`/`setXxx()` accessors, public fields, and array keys.

## Usage

```php
// Get property
$value = TPropertyAccess::get($obj, 'propertyName');
$value = TPropertyAccess::get($obj, 'property.subproperty');

// Set property
TPropertyAccess::set($obj, 'propertyName', $value);
TPropertyAccess::set($obj, 'property.subproperty', $value);

// Array access
$value = TPropertyAccess::get($array, 'key');
TPropertyAccess::set($array, 'key', $value);
```

## Key Methods

### `get($object, $path)`

Gets a property value using dot notation path. Plain arrays use `array_key_exists()`; `\ArrayAccess` objects use `offsetExists()`/`offsetGet()`; objects use `getXxx()`, then public fields, then `__get()`.

### `has($object, $path)`

Returns `true` if the property path is valid, `false` otherwise (never throws).

### `set($object, $path, $value)`

Sets a property value using dot notation path. Arrays and `\ArrayAccess` objects use `$object[$prop]`; objects use `setXxx()`, then a public field write.

## Exceptions

Throws [`TInvalidPropertyException`](./TInvalidPropertyException.md) if the property path is invalid.

## See Also

- `TInvalidPropertyException`

## Category

SqlMap DataMapper

## Change Log
- 4.3.3 — An `ArrayAccess` object is read with `offsetExists()`/`offsetGet()`, so a missing key throws (`get()`) or returns `false` (`has()`) instead of a notice.
