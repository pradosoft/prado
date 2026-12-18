# Web/UI/WebControls/TWizardNavigationButtonStyle

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TWizardNavigationButtonStyle`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TWizardNavigationButtonStyle.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TWizardNavigationButtonStyle defines the style applied to wizard navigation buttons. It specifies button type (Button, Image, or Link), image URL for image buttons, and button text/caption.

## Key Properties/Methods

- `getImageUrl()` / `setImageUrl(string)` - Image URL for image buttons
- `getButtonText()` / `setButtonText(string)` - Button caption text
- `getButtonType()` / `setButtonType(TWizardNavigationButtonType)` - Type of button
- `apply($button)` - Applies style to a button control
- `reset()` / `copyFrom($style)` / `mergeWith($style)` - Source wins / target wins

## See Also

- [TWizardNavigationButtonType](./TWizardNavigationButtonType.md)
- [TWizard](./TWizard.md)

## Change Log

- 4.3.3 — `copyFrom()` overwrites with the source's set values and `mergeWith()` only fills unset ones (the two were swapped).
