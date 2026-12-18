# I18N/core/ChoiceFormat

### Directories
[framework](../../INDEX.md) / [I18N](../INDEX.md) / [core](INDEX.md) / **`ChoiceFormat`**

**Location:** `framework/I18N/core/ChoiceFormat.php`
**Namespace:** `Prado\I18N\core`

## Overview
Maps ranges of numbers to strings, mainly for plurals. A choice string is a list of strings, each preceded by a set notation, separated by `|`; `format()` returns the string of the first set that contains the number. This is Prado's own notation (the `TChoiceFormat` control and `Translation` plural strings use it), not an ICU `plural` pattern; ICU `MessageFormatter` is used only for exception message files (`TException`).

## Usage

```php
$choice = new ChoiceFormat();
$pattern = '[0] no files |[1] one file |(1,Inf] {number} files';

echo $choice->format($pattern, 0);  // "no files"
echo $choice->format($pattern, 1);  // "one file"
echo $choice->format($pattern, 5);  // "{number} files"
echo $choice->format('[1] one', 3); // false: no set matches
```

## Set Notation

| Notation | Meaning |
|----------|---------|
| `[1,2]` | 1 to 2, inclusive |
| `(1,2)` | 1 to 2, exclusive |
| `[1,2)` / `(1,2]` | Mixed brackets |
| `{1,2,3,4}` | Only the listed values |
| `[-Inf,0)` | From negative infinity up to, excluding, 0; `Inf`/`+Inf` is positive infinity |
| `{n: expr}` | Expression of the number `n` (since 3.1.2) |

### Expression Syntax

```
{n: n % 10 > 1 && n % 10 < 5}   // 2, 3, 4, 22, 23, 24
{n: n > 1 ? n < 5 : n == 0}
```

Operators, loosest to tightest binding (PHP precedence): `||`, `&&`, `|`, `&`, `==` `!=`, `<` `<=` `>` `>=`, `+` `-`, `%`; unary `!`, `-`, `+`; the conditional `? :` and the short `?:` (an unbracketed conditional is not allowed as the last operand of another, as in PHP 8); round brackets group. Numbers are decimal literals and the only variable is `n`. `%` and bitwise `|`/`&` work on integers; modulo by zero fails the match.

Since 4.3.3 the expression is tokenized and evaluated by `ChoiceFormat` itself instead of `eval()`. Any other token, an unbalanced bracket, or a malformed expression makes `isValidSetNotation()` return `false`, so the set matches no number (it does not throw).

## Key Methods

- `format($string, $number): false|string` — the string of the first matching set, or `false` when none matches. A matching string of `'0'` is returned as is.
- `parse($string): array` — `[$sets, $strings]` from a choice string.
- `isValid($number, $set): bool` — whether the number is in the set; throws `Exception` for a malformed bracket set (fewer than three tokens).
- Protected: `isValidSetNotation($number, $set)`, `compileSetNotation($set): Closure`, `tokenizeSetNotation($set)`, `parseSetTernary()`, `parseSetBinary()`, `parseSetUnary()`.

## Change Log
- 4.3.3 — Set-notation expressions are parsed instead of `eval()`ed; `!=` and the conditional operator are supported.

## See Also

- [MessageFormat](./MessageFormat.md) - Translates the choice string before `ChoiceFormat` selects from it
- [TChoiceFormat](../TChoiceFormat.md) - Template control wrapper
