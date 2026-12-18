# Exceptions/TUnknownMethodException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TUnknownMethodException`**

## Class Info
**Location:** `framework/Exceptions/TUnknownMethodException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Raised when calling an undefined method on a component via `TComponent::__call()` or `TComponent::__callStatic()`. Extends [TSystemException](./TSystemException.md). The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TUnknownMethodException
└── [TSystemException](./TSystemException.md)
    └── [TException](./TException.md)
        └── Exception
```

## Usage

`TComponent::__call()` and `TComponent::__callStatic()` throw it when no behavior handles the method and the method does not exist natively (undefined `dy` and `fx` events do not throw):

```php
// In TComponent::__call()
throw new TUnknownMethodException('component_method_undefined', $this::class, $method);
```

## See Also

- `TComponent` - Base component class
- `[TSystemException](./TSystemException.md)` - System-level exceptions
