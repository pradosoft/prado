# Exceptions/TPhpFatalErrorException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TPhpFatalErrorException`**

## Class Info
**Location:** `framework/Exceptions/TPhpFatalErrorException.php`
**Namespace:** `Prado\Exceptions`
**Extends:** [`TPhpErrorException`](./TPhpErrorException.md)
**Since:** 4.0

## Overview
Marker subclass of `TPhpErrorException` for a PHP fatal error (`E_ERROR`, `E_PARSE`, `E_CORE_ERROR`, `E_COMPILE_ERROR`). It adds no members and uses the same constructor `($errno, $errstr, $errfile, $errline)`.

## Where It Is Created

`Prado::phpFatalErrorHandler()` is registered as a PHP shutdown function. When `error_get_last()` is a fatal error by `TPhpErrorException::isFatalError()` and `error_reporting()` reports it, the handler builds a `TPhpFatalErrorException` and passes it to `Prado::exceptionHandler()`. It is never thrown, because PHP has already stopped the script, so it has no usable stack trace of its own.

## Handling

[`TErrorHandler`](./TErrorHandler.md) tests `instanceof TPhpFatalErrorException` to replace the empty trace with the Xdebug function stack (`getFatalErrorTrace()`), available only in Xdebug develop mode.

Catching `TPhpErrorException` also catches this class, but only the shutdown path creates it, so application code does not normally see it.
