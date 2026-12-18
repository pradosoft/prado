# Web/UI/WebControls/TWebControlDecorator

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TWebControlDecorator`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TWebControlDecorator.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TWebControlDecorator (extends `TComponent`, `@since 3.2`) customizes TWebControl rendering by adding HTML before and after both the open and close tags. Supports both text and template-based decoration for theming.

## Key Properties/Methods

- `getPreTagText()` / `setPreTagText($value)` - Text before opening tag
- `getPreContentsText()` / `setPreContentsText($value)` - Text after opening tag
- `getPostContentsText()` / `setPostContentsText($value)` - Text before closing tag
- `getPostTagText()` / `setPostTagText($value)` - Text after closing tag
- `getPreTagTemplate()` / `setPreTagTemplate($value)` - Template before opening tag
- `getPreContentsTemplate()` / `setPreContentsTemplate($value)` - Template after opening tag
- `getPostContentsTemplate()` / `setPostContentsTemplate($value)` - Template before closing tag
- `getPostTagTemplate()` / `setPostTagTemplate($value)` - Template after closing tag
- `__construct($control, $onlyinternal = false)` - Binds the decorator to its control. When `$onlyinternal` is `true`, the PreTag and PostTag text and template setters are ignored; only the contents decorations apply
- `getUseState()` / `setUseState($value)` - Boolean, default `false`. When `true`, templates are instantiated immediately in `instantiate()` so their state is tracked; otherwise they are instantiated on the page's `OnSaveStateComplete`
- `instantiate($outercontrol = null)` - Framework call that sets up the template decoration; does nothing when no template is set
- `ensureTemplateDecoration($sender = null, $param = null)` - Instantiates each template into a `TCompositeControl` once: contents templates inside the control, tag templates before/after the outer control in its parent
- `renderPreTagText($writer)` / `renderPreContentsText($writer)` / `renderPostContentsText($writer)` / `renderPostTagText($writer)` - Write the corresponding text property

All setters are ignored once a skin has been applied to the control (`getIsSkinApplied()`), so skin values are not overridden. The text values are written without encoding.

## See Also

- [TWebControl](./TWebControl.md)
