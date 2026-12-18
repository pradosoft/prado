# Util/TSimpleDateFormatter

### Directories
[framework](../INDEX.md) / [Util](./INDEX.md) / **`TSimpleDateFormatter`**

## Class Info
**Location:** `framework/Util/TSimpleDateFormatter.php`
**Namespace:** `Prado\Util`
**Uses trait:** `Prado\I18N\core\TIntlDateFormatterTrait` (month and weekday names by culture)
**Since:** 3.0

## Overview
`TSimpleDateFormatter` formats timestamps to text and parses text to timestamps with a Java `SimpleDateFormat` style pattern, also used by the I18N classes and by the date controls ([`TDatePicker`](../Web/UI/WebControls/TDatePicker.md), date validators). It formats with PHP `DateTime` and, for `MMM`, `MMMM`, `E`, and `EEEE`, replaces the English names of the result with the names of `Culture`; it parses by walking the pattern against the value.

## Constructor

`__construct($pattern, $charset = 'UTF-8', $culture = null)`. `Pattern`, `Charset` (the charset of the pattern and value, used for string lengths), and `Culture` (`''` for invariant English) have plain getters and setters.

## Pattern Letters

| Pattern | Meaning |
|---------|---------|
| `d`, `dd` | Day of month, plain or zero padded |
| `M`, `MM`, `MMM`, `MMMM` | Month number, zero padded, short name, full name |
| `yy`, `yyyy` (`y` formats 4 digits) | Year; a parsed 2-digit year 00-70 is 2000-2070 and 71-99 is 1971-1999 |
| `H`/`HH` 0-23, `k`/`kk` 1-24, `h`/`hh` 1-12 (with `a`), `K`/`KK` 0-11 (with `a`) | Hour |
| `m`/`mm`, `s`/`ss` | Minute, second |
| `S` to `SSSSSS` | Fraction of a second with that many digits (up to microseconds) |
| `a` | AM/PM |
| `E`, `EEEE` | Weekday short or full name |
| `D` | Day in year, 1-366 (formatted and parsed alike) |
| `F`, `w`, `W` | Format only: `F` is the day of week in the month (1-5), `W` is the week in the month (1-6, weeks start on Sunday), and `w` is the ISO week of the year (PHP `W`) |
| `'text'`, `''` | Literal text, and a literal quote |

## Methods

| Method | Description |
|--------|-------------|
| `format($value): string` | `$value` is an int timestamp, a numeric string, a `DateTimeInterface`, or a string `new DateTime()` reads. Fractions round to the pattern digits without carrying into the seconds, and are zero padded. |
| `parse($value, $defaultToCurrentTime = true): ?int` | Floors `parseExact()`. |
| `parseExact($value, $defaultToCurrentTime = true): ?float` | An int or float is returned as is; a non-string throws `TInvalidDataValueException` `date_to_parse_must_be_string`; an empty pattern returns `microtime(true)`; a blank value returns `time()` (null when `$defaultToCurrentTime` is false). Returns null for a value that does not match the pattern or is not a valid date (such as Feb 30). Components absent from the pattern default to the current date and time, or to month 1 and day 1 (midnight) when `$defaultToCurrentTime` is false; a default current day is limited to the length of the month. |
| `isValidDate($value): bool` | `parse($value, false) !== null`. |
| `getMonthPattern()`, `getDayPattern()`, `getYearPattern()` | The longest `M*`, `d*`, or `y*` token in the pattern (`MMMM`..`M`, `dd`/`d`, `yyyy`/`yy`), or `false`. |
| `getDayMonthYearOrdering(): array` | `['day', 'month', 'year']` ordered by their position in the pattern. |

## Parsing Rules

- A parsed `D` (day of the year) sets the month and day when the pattern has neither; a value outside 1-365 (366 in a leap year) returns null.
- `K`/`KK` with `PM` parses as an afternoon hour (12-23); `k`/`kk` 24 parses as midnight (hour 0), and `k` formats midnight as 24; `h`/`hh` with `a` maps 12 AM to 0 and adds 12 to a PM hour below 12.
- Month and weekday names are matched in the `Culture` (English when empty) before the pattern walk.

## Change Log

- 4.3.3 — `D` formats from 1, `F` is the day of week in the month, `W` is the week in the month, and midnight formats as `k` 24 and parses back as midnight; `D` started at 0, `F` and `W` gave the days in the month and the ISO week, and `k` was an hour off.
- 4.3.3 — `K`/`KK` with PM parses as an afternoon hour; it parsed the morning hour (#1587).
- 4.3.3 — A parsed `D` is applied when the pattern has no month or day; the value was parsed and dropped (#1587).
- 4.3.3 — `S` to `SSSSS` format zero padded and without carrying into the seconds; 5 ms gave `5`, and 999.9 ms rounded to 1000 (#1587).
- 4.3.3 — A default current day is limited to the month's length, so parsing a month-only pattern on the 31st gives a valid date.
