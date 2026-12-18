# I18N/core/MessageSource_Database

### Directories
[framework](../../INDEX.md) / [I18N](../INDEX.md) / [core](INDEX.md) / **`MessageSource_Database`**

**Location:** `framework/I18N/core/MessageSource_Database.php`
**Namespace:** `Prado\I18N\core`

## Overview
Database-backed message source. Stores translations in two tables: `catalogue` (metadata) and `trans_unit` (translation entries). Uses `TDbPropertiesTrait` for connection management. The `ConnectionID` property is set in the constructor and cannot be changed afterward — `setConnectionID()` is `protected` (@since 4.3.3 override of the trait's public method).

## Database Schema

```sql
CREATE TABLE catalogue (
    cat_id INTEGER PRIMARY KEY,
    name VARCHAR NOT NULL,   -- catalogue + variant, e.g. 'messages.en_US'
    source_lang VARCHAR, target_lang VARCHAR,
    date_created INT, date_modified INT, author VARCHAR
);

CREATE TABLE trans_unit (
    msg_id INTEGER PRIMARY KEY,
    cat_id INTEGER NOT NULL DEFAULT 1,
    id VARCHAR,              -- per-catalogue running number
    source TEXT,             -- original text
    target TEXT,             -- translated text
    comments TEXT,
    date_added INT, date_modified INT, author VARCHAR,
    translated INT NOT NULL DEFAULT 0
);
```

The complete scripts for MySQL, PostgreSQL, and SQLite are in `framework/I18N/schema/` (`mysql.sql`, `postgresql.sql`, `sqlite.sql`).

## Usage

```php
// application.xml
<module id="db1" class="Prado\Data\TDbConnection" ... />

// Get messages
$source = MessageSource::factory('Database', 'db1');
$source->setCulture('en_US');
$source->setCache(new MessageCache('/tmp'));

$formatter = new MessageFormat($source);
echo $formatter->format('Hello');
```

## Key Methods

### `getDbConnection(): TDbConnection`

Get the database connection (from `TDbPropertiesTrait`). Parameters are bound with the connection class's `PARAM_STR`/`PARAM_INT` constants, so a non-PDO `TDbConnection` subclass works.

### `loadData($variant): array`

Load translations for a catalogue+variant.

### `save($catalogue = 'messages'): bool`

Save untranslated messages to database; a missing catalogue reports `false`.

### `update($text, $target, $comments, $catalogue = 'messages'): bool`

Update a single translation.

### `delete($message, $catalogue = 'messages'): bool`

Delete a translation.

## Exception Message Keys (@since 4.3.3)

| Method | Key |
|--------|-----|
| `getConnectionInvalidExceptionKey()` | `'messagesource_connectionid_invalid'` |
| `getConnectionRequiredExceptionKey()` | `'messagesource_connectionid_required'` |

## Change Log
- 4.3.3 — `catalogues()` reads the `name` column; a missing catalogue (`false` from the id query) is detected; `updateCatalogueTime()` reports success by affected rows.

## See Also

- [MessageSource](./MessageSource.md) - Abstract base class with `factory()` method
