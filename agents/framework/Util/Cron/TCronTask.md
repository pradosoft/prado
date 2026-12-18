# Util/Cron/TCronTask

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Cron](./INDEX.md) / **`TCronTask`**

## Class Info
**Location:** `framework/Util/Cron/TCronTask.php`
**Namespace:** `Prado\Util\Cron`

## Overview
TCronTask is the abstract base class for all cron tasks. Subclasses must implement the `execute()` method to perform the actual task logic. It extends TApplicationComponent and provides scheduling, timing, and persistence capabilities for tasks.

## Properties and Methods

Subclass and implement `execute($cronModule)`; the module calls it with the running [`TCronModule`](TCronModule.md) (or [`TDbCronManager`](TDbCronManager.md)). Override `getTask()` to return something other than the class name (the string stored and shown as the task).

- `getName()` / `setName($name)` - The unique name of the task
- `getSchedule()` / `setSchedule($schedule)` - The cron-style schedule expression; setting it updates an instanced scheduler
- `getTask()` - The task being executed (class name; `TCronMethodTask` returns `moduleid->method`)
- `getUserName()` / `setUserName($username)` - The user ID executing the task (default: the module's `DefaultUserName`)
- `getModuleId()` / `setModuleId($moduleId)` - The utility module for the task
- `getModule()` - The module instance by module ID; throws `TConfigurationException` (`crontask_no_module`) for an unknown ID
- `getProcessCount()` / `setProcessCount($count)` - Number of times the task has run
- `getLastExecTime()` / `setLastExecTime($v)` - Last execution Unix time (`?int`)
- `getNextTriggerTime()` - Next trigger time after `LastExecTime` (null when none)
- `getIsPending()` - Whether the next trigger time has passed
- `getScheduler()` - The lazily created [TTimeScheduler](TTimeScheduler.md)
- `resetTaskLastExecTime()` - Initializes `LastExecTime` so a repeating task does not fire on its first cron from prior triggers
- `execute($cronModule)` - Abstract; runs the task logic

## See Also

- [TCronModule](TCronModule.md)
- [TTimeScheduler](TTimeScheduler.md)
