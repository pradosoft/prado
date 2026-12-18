# Web/UI/WebControls/TTableHeaderCell

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TTableHeaderCell`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TTableHeaderCell.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TTableHeaderCell displays a table header cell (th element) on a Web page. It extends TTableCell and adds scope attribute for accessibility.

## Key Properties/Methods

- `getScope()` / `setScope($value)` - `TTableHeaderScope` (`NotSet`, `Row`, `Column`); default `NotSet`. Rendered as `scope="row"` or `scope="col"`; not rendered for `NotSet`
- `getAbbreviatedText()` / `setAbbreviatedText($value)` - Rendered as the `abbr` attribute; default `''`
- `getCategoryText()` / `setCategoryText($value)` - Rendered as the `axis` attribute (obsolete in HTML5); default `''`
- `getTagName()` - Protected; returns `'th'`

## See Also

- [TTableCell](./TTableCell.md)
- [TTableHeaderScope](./TTableHeaderScope.md)
