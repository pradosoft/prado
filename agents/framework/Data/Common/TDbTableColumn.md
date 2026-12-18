# Data/Common/TDbTableColumn

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [Common](./INDEX.md) / **`TDbTableColumn`**

## Class Info
**Location:** `framework/Data/Common/TDbTableColumn.php`
**Namespace:** `Prado\Data\Common`
**Extends:** `TComponent`
**Implements:** [`IDbColumn`](./IDbColumn.md) (and through it [`IDataColumn`](./IDataColumn.md))
**Since:** 3.1

## Overview
`TDbTableColumn` describes the metadata of a single database table column. Each instance wraps a flat associative info array populated by the driver-specific [`TDbMetaData`](./TDbMetaData.md) subclass during schema introspection; driver subclasses (e.g. `TMysqlTableColumn`, `TSqliteTableColumn`) map native database types to PHP primitives and expose engine-specific attributes.

## Constructor

```php
new TDbTableColumn(array $columnInfo)
```

## Constants

- `UNDEFINED_VALUE` (`INF`) — sentinel returned by `getDefaultValue()` when the column has no declared default, so callers can distinguish "default is null" from "no default defined". (@since 4.3.3)

## Info Array Keys / Properties

| Key | Getter | Notes |
|-----|--------|-------|
| `ColumnName` | `getColumnName()` | Identifier-quoted name, e.g. `"id"` or `` `id` `` |
| `ColumnId` | `getColumnId()` | Bare (unquoted) column name used in ORDER BY |
| `ColumnSize` | `getColumnSize()` | Maximum character or byte length, if applicable |
| `ColumnIndex` | `getColumnIndex()` | Zero-based ordinal position in the table |
| `DbType` | `getDbType()` | Native type string, e.g. `'varchar'`, `'integer'` |
| `AllowNull` | `getAllowNull()` | `true` when NULL is a legal value; default `false` |
| `DefaultValue` | `getDefaultValue()` | Column default; `UNDEFINED_VALUE` when absent |
| `NumericPrecision` | `getNumericPrecision()` | Total significant-digit count for numeric types |
| `NumericScale` | `getNumericScale()` | Decimal digits after the point for numeric types |
| `IsPrimaryKey` | `getIsPrimaryKey()` | `true` when part of the primary key |
| `IsForeignKey` | `getIsForeignKey()` | `true` when a foreign key |
| `SequenceName` | `getSequenceName()` | Auto-increment sequence name, or null if none |

## Key Methods

```php
$column->getPHPType(): string        // 'string' (base default), 'integer', or 'boolean'; drivers override
$column->getParamType(): int         // bind token from getPHPType: PARAM_BOOL/INT/STR (@since 4.3.3)
$column->getPdoType(): int           // deprecated 4.3.3 — forwards to getParamType()
$column->hasSequence(): bool         // getSequenceName() !== null
$column->getIsExcluded(): bool       // false in base; drivers override for computed/read-only columns
$column->getMaxiumNumericConstraint(): ?float // 10^(precision - scale) from the numeric info; null without NumericPrecision (sic: method name is misspelled)
```

`getParamType()` resolves to the SQL/PDO `PDO::PARAM_*` integers via `TDbConnection::PARAM_*` and is used by `TDbCommandBuilder::bindColumnValues()` when constructing INSERT and UPDATE commands.

## See Also

- [IDbColumn](./IDbColumn.md) - Discovery marker implemented by this class
- [IDataColumn](./IDataColumn.md) - Driver-agnostic column contract
- [TDbTableInfo](./TDbTableInfo.md) - Table metadata that holds column objects
- [TDbMetaData](./TDbMetaData.md) - Populates column info during introspection
