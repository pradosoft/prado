# IO/TStdOutWriter

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TStdOutWriter`**

## Class Info
**Location:** `framework/IO/TStdOutWriter.php`
**Namespace:** `Prado\IO`

## Overview
Extends [TTextWriter](./TTextWriter.md) to write to STDOUT when flushed. Used for CLI testing.

## Constants

| Constant | Value |
|----------|-------|
| `STDOUT_URI` | `'php://stdout'` |

## Behavior

`flush()` returns the buffer, clears it, and also writes it to the `STDOUT` constant when PHP defines one (CLI). When `STDOUT` is not defined, it opens a `wb` handle to `php://stdout` on first flush and closes it in `__destruct()`.

```php
$writer = new TStdOutWriter();
$writer->write('Hello, World!');
$writer->flush();  // Writes to STDOUT
```

## See Also

- [TTextWriter](./TTextWriter.md) - Parent class
- [TOutputWriter](./TOutputWriter.md) - PHP output writer
