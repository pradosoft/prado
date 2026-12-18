# Web/UI/WebControls/TClientSideValidationSummaryOptions

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TClientSideValidationSummaryOptions`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TClientSideValidationSummaryOptions.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TClientSideValidationSummaryOptions extends `\Prado\Web\UI\TClientSideOptions` (since 3.0). It holds the client-side options of `TValidationSummary` (`ClientSide` property). Setters wrap the given JavaScript body in `function(summary, validators){ ... }`.

## Properties

- `OnHideSummary` - JavaScript run when the summary is hidden.
- `OnShowSummary` - JavaScript run when the summary is shown.

## See Also

- [TValidationSummary](./TValidationSummary.md)
