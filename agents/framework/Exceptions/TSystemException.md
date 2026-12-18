# Exceptions/TSystemException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TSystemException`**

## Class Info
**Location:** `framework/Exceptions/TSystemException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Base class for all framework-level exceptions. Extends [TException](./TException.md); it adds no members. The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TSystemException
└── [TException](./TException.md)
    └── Exception
```

## Subclasses

- `[TConfigurationException](./TConfigurationException.md)`
- `[TDbException](./TDbException.md)`
- `[TIOException](./TIOException.md)`
- `[TInvalidDataTypeException](./TInvalidDataTypeException.md)`
- `[TInvalidDataValueException](./TInvalidDataValueException.md)`
- `[TInvalidOperationException](./TInvalidOperationException.md)`
- `[TNotSupportedException](./TNotSupportedException.md)`
- `[TPhpErrorException](./TPhpErrorException.md)`
- `[TTemplateException](./TTemplateException.md)`
- `[TUnknownMethodException](./TUnknownMethodException.md)`

## See Also

- `[TException](./TException.md)` - Base exception class
- `[TApplicationException](./TApplicationException.md)` - Application-level exceptions
