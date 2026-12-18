# Shell/TShellApplication

### Directories
[framework](../INDEX.md) / [Shell](./INDEX.md) / **`TShellApplication`**

## Class Info
**Location:** `framework/Shell/TShellApplication.php`
**Namespace:** `Prado\Shell`

## Overview
CLI application ([TApplication](../TApplication.md) subclass) for command-line tools that share the configuration of the web application: path aliases, modules, and parameters are all available. It parses the command line, installs the built-in [TShellAction](./TShellAction.md) commands, and dispatches the matching action in `runService()`; no web service is started. The `prado-cli` binary (`bin/prado-cli`) runs it.

```php
require 'path/to/vendor/autoload.php';
$application = new TShellApplication('path/to/application.xml');
$application->run($_SERVER['argv']);
```

## Properties and Constants

| Member | Description |
|--------|-------------|
| `QuietMode` (int) | `0` full output (default), `1`-`3` progressively quieter; set by `--quiet[=<level>]` / `-q`. An empty value maps to `1`; other values are clamped to `[0..3]` |
| `Writer` ([TShellWriter](./TShellWriter.md)) | Output writer; created lazily by `createShellWriter()` |
| `SHELL_RUNTIME_PATH` | `'.runtime'`, hidden runtime directory name of no-config mode. @since 4.3.3 |

## Startup Flow

1. `run($args = null)` reads `$_SERVER['argv']` when `$args` is null (@since 4.3.3), drops the first element (the script), and stores the rest with `setArguments()`.
2. `detectShellLanguageCharset()` maps `$_SERVER['LANG']` (`en_US.UTF-8`) to `HTTP_ACCEPT_LANGUAGE` and `HTTP_ACCEPT_CHARSET` so the I18N stack works.
3. The writer is created (`createShellWriter()` over `createStdOutWriter()`), and the `quiet` option and `-q` alias are registered.
4. `processArguments()` is attached to `onConfiguration` at priority 20. It calls `installShellActions()`, then strips registered `--option[=value]` / `-alias[=value]` flags (value is everything after the first `=`), calling each option's callback, and re-indexes the remaining arguments.
5. `parent::run()` runs the normal application lifecycle; `initService()` is overridden to do nothing (@since 4.3.3).
6. `runService()` prints the greeting, finds the first action whose `isValidAction($args)` returns a method, strips that action's own options with `processActionArguments()`, and calls `action<Method>($args)` (dashes removed). A missing method writes an error. When no action handled the command and `QuietMode` is `0`, `printHelp()` runs.

`detectCronTabShell()` (static, @since 4.2.2) returns true for a CLI process whose `TERM` is unset or `unknown`, as under a crontab.

## Built-in Action Registration (`installShellActions()`, @since 4.3.0)

| Gate (public, overridable, @since 4.3.3) | Registered action |
|---|---|
| `hasCacheModules()`: an `ICache` module exists | [TFlushCachesAction](./Actions/TFlushCachesAction.md) (`cache`) |
| always | [THelpAction](./Actions/THelpAction.md) (`help`), [TPhpShellAction](./Actions/TPhpShellAction.md) (`shell`) |
| `hasActiveRecordConfig()`: a `TActiveRecordConfig` module exists | [TActiveRecordAction](./Actions/TActiveRecordAction.md) (`activerecord`) |
| `hasDevWebServer()`: `Debug` mode or the `Prado:PhpWebServer` parameter is truthy | [TWebServerAction](./Actions/TWebServerAction.md) (`http`) |

Modules add their own actions with `addShellActionClass($class)` (a class name or `['class' => ..., property => value]`; instantiated with `Prado::createComponent()` and keyed by class). [TDbParameterAction](./Actions/TDbParameterAction.md) (`param`), the cron actions ([TShellCronAction](../Util/Cron/TShellCronAction.md), [TShellDbCronAction](../Util/Cron/TShellDbCronAction.md)), and [TPermissionsAction](../Security/Permissions/TPermissionsAction.md) (`perm`) are registered this way by their modules. `hasShellActionClass($class)` (@since 4.3.3) tests registration; `getShellActions()` returns the map.

## Options

Global options are registered before dispatch and stripped from the argument list by `processArguments()`:

```php
$app->registerOption('verbose', [$this, 'setVerbose'], 'Enable verbose output', '=<level>');
$app->registerOptionAlias('v', 'verbose');
```

`registerOption($name, $setCallback, $description = '', $values = '')` stores the setter and its help text; `registerOptionAlias($alias, $name)` maps `-alias` to it. `-d=<folder>` (configuration folder) is read by the `prado-cli` script before the application starts. Protected accessors (@since 4.3.3): `getArguments()`, `setArguments()`, `getOptions()`, `getOptionAliases()`, `getOptionsData()`. Action-level options (`TShellAction::options()` / `optionAliases()`) are stripped later by `processActionArguments(&$args, $action, $method)`.

Because global options are stripped first, an alias registered globally (for example `-p` of [TShellLoginBehavior](./TShellLoginBehavior.md)) shadows the same alias of an action option.

## Output

- `getWriter()` / `setWriter(TShellWriter)` access the writer; `flushOutput($continueBuffering = true)` flushes it and, with `false`, releases it through `setWriterDirect(null)`.
- Overridable factories (@since 4.3.3): `createStdOutWriter(): ITextWriter` (default `TStdOutWriter`) and `createShellWriter(): TShellWriter` (wraps the inner writer). Override them to capture output in tests. `getWriterDirect()` / `setWriterDirect()` access the field without lazy creation.
- `printGreeting($writer)` prints the Prado version banner once and not in quiet mode; `printHelp($writer)` prints usage, the registered options and aliases, and every action's `renderHelp()`.

## Runtime Path Resolution (@since 4.3.3)

`resolveRuntimePath($basePath, $configFile)` handles no-config mode (no `application.xml`/`.php`):

- With a config file it delegates to `TApplication::resolveRuntimePath()`.
- Without one it uses `<basePath>/.runtime`, created when absent and writable; else `sys_get_temp_dir()/prado-<md5(basePath)>/.runtime`; if neither can be created it throws `TConfigurationException` (`application_runtimepath_failed`).

## Patterns & Gotchas

- **Exit status** — actions return `true` when they handled the command; a falsy result for every action prints the help.
- **Quiet mode** — check `getQuietMode() === 0` before verbose output; `printGreeting()` and the fallback help respect it.
- **Conditional actions** — `cache`, `activerecord`, and `http` exist only when their gates hold; do not assume they are present.
- **Output** — write through [TShellWriter](./TShellWriter.md), not `echo`, so color and quiet handling apply.
- **Login** — attach [TShellLoginBehavior](./TShellLoginBehavior.md) to `TAuthManager` to require credentials.

## Change Log

- 4.3.3 — `run()` with no argument reads `$_SERVER['argv']`; an option value keeps any `=` after the first.
