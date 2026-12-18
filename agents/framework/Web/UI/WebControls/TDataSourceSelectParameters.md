# Web/UI/WebControls/TDataSourceSelectParameters

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TDataSourceSelectParameters`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TDataSourceSelectParameters.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview

TDataSourceSelectParameters extends `TComponent` (since 3.0). It encapsulates the paging parameters of a data source select operation; `TDataBoundControl` creates it and passes it to `TDataSourceView`. Integer setters clamp negative values to 0.

## Properties

Plain (non-viewstate) properties:

- `StartRowIndex` (int, default `0`) - Zero-based starting row index.
- `MaximumRows` (int, default `0`) - Maximum rows to return.
- `RetrieveTotalRowCount` (bool, default `false`) - Whether the total row count should be retrieved.
- `TotalRowCount` (int, default `0`) - Total number of rows available.

## See Also

- [TDataSourceView](./TDataSourceView.md)
