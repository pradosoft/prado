# Data/SqlMap/Statements/TSqlMapObjectCollectionTree

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TSqlMapObjectCollectionTree`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TSqlMapObjectCollectionTree.php`
**Namespace:** `Prado\Data\SqlMap\Statements`
**Extends:** `Prado\TComponent`

## Overview
`Prado\Data\SqlMap\Statements\TSqlMapObjectCollectionTree`

Maps object collection graphs as trees for `groupBy` result processing.

## Description

`TSqlMapObjectCollectionTree` builds a tree of objects from a flat result set when using nested result maps with a `groupBy` key. Nodes are added with parent relationships via `add()`; `collect()` collapses the tree into the flat object collection, avoiding duplicate parent objects. Used by `TMappedStatement::addResultMapGroupBy()`.

## Key Methods

```php
public function isEmpty()
public function add($parent, $node, $object = '')
public function collect()
protected function addNode(&$childs, $parent, $node)
protected function hasChildren(&$nodes)
protected function collectChildren($parent, &$nodes)
protected function onChildNodesVisited($parent, $nodes)
protected function getCollection()
```

### `add()`

Adds a node under `$parent`; `null` parent adds a root node. An already-known parent/child pair only updates the node's value. When the parent is not yet in the tree it is created first.

### `collect()`

Collects the root objects in the order they were added. A root object without child nodes is included with its collection property unchanged; child objects are appended to their parent's list/`TList` property as the tree collapses (`onChildNodesVisited()`). Throws `TSqlMapExecutionException` (`sqlmap_property_must_be_list`) when the parent property is neither a `TList` nor an array.

## See Also

- [TMappedStatement](./TMappedStatement.md)

## Category

SqlMap Statements

## Change Log
- 4.3.3 — Root objects without children are collected in insertion order; numeric group keys compare as strings; a null parent adds a root.
