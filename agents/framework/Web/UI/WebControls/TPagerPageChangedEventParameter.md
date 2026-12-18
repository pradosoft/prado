# Web/UI/WebControls/TPagerPageChangedEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TPagerPageChangedEventParameter`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TPagerPageChangedEventParameter.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TPagerPageChangedEventParameter encapsulates the parameter data for the OnPageIndexChanged event of TPager controls. It contains the command source and the new page index.

## Key Properties/Methods

- `__construct($source, $newPageIndex)` - Sets the command source and the new page index
- `getCommandSource()` - The control that originally raised the OnCommand event
- `getNewPageIndex()` - The new page index (zero-based)

## See Also

- [TPager](./TPager.md)
