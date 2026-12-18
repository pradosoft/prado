# I18N/core/Gettext/TGettext_MO

### Directories
[framework](../../../INDEX.md) / [I18N](../../INDEX.md) / [core](../INDEX.md) / [Gettext](INDEX.md) / **`TGettext_MO`**

**Location:** `framework/I18N/core/Gettext/TGettext_MO.php`
**Namespace:** `Prado\I18N\core\Gettext`

## Overview
Reads and writes GNU gettext compiled binary `.mo` files. Used at runtime for fast parsing of translation data. `load()` returns `false` for a missing, unlockable, truncated, or malformed file (bad magic number, unsupported revision, negative counts, or a string table entry outside the file) and leaves `strings` untouched.

## Usage

`$strings`, `$meta`, and `$file` are protected; read and write through `toArray()`/`fromArray()`.

```php
$mo = new TGettext_MO('/path/to/messages.mo');
if ($mo->load()) {
    $data = $mo->toArray();            // ['meta' => [...], 'strings' => ['Hello' => 'Hallo']]
    $data['strings']['Hello'] = 'Guten Tag';
    $mo->fromArray($data);
    $mo->save();
}
```

## MO File Format

Binary format with header:
- Magic number (detects endianness)
- Version
- String count
- Offset tables
- String data

## Magic Numbers

| Value | Byte Order | Endianness |
|-------|------------|------------|
| `0x950412de` | Little-endian | Intel/ARM |
| `0xde120495` | Big-endian | Motorola/SPARC |

## Key Methods

### `load($file = null): bool`

Load `.mo` file from disk.

### `save($file = null): bool`

Write `.mo` file to disk.

### `_read($bytes): string`

Read raw bytes.

### `_readInt($bigendian = false): int`

Read a 32-bit unsigned integer; `-1` when fewer than 4 bytes remain.

### `_readStr($params): string`

Read the string described by `['length' =>, 'offset' =>]`; `''` for a zero length.

## Endianness Control

`writeBigEndian` is a protected property (default `false`, little-endian output); a subclass sets it to write big-endian files.

## Change Log
- 4.3.3 — `load()` validates the header and string tables against the file size and closes the handle on every failure path, instead of reading past the end or leaking the handle.

## See Also

- [TGettext](./TGettext.md) - Abstract base class
- [TGettext_PO](./TGettext_PO.md) - Text PO file handler
- [MessageSource_gettext](../MessageSource_gettext.md) - Message source using this
