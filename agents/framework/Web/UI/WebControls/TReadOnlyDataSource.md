# Web/UI/WebControls/TReadOnlyDataSource

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TReadOnlyDataSource`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TReadOnlyDataSource.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TReadOnlyDataSource is a data source control that provides read-only access to data. It extends `TDataSourceControl` and can wrap arrays, Traversable objects, or other IDataSource instances.

## Key Properties/Methods

- `__construct($dataSource, $dataMember)` - Accepts an array, an `IDataSource`, or a `Traversable`; anything else throws `TInvalidDataTypeException` (`readonlydatasource_datasource_invalid`)
- `getView($viewName)` - When the wrapped source is an `IDataSource`, delegates to its `getView($viewName)`; otherwise returns a new `TReadOnlyDataSourceView` built with `$dataMember` as the view name (the `$viewName` argument is ignored)

## See Also

- [IDataSource](./IDataSource.md)
- [TReadOnlyDataSourceView](./TReadOnlyDataSourceView.md)
- [TDataSourceControl](./TDataSourceControl.md)
