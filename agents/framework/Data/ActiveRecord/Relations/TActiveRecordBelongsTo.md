# Data/ActiveRecord/Relations/TActiveRecordBelongsTo

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [ActiveRecord](../INDEX.md) / [Relations](./INDEX.md) / **`TActiveRecordBelongsTo`**

## Class Info
**Location:** `framework/Data/ActiveRecord/Relations/TActiveRecordBelongsTo.php`
**Namespace:** `Prado\Data\ActiveRecord\Relations`

## Overview
`Prado\Data\ActiveRecord\Relations\TActiveRecordBelongsTo`

Implements the BELONGS_TO relationship between Active Records.

Inherits from [`TActiveRecordRelation`](./TActiveRecordRelation.md).

## Description

`TActiveRecordBelongsTo` implements the `TActiveRecord::BELONGS_TO` relationship between the source objects and the related foreign object. Use this when the foreign key resides in the source table.

### Example Entity Relationship

```
+--------+            +--------+
|  Team  | 1 <----- * | Player |
+--------+            +--------+
```

Where each player belongs to only one team.

## Usage Example

```php
class PlayerRecord extends TActiveRecord
{
    const TABLE = 'player';
    public $player_id;
    public $team_name; // foreign key player.team_name <-> team.name
    public $team; // foreign object TeamRecord

    public static $RELATIONS = [
        'team' => [self::BELONGS_TO, 'TeamRecord']
    ];

    public static function finder($className = __CLASS__)
    {
        return parent::finder($className);
    }
}

// Fetch players with their teams
$players = PlayerRecord::finder()->with_team()->findAll();
```

## Key Methods

### `collectForeignObjects(&$results)` (protected)

Gets the foreign key index values from the results, finds the corresponding foreign objects, and populates each source record's relation property.

### `getRelationForeignKeys()`

Returns the foreign key between the source table and the foreign record, as source column names (keys) mapped to foreign column names (values).

### `setObjectProperty($source, $properties, &$collections)` (protected)

Sets the relation property to the single matching foreign record, or to `null` when none matches. Throws `TActiveRecordException` (`ar_belongs_to_multiple_result`) when more than one foreign record matches.

### `updateAssociatedRecords()`

Saves the foreign object first, then copies the foreign key values from it into the source record's key columns. Returns `true` when a foreign object was present and `false` when the relation property is `null`. Active Record runs the BELONGS_TO pass before the source record is saved.

## See Also

- [TActiveRecordRelation](./TActiveRecordRelation.md)
- [TActiveRecordHasMany](./TActiveRecordHasMany.md)
- [TActiveRecordHasOne](./TActiveRecordHasOne.md)
- [TActiveRecordHasManyAssociation](./TActiveRecordHasManyAssociation.md)

## Category

ActiveRecord Relations
