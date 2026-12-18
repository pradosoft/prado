# Exceptions/TInvalidDataValueException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TInvalidDataValueException`**

## Class Info
**Location:** `framework/Exceptions/TInvalidDataValueException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Represents an exception caused by an invalid value for a valid data type. Extends [TSystemException](./TSystemException.md). The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception. `TPsrCacheInvalidArgumentException` extends it.

## Hierarchy

```
TInvalidDataValueException
└── [TSystemException](./TSystemException.md)
    └── [TException](./TException.md)
        └── Exception
```

## Usage

```php
throw new TInvalidDataValueException('prado_alias_invalid', $alias, $path);
```

## Typical Causes

- Index out of range
- Negative value when positive expected
- Empty string when non-empty required
- Invalid enum value

## See Also

- `[TInvalidDataTypeException](./TInvalidDataTypeException.md)` - For wrong data types
- `[TInvalidOperationException](./TInvalidOperationException.md)` - For invalid operations
