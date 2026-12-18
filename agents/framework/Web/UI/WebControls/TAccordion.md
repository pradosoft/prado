# Web/UI/WebControls/TAccordion

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TAccordion`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TAccordion.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TAccordion displays an accordion control where users click view headers to switch among [`TAccordionView`](./TAccordionView.md) children. Exactly one view is visible (active) at a time, and the switch is animated. It extends [`TWebControl`](./TWebControl.md), implements [`IPostBackDataHandler`](../IPostBackDataHandler.md), and registers its JavaScript (`accordion`, class `Prado.WebUI.TAccordion`) and CSS on `onPreRender`. A hidden field `<ClientID>_1` carries the active view index back on postback.

## Key Properties/Methods

| Property | Default | Notes |
|---|---|---|
| `ActiveViewIndex` | `0` | Zero-based index; `-1` means none. Setting it clears `ActiveViewID`. |
| `ActiveViewID` | `''` | ID of the active view. A non-empty ID takes precedence over the index, so the one set last selects the view. |
| `ActiveView` | first view | `getActiveView()` resolves ID, then index, and syncs both. Returns `null` when the control has no views. |
| `CssUrl` | `'default'` | `'default'` publishes the bundled `accordion.css`; `''` registers no stylesheet. |
| `CssClass` / `HeaderCssClass` / `ActiveHeaderCssClass` / `ViewCssClass` | `accordion` / `accordion-header` / `accordion-header-active` / `accordion-view` | Also exposed as styles: `HeaderStyle`, `ActiveHeaderStyle`, `ViewStyle`. |
| `ViewHeight` | `0` | Fixed view height in pixels; `0` auto-sizes to the largest view. Set it on a nested accordion. |
| `AnimationDuration` | `1` | Seconds; `0` switches immediately. |
| `Views` | | `TAccordionViewCollection`; only `TAccordionView` children are accepted. |

Exceptions: `TInvalidDataValueException` (`accordion_activeviewid_invalid`, `accordion_activeviewindex_invalid`) when the ID or index matches no view (an index is only invalid while views exist); `TInvalidOperationException` (`accordion_view_inexistent`) from `setActiveView()` for a view outside the collection.

`loadPostData()` accepts only a numeric posted index that addresses an existing view; anything else is ignored and returns `false`.

## Change Log

- 4.3.3 — A posted view index that is not a valid view index is ignored.
- 4.3.3 — `CssUrl` defaults to `'default'` (the bundled stylesheet) as documented.
- 4.3.3 — An accordion without views no longer throws from `getActiveView()`.

## See Also

- [TAccordionView](./TAccordionView.md)
- [TAccordionViewCollection](./TAccordionViewCollection.md)
