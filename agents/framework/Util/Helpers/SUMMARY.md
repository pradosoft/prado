# Util/Helpers/SUMMARY.md

Static utility classes for common low-level operations; all classes contain only static methods.

## Classes

- **[`TArrayHelper`](./TArrayHelper.md)** — Array utility methods: deep merging, flattening, and manipulation helpers beyond PHP's built-in array functions.

- **[`TBitHelper`](./TBitHelper.md)** — Bitwise and numeric conversion utilities: color bit shifting, floating-point format conversions (FP16, BF16, FP8), bit mirroring, endian conversion, bit counting.

- **[`TEscCharsetConverter`](./TEscCharsetConverter.md)** — Converts between ISO/IEC 2022 escape sequences that designate a character set and iconv encoding names.

- **[`TProcessHelper`](./TProcessHelper.md)** — All-static process utility class; capabilities: `fork()`, `sendSignal()`, `kill()`, `isRunning()`, `getProcessPriority()`, `setProcessPriority()`, `filterCommand()`, OS detection methods.

- **[`TProcessWindowsPriority`](./TProcessWindowsPriority.md)** — Enum for Windows process priority levels (Idle, BelowNormal, Normal, AboveNormal, High, Realtime).

- **[`TProcessWindowsPriorityName`](./TProcessWindowsPriorityName.md)** — Maps enum values to Windows priority name strings.
