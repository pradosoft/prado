# I18N/core/Gettext/TGettext

### Directories
[framework](../../../INDEX.md) / [I18N](../../INDEX.md) / [core](../INDEX.md) / [Gettext](./INDEX.md) / **`TGettext`**

## Class Info
**Location:** `framework/I18N/core/Gettext/TGettext.php`
**Namespace:** `Prado\I18N\core\Gettext`

## Overview
Base class (concrete, but used through its subclasses) for GNU Gettext `.po`/`.mo` file handling. Provides the common interface and utilities for `TGettext_MO` and `TGettext_PO`. Only singular `msgid`/`msgstr` pairs are handled; plural entries are not supported.

## Data Structure

Both MO and PO normalize to the same array format:

```php
[
    'meta' => [
        'Content-Type' => 'text/plain; charset=UTF-8',
        'PO-Revision-Date' => '2024-01-15 10:30:00',
        'Last-Translator' => 'John Doe <john@example.com>',
    ],
    'strings' => [
        'Hello' => 'Hallo',
    ]
]
```

## Factory Method

```php
public static function factory(string $format, string $file = ''): TGettext
```

```php
$mo = TGettext::factory('MO', '/path/to/messages.mo');
$po = TGettext::factory('PO', '/path/to/messages.po');
```

## Static Methods

### `poFile2moFile($pofile, $mofile): bool`

Compile `.po` to `.mo` (throws `Exception` when the `.po` file does not exist; returns the load error otherwise):
```php
TGettext::poFile2moFile('/path/messages.po', '/path/messages.mo');
```

### `prepare($string, $reverse = false): string`

Escapes (`$reverse = true`) or unescapes special characters for gettext format. Backslash is escaped as `\\\\` and unescaped back; a newline escapes to `\\n"` plus a continuation line.

### `meta2array($meta): array`

Parse the metadata block to an array; lines without a `:` are skipped.

## Instance Methods

### `toArray(): array`

Get meta and strings as array.

### `fromArray($array): bool`

Load from array structure; `meta` defaults to `[]`, `strings` is required.

### `toMO(): TGettext_MO`

Convert to MO format.

### `toPO(): TGettext_PO`

Convert to PO format.

## Change Log
- 4.3.3 — `prepare()` round-trips backslashes; `meta2array()` skips malformed lines; the subclass files are autoloaded instead of `include_once`d.

## See Also

- [TGettext_MO](./TGettext_MO.md) - Binary MO file handler
- [TGettext_PO](./TGettext_PO.md) - Text PO file handler