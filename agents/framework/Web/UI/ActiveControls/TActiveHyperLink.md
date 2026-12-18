# Web/UI/ActiveControls/TActiveHyperLink

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveHyperLink`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveHyperLink.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to THyperLink. Text, ImageUrl, NavigateUrl, Target, and Enabled can be updated during callback and reflected on the client. Enabling the link sets its `href` and disabling it removes `href`, as a disabled THyperLink renders none.

## Key Properties/Methods

- `setText($value)` - Sets text with client-side update; the link content is updated with the text, HTML-encoded as `THyperLink::renderContents()` encodes it
- `setImageUrl($value)` - Sets image URL with client-side update
- `setNavigateUrl($value)` - Sets href with client-side update; an empty URL removes `href`, as the link renders
- `setEnabled($value)` - Sets the enabled state; the client `href` is set to the NavigateUrl when enabled and removed when disabled (@since 4.3.3)
- `updateClientHref()` - (protected, @since 4.3.3) Sets the client `href` from the NavigateUrl (decoded, since a script sets `href` literally) or removes it
- `setTarget($value)` - Sets target window/frame with client-side update
- `getActiveControl()` - Returns [TBaseActiveControl](./TBaseActiveControl.md) options

## See Also

- `THyperLink`, [IActiveControl](./IActiveControl.md)

## Change Log

- 4.3.3 — `setEnabled()` sets or removes the client `href`, and `setNavigateUrl()` removes `href` for an empty URL (#1661).
- 4.3.3 — `setText()` HTML-encodes the callback text as THyperLink renders it.
