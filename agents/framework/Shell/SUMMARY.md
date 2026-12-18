# Shell/SUMMARY.md

CLI application support via the `prado-cli` executable allowing command-line scripts to access application configuration, modules, and services.

## Classes

- **`TShellApplication`** — Extends `TApplication` for CLI contexts; property `QuietMode`, `Writer`; strips global options, installs gated built-in actions, dispatches the matching action.

- **`TShellAction`** — Abstract base for CLI commands; set `$action`, `$methods`, `$parameters`, `$optional`, `$description` and implement `actionXxx($args)`.

- **`TShellWriter`** — ANSI console writer: `write()`, `writeLine()`, `writeError()`, `format()`, `tableWidget()`, cursor control; style and color constants.

- **`TShellLoginBehavior`** — Behavior for `TAuthManager` that prompts for CLI credentials (`--user`, `--password`).

## Subdirectory

- **`Actions/`** — Built-in commands; see [Actions/INDEX.md](Actions/INDEX.md).
