# Util/Math/INDEX.md

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / **`Math`**

## Purpose

Mathematical utility classes for exact rational number arithmetic.

## Classes

- **[`TRational`](TRational.md)** — Mutable signed rational number (signed 32-bit numerator and denominator), as used by EXIF/GPS metadata. Converts between a float (continued fraction to a tolerance), an `"n/d"` string, an array, and the two integers; implements `ArrayAccess`. It has no arithmetic.

- **[`TURational`](TURational.md)** — Unsigned variant of `TRational` (unsigned 32-bit numerator and denominator).

## Conventions

- Use `TRational::float2rational()` or `setValue($float, $tolerance)` to approximate a float as a fraction.
- A zero denominator is NAN, not an exception; INF is `-1/0` (`TRational`) or `4294967295/0` (`TURational`).
- A bad `ArrayAccess` offset throws [`TInvalidDataValueException`](../../Exceptions/TInvalidDataValueException.md).
