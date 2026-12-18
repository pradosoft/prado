# Data/ActiveRecord/Exceptions/TActiveRecordConfigurationException

### Directories
[framework](../../../INDEX.md) / [Data](../../INDEX.md) / [ActiveRecord](../INDEX.md) / [Exceptions](./INDEX.md) / **`TActiveRecordConfigurationException`**

## Class Info
**Location:** `framework/Data/ActiveRecord/Exceptions/TActiveRecordConfigurationException.php`
**Namespace:** `Prado\Data\ActiveRecord\Exceptions`

## Overview
`Prado\Data\ActiveRecord\Exceptions\TActiveRecordConfigurationException`

Exception thrown when Active Record is improperly configured.

Inherits from `TActiveRecordException`.

## Description

`TActiveRecordConfigurationException` is an empty subclass of `TActiveRecordException`, intended for Active Record configuration problems. The framework does not currently throw it: a missing or empty table name raises `TActiveRecordException` (`ar_invalid_tablename_property`, `ar_invalid_tablename_method`), and the scaffold input builder raises `TConfigurationException` (with a `@todo v4.4` to switch to this class). Application code may throw or catch it for its own configuration checks.

## See Also

- [TActiveRecordException](./TActiveRecordException.md)
- `TActiveRecordManager`
- `TActiveRecordConfig`

## Category

ActiveRecord Exceptions
