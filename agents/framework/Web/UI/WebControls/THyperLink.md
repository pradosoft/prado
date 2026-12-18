# Web/UI/WebControls/THyperLink

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`THyperLink`**

## Class Info
**Location:** `framework/Web/UI/WebControls/THyperLink.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
THyperLink extends `TWebControl` and implements `IDataRenderer` (since 3.0). It renders an `a` element and displays a hyperlink on a page. Can display text or an image, with configurable URL and target.

## Key Properties/Methods

- `Text` - Link text caption
- `NavigateUrl` - URL to navigate to
- `Target` - Target window/frame
- `ImageUrl` - Image to display instead of text. Without an image, the content is the `Text`, else the child controls, else the `NavigateUrl`. A disabled control renders no `href`.
- `ImageAlign` / `ImageWidth` / `ImageHeight` - Deprecated; use `ImageStyle` instead
- `ImageStyle` - `TStyle` for the image; created on demand
- `Data` (since 3.1.0) - Implements IDataRenderer (same as Text)

## See Also

- [TWebControl](./TWebControl.md)
