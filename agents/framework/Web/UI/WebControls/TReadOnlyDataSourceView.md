# Web/UI/WebControls/TReadOnlyDataSourceView

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TReadOnlyDataSourceView`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TReadOnlyDataSourceView.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TReadOnlyDataSourceView represents a read-only view of data from a TReadOnlyDataSource. It extends TDataSourceView and implements the select method to return data.

## Key Properties/Methods

- `__construct(IDataSource $owner, $viewName, $dataSource)` - Accepts `null`, an array, or a `Traversable`. `null` and arrays are wrapped in a `TMap`; any other value throws `TInvalidDataTypeException` (`readonlydatasourceview_datasource_invalid`)
- `select($parameters)` - Returns the (wrapped) data source; `$parameters` is ignored

## See Also

- [TDataSourceView](./TDataSourceView.md)
- [TReadOnlyDataSource](./TReadOnlyDataSource.md)
- [IDataSource](./IDataSource.md)
