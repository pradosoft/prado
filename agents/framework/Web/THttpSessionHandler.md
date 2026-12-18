# Web/THttpSessionHandler

### Directories
[framework](../INDEX.md) / [Web](./INDEX.md) / **`THttpSessionHandler`**

## Class Info
**Location:** `framework/Web/THttpSessionHandler.php`
**Namespace:** `Prado\Web`

## Overview
THttpSessionHandler implements PHP's `SessionHandlerInterface` and is used internally when `THttpSession::UseCustomStorage` is enabled. It implements `\SessionHandlerInterface` and delegates each operation to the matching underscore-prefixed method of [THttpSession](./THttpSession.md) (`_open`, `_close`, `_read`, `_write`, `_destroy`, `_gc`). Since 4.3.1.

## Key Properties/Methods

- `__construct($session)` - Throws `TInvalidDataTypeException` (code `httpsession_handler_invalid`) if `$session` is not a `THttpSession`
- `close(): bool` - Session close handler
- `destroy(string $id): bool` - Session destroy handler
- `gc(int $max_lifetime): int|false` - Garbage collection handler
- `open(string $path, string $name): bool` - Session open handler
- `read(string $id): string|false` - Session read handler
- `write(string $id, string $data): bool` - Session write handler

## See Also

- [THttpSession](./THttpSession.md)
- [TCacheHttpSession](./TCacheHttpSession.md)
