# Util/Helpers/TArrayHelper

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Helpers](./INDEX.md) / **`TArrayHelper`**

## Class Info
**Location:** `framework/Util/Helpers/TArrayHelper.php`
**Namespace:** `Prado\Util\Helpers`

## Overview
Static utility class for array operations (`@since 4.3.0`).

## Key Methods

| Method | Description |
|--------|-------------|
| `static array_is_list(array\|Traversable $array): bool` | Determines if the array or `Traversable` is a list (keys are consecutive integers from 0). Delegates to the native `array_is_list()` for plain arrays; iterates and compares keys for a `Traversable`. |

## See Also

- PHP's built-in `array_is_list()` (PHP 8.1+), which accepts arrays only
