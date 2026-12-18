# Web/UI/WebControls/TAccordionView

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TAccordionView`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TAccordionView.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TAccordionView represents a single view in a TAccordion control. Each view has a header label (caption) and content area. Headers can optionally be hyperlinks with a NavigateUrl.

## Key Properties/Methods

- `Caption` - Header text (written as-is, not encoded); an empty caption renders `&nbsp;`
- `NavigateUrl` - When set, the header wraps the caption in `<a href>`; the URL is HTML-encoded
- `Text` - When non-empty, replaces the view's child content
- `Active` - Whether this view is the active one (managed by [`TAccordion`](./TAccordion.md); defaults to `false`)
- `renderHeader()` - Renders the header `<div>` (its `ID` is `<ClientID>_0`) with the parent's header or active-header style; skipped when the view is invisible or the client lacks JavaScript
- `renderContents()` - Renders `Text`, or the child controls

## Change Log

- 4.3.3 — The header link `NavigateUrl` is attribute-encoded.

## See Also

- [TAccordion](./TAccordion.md)
