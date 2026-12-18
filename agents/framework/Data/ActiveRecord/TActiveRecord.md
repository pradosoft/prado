# Data/ActiveRecord/TActiveRecord

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [ActiveRecord](./INDEX.md) / **`TActiveRecord`**

## Class Info
**Location:** `framework/Data/ActiveRecord/TActiveRecord.php`
**Namespace:** `Prado\Data\ActiveRecord`
**Extends:** [`TComponent`](../../TComponent.md) (abstract)
**Since:** 3.1

## Overview
`TActiveRecord` is the abstract base class of the Active Record ORM. An instance wraps one row of a table or view, and each class is both the row model and, through [`finder()`](#finders), the query entry point. Records are stateful (new, loaded, deleted), as opposed to the stateless [`TTableGateway`](../DataGateway/TTableGateway.md).

All SQL work is delegated to [`TActiveRecordGateway`](./TActiveRecordGateway.md) (reached through [`TActiveRecordManager`](./TActiveRecordManager.md)), which uses the table metadata of the record's connection. The record class declares only public properties, optional `TABLE`, `$COLUMN_MAPPING` and `$RELATIONS`.

```php
class UserRecord extends TActiveRecord
{
    const TABLE = 'users';                  // optional, see "Table name"
    public $username;                        // one public property per column
    public $email;

    public static $COLUMN_MAPPING = ['user_id' => 'username', 'email_address' => 'email'];
    public static $RELATIONS = [
        'department' => [self::BELONGS_TO, 'DepartmentRecord', 'department_id'],
        'contacts'   => [self::HAS_MANY,   'ContactRecord',    'user_id'],
    ];

    public static function finder($className = __CLASS__)
    {
        return parent::finder($className);
    }
}

TActiveRecordManager::getInstance()->setDbConnection($conn);
$user = UserRecord::finder()->findByPk('admin');
$user->email = 'admin@example.org';
$user->save();                               // UPDATE
```

## Constants

| Constant | Value | Meaning |
|---|---|---|
| `BELONGS_TO`, `HAS_ONE`, `HAS_MANY`, `MANY_TO_MANY` | the same strings | Relation types used as the first element of a `$RELATIONS` entry |
| `STATE_NEW` / `STATE_LOADED` / `STATE_DELETED` | `0` / `1` / `2` | Values of the protected `$_recordState` |

## Class Declaration Conventions

### Table name
Resolved by [`TActiveRecordGateway::getRecordTableName()`](./TActiveRecordGateway.md), in this order:
1. The class constant `TABLE` (an empty value throws `ar_invalid_tablename_property`).
2. A method `table()` returning the name (an empty value throws `ar_invalid_tablename_method`).
3. The lower-cased class name **without its namespace** (`strtolower(getShortName())`; before 4.3.3 the fully qualified name was lower-cased).

The constant is `TABLE` (not `TABLENAME`).

### Columns and `COLUMN_MAPPING`
Each table column corresponds to a public instance property of the same name. `public static $COLUMN_MAPPING` (`@since 3.1.1`) maps physical column name => property name. Both are applied by `getColumnValue()`/`setColumnValue()` and so by every read and write the gateway performs.

Column-to-property resolution (`getColumnPropertyName()`, protected, `@since 4.3.3`) is, in order:
1. A `$COLUMN_MAPPING` key of exactly the same case: its property.
2. A property (declared, or reachable through a getter/setter) with exactly the column name: the column name.
3. A `$COLUMN_MAPPING` key or public property that differs only in case: that property.
4. Otherwise the column name unchanged.

Steps 3 and 4 let drivers that report upper-case names (Firebird, Oracle, DB2) fill lower-case properties without `$COLUMN_MAPPING`. The per-class lookup tables are built once per class by the private `setupColumnMapping()` and are also rebuilt in `__wakeup()`.

### Relations
`public static $RELATIONS` (`@since 3.1.1`) maps a relation name to `[type, 'ForeignRecordClass', 'fkOrAssociationSpec']`; see [Relations](./Relations/INDEX.md) and [`TActiveRecordRelationContext`](./Relations/TActiveRecordRelationContext.md). Relation names are case-insensitive (`setupRelations()` indexes them lower-cased and keeps the declared key).

## Construction and State

`__construct($data = [], $connection = null)` sets the optional connection, prepares the column mapping and relation tables, then calls `copyFrom($data)` if `$data` is not empty. A directly constructed record is `STATE_NEW`; `createRecord()` marks records read from the database `STATE_LOADED`.

| State | Entered by | `save()` | `delete()` |
|---|---|---|---|
| `STATE_NEW` | `new` | INSERT, then `STATE_LOADED` | throws `ar_delete_invalid` |
| `STATE_LOADED` | finder result, or after a successful insert | UPDATE | DELETE, then `STATE_DELETED` |
| `STATE_DELETED` | successful `delete()` | throws `ar_save_invalid` | throws `ar_delete_invalid` |

`__sleep()` excludes `_connection` (a connection is not serializable); `__wakeup()` rebuilds the per-class mapping and relation tables. A record restored from serialization resolves its connection from the manager again.

### `copyFrom($data)`
Copies an array, or an object, into the record by calling `setColumnValue()` for each pair (so `$COLUMN_MAPPING` and case-insensitive resolution apply). For an object source only its **initialized public instance properties** are read (private helper `getPublicObjectValues()`, `@since 4.3.3`); protected and private state of another record, such as its connection, is not copied. Anything else throws `TActiveRecordException('ar_data_invalid')`.

## Persistence (instance methods)

| Method | Behavior |
|---|---|
| `save(): bool` | Insert if new, update if loaded; throws `ar_save_invalid` if deleted. Raises `OnInsert` / `OnUpdate` first; returns `false` when a handler sets `TActiveRecordChangeEventParameter::IsValid` to false or the gateway reports failure. |
| `delete(): bool` | Deletes a loaded record, raising `OnDelete` first. Throws `ar_delete_invalid` for a new or already deleted record. The instance cannot be saved afterwards. |
| `equals(TActiveRecord $record, $strict = false)` | Same class and equal primary-key values (all columns if the table has no key); `$strict` uses `===`. |
| `toArray()` | Column name => value for every table column (lower-case names from the metadata). `@since 3.2.4` |
| `toJSON()` | `json_encode(toArray())`. `@since 3.2.4` |
| `getRecordColumnValues(): array` | Public, non-static, non-relation instance properties keyed by property name, with no `$COLUMN_MAPPING` applied. Used by the gateway only for schemaless stores (such as MongoDB) whose metadata has no column list; SQL stores use the table metadata. `@since 4.3.3` |
| `getColumnValue($column)` / `setColumnValue($column, $value)` | Access a property by physical column name (see resolution above). Used by the gateway and relations. `@since 3.1.1` |

There are no public `insert()` or `update()` methods; `save()` chooses. Because `save()` is state driven (not primary-key driven), a record constructed with `new` and a primary key value still performs an INSERT.

## Finders

`TActiveRecord::finder($className = __CLASS__)` returns a per-class **static** instance that is the object on which find/count/delete-by-criteria methods are called. A subclass should still override it as boilerplate (`return parent::finder($className);`) for IDE typing; since 4.3.3 a subclass that does **not** override it also works, because the default `__CLASS__` is replaced with `static::class`. Event handlers attached to the finder (`OnCreateCommand`, `OnExecuteCommand`) are class-wide; create a normal instance to attach per-object handlers.

`$criteria` arguments accept a SQL condition string (with `?`/named parameters given as an array or as trailing arguments), a [`TActiveRecordCriteria`](./TActiveRecordCriteria.md), or any `TSqlCriteria`.

| Method | Returns |
|---|---|
| `find($criteria, $params = [])` | First matching record or `null` (sets limit 1) |
| `findAll($criteria = null, $params = [])` | Array of records, empty if none |
| `findByPk($keys)` | One record or `null` (`null` key returns `null`); composite keys as an array or as separate arguments |
| `findAllByPks($keys)` | Records for a list of keys; composite keys as arrays |
| `findBySql($sql, $params = [])` / `findAllBySql(...)` | Records from full SQL; result columns must match record properties |
| `findAllByIndex($criteria, $fields, $values)` | `(fields) IN (values)` query used by relation handlers |
| `count($criteria = null, $params = [])` | Number of matching rows |
| `deleteByPk($keys)` / `deleteAllByPks($keys)` | Rows deleted by key(s) |
| `deleteAll($criteria = null, $params = [])` | Rows deleted by criteria |
| `createRecord($type, $data)` (static) | A loaded-state record of class `$type`, or `null` if `$data` is empty |

Result records are created by `populateObject()`/`populateObjects()` (protected). Since 4.3.3 each result record is given the **connection of the finder** that produced it, so it saves to the database it was read from rather than to the manager's default.

`getRecordCriteria()` (protected) normalizes the criteria argument. A `TSqlCriteria` is **cloned**, so finders that set limit or conditions no longer mutate the caller's object (`@since 4.3.3`); an `IDataCriteria` that is not a `TSqlCriteria` (for example a MongoDB filter) is passed through; anything else becomes an empty `TActiveRecordCriteria`.

### Dynamic finders (`__call`)
Method names are matched case-insensitively and an underscore after the prefix is optional:

| Pattern | Action |
|---|---|
| `findByName($v)`, `findBy_Name_And_Age($a, $b)` | `find()` with the column conditions built by the command builder (`And`/`Or` joins) |
| `findAllByAge($v)` | `findAll()` |
| `deleteByName($v)`, `deleteAllByName($v)` | `deleteAll()` |
| `withRelation(...)`, `with_Relation(...)` | Returns a [`TActiveRecordRelation`](./Relations/TActiveRecordRelation.md) handler that eager-loads the relation (see below) |
| `dy*`, `fx*` | Forwarded to `TComponent::__call` (behaviors/global events) |

A method name with an empty condition after the prefix (for example `findBy`) no longer raises a PHP notice (`@since 4.3.3`). Any other unknown method returns `null`, or throws `ar_invalid_finder_method` when `InvalidFinderResult` is `Exception`.

`getInvalidFinderResult()` / `setInvalidFinderResult($value)` (`@since 3.1.5`) choose that behavior per record; `null` falls back to `TActiveRecordManager::getInvalidFinderResult()`. See [`TActiveRecordInvalidFinderResult`](./TActiveRecordInvalidFinderResult.md).

## Relations at Runtime

For a relation name that the class does **not** declare as a property (no getter/setter), the magic methods take over. A class that declares a property or accessor of that name uses it, and may call the protected `fetchResultsFor($name)` to lazy load into it.

| Magic method | Behavior |
|---|---|
| `__get($name)` | First read fetches the foreign objects through `TActiveRecordRelationContext` and caches them in `$_relationsObjs` under the declared key; later reads return the cached value with no query. Returns `null` if the fetch assigns nothing. |
| `__set($name, $value)` | Stores the value under the declared key (no fetch). |
| `__isset($name)` | True when a non-null value is cached; never triggers a fetch. `@since 4.3.3` |
| `__unset($name)` | Discards the cached value so the next read fetches again. `@since 4.3.3` |

Relation names are case-insensitive in all four. `save()` does not save related objects; each relation handler offers `updateAssociatedRecords()` for that.

Relation helpers: `getRecordRelation($name): ?array` returns `[declaredKey, definition]` or `null`; `getRecordRelations()` returns all; `hasRecordRelation($name)` tests existence; protected `createRelationContext($name)` and `getRelationHandler($name, $args)` back the `with*()` methods. `withRelation($criteria, $params)` takes an optional criteria applied to the foreign query.

## Connection, Manager and Gateway

- `getDbConnection()` returns the record's own connection, or, if none, the active connection of the manager (cached on the record). `setDbConnection($conn)` overrides it per record. The static `getActiveDbConnection()` activates and returns the manager's default.
- `getRecordManager()` (static) returns `TActiveRecordManager::getInstance()`; override it in a subclass to use another manager.
- `getRecordGateway()` returns the manager's gateway; `getRecordTableInfo()` returns the record's [`TDbTableInfo`](../Common/TDbTableInfo.md).

## Events

Raised before the operation; handlers receive a [`TActiveRecordChangeEventParameter`](./TActiveRecordChangeEventParameter.md), whose `IsValid` property may be set to `false` to cancel the operation (`save()`/`delete()` then return `false`).

| Event | Method | Raised by |
|---|---|---|
| `OnInsert` | `onInsert($param)` | `save()` on a new record |
| `OnUpdate` | `onUpdate($param)` | `save()` on a loaded record |
| `OnDelete` | `onDelete($param)` | `delete()` |
| `OnCreateCommand` | `onCreateCommand($param)` | A command is prepared and bound (`TDataGatewayEventParameter`) |
| `OnExecuteCommand` | `onExecuteCommand($param)` | A command ran; `Result` may be replaced (`TDataGatewayResultEventParameter`) |

When overriding, call the parent method so that attached handlers run. There are no `onBeforeSave`/`onAfterSave`/`onBeforeDelete`/`onAfterDelete` events.

## Exceptions

Thrown as [`TActiveRecordException`](./Exceptions/TActiveRecordException.md) with codes from `framework/Data/ActiveRecord/Exceptions/messages.txt` (messages are ICU MessageFormat patterns; a literal apostrophe is doubled). Codes raised or relevant here:

| Code | Cause |
|---|---|
| `ar_save_invalid` | `save()` on a deleted record (`@since 4.3.3`, defined in messages.txt) |
| `ar_delete_invalid` | `delete()` on a new or deleted record (`@since 4.3.3`) |
| `ar_data_invalid` | `copyFrom()` argument is neither array nor object (`@since 4.3.3`) |
| `ar_invalid_finder_method` | Unknown dynamic method and `InvalidFinderResult` is `Exception` |
| `ar_invalid_tablename_property`, `ar_invalid_tablename_method` | Empty `TABLE` constant or `table()` result |

Before 4.3.3 `ar_save_invalid`, `ar_delete_invalid` and `ar_data_invalid` were thrown without a defined message. `ar_belongs_to_multiple_result` and `ar_mn_relation_keys_required` belong to the relation classes ([`TActiveRecordHasManyAssociation`](./Relations/TActiveRecordHasManyAssociation.md)).

## Gotchas

- A finder is a shared static instance: do not store per-request data on it, and do not call `save()` on it.
- `findAll()` with no criteria uses the whole table; `find()` always limits to one row.
- `save()` on a record whose `OnInsert`/`OnUpdate` handler invalidated it returns `false` without an exception; check the return value.
- Serialize records only for caching or session use; the connection is dropped on `__sleep()`.

## Change Log
- 4.3.3 — Records read by a finder use the finder's connection instead of the manager default.
- 4.3.3 — `getRecordCriteria()` clones a `TSqlCriteria`, so finders no longer modify the caller's criteria.
- 4.3.3 — Relation reads are cached and case-insensitive; `__isset()`/`__unset()` added for relations.
- 4.3.3 — `copyFrom()` of an object copies only its public properties.
- 4.3.3 — Column lookup is case-insensitive (upper-case drivers); `finder()` works without an override.
- 4.3.3 — Dynamic finders with an empty condition no longer raise a notice.
- 4.3.3 — Default table name is the lower-cased short class name; `ar_save_invalid`, `ar_delete_invalid`, `ar_data_invalid` messages defined.

## See Also
[`TActiveRecordManager`](./TActiveRecordManager.md), [`TActiveRecordGateway`](./TActiveRecordGateway.md), [`TActiveRecordCriteria`](./TActiveRecordCriteria.md), [Relations](./Relations/INDEX.md), [Manual](./MANUAL_FOR_ACTIVERECORD.md).
