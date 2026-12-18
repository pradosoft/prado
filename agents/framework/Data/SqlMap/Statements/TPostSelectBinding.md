# Data/SqlMap/Statements/TPostSelectBinding

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [SqlMap](../INDEX.md) / [Statements](./INDEX.md) / **`TPostSelectBinding`**

## Class Info
**Location:** `framework/Data/SqlMap/Statements/TPostSelectBinding.php`
**Namespace:** `Prado\Data\SqlMap\Statements`

## Overview
`Prado\Data\SqlMap\Statements\TPostSelectBinding`

Post-select statement binding.

## Description

`TPostSelectBinding` is a plain data holder (not a `TComponent`) that `TMappedStatement::enquequePostSelect()` creates for each non-lazy nested `select` of a result property. After the main query, `TMappedStatement` runs the binding's statement with its keys and assigns the result to the result object's property.

| Property | Description |
|---|---|
| `Statement` | The mapped statement to run (the property's `select`) |
| `ResultProperty` | The `TResultProperty` being populated |
| `ResultObject` | The result object that receives the value |
| `Keys` | Parameter (key) values for the post select |
| `Method` | `TMappedStatement::QUERY_FOR_LIST` (default, `0`), `QUERY_FOR_ARRAY` (`1`) or `QUERY_FOR_OBJECT` (`2`) |

## See Also

- [TMappedStatement](./TMappedStatement.md)

## Category

SqlMap Statements
