# Shell/TShellAction

### Directories
[framework](../INDEX.md) / [Shell](./INDEX.md) / **`TShellAction`**

## Class Info
**Location:** `framework/Shell/TShellAction.php`
**Namespace:** `Prado\Shell`

## Overview
Abstract base class ([TComponent](../TComponent.md) subclass) for CLI shell commands. A subclass declares its command name, its subcommands (`methods`), their parameters, and one `actionXxx($args)` method per subcommand. [TShellApplication](./TShellApplication.md) registers actions with `addShellActionClass()`, matches the command line with `isValidAction()`, strips the action's options, and calls the method.

## Creating a Command

```php
class MyAction extends TShellAction
{
    protected $action = 'mycmd';                // command name
    protected $methods = ['run'];               // subcommands; defaultMethod (0) runs for plain `mycmd`
    protected $parameters = ['arg1'];           // required parameters per method (null, string, or string[])
    protected $optional = [null];               // optional parameters per method (help text only)
    protected $description = [
        'Does something useful.',               // [0] the command
        'Runs the main operation.'              // [1+] one per method
    ];

    public function actionRun($args)           // 'run' -> actionRun; 'generate-all' -> actionGenerateAll
    {
        $arg = $args[1];                        // $args[0] is the command, e.g. 'mycmd/run'
        $this->getWriter()->writeLine("Running with: $arg");
        return true;                            // true = handled; false prints the general help
    }
}
```

`parameters`, `optional`, and `description[1..]` are indexed in the order of `methods`. An action method name is `'action' . ucfirst(str_replace('-', '', $method))`.

## Properties (protected)

| Property | Description |
|----------|-------------|
| `$action` | Command name, the first word on the command line (`getAction()` / `setAction()`) |
| `$defaultMethod` | Index into `$methods` used when the command has no `/<method>` suffix, default `0` |
| `$methods` | Subcommand names |
| `$parameters` | Required parameters per method: `null`, one name, or a list of names |
| `$optional` | Optional parameters per method, shown in help |
| `$description` | `[0]` command description, `[$i + 1]` description of method `$i` |

## Methods

| Method | Description |
|--------|-------------|
| `getApplication()` | The current [TShellApplication](./TShellApplication.md) (`Prado::getApplication()`) |
| `getWriter(): TShellWriter` / `setWriter(TShellWriter)` | Output writer, set by the application before dispatch ([TShellWriter](./TShellWriter.md)) |
| `options($actionID): array` | Names of the properties settable as `--name=value` for the subcommand; default `[]` |
| `optionAliases(): array` | `alias => property` map for `-alias=value`; default `[]` |
| `isValidAction($args): ?string` | Returns the method name when `$args[0]` is the action name (matched literally, `preg_quote`d), optionally followed by `/<method>`, and enough parameters follow; otherwise `null` |
| `renderHelpCommand($cmd)` | Writes usage for each subcommand with its parameters and description |
| `renderHelp(): string` | General help block: the command and its subcommands, for `help` |
| `createDirectory($dir, $mask)` / `createFile($filename, $content)` | Protected helpers; create when absent and report to the writer |

An option property named by `options()` is assigned `$action->$name = $value` (`''` when the flag has no `=value`), so it needs a setter such as `setAll($value)`; see [TDbParameterAction](./Actions/TDbParameterAction.md).

## Built-in Actions

[THelpAction](./Actions/THelpAction.md), [TPhpShellAction](./Actions/TPhpShellAction.md), [TFlushCachesAction](./Actions/TFlushCachesAction.md), [TActiveRecordAction](./Actions/TActiveRecordAction.md), [TWebServerAction](./Actions/TWebServerAction.md), [TDbParameterAction](./Actions/TDbParameterAction.md), and module-provided actions such as [TPermissionsAction](../Security/Permissions/TPermissionsAction.md).

## Change Log

- 4.3.3 — `isValidAction()` quotes the action name in its regular expression.
