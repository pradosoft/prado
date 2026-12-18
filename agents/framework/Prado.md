# Prado

### Directories
[framework](./INDEX.md) / **`Prado`**

## Class Info
**Location:** `framework/Prado.php`
**Namespace:** `Prado`

## Overview
Static utility class that bootstraps the framework. Entry point for autoloading, error handling, namespace management, application access, and logging. All methods are static; instantiate [`TApplication`](TApplication.md) separately. `Prado.php` also defines the constants below when they are not already defined.

## Constants and Globals

```php
PRADO_DIR          // absolute path to framework/
PRADO_VENDORDIR    // absolute path to composer's vendor/
PRADO_DIR_CHMOD    // default directory permission (0755, or legacy PRADO_CHMOD when defined)
PRADO_FILE_CHMOD   // default file permission (0644, or legacy PRADO_CHMOD when defined)
PRADO_CHMOD        // legacy compat alias (0777)
Prado::CLASS_FILE_EXT   // '.php'
```

## Core Methods

### Initialization
- `init()` — Calls `initAutoloader()` then `initErrorHandlers()`. Called once at bootstrap.
- `initAutoloader()` — Loads `framework/classes.php` into `Prado::$classMap`; registers `Prado::autoload` with `spl_autoload_register`.
- `registerClassMap(array $map): void` — Merges Prado3 class-name => PHP FQN entries into `$classMap` with `+=`, so existing entries (framework classes, earlier declarations) win. Used by `TApplication::applyConfiguration()` for Composer extension class maps. @since 4.3.3
- `initErrorHandlers()` — Sets `phpErrorHandler`, `phpFatalErrorHandler` (shutdown), and `exceptionHandler`; disables PHP's built-in `display_errors`.
- `getVersion(): string` — Returns the Prado framework version string (`4.3.3`).
- `getFrameworkPath()`, `getDefaultPermissions()`, `getDefaultDirPermissions()`, `getDefaultFilePermissions()`; `poweredByPrado($logoType = 0)`.

### Error Handling
- `phpErrorHandler($errno, $errstr, $errfile, $errline): bool` — Throws `TPhpErrorException` for an error that `error_reporting()` includes; otherwise returns true (handled).
- `phpFatalErrorHandler()` — Shutdown function. When `error_get_last()` is a fatal error by `TPhpErrorException::isFatalError()` and is reported, passes a [`TPhpFatalErrorException`](Exceptions/TPhpFatalErrorException.md) to `exceptionHandler()`. `E_CORE_WARNING`/`E_COMPILE_WARNING` are not reported (PHP never passes them to the error handler and the script continues).
- `exceptionHandler(\Throwable $e)` — Uses the application's error handler (`TErrorHandler::handleError(null, $e)`), else echoes the exception, then `exit(1)`.
- `fatalError($msg)` — Prints an HTML message with a backtrace and exits.

### Component and Namespace Management
- `createComponent(string $type, mixed ...$args)` — Instantiates a class given a PHP FQN, a short class name, or a Prado3 dotted namespace; extra arguments go to the constructor.
- `usingClass(string $namespace): string|false|null` — Like `using()` but normalized for class-name use: the resolved PHP FQN, `false` if the namespace identifies a directory, `null` if unresolvable. Preferred when a class name is needed. @since 4.3.3
- `using(string $namespace): ?string` — Resolves a namespace and loads it if needed. Returns the PHP FQN (class/interface/trait), a string ending in `\` for a directory namespace (`Foo.Bar.*` is added to the used namespaces), or `null` if unresolvable. (Return type changed from `void` in 4.3.3.)
- `autoload(string $className): void` — Called by the SPL autoloader; delegates to `using()`.
- `getPathOfNamespace(string $ns, string $ext = ''): ?string`, `getPathOfAlias($alias): ?string`, `setPathOfAlias($alias, $path)`, protected `getPathAliases()`. Built-in aliases: `Prado` => `PRADO_DIR`, `Vendor` => `PRADO_VENDORDIR`; `TApplication` adds `Application`.

`using()` resolution order:

1. A namespace already registered as a directory returns `Ns\`.
2. A class/interface/trait that is already loaded returns itself (and gets a short-name `class_alias` when that name is free).
3. A name in `$classMap` autoloads the mapped PHP class and aliases the Prado3 name to it.
4. A bare short name is looked up in the used directories (`Foo.*`) as `<dir>/<Name>.php`.
5. A dotted/namespaced path is translated through the aliases; `*` registers a directory, otherwise the file is included once and the names are aliased.
6. A backslash-qualified name that none of the above names, such as a class Composer autoloads, is loaded through the registered autoloaders and resolved again. The attempt loads a class, interface, or trait in one call; a name already being autoloaded returns `null` rather than recursing.

`prado3NamespaceToPhpNamespace()` (protected) converts only a root segment named exactly `System` to `Prado` and turns dots into backslashes, so `SystemStatus` stays unchanged.

### Application Management
- `setApplication(TApplication $app): void` — Stores the singleton. Called by `TApplication`'s constructor; a second call throws `TInvalidOperationException` (`prado_application_singleton_required`) unless `PRADO_TEST_RUN` is defined.
- `getApplication(): ?TApplication` — Returns the application singleton, or null before one is constructed.

### Object Visibility Helpers (@since 4.3.0)
- `method_visible(object|string $objectOrClass, string $method): bool` — `true` if `$method` is callable from the calling context, honoring public/protected/private. [`TComponentReflection`](TComponentReflection.md) uses it to find behavior methods.
- `callingObject(): ?object` — The object that called the method calling it.
- `isCallingSelf(): bool` — `true` if the calling object is the same instance (protected-level check).
- `isCallingSelfClass(): bool` — `true` if the calling object is the same instance and the same class (private-level check).

Used internally, e.g. `TEventParameter::setReadOnly()` uses `isCallingSelf()` to prevent external mutation.

### Logging and Debugging
- `getLogger(): TLogger` — Returns (or lazily creates) the message logger.
- `log($msg, $level = TLogger::INFO, $category = 'Uncategorized', $ctl = null): ?float` — Writes a log entry; a null category is resolved by `callingCategory()`.
- `profileBegin($token, $category, $ctl)` / `profileEnd(...)`: ?float (elapsed time), `trace` (nothing in Performance mode; in Debug mode logs at DEBUG level with file and line), `debug`, `info`, `notice`, `warning`, `error`, `alert`, `fatal` — severity shortcuts, all `($msg, $category = null, $ctl = null)`.
- `callingCategory()` (protected, @since 4.3.3) — Default category for a null `$category`: the class of the calling object (also a bound closure); the declaring class for a static method or static closure; `Prado` for a function, unbound closure or script.
- `varDump(mixed $var, int $depth = 10, bool $highlight = false): string` — Pretty-prints a variable via `TVarDumper`.

### Localization
- `getUserLanguages(): array` — Parses `Accept-Language` into a priority-ordered list of tags (cached per process); skips empty tags and returns `['en']` when the header is absent or empty.
- `getPreferredLanguage(): string` — The highest-priority language, reduced to its language part.
- `localize($text, $parameters = [], $catalogue = null, $charset = null): string` — Translates text through the application's globalization translation handler; `{key}` placeholders are replaced from `$parameters`. Without a handler the text is only substituted.

## Static Properties

| Property | Description |
|----------|-------------|
| `$classMap` | Public. Prado3 class-name → PHP FQN map loaded from `classes.php` and extended by `registerClassMap()` |
| `$_aliases` | Path alias registry |
| `$_usings` | Namespaces (directories) imported by `using()` |
| `$_logger` | Lazy `TLogger` instance |
| `$_application` | Singleton `TApplication` |

## Change Log

- 4.3.3 — `using()`/`usingClass()` load a namespaced class, interface or trait that no class map or alias names, such as one Composer autoloads (#1685).
- 4.3.3 — Only a `System` root segment becomes `Prado`; names merely starting with "System" are left unchanged (#1504).
- 4.3.3 — `getUserLanguages()` returns `en` for an empty header and skips empty tags.
- 4.3.3 — Log methods with a null category use the class declaring a static method or function caller instead of failing (`callingCategory()`).
- 4.3.3 — `phpFatalErrorHandler()` raises `TPhpFatalErrorException` and ignores non-fatal error types.
