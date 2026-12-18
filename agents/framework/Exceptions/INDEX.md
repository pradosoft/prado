# Exceptions/INDEX.md

This file provides guidance to Agents when working with code in this repository.

### Directories
[framework](../INDEX.md) / **`Exceptions`**

## Purpose

Exception hierarchy and error display for the Prado framework. Provides multilingual error messages, a structured exception base class, and a module-based error handler.

## Classes

### Base & Handler

- **[`TException`](TException.md)** — Base exception class. Supports two usage styles:
  - *Old style:* `throw new TException('error_code', $param1, $param2)`
  - *New style:* `throw new TException($intCode, 'error_code', $param1, $param2)`
  - Message parameters are the `{0}`, `{1}`, … arguments of an ICU MessageFormat pattern.
  - Loads messages from `messages/messages.txt` (English master) or `messages/messages-<lang>.txt`.
  - Static cache `TException::$_messageCache` — loaded once per language per request.
  - Last constructor argument may be a `Throwable` for exception chaining. Arguments are converted to valid UTF-8 strings (array/object arguments render as their type name).

- **[`TErrorHandler`](TErrorHandler.md)** — Application module for rendering errors/exceptions. Configured in `application.xml` as a module, or created by [`TApplication`](../TApplication.md) if not configured. Uses templates in `Exceptions/templates/` (`error.html`, `exception.html`; language-suffixed variants supported). Reads the Xdebug stack of a PHP fatal error only in Xdebug develop mode. Replaces `%%ErrorMessage%%`, `%%Version%%`, etc. in templates. `SOURCE_LINES = 12` lines of context shown around the error location.

### Specific Exception Classes

| Class | Use |
|---|---|
| [`TApplicationException`](TApplicationException.md) | General application-level errors |
| [`TCancelledException`](TCancelledException.md) | A wait cancelled by a `TCancellationToken` |
| [`TConfigurationException`](TConfigurationException.md) | Bad configuration values |
| [`TDbException`](TDbException.md) / [`TDbConnectionException`](TDbConnectionException.md) | Database errors |
| [`THttpException`](THttpException.md) | HTTP status code errors (404, 500, …) |
| [`TIOException`](TIOException.md) / [`TSocketException`](TSocketException.md) / [`TNetworkException`](TNetworkException.md) | I/O and network errors |
| [`TInvalidDataTypeException`](TInvalidDataTypeException.md) | Wrong data type passed |
| [`TInvalidDataValueException`](TInvalidDataValueException.md) | Bad value for valid type |
| [`TInvalidOperationException`](TInvalidOperationException.md) | Operation not allowed in current state |
| [`TNotSupportedException`](TNotSupportedException.md) | Feature not implemented/supported |
| [`TUnknownMethodException`](TUnknownMethodException.md) | Call to undefined method |
| [`TUserException`](TUserException.md) | User-facing errors |
| [`TPhpErrorException`](TPhpErrorException.md) / [`TPhpFatalErrorException`](TPhpFatalErrorException.md) | Wrapped PHP errors; the fatal variant is created by the shutdown handler (`Prado::phpFatalErrorHandler()`) |
| [`TSystemException`](TSystemException.md) | Base of system-level exceptions (`THttpException`, `TExitException`, `TPhpErrorException`, `TCancelledException`, ...) |
| [`TTemplateException`](TTemplateException.md) | Template parsing/rendering errors |
| [`TLogException`](TLogException.md) | Logging subsystem errors |
| [`TExitException`](TExitException.md) | Controlled application exit |

## Error Message Files

- **Location:** `framework/Exceptions/messages/`
- **Master (English):** `messages.txt`
- **Language variants:** `messages-<lang>.txt` (e.g., `messages-de.txt`, `messages-zh.txt`)
- **Format:** `error_code=ICU MessageFormat pattern`, such as `module_not_found=Module ''{0}'' has {1, plural, one{# error} other{# errors}}.` `TException::formatErrorMessage()` formats a file message with `\MessageFormatter` in the language of the file (`getMessageFileLanguage()`: `-xx` suffix, else `en`). An apostrophe before or after a brace is doubled (`''{0}''`), and `'{}'` is a literal brace pair. A code defined in no file is the message itself, with `{0}`, `{1}`, ... replaced; so is a pattern written before 4.3.3 that quotes a placeholder as `'{0}'`. `TExceptionMessageFilesTest` checks that every framework entry parses and renders each argument.
- **Extra message files:** `TException::addMessageFile()` registers more files (later files override earlier definitions). `TApplication` registers those of `<errorMessage file="..."/>` configuration tags and of Composer packages declaring `extra.prado.error-messages` (@since 4.3.3). `TActiveRecordException` and `TSqlMapException` read their own `messages.txt`.
- **Adding new error codes:** Add to `messages.txt` first, then add translations as needed.
- **Display only:** The messages file content is for user display. The error code string is the canonical identifier in code.

## Gotchas

- [`TException`](TException.md) extends PHP's `Exception` — catch `TException` before generic `Exception` when mixing both.
- Static message cache never expires during a request; dynamic messages are not cached differently.
- [`TErrorHandler`](TErrorHandler.md) templates use keyword replacement (`%%Keyword%%`), not PHP template syntax.
