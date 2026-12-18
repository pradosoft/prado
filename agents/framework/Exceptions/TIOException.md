# Exceptions/TIOException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TIOException`**

## Class Info
**Location:** `framework/Exceptions/TIOException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Represents an exception related to improper I/O operations. Extends [TSystemException](./TSystemException.md). The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

```php
throw new TIOException('theme_path_inexistent', $themePath);
```

## Hierarchy

```
TIOException
└── [TSystemException](./TSystemException.md)
    └── [TException](./TException.md)
        └── Exception
```

## Common Uses

- File read/write errors
- Stream operations failures
- Directory access issues

## See Also

- [TNetworkException](./TNetworkException.md) - Streaming, socket, and network errors; it extends `TException`, not `TIOException`
- [TSocketException](./TSocketException.md) - Socket errors (a `TNetworkException`)
