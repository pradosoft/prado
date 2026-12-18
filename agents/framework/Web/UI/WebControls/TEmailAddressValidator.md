# Web/UI/WebControls/TEmailAddressValidator

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TEmailAddressValidator`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TEmailAddressValidator.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TEmailAddressValidator validates whether a value is a valid email address. Extends `TRegularExpressionValidator` (since 3.0); the client class is `Prado.WebUI.TEmailAddressValidator`. A value is valid only when it is a string of at most 254 characters and matches `EMAIL_REGEXP`. It can optionally check MX records.

## Key Properties/Methods

- `CheckMXRecord` - Whether to check DNS MX records with `checkdnsrr()` (default false; skipped when the function is unavailable)
- `EMAIL_REGEXP` - Class constant with the regular expression used by `getRegularExpression()`

## See Also

- [TRegularExpressionValidator](./TRegularExpressionValidator.md)
