# Exceptions/TInvalidDataTypeException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TInvalidDataTypeException`**

## Class Info
**Location:** `framework/Exceptions/TInvalidDataTypeException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Represents an exception caused by passing data of an invalid type. Extends [TSystemException](./TSystemException.md). The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TInvalidDataTypeException
└── [TSystemException](./TSystemException.md)
    └── [TException](./TException.md)
        └── Exception
```

## Usage

```php
throw new TInvalidDataTypeException('component_not_a_behavior', $behavior::class);
```

## Typical Causes

- Passing array when object expected
- Passing string when integer expected
- Passing null to non-nullable parameter

## See Also

- `[TInvalidDataValueException](./TInvalidDataValueException.md)` - For valid type but invalid value
- `[TInvalidOperationException](./TInvalidOperationException.md)` - For invalid operations
