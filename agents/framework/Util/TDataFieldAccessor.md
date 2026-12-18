# Util/TDataFieldAccessor

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TDataFieldAccessor`**

## Class Info
**Location:** `framework/Util/TDataFieldAccessor.php`
**Namespace:** `Prado\Util`
**Since:** 3.0

## Overview
`TDataFieldAccessor` is a static helper that reads a field from the heterogeneous rows data-bound controls receive: arrays, `ArrayAccess` containers such as [`TMap`](../Collections/TMap.md) and [`TList`](../Collections/TList.md), and objects.

## Method

`public static getDataFieldValue($data, $field)` returns the value at `$field`:

| `$data` | Rule |
|---------|------|
| array or `ArrayAccess` | `$data[$field]` when set; else a dotted `$field` (`'a.b'`) walks `$data['a']['b']` |
| object | Without a dot, calls `get<Field>()` when it exists, else reads the public property `$data->{$field}`. With dots, resolves each part in turn on the result of the previous one (`'MyValue.MySubValue'` calls `getMyValue()->getMySubValue()`). |

Failures throw `TInvalidDataValueException`:

- `datafieldaccessor_datafield_invalid` (field and the message) when reading throws any `\Throwable`: a missing key or property, a private property, or an object used as an array. @since 4.3.3: it catches `Error` as well as `Exception`.
- `datafieldaccessor_data_invalid` when `$data` is neither an array, `ArrayAccess`, nor an object.

## See Also

- [`TList`](../Collections/TList.md) and [`TMap`](../Collections/TMap.md) — supported containers

## Change Log

- 4.3.3 — A PHP `Error` (a private property, an object used as an array) is wrapped in `TInvalidDataValueException`; only `Exception` was caught (#1587).
