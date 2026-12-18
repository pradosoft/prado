# I18N/core/Gettext/TGettext_PO

### Directories
[framework](../../../INDEX.md) / [I18N](../../INDEX.md) / [core](../INDEX.md) / [Gettext](INDEX.md) / **`TGettext_PO`**

**Location:** `framework/I18N/core/Gettext/TGettext_PO.php`
**Namespace:** `Prado\I18N\core\Gettext`

## Overview
Reads and writes GNU gettext source text `.po` files. Used for translation authoring and editing. Only singular `msgid`/`msgstr` pairs are parsed; escaped quotes and backslashes inside a string are matched.

## PO File Format

```po
#  translator comments
msgid ""
msgstr ""
"Content-Type: text/plain; charset=UTF-8\n"
"PO-Revision-Date: 2024-01-15 10:30:00\n"

msgid "Hello"
msgstr "Hallo"

```

## Usage

`$strings`, `$meta`, and `$file` are protected; read and write through `toArray()`/`fromArray()`.

```php
$po = new TGettext_PO('/path/to/messages.po');
$po->load();
$data = $po->toArray();                // ['meta' => [...], 'strings' => ['Hello' => 'Hallo']]
$data['strings']['Hello'] = 'Guten Tag';
$po->fromArray($data);
$po->save();
```

## Key Methods

### `load($file = null): bool`

Parse `.po` file.

### `save($file = null): bool`

Write `.po` file.

## Metadata Header

The empty `msgid` (`""`) stores the metadata, available as `meta` in `toArray()` (parsed by `TGettext::meta2array()`):
```php
$data['meta']['PO-Revision-Date'] = date('Y-m-d H:i:s');
```

## Change Log
- 4.3.3 — The entry pattern matches escaped backslashes and quotes inside a string (it stopped at a string that ended in an escaped backslash).

## See Also

- [TGettext](./TGettext.md) - Abstract base class
- [TGettext_MO](./TGettext_MO.md) - Binary MO file handler
- [TGettext](./TGettext.md)::poFile2moFile() - Compile PO to MO
