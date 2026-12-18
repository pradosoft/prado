# Exceptions/TSocketException

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TSocketException`**

## Class Info
**Location:** `framework/Exceptions/TSocketException.php`
**Namespace:** `Prado\Exceptions`

## Overview
Handles all socket-related exceptions. Extends `TNetworkException`.

**Extends:** [`TNetworkException`](./TNetworkException.md) → [`TException`](./TException.md) → `Exception`

## Key Features

- Manages socket error codes
- Auto-translates error codes to messages with `socket_strerror()`; without the sockets extension (`getSocketsLoaded()`, protected, @since 4.3.3) the message is the `socketexception_error_code` message naming the code

## Constructor

```php
public function __construct($errorCode, $errorMessage = null)
```

If `$errorMessage` is null, it uses PHP's `socket_strerror($errorCode)`, or `socketexception_error_code` ("Socket error {0}.") when the sockets extension is not loaded.

## Usage

```php
throw new TSocketException(socket_last_error(), 'Connection refused');
```

## See Also

- [`TNetworkException`](./TNetworkException.md) - Base network exception

## Change Log

- 4.3.3 — Without the sockets extension the message names the error code instead of calling the undefined `socket_strerror()` (#1562).
