# Web/UI/ActiveControls/TActiveEditCommandColumn

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [ActiveControls](./INDEX.md) / **`TActiveEditCommandColumn`**

## Class Info
**Location:** `framework/Web/UI/ActiveControls/TActiveEditCommandColumn.php`
**Namespace:** `Prado\Web\UI\ActiveControls`

## Overview
Active counterpart to TEditCommandColumn for [TActiveDataGrid](./TActiveDataGrid.md). Contains Edit/Update/Cancel command buttons that use active controls instead of regular postback buttons.

## Key Properties/Methods

- `createButton($commandName, $text, $causesValidation, $validationGroup)` (protected) - Creates [TActiveLinkButton](./TActiveLinkButton.md), [TActiveButton](./TActiveButton.md), or [TActiveImageButton](./TActiveImageButton.md) based on `ButtonType`; image buttons take the tooltip from `$text` and the URL from `UpdateImageUrl`, `CancelImageUrl` or `EditImageUrl` according to the command name (`Update`, `Cancel`, otherwise Edit). The button's `Text`, `CommandName`, `CausesValidation` and `ValidationGroup` are set from the arguments

Declaration: `class TActiveEditCommandColumn extends TEditCommandColumn`, since 3.1.9

## See Also

- `TEditCommandColumn`, [TActiveDataGrid](./TActiveDataGrid.md)
