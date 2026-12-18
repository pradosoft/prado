# Web/UI/JuiControls/TJuiSortableTemplate

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [JuiControls](./INDEX.md) / **`TJuiSortableTemplate`**

## Class Info
**Location:** `framework/Web/UI/JuiControls/TJuiSortableTemplate.php`
**Namespace:** `Prado\Web\UI\JuiControls`

## Overview
Default template class for TJuiSortable item templates. `class TJuiSortableTemplate extends \Prado\TComponent implements ITemplate`, since 3.1. It wraps a fixed piece of markup (or control) given to its constructor so [TJuiSortable](TJuiSortable.md) can use it as a header, footer or empty template of the internal repeater.

## Key Properties/Methods

- `__construct($template)` - Stores the template content (typically an HTML string)
- `instantiateIn($parent)` - Adds the stored content to the parent's `Controls` collection
- `getIncludedFiles()` - Returns an empty array (no external template files)

## See Also

- [TJuiSortable](TJuiSortable.md)
