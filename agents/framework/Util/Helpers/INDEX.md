# Util/Helpers/INDEX.md

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / **`Helpers`**

## Purpose

Static utility classes for common low-level operations.

## Classes

- **[`TArrayHelper`](./TArrayHelper.md)** — Array utility methods: deep merging, flattening, and manipulation helpers beyond PHP's built-in array functions.

- **[`TBitHelper`](./TBitHelper.md)** — Bitwise and numeric conversion utilities:
  - Color bit shifting
  - Floating-point format conversions: FP16 (half-precision), BF16 (bfloat16), FP8
  - Bit mirroring and endian conversion
  - Bit counting
  - Negative-zero detection
  - All methods are static.

- **[`TEscCharsetConverter`](./TEscCharsetConverter.md)** — Converts between ISO/IEC 2022 escape sequences that designate a character set (`ESC % G`, `ESC - A`) and iconv encoding names. Writes the G1 form of a 96-character set (ISO 8859).

- **[`TProcessHelper`](./TProcessHelper.md)** — All-static process utility class. Key capabilities:
  - **Forking**: `fork(bool $captureForkLog = false): int` — wraps `pcntl_fork()`, fires global `fxPrepareForFork` / `fxRestoreAfterFork` events before/after forking.
  - **Signals**: `sendSignal(int $signal, ?int $pid)`, `kill(int $pid)`, `isRunning(int $pid)`.
  - **Priority**: `getProcessPriority(?int $pid)`, `setProcessPriority(int $priority, ?int $pid)`.
  - **Commands**: `filterCommand(string $cmd)` replaces `@php` placeholder with `PHP_BINARY`; `escapeShellArg()`, `exitStatus()`.
  - **OS detection**: `isSystemWindows()`, `isSystemMacOS()`, `isSystemLinux()`, `isForkable()`.
  - Constants: `PHP_COMMAND = '@php'`, `FX_PREPARE_FOR_FORK`, `FX_RESTORE_AFTER_FORK`, `WINDOWS_*_PRIORITY`.

- **[`TProcessWindowsPriority`](./TProcessWindowsPriority.md)** — Enum for Windows process priority levels (Idle, BelowNormal, Normal, AboveNormal, High, Realtime).

- **[`TProcessWindowsPriorityName`](./TProcessWindowsPriorityName.md)** — Maps enum values to Windows priority name strings.

## Conventions

- All classes in this directory contain only **static methods** — do not instantiate them.
- `TBitHelper` is designed for low-level numeric manipulation (e.g., image processing, ML tensor helpers).
- [`TProcessHelper::fork()`](TProcessHelper.md) fires `fxPrepareForFork` / `fxRestoreAfterFork` global events — implement these in any module that holds resources (DB connections, file handles) that must be re-initialized per-process after a fork.
- Always call [`TProcessHelper::isForkable()`](TProcessHelper.md) before forking; returns `false` on Windows.
