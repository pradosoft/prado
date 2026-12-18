# Web/UI/WebControls/TDataSourceControl

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TDataSourceControl`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TDataSourceControl.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TDataSourceControl is an abstract base class for data source controls. Implements IDataSource interface.

## Key Properties/Methods

- `getView()` - Returns a data view by name
- `getViewNames()` - Returns available view names
- `onDataSourceChanged()` - Raises OnDataSourceChanged event
- `getVisible()` - Always returns false (not rendered); `focus()`, `EnableTheming`, `SkinID`, and setting `Visible` throw `TNotSupportedException`

## See Also

- [IDataSource](./IDataSource.md)

## Change Log

- 4.3.3 — The unsupported-property exceptions (`focus`, `EnableTheming`, `SkinID`, `Visible`) now carry the control class.
