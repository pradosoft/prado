# Util/Cron/INDEX.md

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / **`Cron`**

## Purpose

Cron-style scheduled task engine for the Prado framework. Supports both file-configured and database-backed task scheduling.

## Classes

- **[`TCronModule`](./TCronModule.md)** — Main cron scheduler [`TModule`](../../TModule.md). Parses cron schedule expressions (standard Linux `minute hour day month dayOfWeek` format plus special expressions like `@daily`, `@hourly`). Reads `<job>` tasks from the configuration, instances them lazily, and runs the pending ones. Designed to be called periodically by the system crontab (run the `prado-cli cron` shell action). Supports user context switching per task.

- **[`TDbCronManager`](./TDbCronManager.md)** — Extends `TCronModule` with database-backed task storage. Supports dynamic task CRUD, execution logging, runtime task queuing (onEndRequest), and permission-gated CLI management. **Since 4.3.3.**

- **[`TDbCronModule`](./TDbCronModule.md)** — Deprecated subclass of `TDbCronManager` (since 4.3.3) that logs a Debug-mode notice. Removed in 4.4. Existing configs continue to work.

- **[`TCronTask`](./TCronTask.md)** — Abstract base for cron tasks. Implement `execute($cronModule)`. Properties: `Name`, `Schedule`, `UserName`, `ModuleId`, `ProcessCount`, `LastExecTime`; `getIsPending()`, `getNextTriggerTime()`.

- **[`TCronMethodTask`](./TCronMethodTask.md)** — Concrete task that calls a method (with optional arguments) on a module; built from a `moduleid->method(args)` task string.

- **[`TCronTaskInfo`](./TCronTaskInfo.md)** — Metadata (name, task class or `module->method`, module ID, title, description) that modules return from the `fxGetCronTaskInfos` global event.

- **[`TTimeScheduler`](./TTimeScheduler.md)** — Cron expression parser. Supports multi-language expressions (8 languages), an optional year field, and special tokens (`@daily`, `@weekly`, `@monthly`, `@yearly`, `@annually`, `@hourly`, `@midnight`, `@<unix time>`). `getNextTriggerTime($lastRun)` calculates the next execution timestamp.

- **[`TDbCronCleanLogTask`](./TDbCronCleanLogTask.md)** — Pre-built task that auto-purges old cron log entries from the database.

- **[`TShellCronAction`](./TShellCronAction.md)** — CLI action to manually trigger cron evaluation (`prado-cli cron`).

- **[`TShellDbCronAction`](./TShellDbCronAction.md)** — CLI action for managing database-backed cron tasks.

- **[`TShellCronLogBehavior`](./TShellCronLogBehavior.md)** — Behavior that writes the cron run and each task start/end to the shell output.

## Cron Schedule Format

```
minute  hour  day  month  dayOfWeek  [year]
  *       *     *    *        *        *
```

- Each field accepts: `*` (any), specific values, ranges (`1-5`), step values (`*/5`), lists (`1,3,5`).
- Special expressions: `@yearly`, `@annually`, `@monthly`, `@weekly`, `@daily`, `@hourly`, `@midnight`, `@<unix time>`.
- Expressions are case-insensitive and support 8 language name sets for month/day names.

## Conventions

- Register tasks in `application.xml` under the cron module, or, for `TDbCronManager`, dynamically via [`TDbCronManager::addTask()`](TDbCronManager.md).
- The system crontab should call `php prado-cli.php <appdir> cron` on a regular interval (e.g., every minute).
- `TCronModule` tracks last-run times (in global state; `TDbCronManager` in its table); it will not execute a task more frequently than its schedule allows.
- For database-backed tasks, `TDbCronManager` uses the [`TDataSourceConfig`](../../Data/TDataSourceConfig.md) named by `ConnectionID`, or a SQLite file `cron.jobs` in the runtime path when none is given.
