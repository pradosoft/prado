# Web/UI/WebControls/THtmlElement

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`THtmlElement`**

## Class Info
**Location:** `framework/Web/UI/WebControls/THtmlElement.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
THtmlElement extends `TWebControl` (since 3.1.2) and represents a generic HTML element with a configurable tag name.

## Key Properties/Methods

- `TagName` - The HTML tag name; read/write, defaults to `getDefaultTagName()`
- `getDefaultTagName()` - Returns the default tag name, 'span' (override in subclasses, see [THeader1](./THeader1.md))
- `IsMutated` (read-only) - Whether `TagName` was set and differs from the default

## See Also

- [TWebControl](./TWebControl.md)
