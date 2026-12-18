# Web/UI/WebControls/TTabPanel

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TTabPanel`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TTabPanel.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
Tabbed panel control. Renders a `<div>` container with tab headers and content panes. Each tab corresponds to a `TTabView` child. The active tab is tracked via viewstate and handled via postback data (`IPostBackDataHandler`).

JavaScript: `controls/tabpanel.js` (published via `TAssetManager`).

Extends [`TWebControl`](./TWebControl.md), implements [`IPostBackDataHandler`](../IPostBackDataHandler.md). Only [`TTabView`](./TTabView.md) children are accepted ([`TTabViewCollection`](./TTabViewCollection.md)).

## Key Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `ActiveViewIndex` | int | 0 | Zero-based index of the visible tab; `-1` means none. Setting it clears `ActiveViewID`. |
| `ActiveViewID` | string | '' | ID of the active `TTabView`. A non-empty ID takes precedence over the index. |
| `ActiveView` | TTabView | first view | `getActiveView()` resolves ID, then index, and syncs both; `null` when there are no views. |
| `AutoSwitch` | bool | false | Switch tabs on hover (client option `AutoSwitch`) instead of on click. |
| `CssUrl` | string | `'default'` | `'default'` publishes the bundled `tabpanel.css`; `''` registers no stylesheet; anything else is used as the URL. |
| `CssClass` | string | `tab-panel` | CSS class for outer div |
| `TabCssClass` | string | `tab-normal` | CSS class for inactive tabs |
| `ActiveTabCssClass` | string | `tab-active` | CSS class for active tab |
| `ViewCssClass` | string | `tab-view` | CSS class for content area |

## Style Properties

`TabStyle`, `ActiveTabStyle`, `ViewStyle` — `TStyle` objects for additional CSS.

## Key Methods

```php
$panel->getActiveView(): ?TTabView
$panel->setActiveView(TTabView $view): void   // TInvalidOperationException (tabpanel_view_inexistent) if not in Views
$panel->getActiveViewIndex(): int
$panel->setActiveViewIndex(int $index): void
$panel->getActiveViewID(): string
$panel->setActiveViewID(string $id): void
$panel->getViews(): TTabViewCollection

// IPostBackDataHandler:
$panel->loadPostData(string $key, array $values): bool
$panel->raisePostDataChangedEvent(): void
$panel->getDataChanged(): bool
```

`getActiveView()` throws `TInvalidDataValueException` (`tabpanel_activeviewid_invalid`, `tabpanel_activeviewindex_invalid`) when the ID or index matches no view; an out-of-range index is only an error while views exist.

## IPostBackDataHandler

`TTabPanel` implements `IPostBackDataHandler` to receive the active tab index from the hidden field `<ClientID>_1`. `loadPostData()` accepts only a numeric index that addresses an existing view; any other posted value is ignored. When the index differs from the current one, the active view is updated and `getDataChanged()` returns `true`. `raisePostDataChangedEvent()` does nothing; the control raises no public event.

The hidden field is rendered with index `0` when the active index is out of range or its view is invisible.

## Template Usage

```xml
<com:TTabPanel ID="tabs" ActiveViewIndex="0">
    <com:TTabView ID="tab1" Caption="First Tab">
        Content for first tab.
    </com:TTabView>
    <com:TTabView ID="tab2" Caption="Second Tab">
        Content for second tab.
    </com:TTabView>
    <com:TTabView ID="tab3" Caption="Link Tab"
                  NavigateUrl="http://example.com" Text="External">
        Content shown if NavigateUrl is not set.
    </com:TTabView>
</com:TTabPanel>
```

## CSS Customization

Override default styles by setting `CssUrl` to a custom stylesheet. Default CSS classes:

| Element | Default Class |
|---------|--------------|
| Outer div | `tab-panel` |
| Inactive tab | `tab-normal` |
| Active tab | `tab-active` |
| Content area | `tab-view` |

## Patterns & Gotchas

- **`ActiveViewID` vs `ActiveViewIndex`** — a non-empty `ActiveViewID` takes precedence, but `setActiveViewIndex()` clears it, so the setter called last wins.
- **JavaScript required** — tab switching without a page reload requires the published JS. Ensure assets are published (`TAssetManager`).
- **`AutoSwitch`** — switches tabs when the pointer hovers over a tab header; the default switches on click.
- **Tab headers are rendered as part of the same `<div>`** — not as `<ul>/<li>`. The JS manages visibility of the content panes.
- **Custom CSS** — the `CssUrl` overrides the default asset CSS. The JS still expects the same class name convention unless you also override the client-side class name.

## Change Log

- 4.3.3 — A posted view index that is not a valid view index is ignored.
- 4.3.3 — `CssUrl` defaults to `'default'` (the bundled stylesheet) as documented.
- 4.3.3 — `setActiveViewIndex()` clears `ActiveViewID`; a panel without views no longer throws from `getActiveView()`.
