# Data/TDataCharset

### Directories
[framework](../INDEX.md) / [Data](./INDEX.md) / **`TDataCharset`**

## Class Info
**Location:** `framework/Data/TDataCharset.php`
**Namespace:** `Prado\Data`
**Extends:** [`TEnumerable`](../TEnumerable.md)
**Since:** 4.3.3

## Overview

`TDataCharset` defines IANA-registered charset identifiers for use with [`TDbConnection::setCharset()`](./TDbConnection.md). Each constant holds the canonical IANA name; [`TDbDriverCapabilities::resolveCharset()`](./TDbDriverCapabilities.md#charset) translates it to the driver-specific name when the charset is applied, and `unresolveCharset()` translates a charset reported by the database back to these values. Raw strings work too: resolution also accepts the canonical key (`utf8`, `latin1`, `cp1252`).

Using these constants instead of raw strings avoids typos and provides IDE completion for the most common database charsets.

## Constants

| Constant | Value | Description |
|----------|-------|-------------|
| `UTF8` | `'UTF-8'` | UTF-8 — supported by all drivers except IBM DB2, which has no charset support |
| `UTF16` | `'UTF-16'` | UTF-16 — driver resolves byte order |
| `UTF16LE` | `'UTF-16LE'` | UTF-16 little-endian (MySQL, SQLite only) |
| `UTF16BE` | `'UTF-16BE'` | UTF-16 big-endian (MySQL, SQLite, Firebird, Oracle) |
| `Latin1` | `'ISO-8859-1'` | ISO-8859-1 (Latin-1) — Western European |
| `Latin2` | `'ISO-8859-2'` | ISO-8859-2 (Latin-2) — Central European |
| `ASCII` | `'US-ASCII'` | 7-bit ASCII |
| `Win1250` | `'windows-1250'` | Windows-1250 — Central European |
| `Win1251` | `'windows-1251'` | Windows-1251 — Cyrillic |
| `Win1252` | `'windows-1252'` | Windows-1252 — Western European |
| `KOI8R` | `'KOI8-R'` | KOI8-R — Russian Cyrillic |
| `KOI8U` | `'KOI8-U'` | KOI8-U — Ukrainian Cyrillic |

## Usage

```php
use Prado\Data\TDataCharset;

$conn = new TDbConnection($dsn, $user, $pass);
$conn->Charset = TDataCharset::UTF8;
$conn->Active = true;
```

## See Also

- [`TDbConnection`](./TDbConnection.md) — `Charset` property accepts these values
- [`TDbDriverCapabilities`](./TDbDriverCapabilities.md) — `resolveCharset()` / `unresolveCharset()` mapping tables
- [`TDbDriver`](./TDbDriver.md) — companion enumeration for driver name strings
