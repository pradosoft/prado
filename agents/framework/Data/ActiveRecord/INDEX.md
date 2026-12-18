# Data/ActiveRecord/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../INDEX.md) / [Data](../INDEX.md) / **`ActiveRecord`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | Data Directory |
| [`Exceptions/`](Exceptions/INDEX.md) | `TActiveRecordException`, `TActiveRecordConfigurationException` |
| [`Relations/`](Relations/INDEX.md) | `TActiveRecordHasOne`, `HasMany`, `BelongsTo`, `HasManyAssociation` + context class |
| [`Scaffold/`](Scaffold/INDEX.md) | Auto-generated CRUD UI controls (`TScaffoldListView`, `TScaffoldEditView`, etc.) |
| [`Scaffold/InputBuilder/`](Scaffold/InputBuilder/INDEX.md) | Driver-specific column-to-control mapping for scaffold edit forms |

## Purpose

Active Record ORM for the Prado framework. Each AR class maps to one database table; instances represent individual rows and encapsulate both data and persistence logic.

## Core Classes

- **[`TActiveRecord`](TActiveRecord.md)** — Abstract base class for all Active Record domain objects. Key conventions:
  - Declare `const TABLE = 'my_table'` or a `table()` method (optional; defaults to the lower-cased class name without namespace).
  - Declare `public static $COLUMN_MAPPING = ['db_col' => 'phpProp']` for name translation.
  - Declare `public static $RELATIONS = [...]` for lazy-loaded relationships.
  - Public properties correspond to table columns (or `$COLUMN_MAPPING` entries).
  - **Static finder via `finder()`:** `UserRecord::finder()->findByPk(1)`, `find()`, `findAll()`, `findBySql()`, `findAllBySql()`, `count()`, dynamic `findByName()` / `findAllByName()` / `deleteByName()`, and `withRelation()`.
  - **Persistence:** `save()` (INSERT for a new record, UPDATE for a loaded one) and `delete()`; `deleteByPk()` and `deleteAll()` on the finder.
  - **Events:** `OnInsert`, `OnUpdate`, `OnDelete` (raised before; set `IsValid` false on the parameter to cancel), `OnCreateCommand`, `OnExecuteCommand`.
  - **Criteria:** `findAll(new TActiveRecordCriteria('active=1'))`.

- **[`TActiveRecordManager`](TActiveRecordManager.md)** — Singleton registry. Provides the default `TDbConnection`, the metadata cache, the gateway and the invalid-finder setting. Configure via `TActiveRecordConfig` in `application.xml` or call `TActiveRecordManager::getInstance()->setDbConnection($conn)` directly.

- **[`TActiveRecordConfig`](TActiveRecordConfig.md)** — `TDataSourceConfig` module registered in `application.xml`. Properties: `ConnectionID`, `EnableCache`, `ManagerClass`, `GatewayClass`, `InvalidFinderResult`. Initializes the `TActiveRecordManager` during application startup.

- **[`TActiveRecordGateway`](TActiveRecordGateway.md)** — Internal bridge between `TActiveRecord` and the data gateway command/command builder. Resolves the table name, caches table metadata per connection, runs find/insert/update/delete. Not used directly by application code.

- **[`TActiveRecordCriteria`](TActiveRecordCriteria.md)** — Extends `TSqlCriteria`. Properties: `Condition`, `Parameters`, `OrdersBy`, `Limit`, `Offset`. Eager loading of relations is done with the `withRelation()` dynamic methods on the finder, not on the criteria.

- **[`TActiveRecordChangeEventParameter`](TActiveRecordChangeEventParameter.md)** — Parameter of `OnInsert`/`OnUpdate`/`OnDelete`; its `IsValid` property cancels the operation when set to false.

- **[`TActiveRecordInvalidFinderResult`](TActiveRecordInvalidFinderResult.md)** — Enum-like: what an unknown dynamic finder method does (`Null` or `Exception`). Set via `TActiveRecordManager::setInvalidFinderResult()` or per record.

## Defining a Record Class

```php
class PostRecord extends TActiveRecord
{
    const TABLE = 'posts';

    public $id;
    public $title;
    public $author_id;

    public static $RELATIONS = [
        'author'   => [self::BELONGS_TO, 'UserRecord', 'author_id'],
        'comments' => [self::HAS_MANY,   'CommentRecord'],
        'tags'     => [self::MANY_TO_MANY, 'TagRecord', 'post_tag'],
    ];

    public static function finder($className = __CLASS__)
    {
        return parent::finder($className);
    }
}
```

## Patterns & Gotchas

- **`finder()` is a static factory** returning one shared instance per class; override it with `return parent::finder($className);` for typed results (the override is optional since 4.3.3).
- **Lazy relations** — relation properties are fetched on first `__get` access and cached; no explicit `load()` call needed. `withRelation()` eager loads.
- **`COLUMN_MAPPING`** — maps physical DB column names to PHP property names. Without an entry, a column maps to the property of the same name (matched case-insensitively since 4.3.3).
- **`save()` is state driven** — a record created with `new` is INSERTed, a record loaded by a finder is UPDATEd, a deleted one throws. There are no public `insert()`/`update()` methods.
- **Composite PKs** — `findByPk([$a, $b])` (values in primary-key order) or `findByPk(['id1' => $a, 'id2' => $b])` (name/value pairs).
- **Connection scope** — the manager holds the default connection; a record or finder can use another with `setDbConnection()`, and records read by a finder keep that finder's connection.
