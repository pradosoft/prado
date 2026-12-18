# Web/UI/ActiveControls/TActiveImage

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveImage`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveImage.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TImage. AlternateText, ImageUrl, and DescriptionUrl properties can be updated during callback response.

## Key Properties/Methods

- `__construct()` - Sets a `TActiveControlAdapter` as the adapter
- `setAlternateText($value)` - Sets alt text; when unchanged it returns early, otherwise it updates the `alt` attribute on the client
- `setImageUrl($value)` - Same pattern for the `src` attribute
- `setImageAlign($value)` - Same pattern for the `align` attribute (`@deprecated`; use the `Style` property for float/vertical-align)
- `setDescriptionUrl($value)` - Same pattern for the `longdesc` attribute (`@deprecated`; use `aria-describedby` or `aria-details`)
- `getActiveControl()` - Returns the [TBaseActiveControl](./TBaseActiveControl.md) options

Client updates go through `getCallbackClient()->setAttribute()` and only occur when `canUpdateClientSide()` is true. Declaration: `class TActiveImage extends TImage implements IActiveControl`, since 3.1.

## See Also

- `TImage`, [IActiveControl](./IActiveControl.md)
