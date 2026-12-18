# Shell/TShellLoginBehavior

### Directories
[framework](../INDEX.md) / [Shell](./INDEX.md) / **`TShellLoginBehavior`**

## Class Info
**Location:** `framework/Shell/TShellLoginBehavior.php`
**Namespace:** `Prado\Shell`
**@since:** 4.2.0

## Overview
Behavior for [TAuthManager](../Security/TAuthManager.md) (extends [TBehavior](../Util/TBehavior.md)) that requires a shell user to log in with a user name and password before any shell action runs. It handles the owner's `OnAuthenticate` event and calls `TAuthManager::login()`.

## Usage

Attach to a `TAuthManager` with [TBehaviorsModule](../Util/TBehaviorsModule.md):

```xml
<modules>
    <module id="auth" class="Prado\Security\TAuthManager" UserManager="users" />
    <module id="behaviors" class="Prado\Util\TBehaviorsModule">
        <behavior name="shellLoginAuth" Class="Prado\Shell\TShellLoginBehavior" AttachTo="module:auth" />
    </module>
</modules>
```

`AttachToClass="Prado\Security\TAuthManager"` attaches it to every `TAuthManager`. `<behavior>` children are not supported directly inside a `<module>` element.

## Behavior

- `events()` maps `OnAuthenticate` to `shellApplicationLogin($sender, $param)`.
- `attach($owner)` registers the application options `--user=<user>` / `-u` and `--password=<password>` / `-p` when the application is a [TShellApplication](./TShellApplication.md) (see its option system).
- `shellApplicationLogin()` does nothing unless the SAPI is `cli`, the application is a `TShellApplication`, and the behavior is enabled. When the user name or password is missing it prints `-- Login --` and prompts for the missing values (a supplied password shows as asterisks); the password is cleared from the behavior before `login()` is called. A failed login writes `Could not Authenticate the user` and throws `TExitException(0)`.

## Methods

| Method | Description |
|--------|-------------|
| `getUsername()` / `setUsername($name)` | User name from `--user` |
| `setPassword($password)` | Password from `--password` (`#[\SensitiveParameter]`); write-only |
| `readLine(): string` | Protected: one line from standard input without its line ending, empty at end of input. @since 4.3.3 |
| `readPassword($hide = true): string` | Protected: reads a password with `readLine()`; with `$hide` turns terminal echo off and restores it (and prints a newline) afterward |
| `setTerminalEcho(bool $echo): bool` | Protected: runs `stty echo` / `stty -echo`; returns false on Windows or when standard input is not a terminal. @since 4.3.3 |
| `isStdInTerminal(): bool` | Protected: whether `STDIN` is a terminal. @since 4.3.3 |

## Gotchas

- Echo is hidden only when standard input is a terminal outside Windows; piped input reads the password as visible text but never fails. Override `readLine()` or `isStdInTerminal()` to supply input in tests.
- The application-level `-p` alias belongs to `--password`. `TShellApplication::processArguments()` strips registered global options before action options, so `-p` is not available to an action's own option (for example `http/serve -p`) while this behavior is attached; use the long option instead.
- Supplying `--password` on the command line exposes it in the process list; prefer the prompt.

## See Also

- [TAuthManager](../Security/TAuthManager.md) - Authentication manager
- [TShellApplication](./TShellApplication.md) - CLI application

## Change Log

- 4.3.3 — Password input no longer runs `read -s` through `popen()`; it reads standard input and toggles echo with `stty`.
