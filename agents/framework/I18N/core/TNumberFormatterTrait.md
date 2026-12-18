# I18N/core/TNumberFormatterTrait

### Directories
[framework](../../INDEX.md) / [I18N](../INDEX.md) / [core](./INDEX.md) / **`TNumberFormatterTrait`**

## Class Info
**Location:** `framework/I18N/core/TNumberFormatterTrait.php`
**Namespace:** `Prado\I18N\core`

## Overview
PHP trait providing `\NumberFormatter` caching for number/currency/percentage formatting. Used by `CultureInfo` and `TNumberFormat`. @since 4.3.3

## Trait Methods

### `getFormatter($culture, $format)`

Gets or creates a cached `NumberFormatter` instance. Returns `null` when the `intl` `NumberFormatter` class is unavailable. An invalid format can raise `\IntlException`. The parameters and return value are untyped in the signature (documented as `string $culture`, `int $format`, `null|\NumberFormatter`).

```php
protected function getFormatter($culture, $format)
```

Any `\NumberFormatter` style constant can be passed, for example:

| Format | Value |
|--------|-------|
| `\NumberFormatter::DECIMAL` | Decimal |
| `\NumberFormatter::CURRENCY` | Currency |
| `\NumberFormatter::PERCENT` | Percentage |
| `\NumberFormatter::SCIENTIFIC` | Scientific |
| `\NumberFormatter::SPELLOUT` | Spellout |
| `\NumberFormatter::ORDINAL` | Ordinal |
| `\NumberFormatter::DURATION` | Duration |
| `\NumberFormatter::CURRENCY_ACCOUNTING` | Accounting |

## Caching

Formatters are cached per culture and format combination in `self::$formatters[$culture][$format]`:
```php
protected static array $formatters = [];
```
Each class that uses the trait has its own static cache.

## Usage

Classes using this trait:
- `CultureInfo` - Locale data and formatting
- `TNumberFormat` - Number formatting control

## See Also

- [CultureInfo](./CultureInfo.md) - ICU locale data
- [TNumberFormat](../TNumberFormat.md) - Template control using this trait