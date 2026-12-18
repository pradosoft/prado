# Web/UI/WebControls/TBulletedList

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TBulletedList`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TBulletedList.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TBulletedList extends `TListControl` and implements `IPostBackEventHandler` (since 3.0). It renders its items as an `ul` or `ol` list. Each item is rendered as plain text, a hyperlink or a link button according to `DisplayMode`. Nothing is rendered when the list has no items.

## Properties

- `BulletStyle` ([`TBulletStyle`](./TBulletStyle.md), default `NotSet`) - Chooses `ol` or `ul` and the CSS list style.
- `BulletImageUrl` (string, default `''`) - Image used when `BulletStyle` is `CustomImage`.
- `DisplayMode` ([`TBulletedListDisplayMode`](./TBulletedListDisplayMode.md), default `Text`) - How each item is rendered.
- `FirstBulletNumber` (int, default `1`) - Emitted as the `start` attribute for numbered and alphabetic styles (and `None`) when it is not 1.
- `Target` (string, default `''`) - Link target for `HyperLink` items.

## Events

- `onClick($param)` - Raises `OnClick` with a [`TBulletedListEventParameter`](./TBulletedListEventParameter.md) from `raisePostBackEvent()` when a `LinkButton` item is clicked. If `CausesValidation` is true, the page validates the `ValidationGroup` first.

## Unsupported Members

These setters throw `TNotSupportedException`: `setAutoPostBack`, `setSelectedIndex`, `setSelectedIndices`, `setSelectedValue` and `setSelectedValues`.

## See Also

- [TBulletStyle](./TBulletStyle.md)
- [TBulletedListDisplayMode](./TBulletedListDisplayMode.md)
