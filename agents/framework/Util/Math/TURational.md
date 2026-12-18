# Util/Math/TURational

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Math](./INDEX.md) / **`TURational`**

## Class Info
**Location:** `framework/Util/Math/TURational.php`
**Namespace:** `Prado\Util\Math`

## Overview
`TURational` (@since 4.3.0) is the unsigned [`TRational`](TRational.md), as the EXIF and GPS IFD store unsigned rationals. The numerator and denominator are unsigned 32-bit integers, which are PHP ints on 64-bit PHP and floats above `PHP_INT_MAX` on 32-bit PHP. `setValue()` (inherited from `TRational`) with exactly one negative part is `0/1`, and with two negative parts takes their absolute values.

## Properties and Methods

- `static getIsUnsigned(): bool` - Returns true
- `setNumerator($value)` / `setDenominator($value)` - Clamp to 0 through 4294967295 (`TBitHelper::PHP_INT32_UMAX`); return `$this` (typed `TURational`)
- `getValue()` - Returns the float value; INF is `4294967295/0`, NAN is any other zero denominator

## See Also

- [TRational](TRational.md)
