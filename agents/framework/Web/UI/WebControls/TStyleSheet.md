# Web/UI/WebControls/TStyleSheet

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TStyleSheet`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TStyleSheet.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TStyleSheet represents a link to a stylesheet file and/or inline CSS code. It supports importing bundled PRADO CSS libraries (like jQuery UI), external stylesheet URLs, and inline CSS content from child controls.

## Key Properties/Methods

- `getStyleSheetUrl()` / `setStyleSheetUrl(string)` - URL to external stylesheet
- `getPradoStyles()` / `setPradoStyles(string)` - Comma-delimited list of bundled CSS libraries
- `getMediaType()` / `setMediaType(string)` - CSS media type (e.g., 'screen', 'print')

## See Also

- [TControl](../TControl.md)

## Change Log

- 4.3.3 — `onPreRender()` calls the parent implementation, so `OnPreRender` handlers run.
