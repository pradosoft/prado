# Util/Math/TRational

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Math](./INDEX.md) / **`TRational`**

## Class Info
**Location:** `framework/Util/Math/TRational.php`
**Namespace:** `Prado\Util\Math`

## Overview
`TRational` (@since 4.3.0, implements `ArrayAccess`) holds a fraction of a signed 32-bit integer numerator and denominator, as in the EXIF and GPS IFD rational format. It is mutable and has no arithmetic: it converts between a float, the string `"numerator/denominator"`, an array, and the two integers. A float becomes a fraction by continued-fraction expansion to a tolerance, which yields the fraction in lowest terms.

- `new TRational($numerator = null, $denominator = null)` - no arguments is `0/1`; one argument goes through `setValue()`; two set numerator and denominator.
- A denominator of 0 is NAN (`getValue()` returns `NAN`), and INF is numerator -1 with denominator 0 (`float2rational()` gives INF as `0xFFFFFFFF/0` for the unsigned form). There is no division-by-zero exception.
- Numerator and denominator are clamped to the signed 32-bit range by their setters; `setValue()` of a value outside it (or an array/string numerator or denominator outside it) falls back to the float quotient and the continued fraction.

## Properties and Methods

- `getIsUnsigned()` - static; false (true in [`TURational`](TURational.md))
- `getNumerator()` / `setNumerator($value)` - The numerator (signed 32-bit integer); the setter returns `$this`
- `getDenominator()` / `setDenominator($value)` - The denominator (signed 32-bit integer); returns `$this`
- `getValue(): float` - numerator / denominator, INF or NAN as above
- `setValue($value, ?float $tolerance = null)` - Set from a float or numeric string (continued fraction; default `DEFAULT_TOLERANCE`), a `"n/d"` string, or an array `[n, d]` (also `['numerator' => n, 'denominator' => d]`); returns `$this`
- `toArray()` - `[numerator, denominator]`
- `__toString()` - `"numerator/denominator"`
- `float2rational(float $value, ?float $tolerance = null, ?bool $unsigned = false): array` - static continued-fraction conversion; only the numerator is negative for a negative value; 0 and values near 0 give `[0, 1]`
- `ArrayAccess` - `[0]`/`['numerator']` and `[1]`/`['denominator']` get, set, and reset (to 0 and 1) the parts; `[null]` gets or sets the float value (`$r[] = 1.5` sets the value); another offset throws `TInvalidDataValueException` (`rational_bad_offset`)

## Constants

- `NUMERATOR = 'numerator'`
- `DENOMINATOR = 'denominator'`
- `DEFAULT_TOLERANCE = 1.0e-6`

## Change Log

- 4.3.3 — `setValue()` with an out-of-range numerator over a zero denominator is NAN (the float denominator was compared with the integer 0 and the division threw).
- 4.3.3 — `float2rational()` keeps the sign of a tiny negative value (it returned `1/INT32_MAX`).

## See Also

- [TURational](TURational.md)
