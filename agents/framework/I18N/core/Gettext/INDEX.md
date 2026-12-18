# I18N/core/Gettext/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories
[framework](../../../INDEX.md) / [I18N](../../INDEX.md) / [core](../INDEX.md) / **`Gettext`**

## Purpose

GNU Gettext `.po`/`.mo` file reader/writer for the Prado I18N message source system.

## Classes

- **[`TGettext`](TGettext.md)** — Base class for Gettext file handling (`factory()`, `poFile2moFile()`, `prepare()`, `meta2array()`, `toArray()`, `fromArray()`, `toMO()`, `toPO()`); the subclasses add `load()`/`save()`. Handles shared header parsing.

- **[`TGettext_MO`](TGettext_MO.md)** — Reads and writes compiled Gettext binary `.mo` files. Parses the magic number, header offsets, and string tables for both little-endian and big-endian byte orders. Used at runtime for performance (binary format is faster to parse than `.po`).

- **[`TGettext_PO`](TGettext_PO.md)** — Reads and writes Gettext source `.po` text files. Parses `msgid` / `msgstr` pairs and metadata headers (singular entries only). Used for translation authoring and editing.

## Data Format

`toArray()`/`fromArray()` use a `meta` and `strings` array in both classes; `strings` maps `msgid` to `msgstr`:

```php
[
    'meta'    => ['Content-Type' => 'text/plain; charset=UTF-8', 'PO-Revision-Date' => '...'],
    'strings' => ['Hello' => 'Hola'],   // msgid => msgstr
]
```

## Patterns & Gotchas

- **`.po` → `.mo` compilation** — `.po` files must be compiled to `.mo` for production use. [`TGettext_PO`](TGettext_PO.md) can read/write `.po`; [`TGettext_MO`](TGettext_MO.md) handles the compiled binary.
- **Byte order** — [`TGettext_MO`](TGettext_MO.md) detects endianness from the magic number (`0x950412de` = little-endian, `0xde120495` = big-endian) and writes little-endian unless a subclass sets `writeBigEndian`.
- **No plural entries** — `msgstr[n]` plural entries are not parsed; pluralization is done with [`ChoiceFormat`](../ChoiceFormat.md) inside the message text.
- These classes are used internally by [`MessageSource_gettext`](../MessageSource_gettext.md) in the parent `core/` directory; do not instantiate directly.
