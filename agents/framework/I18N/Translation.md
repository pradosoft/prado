# I18N/Translation

### Directories
[framework](../INDEX.md) / [I18N](INDEX.md) / **`Translation`**

**Location:** `framework/I18N/Translation.php`
**Namespace:** `Prado\I18N`

## Overview
Static helper class for programmatic translation access outside of templates. Provides a static `MessageFormat` instance per catalogue.

## Key Methods

### `Translation::init($catalogue = 'messages')`

Initializes the static `MessageFormat` of a catalogue once. Called by [TTranslate](./TTranslate.md). It reads `TGlobalization::getTranslationConfiguration()` (missing keys are tolerated: `type` `''`, `source` `'.'`, `filename` `''`), builds the source through `MessageSource::factory()`, sets the current culture, attaches a `MessageCache` when the configuration has a `cache` path, applies the `marker` as untranslated prefix/suffix, and, when `autosave` is truthy, attaches `saveMessages()` to `OnEndRequest` (once).

### `Translation::formatter($catalogue = 'messages'): MessageFormat`

The `MessageFormat` of a catalogue that `init()` has created (call `init()` first).

```php
use Prado\I18N\Translation;

Translation::init('messages');
$text = Translation::formatter('messages')->format('Hello {name}', ['{name}' => 'Alice']);
```

### `Translation::saveMessages()`

Saves untranslated messages of every initialized catalogue, once per process, when the configuration's `autosave` is truthy.

## Change Log
- 4.3.3 — `init()` and `saveMessages()` tolerate absent translation-configuration keys, and `autosave` is read as a boolean (`'false'` no longer counts as set).

## See Also

- [TTranslate](./TTranslate.md) - Template translation control
- [MessageFormat](./core/MessageFormat.md) - Message formatting engine
