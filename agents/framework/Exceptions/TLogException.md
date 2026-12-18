# Exceptions/TLogException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TLogException`**

## Class Info
**Location:** `framework/Exceptions/TLogException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Thrown when there is an exception related to logging operations, such as a log route that fails to deliver. Extends [TApplicationException](./TApplicationException.md). The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TLogException
└── [TApplicationException](./TApplicationException.md)
    └── [TException](./TException.md)
        └── Exception
```

## Usage

```php
throw new TLogException('dblogroute_insert_failed', $logTable);
```

## See Also

- [TApplicationException](./TApplicationException.md) - Parent class
- `TLogger` and `TLogRouter` (`Prado\Util`) - Logging components
