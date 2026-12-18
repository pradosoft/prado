# Exceptions/TInvalidOperationException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TInvalidOperationException`**

## Class Info
**Location:** `framework/Exceptions/TInvalidOperationException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Represents an exception caused by an invalid operation, such as calling a method in an invalid state. Extends [TSystemException](./TSystemException.md). The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TInvalidOperationException
└── [TSystemException](./TSystemException.md)
    └── [TException](./TException.md)
        └── Exception
```

## Usage

```php
throw new TInvalidOperationException('component_property_readonly', $this::class, $name);
```

## Typical Causes

- Modifying read-only property
- Operation after object disposal
- Accessing uninitialized state

## See Also

- `[TInvalidDataTypeException](./TInvalidDataTypeException.md)` - For type errors
- `[TInvalidDataValueException](./TInvalidDataValueException.md)` - For value errors
