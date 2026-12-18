# Web/UI/WebControls/TWizardSideBarTemplate

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TWizardSideBarTemplate`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TWizardSideBarTemplate.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TWizardSideBarTemplate is the default template for wizard sidebar. It extends `TComponent` and implements `ITemplate`. It creates a `TDataList` (ID `TWizard::ID_SIDEBAR_LIST`) whose item template is a `TWizardSideBarListItemTemplate` and whose selected item is bold.

## Key Properties/Methods

- `instantiateIn($parent)` - Creates TDataList and adds it to parent
- `getIncludedFiles()` - Returns empty array (no external files)

## See Also

- [TWizard](./TWizard.md)
- [TWizardStep](./TWizardStep.md)
- [TWizardSideBarListItemTemplate](./TWizardSideBarListItemTemplate.md)
