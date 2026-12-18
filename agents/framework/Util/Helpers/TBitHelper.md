# Util/Helpers/TBitHelper

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Helpers](./INDEX.md) / **`TBitHelper`**

## Class Info
**Location:** `framework/Util/Helpers/TBitHelper.php`
**Namespace:** `Prado\Util\Helpers`

## Overview
Static utility class for bitwise and floating-point format conversions (@since 4.3.0). Includes color bit shifting, float encoding/decoding (FP16, BF16, FP8, and arbitrary exponent/mantissa widths), bit mirroring, endian conversion, a multi-purpose `crc32()`, and negative-zero detection. The `Level*`/`Mask*` constants and the shift-based methods adapt to 32 or 64 bit PHP.

## Constants

| Constant | Description |
|----------|-------------|
| `PHP_INT32_MIN`, `PHP_INT32_MAX`, `PHP_INT32_UMAX`, `PHP_INT32_MASK` | 32-bit signed bounds, unsigned maximum, and mask |
| `PHP_INT64_MIN`, `PHP_INT64_MAX`, `PHP_INT64_UMAX`, `PHP_INT64_MASK` | 64-bit equivalents |
| `Level1`-`Level6`, `NLevel1`-`NLevel6`, `Mask1`-`Mask6` | Bit pattern and mask constants for O(1) mirror, endian, and count operations; sized for the PHP int width |

## Key Methods

### Float Conversions

| Method | Description |
|--------|-------------|
| `floatToFpXX(float $value, ?int $exponentBits = null, ?int $mantissaBits = null, ?int $exponentBias = null, bool $IEEEConformance = true): int` | Encode to a `1 + exponentBits + mantissaBits` bit float (defaults 5 and 10, bias half the maximum exponent) |
| `fpXXToFloat(int $fpXX, ?int $exponentBits = null, ?int $mantissaBits = null, ?int $exponentBias = null, bool $IEEEConformance = true): float` | Decode the same format |
| `floatToFp16(float $value, ?int $exponentBias = null)` / `fp16ToFloat(int $fp16, ?int $exponentBias = null)` | 16-bit half precision (5 exponent, 10 mantissa bits) |
| `floatToBf16(...)` / `bf16ToFloat(...)` | 16-bit bfloat (8, 7) |
| `floatToFp8Range(...)` / `fp8RangeToFloat(...)` | FP8-E5M2 |
| `floatToFp8Precision(...)` / `fp8PrecisionToFloat(...)` | FP8-E4M3 |

With `$IEEEConformance` true, values below the smallest normal become subnormals and the all-ones exponent is INF/NAN. With it false there are no subnormals or infinities: exponent 0 and the maximum exponent are normal exponents, and values saturate to the smallest and largest normal. Invalid widths (an exponent or mantissa of 0 or less, more than `PHP_INT_SIZE * 8` bits in total, or a bias outside `0..maxExponent`) throw `TInvalidDataValueException` (`bithelper_bad_fp_format`).

### Bit Operations

| Method | Description |
|--------|-------------|
| `bitCount(int $value): int` | Bits needed to represent a number (255 is 8, 256 is 9; a negative number needs one more) |
| `colorBitShift(int $value, int $inBits, int $outBits)` | Shift color bits, replicating bits to widen; throws `TInvalidDataValueException` (`bithelper_invalid_color_in`/`_out`) for a width under 1 or over the int size |
| `unsignedShift(int $value, int $bits)` | Right shift without sign replication (negative `$bits` shifts left) |
| `mirrorBits(int $value, int $nbit)` | Mirror an arbitrary run of bits; `TInvalidDataValueException` (`bithelper_bad_mirror_bits`) over the int size |
| `mirrorByte(int $n)` | Mirror 8 bits in each byte |
| `mirrorShort(int $n)` | Mirror 16 bits |
| `mirrorLong(int $n)` | Mirror 32 bits |
| `mirrorLongLong(int $n)` | Mirror 64 bits (64-bit only) |

### Endian Conversion

| Method | Description |
|--------|-------------|
| `flipEndianShort(int $n)` | Flip endian in 16-bit values |
| `flipEndianLong(int $n)` | Flip endian in 32-bit values |
| `flipEndianLongLong(int $n)` | Flip endian in 64-bit values (64-bit only) |

### Utility

| Method | Description |
|--------|-------------|
| `isSystemBigEndian(): bool` | Check if system is big endian |
| `hasLongLong(): bool` | Check if 64-bit PHP |
| `isNegativeFloat(float $value): bool` | Check if float is negative (including -0.0; reads the sign bit of the packed float) |
| `isNegativeZero(float $value): bool` | Check if float is exactly -0.0 |
| `crc32(mixed $string, bool\|int $crc = 0, ?int $crc2 = null): false\|int` | CRC32 of a string like `crc32()`; with `$crc = true`, `$string` is a file path or URL; also accepts a stream resource and an `[source, length, offset]` array, and continues a running CRC. Returns false for an unreadable file or URL |

## See Also

- PHP's `array_map`, `pack`, `unpack` for related operations

## Change Log

- 4.3.3 — `floatToFpXX()` and `fpXXToFloat()` throw `TInvalidDataValueException` for a non-positive exponent size (a negative shift threw `ArithmeticError`).
- 4.3.3 — `floatToFpXX()` without IEEE conformance saturates to the smallest and largest normal and returns an integer mantissa.
- 4.3.3 — `crc32()` returns false for an unreadable file or URL instead of throwing `TPhpErrorException`.
- 4.3.3 — `isNegativeFloat()` and `isNegativeZero()` read the first byte of the packed float (PHP 8.4/8.5 `ord()` deprecation).
