# Web/UI/WebControls/TPageLoadTime

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TPageLoadTime`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TPageLoadTime.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TPageLoadTime (`@since 4.2.0`) writes the amount of time taken from the request start (`$_SERVER['REQUEST_TIME_FLOAT']`) to rendering the contents of this control. It extends TLabel and displays the elapsed time in seconds, rounded to 5 decimals, followed by a localizable suffix.

## Key Properties/Methods

- `getSecondSuffix()` / `setSecondSuffix()` - String appended to the time (default `'s'`); passed through `Prado::localize()` when rendered
- `renderContents($writer)` - Writes the elapsed time with the suffix; `Text` and child content are ignored

## See Also

- [TLabel](./TLabel.md)
