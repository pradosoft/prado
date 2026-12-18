# Util/Math/SUMMARY.md

Rational number classes for EXIF-style fractions; no arithmetic, only conversion between a float, an `"n/d"` string, an array, and two integers.

## Classes

- **[`TRational`](./TRational.md)** — Mutable signed rational (signed 32-bit numerator and denominator); `setValue()` accepts a float (continued fraction to a tolerance), string, or array; `getValue()`, `toArray()`, `float2rational()`; implements `ArrayAccess`.

- **[`TURational`](./TURational.md)** — Unsigned variant of `TRational`; numerator and denominator are 0 to 4294967295.
