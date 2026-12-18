# Shell/Actions/SUMMARY.md

Built-in CLI action handlers for the Prado shell (`prado-cli`); each class provides one or more subcommands.

## Classes

- **`TActiveRecordAction`** — Action `activerecord`; generates AR class skeletons from database tables with `generate` and `generate-all` subcommands.

- **`TDbParameterAction`** — Action `param`; manages `TDbParameterModule` parameters (`index`, `get`, `set`).

- **`TFlushCachesAction`** — Action `cache`; clears application cache modules implementing `ICache` and the Performance-mode fx-event cache file; subcommands: `index`, `flush`, `flush-all`.

- **`THelpAction`** — Action `help`; prints usage information for all registered shell actions.

- **`TPhpShellAction`** — Action `shell`; launches interactive PHP REPL with Prado application bootstrapped.

- **`TWebServerAction`** — Action `http` (`http/serve`); starts PHP built-in development web server with `--address=host:port`.

The cron actions (`TShellCronAction`, `TShellDbCronAction`) and `TShellCronLogBehavior` live in `Util/Cron/`.
