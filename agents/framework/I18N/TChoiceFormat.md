# I18N/TChoiceFormat

### Directories
[framework](../INDEX.md) / [I18N](./INDEX.md) / **`TChoiceFormat`**

## Class Info
**Location:** `framework/I18N/TChoiceFormat.php`
**Namespace:** `Prado\I18N`
**Extends:** [TTranslate](./TTranslate.md)

## Overview
Plural/choice selection control. The template body is translated like [TTranslate](./TTranslate.md), then [ChoiceFormat](./core/ChoiceFormat.md) selects the string whose set contains `Value`; `{Value}` in the selected string is replaced by the number.

## Usage

```php
<com:TChoiceFormat Value="1">[1] One Apple. |[2] Two Apples</com:TChoiceFormat>
<com:TChoiceFormat Value="<%= $n %>">[0] no files |[1] one file |(1,Inf] {Value} files</com:TChoiceFormat>
```

## Properties

| Property | Type | Description |
|----------|------|-------------|
| `Value` | float | The numeric value used to select the choice string |

## Rendering
- A body with no matching set renders an empty string.
- A selected string of `'0'` renders as `0` (a falsy chosen string is no longer treated as "no match").

## Choice Pattern Syntax
The notation is that of [ChoiceFormat](./core/ChoiceFormat.md): each string is preceded by a set (`[1,2]`, `(1,2)`, `{1,2,3}`, `[-Inf,0)`, or `{n: expression}`) and strings are separated by `|`.

## Change Log
- 4.3.3 — A chosen string of `'0'` renders instead of an empty string.

## See Also

- [TTranslate](./TTranslate.md) - Parent translation control
- [ChoiceFormat](./core/ChoiceFormat.md) - Core choice formatting logic in `core/`
