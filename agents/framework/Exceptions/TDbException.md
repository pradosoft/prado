# Exceptions/TDbException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TDbException`**

## Class Info
**Location:** `framework/Exceptions/TDbException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Represents an exception related to database operations. Extends [TSystemException](./TSystemException.md). The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TDbException
└── [TSystemException](./TSystemException.md)
    └── [TException](./TException.md)
        └── Exception
```

## Subclasses

- [TDbConnectionException](./TDbConnectionException.md) - Connection failures
- `TActiveRecordException` (`Prado\Data\ActiveRecord\Exceptions`) - ActiveRecord errors

## Usage

```php
throw new TDbException('dbdatareader_rewind_invalid');
```

## See Also

- `[TDbConnectionException](./TDbConnectionException.md)` - For connection issues
- `TDbCommand` - Database command class
