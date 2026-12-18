# Web/UI/WebControls/TOutputCacheCheckDependencyEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TOutputCacheCheckDependencyEventParameter`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TOutputCacheCheckDependencyEventParameter.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TOutputCacheCheckDependencyEventParameter encapsulates the parameter data for the OnCheckDependency event of TOutputCache control. It is used to determine whether the cached data remains valid.

## Key Properties/Methods

- `getIsValid()` / `setIsValid($value)` - Whether the dependency remains valid (bool, defaults to `true`)
- `getCacheTime()` / `setCacheTime($value)` - Timestamp of the cached result (integer, default `0`; `@since 3.1.1`)

## See Also

- [TOutputCache](./TOutputCache.md)
