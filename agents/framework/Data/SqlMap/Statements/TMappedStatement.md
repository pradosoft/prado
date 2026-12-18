# Data/SqlMap/Statements/TMappedStatement

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TMappedStatement`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TMappedStatement.php`
**Namespace:** `Prado\Data\SqlMap\Statements`
**Extends:** `Prado\TComponent`
**Implements:** [`IMappedStatement`](./IMappedStatement.md)

## Overview
`Prado\Data\SqlMap\Statements\TMappedStatement`

Base class for executing SQL mapped statements; the primary implementation of `IMappedStatement`.

## Description

`TMappedStatement` executes SQL mapped statements. Mapped statements can hold any SQL statement and use Parameter Maps and Result Maps for input and output. It coordinates parameter binding through [`TPreparedCommand`](./TPreparedCommand.md), SQL execution, result mapping, nested (`N+1`) post-select bindings, and `groupBy` collection trees ([`TSqlMapObjectCollectionTree`](./TSqlMapObjectCollectionTree.md)). Usually instantiated during SqlMap configuration by the XML builders.

## Constants

| Constant | Value | Description |
|----------|-------|-------------|
| `QUERY_FOR_LIST` | `0` | Select is to query for list |
| `QUERY_FOR_ARRAY` | `1` | Select is to query for array |
| `QUERY_FOR_OBJECT` | `2` | Select is to query for object |

## Key Methods

### Execution

```php
public function executeQueryForList($connection, $parameter, $result = null, $skip = -1, $max = -1, $delegate = null)
public function runQueryForList($connection, $parameter, $sql, $result, $delegate = null)
public function executeQueryForMap($connection, $parameter, $keyProperty, $valueProperty = null, $skip = -1, $max = -1, $delegate = null)
public function runQueryForMap($connection, $parameter, $command, $keyProperty, $valueProperty = null, $delegate = null)
public function executeQueryForObject($connection, $parameter, $result = null)
public function runQueryForObject($connection, $command, &$result)
public function executeInsert($connection, $parameter)
public function executeUpdate($connection, $parameter)
public function onExecuteQuery($sql)
public function getID()
public function getStatement()
public function getManager()
public function getCommand()
public function getSqlString()
```

### Result Mapping

```php
protected function applyResultMap($row, &$resultObject = null)
protected function fillResultMap($resultMapName, $row, $parentGroup = null, &$resultObject = null)
protected function fillResultClass($resultClass, $row, $resultObject)
protected function fillResultArrayList($row, $resultObject)
protected function fillResultObjectProperty($row, $resultObject)
protected function fillDefaultResultMap($resultMap, $row, $resultObject)
protected function fillArrayResultMap($resultMap, $row, $resultObject)
protected function fillPropertyWithResultMap($resultMap, $row, &$resultObject)
protected function addResultMapGroupBy($resultMap, $row, $parent, &$resultObject)
protected function setObjectProperty($resultMap, $property, $row, &$resultObject)
protected function getResultObjectPropertyMap($resultObject)   // @since 4.3.3
protected function hasResultMapRowData($resultMap, $row)       // @since 4.3.3
protected function getResultMapGroupKey($resultMap, $row)
protected function getPostSelectKeys($resultMap, $property, $row)
protected function raiseRowDelegate($handler, $param)
protected function enquequePostSelect($select, $resultMap, $property, $row, $resultObject)
```

## Behavior Notes

- **Case-insensitive columns** — Drivers fold column-name case (pdo_oci uppercases, pdo_pgsql lowercases unquoted names). `fillResultObjectProperty()` matches a column to a property exactly first, then case-insensitively via `getResultObjectPropertyMap()`; `getResultMapGroupKey()`, `getPostSelectKeys()` and `TResultProperty::getPropertyValue()` apply the same fallback.
- **`applyResultMap()`** strips the `PRADO_ROWNUM` helper column that `TIbmCommandBuilder::applyLimitOffset()` returns from its `ROW_NUMBER()` paging subquery.
- **`addResultMapGroupBy()`** skips a nested result map whose row holds no data (e.g. the right side of a LEFT JOIN with no match), and prefixes a nested element's tree key with its parent key so equal `groupBy` values under different parents remain separate elements.
- **`raiseRowDelegate()`** accepts a string callback, an invokable object, or an `[object, method]` array.
- **Insert keys** — `executeInsert()` runs a pre-insert `<selectKey>` before, and a post-insert `<selectKey>` after, the insert statement; the key is written back to the parameter object property when one is set.

## Events

- **`OnExecuteQuery`** — raised after every query execution; `TSqlMapCacheModel::registerTriggerStatement()` attaches to it to flush the statement's cache model.

## See Also

- [IMappedStatement](./IMappedStatement.md)
- [TSelectMappedStatement](./TSelectMappedStatement.md)
- [TInsertMappedStatement](./TInsertMappedStatement.md)
- [TUpdateMappedStatement](./TUpdateMappedStatement.md)
- [TDeleteMappedStatement](./TDeleteMappedStatement.md)
- [TPreparedCommand](./TPreparedCommand.md)

## Category

SqlMap Statements

## Change Log
- 4.3.3 — Column-to-property and group-key matching falls back to case-insensitive names for drivers that fold column case.
- 4.3.3 — The `PRADO_ROWNUM` paging column of the IBM driver is removed from result rows.
- 4.3.3 — A nested result map with no row data (unmatched LEFT JOIN) adds no element, and equal `groupBy` values under different parents stay separate.
- 4.3.3 — Row delegates may be invokable objects.
