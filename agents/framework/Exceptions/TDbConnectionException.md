# Exceptions/TDbConnectionException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TDbConnectionException`**

## Class Info
**Location:** `framework/Exceptions/TDbConnectionException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Represents an exception caused by database connection failure. Extends [TDbException](./TDbException.md); it adds no members. The framework itself does not throw it (`TDbConnection` reports a failed open with another exception type), so it is available to applications and extensions for connection failures. The constructor is inherited from [TException](./TException.md): `new X($messageCode, ...$args)` (or `new X($intCode, $messageCode, ...$args)`), where `$messageCode` is a key of `framework/Exceptions/messages/messages.txt`; a trailing `Throwable` argument becomes the previous exception.

## Hierarchy

```
TDbConnectionException
└── TDbException
    └── TSystemException
        └── TException
            └── Exception
```

## Usage

```php
throw new TDbConnectionException('dbconnection_open_failed', $message);  // key exists in messages.txt
```

## Typical Causes

- Invalid connection string
- Database server not running
- Wrong credentials
- Network connectivity issues

## See Also

- `[TDbException](./TDbException.md)` - General database exceptions
- `TDbConnection` - Database connection class
