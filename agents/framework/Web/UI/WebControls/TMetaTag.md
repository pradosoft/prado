# Web/UI/WebControls/TMetaTag

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TMetaTag`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TMetaTag.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TMetaTag represents a meta tag appearing in a page head section. Supports http-equiv, name, content, charset, and scheme attributes.

## Key Properties/Methods

- `getID()` / `setID()` - Gets or sets the meta tag ID
- `getHttpEquiv()` / `setHttpEquiv()` - Gets or sets http-equiv attribute
- `getName()` / `setName()` - Gets or sets name attribute
- `getContent()` / `setContent()` - Gets or sets content attribute
- `getScheme()` / `setScheme()` - Gets or sets scheme attribute (deprecated)
- `getCharset()` / `setCharset()` - Gets or sets charset attribute
- `render()` - Renders the meta tag: the non-empty `id`, `name`, `http-equiv`, `scheme`, and `charset` attributes, plus `content` unless `Charset` is set

All properties are strings; the setters coerce with `TPropertyValue::ensureString()`.

## See Also

- [THead](./THead.md)
- [TMetaTagCollection](./TMetaTagCollection.md)

## Change Log

- 4.3.3 — The setters cast values to strings, and `render()` writes the attributes through the getters, so subclass overrides take effect.
