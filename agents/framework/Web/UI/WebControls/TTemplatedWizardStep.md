# Web/UI/WebControls/TTemplatedWizardStep

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TTemplatedWizardStep`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TTemplatedWizardStep.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TTemplatedWizardStep represents a wizard step whose content and navigation can be customized using templates. Extends TWizardStep and implements INamingContainer.

## Key Properties/Methods

- `getContentTemplate()` / `setContentTemplate($value)` - `ITemplate` for step content; default `null`
- `getNavigationTemplate()` / `setNavigationTemplate($value)` - `ITemplate` for the step's custom navigation; default `null`
- `getNavigationContainer()` - Returns the `TWizardNavigationContainer` created by `instantiateNavigationTemplate()`, or `null` before that
- `createChildControls()` - Clears the controls and instantiates the content template into the step, then calls the parent
- `onInit($param)` - Calls the parent, then `ensureChildControls()`
- `instantiateNavigationTemplate()` - Creates the `TWizardNavigationContainer` and instantiates the navigation template in it; does nothing if the container exists or there is no navigation template

## See Also

- [TWizardStep](./TWizardStep.md)
- [TWizard](./TWizard.md)
- [TWizardNavigationContainer](./TWizardNavigationContainer.md)
