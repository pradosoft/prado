# Exceptions/TErrorHandler

### Directories
[framework](../INDEX.md) / [Exceptions](./INDEX.md) / **`TErrorHandler`**

## Class Info
**Location:** `framework/Exceptions/TErrorHandler.php`
**Namespace:** `Prado\Exceptions`
**Extends:** [`TModule`](../TModule.md)

## Overview
TErrorHandler is a module that handles all PHP errors and exceptions during request processing. It displays errors using configurable templates and supports multilingual error messages. It registers itself with `TApplication` via `setAppErrorHandler()` during `init()`.

## Key Features

- Displays errors using HTML templates
- Multilingual support (uses user's preferred language)
- Two error types: external (user errors, via `THttpException`) and internal (developer errors, debug mode)
- Source code context around exceptions (12 lines)
- Re-entrance guard prevents infinite error-handling loops
- Strips private filesystem paths from output in non-Debug mode
- CLI mode outputs plain text stack traces
- Locates the most relevant source frame: `getExactTrace()` returns, for a `TPhpErrorException`, the first trace frame with a file (the code that raised the error, skipping the error handler frame); for a `TInvalidOperationException`, the frame that called the property `__get`/`__set`
- A `TTemplateException` shows the template file (or `---embedded template---` for template source without a file) with context lines around the template line
- A `TPhpFatalErrorException` has no exception trace; `getFatalErrorTrace()` supplies the Xdebug function stack (minus `FATAL_ERROR_TRACE_DROP_LINES` frames) when Xdebug is loaded in `develop` mode, else the ordinary trace is used (`getErrorTrace()`). Both are used for the path-hiding list, the source frame, and the trace string

## Configuration

```xml
<modules>
    <module id="error" class="Prado\Exceptions\TErrorHandler" ErrorTemplatePath="Prado\Exceptions" />
</modules>
```

**PHP equivalent:**
```php
return [
    'modules' => [
        'error' => [
            'class' => 'Prado\Exceptions\TErrorHandler',
            'properties' => ['ErrorTemplatePath' => 'Prado\\Exceptions'],
        ],
    ],
];
```

## Template System

Templates use keyword replacement with `%%Keyword%%` syntax.

**Error templates** (`handleExternalError`):
- `%%StatusCode%%` - HTTP status code
- `%%ErrorMessage%%` - HTML-encoded error message
- `%%ErrorCode%%` - Exception error code
- `%%ServerAdmin%%` - Server admin from `$_SERVER['SERVER_ADMIN']`
- `%%Version%%` - Server + PRADO version (Debug mode only; empty otherwise)
- `%%Time%%` - Error timestamp (`Y-m-d H:i`)

**Exception templates** (`displayException`, Debug mode only):
- `%%ErrorType%%` - Exception class name
- `%%ErrorMessage%%` - HTML-encoded error message (with doc link for known Prado classes)
- `%%ErrorCode%%` - Exception error code
- `%%SourceFile%%` - File path + line number (private paths sanitized)
- `%%SourceCode%%` - HTML source context (12 lines around error)
- `%%StackTrace%%` - Stack trace string (private paths sanitized)
- `%%Version%%` - Server + PRADO version
- `%%Time%%` - Error timestamp

## Template Files

Selection priority (most specific to least):
- Error: `error{StatusCode}-{lang}.html` → `error{StatusCode}.html` → `error-{lang}.html` → `error.html`
- Exception: `exception-{lang}.html` → `exception.html`

Default templates live under `framework/Exceptions/templates/`.

## Constants

| Constant | Value | Description |
|----------|-------|-------------|
| `ERROR_FILE_NAME` | `'error'` | Basename for error templates |
| `EXCEPTION_FILE_NAME` | `'exception'` | Basename for exception template |
| `SOURCE_LINES` | `12` | Lines of source context before/after error line |
| `FATAL_ERROR_TRACE_DROP_LINES` | `5` | Frames dropped from xdebug fatal error traces |

## Key Methods (@since 4.3.3)

| Method | Description |
|--------|-------------|
| `setAppErrorHandler()` | Registers `$this` with the application as error handler; called from `init()`; overridable by subclasses |
| `getDefaultErrorTemplatePath(): string` | Returns framework's built-in template directory |
| `getIsHandled(): bool` | Returns re-entrance flag (true if already handling an error) |
| `setIsHandled(bool $value): void` | Sets re-entrance flag |
| `getErrorTrace(\Throwable $exception): array` | Stack frames of the exception: the fatal-error stack for a `TPhpFatalErrorException` when available, else `getTrace()` |
| `getFatalErrorTrace(): ?array` | Xdebug stack of a PHP fatal error, or null when Xdebug develop mode is not loaded |
| `getPrivatePathReplacements(): array` | Builds/caches the path→placeholder map used by `hidePrivatePathParts()` |
| `hidePrivatePathParts($value)` | Sanitizes private paths using the cached replacement map |
| `errorLog(string $message): void` | Wraps `error_log()` — overridable in tests |
| `headersSent(): bool` | Wraps `headers_sent()` — overridable in tests |
| `header(string $header, ...): void` | Wraps `header()` — overridable in tests |
| `restoreErrorHandler(): void` | Wraps `restore_error_handler()` — overridable in tests |
| `restoreExceptionHandler(): void` | Wraps `restore_exception_handler()` — overridable in tests |
| `phpSapiName(): string` | Wraps `php_sapi_name()` — overridable in tests |
| `serverGlobal(string $key): mixed` | Wraps `$_SERVER[$key]` access — overridable in tests |

## Error Handling Flow

```
handleError($sender, $param)
  ├── restoreErrorHandler() + restoreExceptionHandler()  // prevent PHP loops
  ├── if already handling → handleRecursiveError()       // minimal fallback
  └── else
        ├── clear response, set Content-Type: text/html
        ├── THttpException → handleExternalError($statusCode, $exception)
        ├── Debug mode     → displayException($exception)
        └── else           → handleExternalError(500, $exception)
```

`handleRecursiveError()` in Debug mode renders the exception HTML-encoded; otherwise it logs through `errorLog()` and sends `HTTP/1.0 500 Internal Error` when headers have not been sent.

## Subclassing

Override the PHP-wrapper methods (`errorLog`, `headersSent`, `header`, `restoreErrorHandler`, `restoreExceptionHandler`, `phpSapiName`, `serverGlobal`) to inject test doubles without modifying PHP global state.

## See Also

- [TException](./TException.md) - Base exception class
- [THttpException](./THttpException.md) - HTTP status code exceptions
- [TExitException](./TExitException.md) - Graceful exit (handled by TApplication, not TErrorHandler)

## Change Log

- 4.3.3 — Fatal-error traces read the Xdebug stack only in Xdebug develop mode (elsewhere its warning replaced the rendered error).
- 4.3.3 — The recursive-error page HTML-encodes the exception text.
- 4.3.3 — A PHP error shows the first frame with a file, not the first or second frame (a warning in an internal callback had no file there).
- 4.3.3 — A `TTemplateException` with a null template file is shown as an embedded template.
