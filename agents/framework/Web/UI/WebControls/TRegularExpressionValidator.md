# Web/UI/WebControls/TRegularExpressionValidator

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TRegularExpressionValidator`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TRegularExpressionValidator.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TRegularExpressionValidator validates whether the value of an associated input control matches a specified regular expression pattern. Validation succeeds if the input is empty (use TRequiredFieldValidator to require non-empty input).

## Key Properties/Methods

- `getRegularExpression()` / `setRegularExpression(string)` - The regex pattern
- `getPatternModifiers()` / `setPatternModifiers(string)` - Server-side PCRE modifiers
- `getClientSidePatternModifiers()` / `setClientSidePatternModifiers(string)` - Client-side modifiers (g, i, m)
- `evaluateIsValid()` - Performs server-side validation; an empty value or empty expression is valid
- `getMatchPattern($expression)` - Protected (@since 4.3.3); builds the PCRE pattern `/\A(?:expression)\z/modifiers`, so the whole value must match

## See Also

- [TBaseValidator](./TBaseValidator.md)
- [TRequiredFieldValidator](./TRequiredFieldValidator.md)

## Change Log

- 4.3.3 — The expression is anchored with `\A(?:...)\z`, so an alternation applies to the whole value and a trailing newline no longer matches; an unescaped `/` is escaped for the delimiter.
