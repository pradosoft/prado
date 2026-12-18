# Web/UI/WebControls/TWizardNavigationEventParameter

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TWizardNavigationEventParameter`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TWizardNavigationEventParameter.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TWizardNavigationEventParameter represents the parameter for TWizard navigation events. It contains current and next step indices, and allows cancellation of navigation.

## Key Properties/Methods

- `__construct($currentStep)` - Sets the current step index; the next step index starts equal to it
- `getCurrentStepIndex()` - Zero-based index of currently active step (read-only)
- `getNextStepIndex()` / `setNextStepIndex($index)` - Zero-based index of next step; coerced to integer
- `getCancelNavigation()` / `setCancelNavigation($value)` - Whether to cancel navigation; default `false`

## See Also

- [TWizard](./TWizard.md)
