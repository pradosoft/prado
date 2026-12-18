# Web/UI/TCompositeControl

### Directories
[framework](../../INDEX.md) / [Web](../INDEX.md) / [UI](./INDEX.md) / **`TCompositeControl`**

## Class Info
**Location:** `framework/Web/UI/TCompositeControl.php`
**Namespace:** `Prado\Web\UI`

## Overview
TCompositeControl is the base class for controls composed of other controls. It implements INamingContainer and ensures child controls are created before the parent control proceeds with initialization. It extends [TControl](./TControl.md) and has existed since 3.0. Framework subclasses include [TTemplateControl](./TTemplateControl.md) (and so `TPage`), [TEventContent](./TEventContent.md) and [TModuleView](./TModuleView.md); `TPanel` and `TRepeater` are not composite controls.

## Key Properties/Methods

- `initRecursive($namingContainer = null)` (protected) - Calls `ensureChildControls()` and then the parent implementation, so child controls exist before `OnInit` runs

## See Also

- [TControl](./TControl.md)
- [INamingContainer](./INamingContainer.md)
