# Util/Cron/TDbCronManager

### Directories
[framework](../../INDEX.md) / [Util](../INDEX.md) / [Cron](./INDEX.md) / **`TDbCronManager`**

## Class Info
**Location:** `framework/Util/Cron/TDbCronManager.php`
**Namespace:** `Prado\Util\Cron`
**Extends:** [`TCronModule`](TCronModule.md)
**Implements:** [`IDbModule`](../IDbModule.md), `IPermissions` (through `TCronModule`)
**Uses:** `TDbPropertiesTrait` (`ConnectionID`, `getDbConnection()`)
**Since:** 4.3.3

> **Note:** [`TDbCronModule`](TDbCronModule.md) (since 4.2.0) is a deprecated subclass of `TDbCronManager` that only logs a Debug-mode notice. Use `TDbCronManager` for all new code.

## Overview
`TDbCronManager` does everything [`TCronModule`](TCronModule.md) does, but stores all tasks and execution logs in a database table (`crontabs` by default). It adds:

- Dynamic task CRUD (`addTask`, `updateTask`, `removeTask`)
- Execution logging to the DB (`LogCronTasks`)
- Runtime task queue — tasks that run at `onEndRequest` (useful when a page-request triggers a one-time background job)
- Permission-gated CLI management via [`TShellDbCronAction`](TShellDbCronAction.md)
- Auto-creates the DB table and its indexes if needed, on MySQL, SQLite, PostgreSQL, and other drivers
- Skips (with a `WARNING` log entry) a row that holds no task, such as one whose task class has been removed, so the other tasks still run

## Configuration

```xml
<modules>
  <module id="db" class="Prado\Data\TDataSourceConfig">
    <database ConnectionString="mysql:host=localhost;dbname=mydb"
      Username="dbuser" Password="dbpass" />
  </module>
  <module id="cron" class="Prado\Util\Cron\TDbCronManager"
      ConnectionID="db" DefaultUserName="cron"
      EnableRequestCron="false" LogCronTasks="true">
    <job Name="dbcacheclean" Schedule="0 0 * * * *" Task="dbcache->flushCacheExpired(true)" />
  </module>
</modules>
```

PHP style:

```php
'cron' => [
    'class' => 'Prado\Util\Cron\TDbCronManager',
    'properties' => [
        'ConnectionID' => 'db',
        'LogCronTasks' => 'true',
    ],
    'jobs' => [
        ['Name' => 'dbcacheclean', 'Schedule' => '0 0 * * * *', 'Task' => 'dbcache->flushCacheExpired(true)'],
    ],
],
```

## DB Table Schema

Created by `createDbTable()` as `crontabs` (configurable via `TableName`), one statement per command, with indexes `<table>_tname` (`name`), `<table>_tclass` (`task`), and `<table>_tactive` (`active`). Index names include the table name (non-word characters become `_`) because SQLite and PostgreSQL scope index names to the schema, so two cron tables can share a database.

| Column | Type | Notes |
|--------|------|-------|
| `tabuid` | `INTEGER PRIMARY KEY AUTO_INCREMENT` (MySQL), `AUTOINCREMENT` (SQLite), `SERIAL PRIMARY KEY` (PostgreSQL), `INTEGER PRIMARY KEY` (others) | Row ID |
| `name` | VARCHAR(127) | Task name (unique for active tasks) |
| `schedule` | VARCHAR(127) | Cron expression |
| `task` | VARCHAR(256) | Class or `module->method(args)` |
| `moduleid` | VARCHAR(127) | Optional module context |
| `username` | VARCHAR(127) | Run-as user |
| `options` | `MEDIUMTEXT`; `TEXT` on PostgreSQL | Serialized `TCronTask` object; base64 encoded on PostgreSQL |
| `processcount` | INT | Times task has run |
| `lastexectime` | VARCHAR(20), default NULL | Unix timestamp of last run |
| `active` | `BOOLEAN`; `SMALLINT` on PostgreSQL | `1` = DB task, `0` = config task shadow, `NULL` = log entry |

Active rows (`active IS NOT NULL`) are task definitions; rows with `active IS NULL` are execution log entries.

PostgreSQL `TEXT` ends a value at its first NUL byte and a serialized object contains NUL bytes, so on PostgreSQL `serializeTask()` base64 encodes the `options` column and `decodeTaskOptions()` decodes it (a value that is not base64 is used as is). `getCronLog()` returns decoded `options`. The `BOOLEAN` type is replaced by `SMALLINT` on PostgreSQL because it does not compare with the integers the queries use. Statements bind values with the connection's `PARAM_*` constants, and the log paging uses `LIMIT n OFFSET m` on every driver.

## Key Properties

| Property | Default | Description |
|----------|---------|-------------|
| `ConnectionID` | — | ID of the `TDataSourceConfig` module (`dbcron_connectionid_invalid` when it is not found); frozen after `init()` |
| `TableName` | `'crontabs'` | DB table for tasks and logs, validated as an SQL identifier (`TInvalidDataValueException` otherwise); frozen after `init()` |
| `AutoCreateCronTable` | `true` | Create table automatically if absent; frozen after `init()` |
| `LogCronTasks` | `true` | Insert a log row per task execution |

## Task CRUD

```php
$cron->addTask(TCronTask $task, bool $runtime = false): bool
$cron->updateTask(TCronTask $task): bool
$cron->removeTask(string|TCronTask $untask): bool
$cron->getTask(string $name, bool $checkExisting = true, bool $asObject = true): null|array|TCronTask   // row array when !$asObject; null when absent
$cron->getTasks(): TCronTask[]          // DB tasks + config tasks merged
$cron->taskExists(string $name): bool
```

`NAME_VALIDATOR_REGEX` enforces that names contain no whitespace, backticks, quotes, `<>`, `%`, and do not start with `*`.

## Log Management

```php
$cron->getCronLog(?string $name, int $pageSize, int $offset, ?bool $sortingDesc = null): array
$cron->getCronLogCount(?string $name): int|false
$cron->clearCronLog(int $seconds): int      // deletes entries older than $seconds ago
$cron->removeCronLogItem(int $taskUID): void
```

`getCronLog()` pages with `LIMIT pageSize OFFSET offset` (a `pageSize` of 0 returns all rows; paging sorts descending unless `$sortingDesc` is given).

## Runtime Tasks

```php
$cron->addRuntimeTask(TCronTask $task): void       // queues task for onEndRequest
$cron->removeRuntimeTask(string|TCronTask): void
$cron->getRuntimeTasks(): ?TCronTask[]
$cron->clearRuntimeTasks(): void
$cron->executeRuntimeTasks($sender, $param): int   // handler called by onEndRequest
```

The first call to `addRuntimeTask()` attaches `executeRuntimeTasks` to `TApplication::onEndRequest`; removing the last runtime task detaches it. Runtime tasks run with the shell log behavior disabled.

## Permissions (IPermissions)

| Constant | Value | Controls |
|----------|-------|---------|
| `PERM_CRON_LOG_READ` | `'cron_log_read'` | `dyGetCronLog`, `dyGetCronLogCount` |
| `PERM_CRON_LOG_DELETE` | `'cron_log_delete'` | `dyClearCronLog`, `dyRemoveCronLogItem` |
| `PERM_CRON_ADD_TASK` | `'cron_add_task'` | `dyAddTask` |
| `PERM_CRON_UPDATE_TASK` | `'cron_update_task'` | `dyUpdateTask` |
| `PERM_CRON_REMOVE_TASK` | `'cron_remove_task'` | `dyRemoveTask` |

## Dynamic Events

| Event | Signature | Purpose |
|-------|-----------|---------|
| `dyClearCronLog` | `(bool $return, int $seconds)` | Guard/alter log deletion |
| `dyGetCronLog` | `(bool $return, ?string $name, int $pageSize, int $offset, $sortingDesc)` | Guard/alter log retrieval |
| `dyGetCronLogCount` | `(bool $return, ?string $name)` | Guard/alter count |
| `dyRemoveCronLogItem` | `(bool $return, int $taskUID)` | Guard removal |
| `dyAddTask` | `(bool $return, TCronTask $task, bool $runtime)` | Guard/short-circuit add |
| `dyUpdateTask` | `(bool $return, TCronTask $task, array $extraData)` | Guard/short-circuit update |
| `dyRemoveTask` | `(bool $return, TCronTask\|string $untask, array $extraData)` | Guard/short-circuit remove |

## fxGetCronTaskInfos

`TDbCronManager` auto-registers its own cleanup task (`TDbCronCleanLogTask`) via this global event:

```php
public function fxGetCronTaskInfos($cron, $param): TCronTaskInfo
{
    return new TCronTaskInfo('cronclean', TDbCronCleanLogTask::class, $this->getId(), ...);
}
```

## Protected Serialization Helpers (@since 4.3.3)

`serializeTask($task)`, `unserializeTask(?string $options, ?string $name): ?TCronTask`, `decodeTaskOptions(?string)`, `getEncodesTaskOptions(): bool` (true on PostgreSQL), and `getIndexName(string $suffix)` are the overridable seams for the `options` column and index names. `unserializeTask()` logs a `WARNING` and returns null for a row that does not unserialize to a `TCronTask`; `ensureTasks()` and `getTask()` skip it.

## CLI

```bash
php prado-cli.php /app db-cron          # list pending tasks
php prado-cli.php /app db-cron run      # run pending tasks
php prado-cli.php /app db-cron add <name> <task-id> <schedule> [Property=value ...]
php prado-cli.php /app db-cron update <name> [Property=value ...]
php prado-cli.php /app db-cron remove <name>
```


## Patterns & Gotchas

- **Config tasks vs DB tasks** — tasks declared in `application.xml` (config tasks) coexist with DB tasks. Their names must not collide; `getTasks()` throws `TConfigurationException` if they do.
- **Stale config-task rows** — `filterStaleTasks()` removes DB rows that were created for config tasks whose config entry has since been removed.
- **`active` field semantics** — `NULL` = log row (not a task), `0` = config-task shadow row, `1` = active DB task.
- **Singleton recommendation** — unlike `TCronModule`, only one `TDbCronManager` should be registered per application (hence the rename from `TDbCronModule`).
- **Default SQLite** — if `ConnectionID` is omitted, a SQLite file named `cron.jobs` in the runtime path is used.
- **Task-less rows** — a row whose `options` no longer unserializes to a `TCronTask` (for example a task class removed in a deploy) is skipped with a `WARNING` log entry, not fatal.

## See Also

- [`TCronModule`](TCronModule.md) — base cron scheduler
- [`TDbCronModule`](TDbCronModule.md) — deprecated subclass
- [`TDbCronCleanLogTask`](TDbCronCleanLogTask.md) — built-in log cleanup task
- [`TShellDbCronAction`](TShellDbCronAction.md) — CLI management

## Change Log

- 4.3.3 — Creates its table and stores tasks on PostgreSQL (portable column types, one statement per command, per-table index names, base64 `options`).
- 4.3.3 — Skips a row that holds no task instead of dying on a method call on `false`.
- 4.3.3 — Validates `TableName` as an SQL identifier; pages the log with `LIMIT n OFFSET m` on every driver.
