# Util/Behaviors/TPageTopAnchorBehavior

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Behaviors](./INDEX.md) / **`TPageTopAnchorBehavior`**

## Class Info
**Location:** `framework/Util/Behaviors/TPageTopAnchorBehavior.php`
**Namespace:** `Prado\Util\Behaviors`

## Overview
`TPageTopAnchorBehavior` extends [TBehavior](../TBehavior.md) (`@since 4.2.0`). It adds an `<a name="top"></a>` anchor as the page's last-moment control, just before the `TForm`, so links can return to the top of the page. Nothing is added when the behavior is disabled or the page has no form.

## Key Properties/Methods

- `events()` - Returns `['OnSaveStateComplete' => 'addFormANameAnchor']`
- `addFormANameAnchor($page, $param)` - Inserts the anchor string before the form in the form parent's controls
- `getTopAnchor()` / `setTopAnchor($value)` - Gets/sets the anchor name (string, default `'top'`)

## See Also

- [TPage](../../Web/UI/TPage.md)
