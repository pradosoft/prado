# ISingleton

### Directories
[framework](./INDEX.md) / **`ISingleton`**

## Class Info
**Location:** `framework/ISingleton.php`
**Namespace:** `Prado`
**Type:** interface
**Since:** 4.3.0

## Overview
Marks a class that exposes one shared instance through a static accessor. [`TApplication`](TApplication.md) implements it so that `TComponent::__callStatic()` can route undefined static calls to a class behavior of the current application.

## Methods

| Method | Description |
|---|---|
| `static singleton(bool $create = true): ?object` | Returns the singleton instance, creating it when `$create` is true and it does not exist; may return `null`. |

## Notes

- `TApplication::singleton()` ignores `$create` and returns `Prado::getApplication()`.
