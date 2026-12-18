# Exceptions/TPhpErrorException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TPhpErrorException`**

## Class Info
**Location:** `framework/Exceptions/TPhpErrorException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Represents an exception caused by a PHP error. This is typically thrown within a PHP error handler. Extends `TSystemException`.

**Extends:** [`TSystemException`](./TSystemException.md) → [`TException`](./TException.md) → `Exception`. Subclass: [`TPhpFatalErrorException`](./TPhpFatalErrorException.md).

## Key Features

- Wraps PHP errors as exceptions; the message is `[<Error Type>] <message> (@line N in file F).`, with the type name from the error number (`Unknown Error` for others)
- Includes error type, message, file, and line
- Static helper to detect fatal errors

## Constructor

```php
public function __construct(int $errno, string $errstr, string $errfile, int $errline)
```

- `$errno` - PHP error constant (E_ERROR, E_WARNING, etc.)
- `$errstr` - Error message
- `$errfile` - File where error occurred
- `$errline` - Line number

## Static Methods

### isFatalError

```php
public static function isFatalError(array $error): bool
```

Whether `$error['type']` (from `error_get_last()`; a null or typeless array is false) is a type that stops PHP: `E_ERROR`, `E_PARSE`, `E_CORE_ERROR`, `E_COMPILE_ERROR`. `E_CORE_WARNING` and `E_COMPILE_WARNING` are not fatal because PHP continues after them, and `E_USER_ERROR` and `E_RECOVERABLE_ERROR` are not fatal here because `Prado::phpErrorHandler()` throws for them before PHP stops. `Prado::phpFatalErrorHandler()` uses it at shutdown.

## Usage

```php
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    throw new TPhpErrorException($errno, $errstr, $errfile, $errline);
});
```

## See Also

- [`TErrorHandler`](./TErrorHandler.md) - Error handling module

## Change Log

- 4.3.3 — `isFatalError()` no longer treats `E_CORE_WARNING` and `E_COMPILE_WARNING` as fatal (#1506); a finished request with such a warning was reported as a fatal error at shutdown.
