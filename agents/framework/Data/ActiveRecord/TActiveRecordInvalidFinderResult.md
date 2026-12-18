# Data/ActiveRecord/TActiveRecordInvalidFinderResult

### Directories
[framework](../../INDEX.md) / [Data](../INDEX.md) / [ActiveRecord](./INDEX.md) / **`TActiveRecordInvalidFinderResult`**

## Class Info
**Location:** `framework/Data/ActiveRecord/TActiveRecordInvalidFinderResult.php`
**Namespace:** `Prado\Data\ActiveRecord`

## Overview
`TActiveRecordInvalidFinderResult` defines what an invalid dynamic (magic) finder call, such as an unknown method name on a record, does. It is not about empty results.

## Constants

- `Null` - Return null (default)
- `Exception` - Throw a [`TActiveRecordException`](Exceptions/TActiveRecordException.md)

## Usage

```php
TActiveRecordManager::getInstance()->setInvalidFinderResult(TActiveRecordInvalidFinderResult::Exception);
```

## See Also

- [TActiveRecordManager](./TActiveRecordManager.md) - Manager class