# Exceptions/TApplicationException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TApplicationException`**

## Class Info
**Location:** `framework/Exceptions/TApplicationException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Base class for all user application-level exceptions. Extends [TException](./TException.md) (not [TSystemException](./TSystemException.md)). Direct subclasses are [TUserException](./TUserException.md) and [TLogException](./TLogException.md). The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TApplicationException
└── TException
    └── Exception
```

## Usage

```php
throw new TApplicationException('callchain_bad_dynamic_event', $method, $expectedMethod);
```

## Related Exceptions

- `[TUserException](./TUserException.md)` - For end-user displayable errors
- `[TLogException](./TLogException.md)` - For logging-related errors

## See Also

- `[TException](./TException.md)` - Base exception class
