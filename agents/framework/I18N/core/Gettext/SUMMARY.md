# I18N/core/Gettext/SUMMARY.md

GNU Gettext `.po`/`.mo` file reader/writer for the Prado I18N message source system.

## Classes

- **`TGettext`** — Base class for Gettext file handling; `factory()`, `poFile2moFile()`, `toArray()`, `fromArray()`, `toMO()`, `toPO()` (subclasses add `load()`/`save()`).

- **`TGettext_MO`** — Reads and writes compiled Gettext binary `.mo` files; handles both little-endian and big-endian byte orders.

- **`TGettext_PO`** — Reads and writes Gettext source `.po` text files; parses singular `msgid`/`msgstr` pairs and metadata headers.
