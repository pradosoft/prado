# I18N/core/MessageFormat

### Directories
[framework](../../INDEX.md) / [I18N](../INDEX.md) / [core](INDEX.md) / **`MessageFormat`**

**Location:** `framework/I18N/core/MessageFormat.php`
**Namespace:** `Prado\I18N\core`

## Overview
Looks up translated strings from an [IMessageSource](./IMessageSource.md) (usually a [MessageSource](./MessageSource.md)) and performs token substitution with `strtr()`. Handles untranslated message tracking. This is Prado's own lookup, not the ICU `MessageFormatter` that `TException` uses for error message files.

## Usage

```php
$source = MessageSource::factory('XLIFF', '/path/to/messages/');
$source->setCulture('fr_FR');
$source->setCache(new MessageCache('/tmp'));

$formatter = new MessageFormat($source, 'UTF-8');

echo $formatter->format('Hello {name}', ['{name}' => 'Alice']);
```

The keys of `$args` are replaced literally, so they carry their own delimiters (`'{name}'`, `'{0}'`); a `null` `$args` is an empty list.

## Constructor

```php
public function __construct(IMessageSource $source, string $charset = 'UTF-8')
```

## Key Methods

### `format($string, $args = [], $catalogue = null, $charset = null): string`

Translate and substitute placeholders. The message is converted to UTF-8 from `$charset` (default: the formatter's charset) for lookup and converted back for output. The source id is matched exactly (as a string); a translation of `'0'` is a translation. A message that is found but has an empty (`null` or `''`) target, or is not found (it is then `append()`ed to the source), is returned untranslated, wrapped by the untranslated prefix/suffix. The default catalogue is the `Catalogue` property, else `'messages'`.

### `setUntranslatedPS([$prefix, $suffix]): void`

Wrap untranslated messages with prefix/suffix:
```php
$formatter->setUntranslatedPS(['[T]', '[/T]']);
// Untranslated "Hello" becomes "[T]Hello[/T]"
```

### `getSource(): IMessageSource`

Get the underlying message source.

## Catalogue Loading

Catalogues are loaded lazily on first use of each catalogue (protected `loadCatalogue()`); a catalogue the source fails to load contributes no messages.

## Change Log
- 4.3.3 — Sources match exactly, a translation of `'0'` counts as translated, `null` arguments are accepted, and a catalogue that failed to load no longer raises.

## See Also

- [IMessageSource](./IMessageSource.md) - Interface for backends
- [MessageSource](./MessageSource.md)::factory() - Create message sources
- [Translation](../Translation.md) - Static helper wrapping MessageFormat
