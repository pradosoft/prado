# Web/UI/WebControls/TDataSourceView

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TDataSourceView`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TDataSourceView.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TDataSourceView is an abstract base class for data views. Provides select, insert, update, and delete operations.

## Key Properties/Methods

- `select()` - Abstract method to perform data selection
- `insertAt($values)` / `update($keys, $values)` / `delete($keys)` - Write operations; the base class throws `TNotSupportedException` (`datasourceview_*_unsupported`), so a subclass must override the ones its `getCan*()` flags enable
- `getCanDelete()` / `getCanInsert()` / `getCanPage()` / etc. - Capability flags
- `getName()` - View name
- `getDataSource()` - Owner data source control

## See Also

- [IDataSource](./IDataSource.md)

## Change Log

- 4.3.3 — The unsupported insert, update, and delete exceptions now carry the view class.
