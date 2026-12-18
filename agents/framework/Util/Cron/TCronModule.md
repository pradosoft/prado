# Util/Cron/TCronModule

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Cron](./INDEX.md) / **`TCronModule`**

## Class Info
**Location:** `framework/Util/Cron/TCronModule.php`
**Namespace:** `Prado\Util\Cron`
**Extends:** [`TModule`](../../TModule.md)
**Implements:** `IPermissions`
**Uses:** `TInitializedTrait` (settable properties are frozen after `init()`)

## Overview
Cron-style scheduled task engine. `TCronModule` reads task definitions from the module configuration, instances them lazily, and runs the pending ones. Tasks run when `prado-cli cron` is invoked by the system crontab (typically every minute). The last run time and process count of each task persist in application global state (`TASKS_INFO`), so a task is not run more often than its schedule allows.

```
system crontab (every minute)
    → prado-cli cron
        → TShellCronAction::actionRun()
            → TCronModule::processPendingTasks()
                → TCronTask::getIsPending() (TTimeScheduler)
                → runTask() for each pending task
```

Related classes: [`TShellCronAction`](TShellCronAction.md), [`TCronTask`](TCronTask.md), [`TCronMethodTask`](TCronMethodTask.md), [`TTimeScheduler`](TTimeScheduler.md), [`TCronTaskInfo`](TCronTaskInfo.md), [`TShellCronLogBehavior`](TShellCronLogBehavior.md), [`TDbCronManager`](TDbCronManager.md) (database-backed subclass).

## Configuration

Tasks are nested `<job>` elements (XML) or a `jobs` list (PHP). Attribute and array keys are case-insensitive and stored lowercase.

```xml
<modules>
    <module id="cron" class="Prado\Util\Cron\TCronModule" DefaultUserName="admin">
        <job Name="cronclean" Schedule="0 0 1 * * *" Task="Prado\Util\Cron\TDbCronCleanLogTask" UserName="cron" />
        <job Name="dbcacheclean" Schedule="* * * * *" Task="dbcache->flushCacheExpired(true)" />
        <job Schedule="0 * * * *" Task="mymoduleid->taskmethod" />
    </module>
</modules>
```

```php
return [
    'modules' => [
        'cron' => [
            'class' => 'Prado\Util\Cron\TCronModule',
            'properties' => ['DefaultUserName' => 'admin'],
            'jobs' => [
                ['Name' => 'cronclean', 'Schedule' => '0 0 1 * * *', 'Task' => 'Prado\Util\Cron\TDbCronCleanLogTask', 'UserName' => 'cron'],
                ['Schedule' => '0 * * * *', 'Task' => 'mymoduleid->taskmethod'],
            ],
        ],
    ],
];
```

- `Task` is a [`TCronTask`](TCronTask.md) class name, or `moduleid->method(args)` (`METHOD_SEPARATOR`), which `instanceTask()` wraps in a [`TCronMethodTask`](TCronMethodTask.md). A class that is not a `TCronTask` throws `TInvalidDataTypeException` (`cron_not_a_crontask`).
- `Schedule` and `Task` are required (`cron_schedule_required`, `cron_task_required`); a duplicate name throws `cron_duplicate_task_name`. A job with no `Name` is named from the first 7 characters of `md5(schedule . task)`.
- Other attributes (`UserName`, `ModuleId`, task specific properties) are set on the task instance.
- Additional jobs can come from the `AdditionalCronTasks` property (an array, a `serialize()`d or JSON string, or an XML string) and are read after the configuration.

## Constants

`TASK_KEY`, `SCHEDULE_KEY`, `NAME_KEY`, `USERNAME_KEY` (config keys); `LAST_CRON_TIME` and `TASKS_INFO` (global state keys); `DEFAULT_CRON_USER` (`'cron'`); `METHOD_SEPARATOR` (`'->'`); `SHELL_LOG_BEHAVIOR` (`'shellLog'`); `PERM_CRON_SHELL` (`'cron_shell'`).

## Properties

| Property | Default | Description |
|---|---|---|
| `DefaultUserName` | `'cron'` | User a task without `UserName` runs as; falls back to this user when a task's user is unknown |
| `UserManager` | auto | `IUserManager` module ID or instance; by default the first `IUserManager` module. An unknown module ID throws `cron_usermanager_nonexistent` and a module that is not an `IUserManager` throws `cron_usermanager_invalid` |
| `EnableRequestCron` | `false` | Also process pending tasks at `onEndRequest` of web requests |
| `RequestCronProbability` | `1.0` | Percent (0.0 to 100.0) of requests that trigger the request cron |
| `InCronShell` | `null` | `?bool` (@since 4.2.2); true limits a run to the current minute; null auto-detects with `TShellApplication::detectCronTabShell()` |
| `AdditionalCronTasks` | `[]` | See Configuration |

## Methods

- `getTasks()` / `getTask($name)` — task instances, lazily created from the configuration; `getRawTasks()` returns the configuration arrays until they are instanced
- `getPendingTasks()` / `getTasksByType($type)` — pending tasks; tasks of a class, `array<string, T>` by name
- `processPendingTasks(): int` — drops stale global-state task data, runs the pending tasks (in the crontab shell, stops when the minute changes), and returns the number pending
- `runTask($task)` — switches the application user to the task's user (or `DefaultUserName`; a guest clone of the current user when none is found), calls `$task->execute($this)`, restores the user
- `getTaskInfos($forceupdate = false)` — raises global event `fxGetCronTaskInfos` and returns the [`TCronTaskInfo`](TCronTaskInfo.md) responses
- `getLastCronTime()` / `setLastCronTime($time)` — float time of the last `processPendingTasks()`
- `validateTask($properties)`, `instanceTask($taskExec)`, `registerShellAction()` — extension points; the shell action class is `$_shellClass` (`TShellCronAction`, `TShellDbCronAction` in `TDbCronManager`)
- Protected: `readConfiguration()`, `ensureTasks()`, `setPersistentData()`, `filterStaleTasks()`, `logCron()`, `logCronTask()`, `updateTaskInfo()`, `logCronTaskEnd()`

TCronModule has no `addTask()`; adding tasks at run time is a [`TDbCronManager`](TDbCronManager.md) feature.

### Dynamic events and permission

`dyLogCron($numtasks)`, `dyLogCronTask($task, $username)`, `dyLogCronTaskEnd($task)` (used by `TShellCronLogBehavior`), and `dyRegisterShellAction($returnValue)`, which the `cron_shell` permission (`PERM_CRON_SHELL`) guards.

### fxGetCronTaskInfos

Modules advertise their maintenance tasks by handling the global event; `prado-cli cron index` lists them and `TShellDbCronAction::actionAdd()` resolves a task id from them.

```php
public function fxGetCronTaskInfos($sender, $param)
{
    return new TCronTaskInfo('cleanup', MyCleanupTask::class, $this->getId(), 'Cleanup', 'Removes old rows.');
}
```

## CLI

```bash
php prado-cli.php /path/to/app cron          # run pending tasks
php prado-cli.php /path/to/app cron tasks    # list tasks and schedules
php prado-cli.php /path/to/app cron index    # list registered task infos
```

The system crontab runs `* * * * *  php /dir/vendor/bin/prado-cli app /dir/app/ cron`.

## Patterns & Gotchas

- **System crontab is required** — `TCronModule` does not schedule anything; the OS crontab must call `prado-cli cron` periodically (or enable `EnableRequestCron`).
- **Last-run tracking** — stored in application global state. If global state is cleared, tasks may run again immediately; `TDbCronManager` keeps this in its table.
- **User context** — a task runs as its `UserName` (or `DefaultUserName`) when an `IUserManager` exists. 4.3.3 selects only a module that is an `IUserManager` when it auto-detects.
- **`fxGetCronTaskInfos`** — the standard hook for modules to self-register maintenance tasks.

## Change Log

- 4.3.3 — Job keys of a PHP configuration are case-insensitive, as XML attributes are.
- 4.3.3 — Auto-detection of the user manager takes only a module that is an `IUserManager`.
