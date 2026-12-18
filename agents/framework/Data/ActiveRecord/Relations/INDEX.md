# Data/ActiveRecord/Relations/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories

[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [ActiveRecord](../INDEX.md) / **`Relations`**

| Directory | Purpose |
|---|---|
| [`../`](../INDEX.md) | ActiveRecord Directory |

## Purpose

Relationship implementations for the Active Record ORM — HasOne, HasMany, BelongsTo, and many-to-many association loading.

## Classes

- **`TActiveRecordRelation`** — Abstract base class for all relation types. Holds a `TActiveRecordRelationContext` and a criteria object. Subclasses implement `collectForeignObjects()`, `getRelationForeignKeys()` and `updateAssociatedRecords()`.

- **`TActiveRecordRelationContext`** — Carries metadata about a relation: the source record, the property being populated, and the relation definition from `$RELATIONS`. Used by all relation classes to know what to load and where to put it.

- **`TActiveRecordHasOne`** — Loads a single associated record where the foreign key lives in the related table (one-to-one, FK on the other side).

- **`TActiveRecordHasMany`** — Loads a collection of related records where the FK is on the related table's side (one-to-many).

- **`TActiveRecordHasManyAssociation`** — Loads a many-to-many collection via an intermediate join/association table. Reads the association table and updates its rows in `updateAssociatedRecords()`.

- **`TActiveRecordBelongsTo`** — Loads the "parent" record where the FK lives on the source table (many-to-one or one-to-one, FK on this side).

## Defining Relations

In an AR class declare a `$RELATIONS` static array:

```php
public static $RELATIONS = [
    'author'   => [self::BELONGS_TO,  'UserRecord'],
    'comments' => [self::HAS_MANY,    'CommentRecord'],
    'tags'     => [self::MANY_TO_MANY,'TagRecord', 'post_tag'],
];
```

Constants: `TActiveRecord::HAS_ONE`, `HAS_MANY`, `BELONGS_TO`, `MANY_TO_MANY`.

## Patterns & Gotchas

- Relations are **lazy-loaded** on first property access via `__get` in [`TActiveRecord`](../TActiveRecord.md), and cached; `with<Relation>()` (or `with_<Relation>()`) on a finder eager loads with a second query.
- A relation entry is `[type, 'ForeignRecordClass', fkFieldsOrAssociationTable, condition, parameters]`; the last two are optional (`condition` is a SQL fragment added to the foreign query, `parameters` its bind values).
- For `HAS_ONE`/`HAS_MANY`/`BELONGS_TO` the third element names the foreign-key field(s), comma separated; when the table metadata has no matching foreign key (for example a schemaless store such as MongoDB) the named fields are paired positionally with the referenced record's primary keys (@since 4.3.3).
- For `MANY_TO_MANY`, the third element is the association table, optionally with its two key columns as `'table.(sourceKey, foreignKey)'`. The columns are required for a schemaless association table (`ar_mn_relation_keys_required`).
- A key tuple that holds `null` matches no row, so a record with a null foreign key gets no related objects and no query runs when no tuple remains (@since 4.3.3).
- `HAS_ONE`/`BELONGS_TO` throw `ar_belongs_to_multiple_result` when more than one related row matches; with no match the property is set to `null`.
- Saving does not cascade: call a handler's `updateAssociatedRecords()` explicitly.
- Circular relations across two AR classes require careful ordering to avoid infinite recursion during eager loading.
