# Shell/Actions/INDEX.md

### Directories
[framework](../../INDEX.md) / [Shell](../INDEX.md) / **`Actions`**

## Purpose

Built-in CLI action handlers for the Prado shell (`prado-cli`). Each class provides one or more subcommands accessible from the command line.

## Classes

- **[`TActiveRecordAction`](TActiveRecordAction.md)** — Action `activerecord`. Generates Active Record PHP class skeletons from database tables.
  - `generate <table> <output> [soap] [overwrite]` — generate an AR class for one table.
  - `generate-all <output> [soap] [overwrite] [prefix] [suffix]` — generate AR classes for all tables. All arguments are positional words, not `--flags`.
  - The output file must lie inside the application base path.

- **[`TDbParameterAction`](TDbParameterAction.md)** — Action `param`. Manages [`TDbParameterModule`](../../Util/TDbParameterModule.md) parameters (key/value store backed by a database).
  - `index` (list; `--all`/`-a`), `get <param-key>`, `set <param-key> <param-value>`. There is no delete subcommand.

- **[`TFlushCachesAction`](TFlushCachesAction.md)** — Action `cache`. Clears application cache modules implementing `ICache`.
  - `index` — list available cache modules.
  - `flush <module>` — flush a named cache module.
  - `flush-all` — flush all registered cache modules and delete the Performance-mode fx-event cache file.

- **[`THelpAction`](THelpAction.md)** — Action `help`. Prints usage information for all registered shell actions, or for one command (`help cache`). Always available.

- **[`TPhpShellAction`](TPhpShellAction.md)** — Action `shell`. Launches an interactive PHP REPL with the Prado application bootstrapped. Useful for ad-hoc debugging and scripting against live application state.

- **[`TWebServerAction`](TWebServerAction.md)** — Action `http`, subcommand `serve`. Starts the built-in PHP development web server for the application; available in Debug mode or when the `Prado:PhpWebServer` parameter is true.
  - `--address=host:port` — network address (default `127.0.0.1:8080`); `--port`, `--workers`, `--ipv6`, `--all`.
  - An optional argument names a router script.

## Adding a New Shell Action

1. Create a class extending [`TShellAction`](../TShellAction.md) in this directory.
2. Set `$action` (command name), `$methods` (subcommand list), `$parameters`, `$optional`, and `$description`.
3. Implement each method corresponding to an entry in `$methods`.
4. Register the class with `TShellApplication::addShellActionClass()` (from `installShellActions()` for a built-in, or from a module).
5. Add the class to `framework/classes.php`.

## Conventions

- Use `$this->getWriter()` ([`TShellWriter`](../TShellWriter.md)) for all output — it handles color and formatting.
- `actionXxx($args)` receives the argument list (`$args[0]` is the command, e.g. `cache/flush`); options named by `options()` are already stripped and assigned to properties.
- Keep actions idempotent where possible (safe to run multiple times).
