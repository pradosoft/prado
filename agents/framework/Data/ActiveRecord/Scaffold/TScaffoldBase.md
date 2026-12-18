# Data/ActiveRecord/Scaffold/TScaffoldBase

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [ActiveRecord](../INDEX.md) / [Scaffold](./INDEX.md) / **`TScaffoldBase`**

## Class Info
**Location:** `framework/Data/ActiveRecord/Scaffold/TScaffoldBase.php`
**Namespace:** `Prado\Data\ActiveRecord\Scaffold`

## Overview
`Prado\Data\ActiveRecord\Scaffold\TScaffoldBase`

Abstract base class for Active Record scaffold views.

Inherits from `Prado\Web\UI\TTemplateControl`.

## Description

`TScaffoldBase` is the base class for all scaffold views (`TScaffoldListView`, `TScaffoldEditView`, `TScaffoldListView`, `TScaffoldView`). It provides common properties and methods for scaffolding Active Record data.

During the `OnPrRender` stage, the default CSS style file (`style.css`) is published and registered. The stylesheet is read from the directory of the control's own class when `DefaultStyle`.css exists there, otherwise from the directory of `TScaffoldBase`, so a subclass in another directory can ship its own `style.css`. To override the default style, provide your own stylesheet file explicitly.

## Key Properties

### `RecordClass`

The name of the Active Record class to be viewed or scaffolded.

### `DefaultStyle`

The default scaffold stylesheet name (default: `'style'`).

### `EnableDefaultStyle`

Enable the default stylesheet (default: `true`).

## Key Methods

### `getTableInfo()`

Returns the [`TDbTableInfo`](../../Common/TDbTableInfo.md) for the current record's table.

### `getRecordObject($pk = null)`

Gets the current Active Record instance. Creates a new instance if the primary key is null, otherwise fetches from the database; a missing record throws `scaffold_invalid_record_pk` (a composite key is listed comma separated in the message).

### `getRecordFinder()`

Returns the Active Record finder instance.

### `getRecordPropertyValues($record)`

Returns an array of record property values.

### `getRecordPkValues($record)`

Returns an array of record primary key values.

### `onPreRender($param)`

Publishes the default stylesheet file if enabled.

## See Also

- [TScaffoldView](./TScaffoldView.md)
- [TScaffoldListView](./TScaffoldListView.md)
- [TScaffoldEditView](./TScaffoldEditView.md)
- [TScaffoldSearch](./TScaffoldSearch.md)

## Category

ActiveRecord Scaffold

## Change Log
- 4.3.3 — A composite primary key no longer breaks the `scaffold_invalid_record_pk` message; the style sheet lookup honors the subclass directory.
