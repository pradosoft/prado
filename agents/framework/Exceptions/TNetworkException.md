# Exceptions/TNetworkException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TNetworkException`**

## Class Info
**Location:** `framework/Exceptions/TNetworkException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Base class for all streaming, socket, and network-level exceptions. Extends [TException](./TException.md) directly (not `TSystemException`). `@since 4.3.0`. The PSR-18 `THttpClientException` (`Prado\IO\HttpClient`) is also a subclass. The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TNetworkException
└── [TException](./TException.md)
    └── Exception
```

## Subclasses

- [TSocketException](./TSocketException.md) - Socket-specific exceptions
- `THttpClientException` - HTTP client failures

## See Also

- `[TSocketException](./TSocketException.md)` - Socket exceptions
- `[TIOException](./TIOException.md)` - General I/O exceptions
