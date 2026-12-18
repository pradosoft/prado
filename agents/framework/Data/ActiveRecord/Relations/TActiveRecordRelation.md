# Data/ActiveRecord/Relations/TActiveRecordRelation

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [ActiveRecord](../INDEX.md) / [Relations](./INDEX.md) / **`TActiveRecordRelation`**

## Class Info
**Location:** `framework/Data/ActiveRecord/Relations/TActiveRecordRelation.php`
**Namespace:** `Prado\Data\ActiveRecord\Relations`

## Overview
`Prado\Data\ActiveRecord\Relations\TActiveRecordRelation`

Abstract base class for Active Record relationships.

## Description

`TActiveRecordRelation` is the abstract base class for all Active Record relationship types. It provides common functionality for loading and managing related records.

Each subclass handles a specific relationship type:
- `TActiveRecordBelongsTo` - Many-to-one or one-to-one with FK on source table
- `TActiveRecordHasMany` - One-to-many relationship
- `TActiveRecordHasOne` - One-to-one relationship
- `TActiveRecordHasManyAssociation` - Many-to-many via association table

## Key Methods

### `collectForeignObjects(&$results)`

Fetches the foreign objects for the given source results and populates the relationship properties.

### `getRelationForeignKeys()`

Returns foreign key field names as key and object properties as value.

### `updateAssociatedRecords()`

Updates all associated foreign objects. Must be implemented by subclasses.

### `__call($method, $args)`

Dispatches method calls to the source record finder. When results are returned, corresponding foreign objects are also fetched and assigned.

### `fetchResultsInto($obj)`

Fetches results for the current relationship.

### `findForeignKeys($from, $matchesRecord, $loose = false, $exclude = [])` (protected)

Finds the foreign key mapping between a table and a record from the table metadata. A metadata entry that holds several constraints to the same table (SQLite groups them) is split into one constraint per repeated foreign column (`splitForeignKeys()`). Columns in `$exclude` (parameter @since 4.3.3) are removed from each candidate and an emptied candidate is skipped, which lets the association table of a self-referencing MANY_TO_MANY relation resolve its second key. When no metadata foreign key matches and the relation names its foreign-key field(s), `synthesizeForeignKeys()` (@since 4.3.3) pairs the named fields positionally with the referenced record's primary keys; this makes relations work on stores without foreign-key metadata, and a count mismatch returns no mapping.

### `findForeignObjects($fields, $indexValues)` (protected)

Runs `findAllByIndex()` on the foreign finder with a clone of the relation criteria. `getNonNullIndexValues()` (@since 4.3.3) first drops key tuples that contain `null`; with none left the result is empty and no query runs.

## Properties

### Protected Properties

| Property | Type | Description |
|----------|------|-------------|
| `Context` | [`TActiveRecordRelationContext`](./TActiveRecordRelationContext.md) | The relation context |
| `Criteria` | [`TActiveRecordCriteria`](../TActiveRecordCriteria.md) | Search criteria for the relation |
| `SourceRecord` | [`TActiveRecord`](../TActiveRecord.md) | The source record being queried |

## See Also

- [TActiveRecordBelongsTo](./TActiveRecordBelongsTo.md)
- [TActiveRecordHasMany](./TActiveRecordHasMany.md)
- [TActiveRecordHasOne](./TActiveRecordHasOne.md)
- [TActiveRecordHasManyAssociation](./TActiveRecordHasManyAssociation.md)
- [TActiveRecordRelationContext](./TActiveRecordRelationContext.md)

## Category

ActiveRecord Relations

## Change Log
- 4.3.3 — Foreign key lookup handles several constraints to one table and relations without foreign-key metadata; null keys no longer query; each lookup clones the criteria.
