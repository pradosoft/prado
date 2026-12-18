# Data/ActiveRecord/Relations/TActiveRecordHasManyAssociation

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [ActiveRecord](../INDEX.md) / [Relations](./INDEX.md) / **`TActiveRecordHasManyAssociation`**

## Class Info
**Location:** `framework/Data/ActiveRecord/Relations/TActiveRecordHasManyAssociation.php`
**Namespace:** `Prado\Data\ActiveRecord\Relations`

## Overview
`Prado\Data\ActiveRecord\Relations\TActiveRecordHasManyAssociation`

Implements the M-N (many-to-many) relationship via an association table.

Inherits from [`TActiveRecordRelation`](./TActiveRecordRelation.md).

## Description

`TActiveRecordHasManyAssociation` implements the M-N (many-to-many) relationship via an association table. This is used when records can have multiple related records on both sides.

### Example Entity Relationship

```
+---------+            +------------------+            +----------+
| Article | * -----> * | Article_Category | * <----- * | Category |
+---------+            +------------------+            +----------+
```

## Usage Example

```php
class ArticleRecord extends TActiveRecord
{
    const TABLE = 'Article';
    public $article_id;
    public $Categories = [];

    public static $RELATIONS = [
        'Categories' => [self::MANY_TO_MANY, 'CategoryRecord', 'Article_Category']
    ];

    public static function finder($className = __CLASS__)
    {
        return parent::finder($className);
    }
}

class CategoryRecord extends TActiveRecord
{
    const TABLE = 'Category';
    public $category_id;
    public $Articles = [];

    public static $RELATIONS = [
        'Articles' => [self::MANY_TO_MANY, 'ArticleRecord', 'Article_Category']
    ];
}

// Fetch articles with categories
$articles = ArticleRecord::finder()->withCategories()->findAll();
```

## Key Methods

### `collectForeignObjects(&$results)`

Gets the foreign key index values and fetches related objects via the association table (a join). Null source keys are skipped and no query runs if none remain; a schemaless association table uses the two-query path below. Foreign records created from the joined rows use the connection of the foreign finder.

### `getRelationForeignKeys()`

Returns two arrays: source keys and foreign keys from the association table.

### Association columns (@since 4.3.3)

The relation may name the association table's key columns, `'player_skills.(player_id, skill_id)'` (source key first, foreign key second); `getAssociationColumns()` returns them. The separator regular expression has been fixed, so both `,` and spaces split the list. `getRelationForeignKeys()` excludes the named columns, and for a self-referencing relation (association table with two keys to the same table) resolves the source key and the foreign key as in the table:

| Self-referencing relation | Source keys | Foreign keys |
|---|---|---|
| `'links.target_id'` | the key other than `target_id` | `target_id` |
| `'links'` | first key in metadata order | second key |

Metadata key order differs between drivers, so name the foreign column in a self-referencing relation.

### Schemaless association table (@since 4.3.3)

When the association table is an `IDataSchemalessTableInfo` (for example a MongoDB collection), there is no foreign-key metadata or join. `collectForeignObjectsViaAssociation()` reads the pivot rows whose source column matches the source keys, fetches the foreign records by primary key, and groups them under each source. Both pivot columns must be declared, otherwise `ar_mn_relation_keys_required` is thrown.

### `getAssociationTable()`

Returns the [`TDbTableInfo`](../../Common/TDbTableInfo.md) for the association/junction table.

### `updateAssociatedRecords()`

Updates associated foreign objects and maintains the association table entries.

## Association Table Structure

The association table (e.g., `Article_Category`) typically contains:
- Foreign key to source table (e.g., `article_id`)
- Foreign key to target table (e.g., `category_id`)

## See Also

- [TActiveRecordRelation](./TActiveRecordRelation.md)
- [TActiveRecordBelongsTo](./TActiveRecordBelongsTo.md)
- [TActiveRecordHasMany](./TActiveRecordHasMany.md)
- [TActiveRecordHasOne](./TActiveRecordHasOne.md)

## Category

ActiveRecord Relations

## Change Log
- 4.3.3 — Association column list split correctly; self-referencing relations resolve two different keys; foreign records keep the finder's connection; the source values use the relation's keys.
