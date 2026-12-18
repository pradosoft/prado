# Shell/INDEX.md

### Directories
[framework](../INDEX.md) / **`Shell`**

## Purpose

CLI application support for the Prado framework. Allows command-line scripts to access the full application configuration, modules, and services via the `prado-cli` executable (`bin/prado-cli`).

## Classes

- **[`TShellApplication`](TShellApplication.md)** — Extends [`TApplication`](../TApplication.md) for CLI contexts. Loads the same `application.xml` as the web app; all configured modules are available. Property `QuietMode` (0-3), `Writer`. Parses global `--option`/`-alias` flags, installs the built-in actions (gated on the application state), and dispatches the matching action in `runService()`. Modules add actions with `addShellActionClass()`. No-config mode uses a `.runtime` directory.

- **[`TShellAction`](TShellAction.md)** — Abstract base for CLI commands. A subclass sets `$action` (command name), `$methods`, `$parameters`, `$optional`, `$description` and implements one `actionXxx($args)` per method (returns `true` when handled). `options()` / `optionAliases()` declare the flags the application strips and assigns to properties. Output through `getWriter()`.

- **[`TShellWriter`](TShellWriter.md)** — ANSI-formatted console writer: `write()`, `writeLine()`, `writeError()`, `format()`, `pad()`, `wrapText()`, `tableWidget()`, cursor and screen control. Colors and styles are class constants (`TShellWriter::BOLD`, `GREEN`, `BG_RED`, ...).

- **[`TShellLoginBehavior`](TShellLoginBehavior.md)** — Behavior for [`TAuthManager`](../Security/TAuthManager.md): on `OnAuthenticate` in a shell application it prompts for (or takes `--user`/`-u`, `--password`/`-p`) credentials and calls `TAuthManager::login()`; a failed login exits.

## Subdirectory: [`Actions/`](Actions/INDEX.md)

Built-in shell commands:

| Class | Command | Purpose |
|---|---|---|
| [`THelpAction`](Actions/THelpAction.md) | `help` | List available commands, or show one command's usage |
| [`TActiveRecordAction`](Actions/TActiveRecordAction.md) | `activerecord` | Generate AR class skeletons from DB tables (`generate`, `generate-all`); registered when a `TActiveRecordConfig` module exists |
| [`TDbParameterAction`](Actions/TDbParameterAction.md) | `param` | List, get, and set [`TDbParameterModule`](../Util/TDbParameterModule.md) entries; registered by that module |
| [`TPhpShellAction`](Actions/TPhpShellAction.md) | `shell` | Interactive PsySH REPL bound to the application |
| [`TWebServerAction`](Actions/TWebServerAction.md) | `http` (`http/serve`) | PHP built-in dev web server (`--address=host:port`); Debug mode or `Prado:PhpWebServer` |
| [`TFlushCachesAction`](Actions/TFlushCachesAction.md) | `cache` | List, flush one, or flush all `ICache` modules and the Performance-mode fx-event cache file; registered when an `ICache` module exists |
| [`TShellCronAction`](../Util/Cron/TShellCronAction.md), [`TShellDbCronAction`](../Util/Cron/TShellDbCronAction.md) | `cron` | Run or manage cron tasks; the DB variant extends it (see `Util/Cron/`) |
| [`TPermissionsAction`](../Security/Permissions/TPermissionsAction.md) | `perm` | Inspect and edit permissions (see `Security/Permissions/`) |

## Patterns & Conventions

- **Action naming** — the command name is the action's `$action` property (`THelpAction` sets `help`), not derived from the class name.
- **Output** — use [`TShellWriter`](TShellWriter.md) via `$this->getWriter()` for color and quiet handling.
- **Return value** — `actionXxx()` returns `true` when it handled the command; otherwise the general help prints.
- **User context** — attach [`TShellLoginBehavior`](TShellLoginBehavior.md) to `TAuthManager` to require authentication.
- **Quiet mode** — check `$this->getApplication()->getQuietMode()` before verbose output.
