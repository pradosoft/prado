# Web/UI/ITemplate

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](INDEX.md) / **`ITemplate`**

**Location:** `framework/Web/UI/ITemplate.php`
**Namespace:** `Prado\Web\UI`

## Overview
Interface for template implementations.

## Key Methods

| Method | Description |
|--------|-------------|
| `instantiateIn(TControl $parent)` | Instantiates template contents into parent control |
| `getIncludedFiles(): array` | Returns list of included external template files |

The interface declares `@method` tags for `getDirective(): array`, `getIsSourceTemplate(): bool`, and `getContextPath(): string`, which every implementation (such as [TTemplate](./TTemplate.md)) provides.

## See Also

- [TTemplate](./TTemplate.md) - Template implementation
- [TControl](./TControl.md)
