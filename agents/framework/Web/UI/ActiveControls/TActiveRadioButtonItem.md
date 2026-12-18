# Web/UI/ActiveControls/TActiveRadioButtonItem

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveRadioButtonItem`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveRadioButtonItem.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Individual radio button item used within [TActiveRadioButtonList](./TActiveRadioButtonList.md). Extends [TActiveRadioButton](./TActiveRadioButton.md) but overrides the protected `renderInputTag($writer, $clientID, $onclick)`, which calls `TRadioButton::renderInputTag()` directly (skipping the `TActiveRadioButton` implementation), to avoid emitting duplicate JavaScript since the parent list handles callback registration.

## See Also

- [TActiveRadioButton](./TActiveRadioButton.md), [TActiveRadioButtonList](./TActiveRadioButtonList.md)
