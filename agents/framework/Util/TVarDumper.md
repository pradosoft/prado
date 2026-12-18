# Util/TVarDumper

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TVarDumper`**

## Class Info
**Location:** `framework/Util/TVarDumper.php`
**Namespace:** `Prado\Util`
**Since:** 3.0

## Overview
`TVarDumper` is a static replacement for `var_dump()` and `print_r()` that converts any value to a string. It tracks the objects it has already shown, so recursive structures such as the control tree end instead of looping, and it limits the depth. The log routes use it to write a non-string log message ([`TLogRoute`](./TLogRoute.md) `messageToString()`).

## Method

```php
public static function dump($var, $depth = 10, $highlight = false): string
```

`$depth` is the nesting depth after which arrays and objects print as `array(...)` and `Class(...)`. With `$highlight`, the output goes through `highlight_string()` as PHP code, with the opening tag removed (PHP 8.2 ends the tag with `<br />`, PHP 8.3 and later with a newline).

## Output Format

| Value | Output |
|-------|--------|
| bool, int, float | `true`/`false`, the number |
| string | `'text'` with `addslashes()` |
| null | `null` |
| resource | `{resource}`; a closed resource `{resource (closed)}` (@since 4.3.3) |
| unknown type | `{unknown}` |
| array | `array` then `(`, one `key => value` per line indented four spaces per level, and `)`; `array()` when empty |
| object | `Class#N` and a member block `[name] => value`; a repeated object `Class#N(...)`; beyond the depth `Class(...)` |

Object members come from `__debugInfo()` when the class has it (the result must be an array, or `TInvalidDataValueException` `vardumper_not_array`), else `(array) $object`, so private and protected members show with a `:` in place of the NUL separator. It does not call property getters.

## Example

```php
echo TVarDumper::dump(['id' => 1, 'user' => $user]);
```

## Gotchas

- The dumper keeps its state in static properties, so a `__debugInfo()` that itself calls `TVarDumper::dump()` corrupts the outer dump.
- Output of an object tree can be large; lower `$depth` for logging.

## Change Log

- 4.3.3 — A closed resource dumps as `{resource (closed)}`; it printed nothing (#1587).
- 4.3.3 — The highlighted dump removes the PHP opening tag on PHP 8.3 and later (#1587).
