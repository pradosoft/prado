# Util/Cron/SUMMARY.md

Cron-style scheduled task engine supporting both file-configured and database-backed task scheduling.

## Classes

- **[`TCronModule`](./TCronModule.md)** — Main cron scheduler `TModule`; parses cron schedule expressions (standard Linux `minute hour day month dayOfWeek` format).

- **[`TDbCronManager`](./TDbCronManager.md)** — Extends `TCronModule` with database-backed task storage, task CRUD, execution logging, and runtime tasks (since 4.3.3).

- **[`TDbCronModule`](./TDbCronModule.md)** — Deprecated subclass of `TDbCronManager`; removed in 4.4.

- **[`TCronTask`](./TCronTask.md)** — Abstract base for cron tasks; implement `execute($cronModule)`; properties: `Name`, `Schedule`, `UserName`, `ModuleId`.

- **[`TCronMethodTask`](./TCronMethodTask.md)** — Concrete task that calls a method on a module.

- **[`TCronTaskInfo`](./TCronTaskInfo.md)** — Task metadata a module advertises through `fxGetCronTaskInfos`.

- **[`TTimeScheduler`](./TTimeScheduler.md)** — Cron expression parser supporting multi-language expressions and special tokens (`@daily`, `@hourly`, etc.); method: `getNextTriggerTime($lastRun)`.

- **[`TDbCronCleanLogTask`](./TDbCronCleanLogTask.md)** — Pre-built task that auto-purges old cron log entries from the database.

- **[`TShellCronAction`](./TShellCronAction.md)** — CLI action to manually trigger cron evaluation (`prado-cli cron`).

- **[`TShellDbCronAction`](./TShellDbCronAction.md)** — CLI action for managing database-backed cron tasks.

- **[`TShellCronLogBehavior`](./TShellCronLogBehavior.md)** — Behavior that writes cron run and task start/end to the shell output.
