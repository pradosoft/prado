# IO/TTextWriter

### Directories
[framework](../INDEX.md) / [IO](./INDEX.md) / **`TTextWriter`**

## Class Info
**Location:** `framework/IO/TTextWriter.php`
**Namespace:** `Prado\IO`

## Overview
Memory-based text writer. Extends [TComponent](../TComponent.md) and implements [ITextWriter](./ITextWriter.md). Accumulates written content in memory until flushed.

## Usage

```php
$writer = new TTextWriter();
$writer->write('Hello, ');
$writer->writeLine('World!');  // Adds newline
echo $writer->flush();  // "Hello, World!\n"
```

## Methods

| Method | Description |
|--------|-------------|
| `write($str)` | Appends string to buffer (no return value) |
| `writeLine($str = '')` | Appends string and `"\n"` (not part of `ITextWriter`) |
| `flush()` | Returns the buffer and clears it |

Subclasses [TOutputWriter](./TOutputWriter.md) and [TStdOutWriter](./TStdOutWriter.md) override `flush()` to also send the returned text to an output stream.

## See Also

- [ITextWriter](./ITextWriter.md) - Interface
- [TOutputWriter](./TOutputWriter.md) - Output-based writer
- [TStdOutWriter](./TStdOutWriter.md) - STDOUT writer
