# TPropertyValue

### Directories
[framework](./INDEX.md) / **`TPropertyValue`**

## Class Info
**Location:** `framework/TPropertyValue.php`
**Namespace:** `Prado`
**Since:** 3.0

## Overview
Static type-conversion utility, used in property setters (and by `TApplication`, template parsing, and configuration loading) to coerce a loosely typed value, often a string from XML or a template attribute, into a specific PHP type. It holds no state and is never instantiated.

```php
public function setEnabled($value)
{
	$this->_enabled = TPropertyValue::ensureBoolean($value);
}
```

## Methods

| Method | Returns | Behavior |
|---|---|---|
| `ensureBoolean($value)` | `bool` | A string is true when it equals `'true'` (case-insensitive) or is a non-zero number (`'1'`, `'2.5'`); `'false'`, `'0'`, `''` and other strings are false. A non-string is cast with `(bool)`. |
| `ensureString($value)` | `string` | A JavaScript literal (`TJavaScript::isJsLiteral()`) is returned as is, without further conversion; `true`/`false` become `'true'`/`'false'`; a NaN float becomes `FLOAT_NAN` (`'NAN'`); anything else is cast with `(string)`. |
| `ensureInteger($value)` | `int` | `(int)` cast. |
| `ensureFloat($value)` | `float` | A string that is `NAN`, `INF` or `-INF` (case-insensitive, trimmed) gives `NAN`, `INF` or `-INF`; otherwise a `(float)` cast. @since 4.3.3 (non-finite strings) |
| `ensureArray($value)` | `array` | A string of the form `(a,b,c)` is evaluated as `array(a,b,c)` with `eval`, so it accepts PHP array syntax including keys (`('k'=>1,2)`); any other non-empty string becomes a one-element array; an empty string becomes `[]`; a non-string is cast with `(array)`. |
| `ensureObject($value)` | `object` | `(object)` cast. |
| `ensureEnum($value, $enums)` | `string` | Validates `$value` against the constants of an enumerable class (`$enums` is a class name; the check is `ReflectionClass::hasConstant()`) or an array of strings (a variadic list of strings is also accepted); returns the value or throws `TInvalidDataValueException` (`propertyvalue_enumvalue_invalid`). |
| `ensureNullIfEmpty($value)` | `mixed` | `null` when `empty($value)`, else the value. |
| `ensureHexColor($value, $green = true, $blue = null)` | `string` | Normalizes a color to uppercase `#RRGGBB`. @since 4.3.0 |

### `ensureHexColor()` input forms

- A web color name (resolved from [`TWebColor`](Web/UI/TWebColor.md) constants when `$green` is true) or a `#RGB`/`#RRGGBB` string; `#RGB` expands to `#RRGGBB`. Anything else throws `TInvalidDataValueException` (`propertyvalue_invalid_hex_color`).
- An integer `0xRRGGBB`.
- Three numbers `($red, $green, $blue)`, each clamped to 0..255.
- An array `[$r, $g, $b]` or `['red' =>, 'green' =>, 'blue' =>]`.

## Constants (@since 4.3.3)

| Constant | Value | Use |
|---|---|---|
| `FLOAT_NAN` | `'NAN'` | String form of a NaN float produced by `ensureString()` and read by `ensureFloat()` |
| `FLOAT_INF` | `'INF'` | String form of positive infinity read by `ensureFloat()` |
| `FLOAT_NEGATIVE_INF` | `'-INF'` | String form of negative infinity read by `ensureFloat()` |

## Patterns & Gotchas

- `ensureArray()` uses `eval` for the `(…)` form. Pass only trusted strings (configuration, template attributes written by developers); never user input.
- `ensureEnum()` with an `$enums` class name compares against constant names, which is the convention of [`TEnumerable`](TEnumerable.md) subclasses (constant name equals value).
- `ensureBoolean('false')` is false, unlike a plain `(bool)'false'`; this is why setters use the helper.

## Change Log

- 4.3.3 — `ensureFloat()`/`ensureString()` round-trip `NAN`, `INF` and `-INF`.
