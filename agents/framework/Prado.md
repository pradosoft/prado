# Prado

### Directories
[framework](./INDEX.md) / **`Prado`**

## Class Info
**Location:** `framework/Prado.php`
**Namespace:** `Prado`

## Overview
Static utility class that bootstraps the framework. Entry point for autoloading, error handling, namespace management, application access, and logging. All methods are static; instantiate `TApplication` separately.

## Constants and Globals

```php
PRADO_DIR          // absolute path to framework/
PRADO_VENDORDIR    // absolute path to composer's vendor/
PRADO_DIR_CHMOD    // default directory permission (0755)
PRADO_FILE_CHMOD   // default file permission (0644)
PRADO_CHMOD        // legacy compat alias (0777)
```

At load, `Prado.php` sets the request start when the SAPI has not:

| `$_SERVER` key | Value | Use |
|---|---|---|
| `REQUEST_TIME_FLOAT` | `microtime(true)` | the wall-clock request start (log record totals) |
| `PRADO_REQUEST_HRTIME` (4.4.0) | `hrtime(true)` minus the wall-clock time elapsed since `REQUEST_TIME_FLOAT`, read once | the monotonic request start; durations from it ignore wall-clock changes (`TPageLoadTime`) |

A server that runs several requests in one process sets both keys at the start of each request.

## Core Methods

### Initialization
- `init()` — Calls `initAutoloader()` then `initErrorHandlers()`. Called once at bootstrap.
- `initAutoloader()` — Loads `framework/classes.php` classmap; registers `Prado::autoload` with `spl_autoload_register`.
- `initErrorHandlers()` — Sets `phpErrorHandler`, `phpFatalErrorHandler`, and `exceptionHandler`; disables PHP's built-in `display_errors`.
- `getVersion(): string` — Returns the Prado framework version string.

### Error Handling
- `phpErrorHandler($errno, $errstr, $errfile, $errline): bool` — Throws `TPhpErrorException` for an error that `error_reporting()` reports; returns `true` for a masked error.
- `phpFatalErrorHandler()` — Shutdown function; passes a `TPhpFatalErrorException` to `exceptionHandler()` when `error_get_last()` is fatal by `TPhpErrorException::isFatalError()` (`E_ERROR`, `E_PARSE`, `E_CORE_ERROR`, `E_COMPILE_ERROR`) and `error_reporting()` reports it. `E_CORE_WARNING` and `E_COMPILE_WARNING` bypass `phpErrorHandler` and are not reported at shutdown; PHP logs them by `log_errors`.
- `exceptionHandler(\Throwable $e)` — Fallback exception handler for uncaught exceptions.

### Error Suppression (`@`)
Every unmasked warning and notice throws `TPhpErrorException` at the call site, so the PHP function never returns its failure value.

| Call | Result when the call fails |
|---|---|
| `file_get_contents($file)` | throws `TPhpErrorException` |
| `@file_get_contents($file)` | returns `false` |

- Use `@` on a call whose failure is an expected outcome and whose return value the code checks:
  - reading an optional file: `TApplicationStatePersister::load()`, `TXmlDocument::loadFromFile()`, the source and template reads in `TErrorHandler`.
  - best-effort filesystem cleanup: `unlink`, `rmdir`, `chmod`, and `touch` in `TTarFileExtractor`.
- Removing such an `@` turns the expected failure into an exception and skips the fallback code.
- A prior `is_file()` check does not replace `@`; the file can change between the check and the call.
- Do not use `@` where a failure is a bug; the exception reports it.
- Since PHP 8.0, `@` does not mask `E_ERROR`, `E_CORE_ERROR`, `E_COMPILE_ERROR`, `E_USER_ERROR`, `E_RECOVERABLE_ERROR`, or `E_PARSE`. `phpErrorHandler` throws for `E_USER_ERROR` and `E_RECOVERABLE_ERROR` under `@`, and `phpFatalErrorHandler` reports `E_ERROR`, `E_CORE_ERROR`, `E_COMPILE_ERROR`, and `E_PARSE`.

### Component and Namespace Management
- `createComponent(string $type, mixed ...$args): TComponent` — Instantiates a class by PRADO namespace or PHP class name.
- `usingClass(string $namespace): string|false|null` — Like `using()` but returns the resolved PHP FQN as a string, `false` if the namespace identifies a directory, or `null` if it cannot be resolved. Preferred over `using()` when a class name is needed. @since 4.3.3
- `using(string $namespace): ?string` — Resolves a namespace and loads the file if needed. Returns the PHP FQN (class/interface/trait), a string ending in `\` for directories, or `null` if unresolvable. (Return type changed from `void` in 4.3.3.) A class loaded through a path alias also gets its short name as an alias when that name is free. A short name that is already the alias of a class of another namespace is not reused: the file of the requested class is loaded, so `Admin\PostController` and `PostController` are two classes.
- `autoload(string $className): void` — Called by SPL autoloader; delegates to `using()`.

### Application Management
- `setApplication(TApplication $app): void` — Stores the singleton. Called by `TApplication::__construct`.
- `getApplication(): TApplication` — Returns the application singleton.
- `getRequestStartNanoseconds(): int` — The monotonic request start, `$_SERVER["PRADO_REQUEST_HRTIME"]`, in `hrtime()` nanoseconds; measure from it with `TMonotonicClock::elapsed()` (4.4.0).

### Path and Namespace Management
- `getPathOfNamespace(string $namespace, string $ext = ''): ?string` — Converts a dotted namespace to a filesystem path. Only the root segment `System` converts to `Prado`; a name that starts with "System", such as `SystemTools`, keeps its root.
- `getPathOfAlias(string $alias): ?string` — Returns the path registered for an alias.
- `getPathAliases(): array` — Returns all registered path aliases.
- `setPathOfAlias(string $alias, string $path): void` — Registers or overrides an alias.

### Object Visibility Helpers (@since 4.3.0)
- `method_visible(object|string $objectOrClass, string $method): bool` — Returns `true` if `$method` is publicly callable from the calling context (respects public/protected/private visibility).
- `isCallingSelf(): bool` — Returns `true` if the object calling your method is the same object instance (protected-level check).
- `isCallingSelfClass(): bool` — Returns `true` if the calling object is the same instance **and** same class (private-level check).

Used internally (e.g., `TEventParameter::setReadOnly` uses `isCallingSelf()` to prevent external mutation).

### Logging and Debugging
- `getLogger(): TLogger` — Returns (or lazily creates) the message logger.
- `log(string $msg, int $level = TLogger::INFO, ?string $category = 'Uncategorized', $ctl = null): ?float` — Writes a log entry; returns the profiled seconds for `PROFILE_END`.
- `trace(string $msg, ?string $category = null, $ctl = null)` / `debug` / `info` / `notice` / `warning` / `error` / `alert` / `fatal` — Severity shortcuts.
- `profileBegin(string $token, ?string $category = null, $ctl = null)` / `profileEnd` — Profile a token; `profileEnd` returns the seconds since its `profileBegin`.
- `callingCategory(): string` (protected, 4.4.0) — The default category for a `null` `$category` in the log and profile methods, taken from their caller.
- `varDump(mixed $var): string` — Pretty-prints a variable via `TVarDumper`.

Default category by caller of the log method:

| Caller | Category |
|---|---|
| Object method, or closure bound to an object | The class of the object |
| Static method, or static closure of a class | The class declaring it |
| Function, closure outside a class, or script | `Prado::class` |

`TLogger::log()` resolves a `null` category the same way for its own caller, with the logger's class as the last case.

### Localization
- `getUserLanguages(): array` — Parses `Accept-Language` header into a priority-ordered list.
- `getPreferredLanguage(): string` — Returns the highest-priority language code.
- `getApplicationLanguage(): string` — Returns the language of the globalization module's culture, or `getPreferredLanguage()` when there is no module or its culture is null or not alphabetic.
- `localize(string $text, array $params, string $catalog, string $charset): string` — Translates text via `Translation`.

## Static Properties

| Property | Description |
|----------|-------------|
| `$classMap` | Class-name → file-path map loaded from `classes.php` |
| `$_aliases` | Path alias registry (`['Prado' => PRADO_DIR, 'Vendor' => PRADO_VENDORDIR, ...]`) |
| `$_usings` | Namespaces already imported |
| `$_logger` | Lazy `TLogger` instance |
| `$_application` | Singleton `TApplication` |