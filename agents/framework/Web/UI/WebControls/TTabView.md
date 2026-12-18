# Web/UI/WebControls/TTabView

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TTabView`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TTabView.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
A single tab pane within a `TTabPanel`. Renders a `<div>` for content (hidden with `display:none` while inactive on JavaScript-capable clients, merged with the panel's `ViewStyle`) and, through the panel, a tab header.

Extends [`TWebControl`](./TWebControl.md).

## Key Properties

| Property | Type | Default | Description |
|----------|------|---------|-------------|
| `Caption` | string | '' | Tab header label (written as-is, not encoded) |
| `NavigateUrl` | string | '' | Target of the tab header link; the URL is HTML-encoded. Empty renders `javascript://`. |
| `Text` | string | '' | When non-empty, replaces the view's child content |
| `Active` | bool | false | Whether this tab is the active view; managed by `TTabPanel` |

## Tab Header Rendering Logic

`renderTab()` writes `<div id="<ClientID>_0">` (the panel's tab or active-tab style) containing `<a href="NavigateUrl">Caption</a>`. An empty `Caption` renders `&nbsp;`; an empty `NavigateUrl` renders `href="javascript://"`. The header is skipped when the view is invisible or the client lacks JavaScript.

## Key Methods

```php
$view->getCaption(): string
$view->setCaption(string $v): void
$view->getText(): string
$view->setText(string $v): void
$view->getNavigateUrl(): string
$view->setNavigateUrl(string $v): void
$view->getActive(): bool
$view->setActive(bool $v): void         // called by TTabPanel
$view->renderContents($writer): void    // renders content pane
$view->renderTab($writer): void         // renders tab header <div>
```

## Template Usage

```xml
<com:TTabView ID="myTab" Caption="My Tab">
    <p>Tab content goes here.</p>
    <com:TTextBox ID="input" />
</com:TTabView>
```

## Patterns & Gotchas

- **Always place inside `TTabPanel`** — `TTabView` is only meaningful as a direct child of `TTabPanel`. The parent manages which view is active.
- **`Active` is managed by `TTabPanel`** — do not set `Active` directly; use `TTabPanel::setActiveView()` or `setActiveViewIndex()` / `setActiveViewID()` instead.
- **`Text` is content, not a label** — a non-empty `Text` replaces the child controls in the content pane; the header always uses `Caption`.
- **`NavigateUrl`** — points the tab header link at another page instead of switching content in place.

## Change Log

- 4.3.3 — The header link `NavigateUrl` is attribute-encoded.
